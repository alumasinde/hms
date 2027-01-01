<?php


class Medicine extends Model
{
    protected $table = 'medicines';

    /**
     * Fetch all medicines with current stock
     */
    public function getAllWithStock()
    {
        $stmt = $this->pdo->query("SELECT 
    m.*,
    COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
    COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as current_stock
FROM medicines m
LEFT JOIN inventory_transactions it ON m.id = it.medicine_id
GROUP BY m.id
        ");
        //  SELECT m.*,
        //                    COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
        //                    COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as current_stock
        //             FROM medicines m
        //             LEFT JOIN inventory_transactions it ON m.id = it.medicine_id
        //             GROUP BY m.id
        //             ORDER BY m.name

        return $stmt->fetchAll();
    }

    /**
     * Calculate current stock for a medicine
     */
    public function getCurrentStock($medicineId)
    {
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(CASE WHEN type = 'add' THEN quantity ELSE 0 END), 0) -
                   COALESCE(SUM(CASE WHEN type = 'remove' THEN quantity ELSE 0 END), 0) as current_stock
            FROM inventory_transactions
            WHERE medicine_id = :medicine_id
        ");
        $stmt->execute(['medicine_id' => $medicineId]);
        $result = $stmt->fetch();
        return (int)($result->current_stock ?? 0);
    }

    /**
     * Low stock
     */
    public function getLowStock()
    {
        $stmt = $this->pdo->query("
            SELECT m.*,
                   COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
                   COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as current_stock
            FROM medicines m
            LEFT JOIN inventory_transactions it ON m.id = it.medicine_id
            GROUP BY m.id
            HAVING current_stock <= m.min_quantity
            ORDER BY current_stock ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Medicines at critical stock
     */
    public function getCriticalStock()
    {
        $stmt = $this->pdo->query("
            SELECT m.*,
                   COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
                   COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as current_stock
            FROM medicines m
            LEFT JOIN inventory_transactions it ON m.id = it.medicine_id
            GROUP BY m.id
            HAVING current_stock <= m.critical_quantity
            ORDER BY current_stock ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Medicines nearing expiry
     */
    public function getNearExpiry($days = 30)
    {
        $stmt = $this->pdo->prepare("
            SELECT m.name, it.expiry_date, it.quantity
            FROM inventory_transactions it
            JOIN medicines m ON it.medicine_id = m.id
            WHERE it.expiry_date IS NOT NULL
              AND it.expiry_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL :days DAY)
              AND it.quantity > 0
            ORDER BY it.expiry_date ASC
        ");
        $stmt->execute(['days' => $days]);
        return $stmt->fetchAll();
    }

    /**
     * Add stock (receive)
     */
    public function addStock($medicineId, $quantity, $expiryDate, $userId)
    {
        // error_log("stock-dd");
        $stmt = $this->pdo->prepare("
            INSERT INTO inventory_transactions 
            (medicine_id, user_id, type, quantity, expiry_date, created_at) 
            VALUES (:medicine_id, :user_id, 'add', :quantity, :expiry_date, NOW())
        ");

        return $stmt->execute([
            'medicine_id' => $medicineId,
            'user_id' => $userId,
            'quantity' => $quantity,
            'expiry_date' => $expiryDate
        ]);
    }

    /**
     * FEFO batches: remaining stock per expiry date, earliest first.
     * Outbound removals are allocated to the earliest expiries (the same
     * rule dispensing uses), giving each inbound batch its balance.
     */
    public function fefoBatches($medicineId)
    {
        $adds = $this->pdo->prepare(
            "SELECT expiry_date, SUM(quantity) AS qty FROM inventory_transactions
             WHERE medicine_id = :m AND type = 'add'
             GROUP BY expiry_date ORDER BY expiry_date IS NULL, expiry_date ASC"
        );
        $adds->execute(['m' => $medicineId]);

        $removes = $this->pdo->prepare(
            "SELECT COALESCE(SUM(quantity),0) AS qty FROM inventory_transactions
             WHERE medicine_id = :m AND type = 'remove' AND batch_expiry IS NULL"
        );
        $removes->execute(['m' => $medicineId]);
        $unallocated = (float)$removes->fetch()->qty;

        // Removals that already carry a batch tag reduce that batch directly
        $tagged = $this->pdo->prepare(
            "SELECT batch_expiry, SUM(quantity) AS qty FROM inventory_transactions
             WHERE medicine_id = :m AND type = 'remove' AND batch_expiry IS NOT NULL
             GROUP BY batch_expiry"
        );
        $tagged->execute(['m' => $medicineId]);
        $taggedOut = [];
        foreach ($tagged->fetchAll() as $t) {
            $taggedOut[$t->batch_expiry] = (float)$t->qty;
        }

        $batches = [];
        foreach ($adds->fetchAll() as $a) {
            $expiry = $a->expiry_date;
            $remaining = (float)$a->qty - ($taggedOut[$expiry] ?? 0);
            // FIFO-allocate untagged removals to earliest batches
            $take = min($remaining, $unallocated);
            $remaining -= $take;
            $unallocated -= $take;
            if ($remaining > 0.0001) {
                $batches[] = ['expiry_date' => $expiry, 'remaining' => $remaining];
            }
        }
        return $batches;
    }

    /**
     * Deduct stock (dispense), tagging the row with the earliest-expiring
     * batch that still has stock (first-expiry-first-out).
     */
    public function deductStock($medicineId, $quantity, $referenceId, $referenceType, $userId)
    {
        $batches = $this->fefoBatches($medicineId);
        $batch = $batches[0]['expiry_date'] ?? null;

        $stmt = $this->pdo->prepare("
            INSERT INTO inventory_transactions 
            (medicine_id, user_id, type, quantity, reference_id, reference_type, batch_expiry, created_at) 
            VALUES (:medicine_id, :user_id, 'remove', :quantity, :reference_id, :reference_type, :batch_expiry, NOW())
        ");

        return $stmt->execute([
            'medicine_id' => $medicineId,
            'user_id' => $userId,
            'quantity' => $quantity,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'batch_expiry' => $batch
        ]);
    }

    /**
     * Search medicines
     */
    public function search($keyword)
    {
        $keyword = "%$keyword%";
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
                   COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as current_stock
            FROM medicines m
            LEFT JOIN inventory_transactions it ON m.id = it.medicine_id
            WHERE m.name LIKE :k1 OR m.description LIKE :k2
            GROUP BY m.id
            LIMIT 20
        ");
        $stmt->execute(['k1' => $keyword, 'k2' => $keyword]);
        return $stmt->fetchAll();
    }
}
