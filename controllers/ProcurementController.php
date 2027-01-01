<?php
// controllers/ProcurementController.php
// Suppliers and purchase orders; receiving stock adds to inventory.

class ProcurementController extends Controller
{
    private $poModel;
    private $medicineModel;

    public function __construct()
    {
        $this->poModel = new PurchaseOrder();
        $this->medicineModel = new Medicine();
    }

    public function middleware()
    {
        $proc = ['perm:manage_procurement'];
        return [
            'suppliers'    => $proc,
            'storeSupplier'=> $proc,
            'orders'       => $proc,
            'create'       => $proc,
            'store'        => $proc,
            'views'        => $proc,
            'submit'       => $proc,
            'receiveItem'  => $proc,
            'cancel'       => $proc,
        ];
    }

    // ---------- Suppliers ----------
    public function suppliers()
    {
        $stmt = Database::getInstance()->prepare(
            "SELECT * FROM suppliers WHERE organization_id = :o ORDER BY name"
        );
        $stmt->execute(['o' => $_SESSION['organization_id']]);
        $this->view('procurement.suppliers', ['suppliers' => $stmt->fetchAll()]);
    }

    public function storeSupplier()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('procurement/suppliers');
        }
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            Session::flash('error', 'Supplier name is required');
            $this->redirect('procurement/suppliers');
            return;
        }

        Database::getInstance()->prepare(
            "INSERT INTO suppliers (organization_id, name, contact_name, phone, email)
             VALUES (:o, :n, :c, :p, :e)"
        )->execute([
            'o' => $_SESSION['organization_id'],
            'n' => $name,
            'c' => trim($_POST['contact_name'] ?? '') ?: null,
            'p' => trim($_POST['phone'] ?? '') ?: null,
            'e' => trim($_POST['email'] ?? '') ?: null,
        ]);
        Audit::log('procurement.supplier_added', $name);
        Session::flash('success', 'Supplier added');
        $this->redirect('procurement/suppliers');
    }

    // ---------- Purchase orders ----------
    public function orders()
    {
        [$orders, $pager] = $this->poModel->getListPage($_SESSION['organization_id']);
        $this->view('procurement.orders', [
            'orders' => $orders,
            'pager' => $pager
        ]);
    }

    public function create()
    {
        $stmt = Database::getInstance()->prepare(
            "SELECT id, name FROM suppliers WHERE organization_id = :o AND is_active = 1 ORDER BY name"
        );
        $stmt->execute(['o' => $_SESSION['organization_id']]);

        $this->view('procurement.create', [
            'suppliers' => $stmt->fetchAll(),
            'medicines' => $this->medicineModel->getAllWithStock(),
            'lowStock' => $this->medicineModel->getLowStock(),
        ]);
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('procurement/orders');
        }

        $descs = $_POST['item_description'] ?? [];
        $qtys = $_POST['item_qty'] ?? [];
        $costs = $_POST['item_cost'] ?? [];
        $medIds = $_POST['item_medicine_id'] ?? [];

        $items = [];
        foreach ((array)$descs as $i => $d) {
            $d = trim($d);
            $qty = (int)($qtys[$i] ?? 0);
            if ($d === '' || $qty <= 0) continue;
            $items[] = [
                'medicine_id' => ($medIds[$i] ?? '') ?: null,
                'description' => $d,
                'quantity' => $qty,
                'unit_cost' => ($costs[$i] ?? '') !== '' ? (float)$costs[$i] : null,
            ];
        }
        if (!$items) {
            Session::flash('error', 'Add at least one line item');
            $this->redirect('procurement/create');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $poNo = (new DocumentCounter())->next('purchase_order', $orgId);
            $poId = $this->poModel->create([
                'organization_id' => $orgId,
                'po_no' => $poNo,
                'supplier_id' => ($_POST['supplier_id'] ?? '') ?: null,
                'status' => 'draft',
                'notes' => trim($_POST['notes'] ?? '') ?: null,
                'created_by' => Auth::id(),
            ]);
            foreach ($items as $it) {
                $it['po_id'] = $poId;
                $this->poModel->addItem($it);
            }
            $pdo->commit();
            Audit::log('procurement.po_created', "$poNo (" . count($items) . ' items)');
            Session::flash('success', "Purchase order $poNo drafted");
            $this->redirect('procurement/views/' . $poId);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('PO error: ' . $e->getMessage());
            Session::flash('error', 'Could not create the order');
            $this->redirect('procurement/create');
        }
    }

    public function views($id)
    {
        $id = validateId($id, 'procurement/orders');
        $po = $this->poModel->find($id);
        if (!$po) {
            Session::flash('error', 'Order not found');
            $this->redirect('procurement/orders');
            return;
        }
        $this->view('procurement.view', [
            'po' => $po,
            'items' => $this->poModel->getItems($id),
        ]);
    }

    public function submit($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('procurement/orders');
        }
        $id = validateId($id, 'procurement/orders');
        $po = $this->poModel->find($id);
        if ($po && $po->status === 'draft') {
            $this->poModel->update($id, ['status' => 'submitted']);
            Audit::log('procurement.po_submitted', $po->po_no);
        }
        $this->redirect('procurement/views/' . $id);
    }

    /**
     * Receive (part of) an order line: adds stock via the inventory ledger.
     */
    public function receiveItem($itemId)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('procurement/orders');
        }
        $itemId = validateId($itemId, 'procurement/orders');

        $item = Database::getInstance()->prepare(
            "SELECT i.*, po.organization_id, po.status AS po_status, po.id AS po_id
             FROM purchase_order_items i JOIN purchase_orders po ON i.po_id = po.id
             WHERE i.id = :i"
        );
        $item->execute(['i' => $itemId]);
        $item = $item->fetch();

        $qty = (int)($_POST['qty'] ?? 0);
        $remaining = $item ? (int)$item->quantity - (int)$item->received_quantity : 0;
        $expiry = ($_POST['expiry_date'] ?? '') ?: null;

        if (!$item || !in_array($item->po_status, ['submitted', 'partially-received'], true)
            || $qty <= 0 || $qty > $remaining) {
            Session::flash('error', 'Nothing to receive on that line');
            $this->redirect('procurement/orders');
            return;
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "UPDATE purchase_order_items SET received_quantity = received_quantity + :q WHERE id = :i"
            )->execute(['q' => $qty, 'i' => $itemId]);

            // Stock only lands in the ledger for lines tied to a medicine
            if ($item->medicine_id) {
                $pdo->prepare(
                    "INSERT INTO inventory_transactions (medicine_id, user_id, type, quantity, expiry_date, reference_id, reference_type)
                     VALUES (:m, :u, 'add', :q, :e, :r, 'purchase_order')"
                )->execute([
                    'm' => $item->medicine_id,
                    'u' => Auth::id(),
                    'q' => $qty,
                    'e' => $expiry,
                    'r' => $item->po_id,
                ]);
            }

            $this->poModel->refreshStatus($item->po_id);
            $pdo->commit();
            Audit::log('procurement.received', "PO #{$item->po_id} line #$itemId qty $qty");
            Session::flash('success', "Received $qty");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Receive error: ' . $e->getMessage());
            Session::flash('error', 'Could not record the delivery');
        }
        $this->redirect('procurement/views/' . $item->po_id);
    }

    public function cancel($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('procurement/orders');
        }
        $id = validateId($id, 'procurement/orders');
        $po = $this->poModel->find($id);
        if ($po && in_array($po->status, ['draft', 'submitted'], true)) {
            $this->poModel->update($id, ['status' => 'cancelled']);
            Audit::log('procurement.po_cancelled', $po->po_no);
        }
        $this->redirect('procurement/orders');
    }
}
