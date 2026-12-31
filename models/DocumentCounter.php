<?php
// models/DocumentCounter.php
// Generates gap-free per-facility document numbers (INV-2026-0001 etc).
// The stored prefix already carries the year, e.g. 'INV-2026'.
// Call next() inside an open transaction when combined with other writes.

class DocumentCounter extends Model
{
    protected $table = 'document_counters';

    private static $bases = [
        'invoice'      => 'INV',
        'receipt'      => 'RCP',
        'payment'      => 'RCP',
        'lab_request'  => 'LRQ',
        'appointment'  => 'APT',
        'referral'     => 'REF',
        'claim'        => 'CLM'
    ];

    // Alias: payments share the receipt counter
    private static $aliases = [
        'payment' => 'receipt'
    ];

    public function next($docType, $orgId)
    {
        $docType = self::$aliases[$docType] ?? $docType;
        $base = self::$bases[$docType] ?? strtoupper(substr($docType, 0, 3));
        $prefix = $base . '-' . date('Y');

        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE doc_type = :dt AND organization_id = :o
             FOR UPDATE"
        );
        $stmt->execute(['dt' => $docType, 'o' => $orgId]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->pdo->prepare(
                "INSERT INTO {$this->table} (organization_id, doc_type, prefix, last_number)
                 VALUES (:o, :dt, :p, 1)"
            )->execute(['o' => $orgId, 'dt' => $docType, 'p' => $prefix]);
            $num = 1;
        } else {
            $num = (int)$row->last_number + 1;
            $this->pdo->prepare(
                "UPDATE {$this->table} SET last_number = :n WHERE id = :id"
            )->execute(['n' => $num, 'id' => $row->id]);
            $prefix = $row->prefix;
        }

        return $prefix . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
