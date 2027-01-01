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

        // Atomic counter: INSERT IGNORE creates the row once, then the
        // UPDATE's row lock serializes concurrent increments. Each caller
        // reads back its own value via per-connection LAST_INSERT_ID().
        // Works with or without an open transaction.
        $this->pdo->prepare(
            "INSERT IGNORE INTO {$this->table} (organization_id, doc_type, prefix, last_number)
             VALUES (:o, :dt, :p, 0)"
        )->execute(['o' => $orgId, 'dt' => $docType, 'p' => $prefix]);
        $this->pdo->prepare(
            "UPDATE {$this->table}
             SET last_number = LAST_INSERT_ID(last_number + 1)
             WHERE organization_id = :o AND doc_type = :dt"
        )->execute(['o' => $orgId, 'dt' => $docType]);

        $num = (int)$this->pdo->query("SELECT LAST_INSERT_ID()")->fetchColumn();

        return $prefix . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
