<?php
// models/PurchaseOrder.php

class PurchaseOrder extends Model
{
    protected $table = 'purchase_orders';

    private function listQuery($orgId, $status = null)
    {
        $sql = "SELECT po.*, s.name AS supplier_name,
                       (SELECT COUNT(*) FROM purchase_order_items i WHERE i.po_id = po.id) AS item_count
                FROM {$this->table} po
                LEFT JOIN suppliers s ON po.supplier_id = s.id
                WHERE po.organization_id = :o";
        $params = ['o' => $orgId];
        if ($status) {
            $sql .= " AND po.status = :s";
            $params['s'] = $status;
        }
        $sql .= " ORDER BY po.created_at DESC";
        return [$sql, $params];
    }

    public function getList($orgId, $status = null)
    {
        [$sql, $params] = $this->listQuery($orgId, $status);
        $stmt = $this->pdo->prepare($sql . " LIMIT 200");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Paginated variant: returns [rows, pager] for views/partials/pagination.php */
    public function getListPage($orgId, $status = null, $per = 25)
    {
        [$sql, $params] = $this->listQuery($orgId, $status);
        return paginate($this->pdo, $sql, $params, $per);
    }

    public function getItems($poId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.*, m.name AS medicine_name
             FROM purchase_order_items i
             LEFT JOIN medicines m ON i.medicine_id = m.id
             WHERE i.po_id = :p ORDER BY i.id"
        );
        $stmt->execute(['p' => $poId]);
        return $stmt->fetchAll();
    }

    public function addItem($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO purchase_order_items (po_id, medicine_id, description, quantity, unit_cost)
             VALUES (:po_id, :medicine_id, :description, :quantity, :unit_cost)"
        );
        return $stmt->execute($data);
    }

    /**
     * Recompute PO status from item received quantities.
     */
    public function refreshStatus($poId)
    {
        $row = $this->pdo->prepare(
            "SELECT SUM(quantity) AS ordered, SUM(received_quantity) AS received
             FROM purchase_order_items WHERE po_id = :p"
        );
        $row->execute(['p' => $poId]);
        $t = $row->fetch();
        $po = $this->find($poId);
        if (!$po || in_array($po->status, ['cancelled', 'draft'], true)) return;

        $status = 'submitted';
        if ($t && (int)$t->received > 0) {
            $status = ((int)$t->received >= (int)$t->ordered) ? 'received' : 'partially-received';
        }
        if ($po->status !== $status) {
            $this->update($poId, ['status' => $status]);
        }
    }
}
