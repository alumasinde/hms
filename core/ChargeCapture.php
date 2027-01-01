<?php
// core/ChargeCapture.php
// Auto-drafts an invoice when a visit reaches the billing stage:
// consultation fee + lab tests + imaging + dispensed medicines,
// priced from service_catalogue / lab_tests / medicines.price.

class ChargeCapture
{
    /**
     * Draft an invoice for a visit if none exists yet.
     * Returns the new invoice id, or null when nothing is chargeable.
     */
    public static function draftForVisit($visitId, $orgId, $userId)
    {
        $pdo = Database::getInstance();

        $existing = $pdo->prepare(
            "SELECT id FROM invoices WHERE visit_id = :v AND status != 'cancelled' LIMIT 1"
        );
        $existing->execute(['v' => $visitId]);
        if ($existing->fetch()) return null;

        $visit = $pdo->prepare("SELECT * FROM visits WHERE id = :v");
        $visit->execute(['v' => $visitId]);
        $visit = $visit->fetch();
        if (!$visit) return null;

        $items = [];

        // Consultation fee: first active 'consultation' service in the catalogue
        $svc = $pdo->prepare(
            "SELECT * FROM service_catalogue
             WHERE organization_id = :o AND category = :c AND is_active = 1
             ORDER BY id LIMIT 1"
        );
        $svc->execute(['o' => $orgId, 'c' => 'consultation']);
        if ($s = $svc->fetch()) {
            $items[] = self::line($s->id, $s->name, 1, (float)$s->price, 'consultation', $visitId);
        }

        // Lab tests ordered on this visit, priced per test
        $lab = $pdo->prepare(
            "SELECT i.id AS item_id, t.id AS test_id, t.name, t.price
             FROM lab_request_items i
             JOIN lab_requests r ON i.request_id = r.id
             JOIN lab_tests t ON i.lab_test_id = t.id
             WHERE r.visit_id = :v AND i.status != 'rejected'"
        );
        $lab->execute(['v' => $visitId]);
        foreach ($lab->fetchAll() as $t) {
            $items[] = self::line($t->test_id, 'Lab: ' . $t->name, 1, (float)$t->price, 'lab_test', $t->item_id);
        }

        // Imaging orders, priced from radiology catalogue entries by modality code
        $img = $pdo->prepare(
            "SELECT o.id, o.modality, o.body_part FROM imaging_orders o
             WHERE o.visit_id = :v AND o.status != 'cancelled'"
        );
        $img->execute(['v' => $visitId]);
        $imgServices = $pdo->prepare(
            "SELECT id, name, price, code FROM service_catalogue
             WHERE organization_id = :o AND category = 'radiology' AND is_active = 1"
        );
        $imgServices->execute(['o' => $orgId]);
        $catalogue = $imgServices->fetchAll();
        foreach ($img->fetchAll() as $o) {
            $match = null;
            $codes = ['xray' => ['XR', 'XRAY'], 'ultrasound' => ['US', 'ULTRASOUND'],
                      'ct' => ['CT'], 'mri' => ['MRI'], 'mammogram' => ['MAMMO', 'MMG']];
            foreach ($catalogue as $s) {
                if (in_array(strtoupper($s->code ?? ''), $codes[$o->modality] ?? [], true)) {
                    $match = $s;
                    break;
                }
            }
            $match = $match ?: ($catalogue[0] ?? null);
            if ($match) {
                $items[] = self::line($match->id,
                    'Imaging: ' . strtoupper($o->modality) . ' ' . $o->body_part,
                    1, (float)$match->price, 'imaging', $o->id);
            }
        }

        // Dispensed medicines, priced from medicines.price
        $rx = $pdo->prepare(
            "SELECT i.id AS item_id, i.quantity, m.name, m.price, i.medicine_id
             FROM prescription_items i
             JOIN prescriptions p ON i.prescription_id = p.id
             JOIN medicines m ON i.medicine_id = m.id
             WHERE p.visit_id = :v AND p.status IN ('dispensed','partial')"
        );
        $rx->execute(['v' => $visitId]);
        foreach ($rx->fetchAll() as $m) {
            if ($m->price === null) continue;
            $items[] = self::line(null, 'Medicine: ' . $m->name,
                (float)$m->quantity, (float)$m->price, 'medicine', $m->item_id);
        }

        if (empty($items)) return null;

        // If the patient has active coverage, the invoice goes to the insurer
        $cover = $pdo->prepare(
            "SELECT id FROM patient_insurance WHERE patient_id = :p AND is_active = 1
             ORDER BY id LIMIT 1"
        );
        $cover->execute(['p' => $visit->patient_id]);
        $cover = $cover->fetch();

        $subtotal = array_sum(array_column($items, 'total'));

        try {
            $pdo->beginTransaction();
            $invoiceNo = (new DocumentCounter())->next('invoice', $orgId);
            $invoiceId = (new Invoice())->create([
                'organization_id' => $orgId,
                'invoice_no' => $invoiceNo,
                'patient_id' => $visit->patient_id,
                'visit_id' => $visitId,
                'status' => 'open',
                'subtotal' => $subtotal,
                'discount' => 0,
                'tax' => 0,
                'total' => $subtotal,
                'paid_amount' => 0,
                'balance' => $subtotal,
                'payer_insurance_id' => $cover ? $cover->id : null,
                'notes' => 'Auto-drafted from visit charges',
                'created_by' => $userId,
            ]);
            $stmt = $pdo->prepare(
                "INSERT INTO invoice_items
                 (invoice_id, service_id, description, quantity, unit_price, total, source_type, source_id)
                 VALUES (:invoice_id, :service_id, :description, :quantity, :unit_price, :total, :source_type, :source_id)"
            );
            foreach ($items as $it) {
                $it['invoice_id'] = $invoiceId;
                $stmt->execute($it);
            }
            $pdo->commit();
            Audit::log('invoice.auto_drafted', "$invoiceNo from visit #$visitId");
            Webhook::dispatch($orgId, 'invoice.created', [
                'invoice_id' => (int)$invoiceId, 'invoice_no' => $invoiceNo,
                'visit_id' => (int)$visitId, 'total' => $subtotal,
                'patient_id' => (int)$visit->patient_id,
            ]);
            return (int)$invoiceId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('ChargeCapture error: ' . $e->getMessage());
            return null;
        }
    }

    private static function line($serviceId, $desc, $qty, $price, $srcType, $srcId)
    {
        return [
            'service_id' => $serviceId,
            'description' => $desc,
            'quantity' => $qty,
            'unit_price' => $price,
            'total' => $qty * $price,
            'source_type' => $srcType,
            'source_id' => $srcId,
        ];
    }
}
