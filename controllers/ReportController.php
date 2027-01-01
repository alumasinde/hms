<?php
// controllers/ReportController.php

class ReportController extends Controller
{
    public function middleware()
    {
        $perm = ['perm:view_reports'];
        return [
            'index' => $perm,
            'consumption' => $perm,
            'inventory' => $perm,
            'prescriptions' => $perm,
            'movements' => $perm,
            'lowStock' => $perm,
            'expiry' => $perm,
            'finance' => $perm,
            'moh705' => $perm,
            'moh718' => $perm,
            'moh706' => $perm,
            'moh717' => $perm,
            'moh240' => $perm
        ];
    }

    public function index()
    {
        $pdo = Database::getInstance();

        // Quick statistics
        $totalConsumption = $pdo->query("SELECT COALESCE(SUM(quantity), 0) as total FROM inventory_transactions WHERE type = 'remove' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch()->total;
        $totalMedicines = $pdo->query("SELECT COUNT(*) as count FROM medicines")->fetch()->count;
        $totalPrescriptions = $pdo->query("SELECT COUNT(*) as count FROM prescriptions")->fetch()->count;

        $this->view('reports.index', [
            'totalConsumption' => $totalConsumption,
            'totalMedicines' => $totalMedicines,
            'totalPrescriptions' => $totalPrescriptions
        ]);
    }

    public function consumption()
    {
        $startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $_GET['end_date'] ?? date('Y-m-d');
        $type = $_GET['type'] ?? 'daily';

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT 
                m.name,
                SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END) as total_consumed,
                COUNT(DISTINCT p.id) as prescription_count
            FROM inventory_transactions it
            JOIN medicines m ON it.medicine_id = m.id
            LEFT JOIN prescriptions p ON it.reference_id = p.id AND it.reference_type = 'prescription'
            WHERE it.type = 'remove'
                AND DATE(it.created_at) BETWEEN :start AND :end
            GROUP BY m.id
            ORDER BY total_consumed DESC
        ");
        $stmt->execute(['start' => $startDate, 'end' => $endDate]);
        $data = $stmt->fetchAll();

        $this->view('reports.consumption', [
            'data' => $data,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => $type
        ]);
    }

    public function inventory()
    {
        $medicineModel = new Medicine();
        $medicines = $medicineModel->getAllWithStock();

        $goodStockCount = 0;
        $lowStockCount = 0;
        $criticalStockCount = 0;

        foreach ($medicines as $medicine) {
            $currentStock = $medicine->current_stock ?? 0;
            if ($currentStock <= $medicine->critical_quantity) {
                $criticalStockCount++;
            } elseif ($currentStock <= $medicine->min_quantity) {
                $lowStockCount++;
            } else {
                $goodStockCount++;
            }
        }

        $this->view('reports.inventory', [
            'medicines' => $medicines,
            'goodStockCount' => $goodStockCount,
            'lowStockCount' => $lowStockCount,
            'criticalStockCount' => $criticalStockCount
        ]);
    }

    public function prescriptions()
    {
        $pdo = Database::getInstance();

        $stmt = $pdo->query("
            SELECT 
                DATE(created_at) as date,
                COUNT(*) as count,
                SUM(CASE WHEN status = 'dispensed' THEN 1 ELSE 0 END) as dispensed
            FROM prescriptions
            GROUP BY DATE(created_at)
            ORDER BY date DESC
            LIMIT 30
        ");
        $data = $stmt->fetchAll();

        $this->view('reports.prescriptions', ['data' => $data]);
    }

    public function movements()
    {
        $transactionModel = new InventoryTransaction();
        $movements = $transactionModel->getRecent(100);
        $this->view('reports.movements', ['movements' => $movements]);
    }

    public function lowStock()
    {
        $medicineModel = new Medicine();
        $lowStock = $medicineModel->getLowStock();
        $criticalStock = $medicineModel->getCriticalStock();

        $this->view('reports.low_stock', [
            'low_stock' => $lowStock,
            'critical_stock' => $criticalStock
        ]);
    }

    public function expiry()
    {
        $medicineModel = new Medicine();
        $nearExpiry = $medicineModel->getNearExpiry(30);

        $this->view('reports.expiry', ['near_expiry' => $nearExpiry]);
    }

    /**
     * Financial summary: revenue by method/day, outstanding balances,
     * invoice status mix, insurance claim pipeline.
     */
    public function finance()
    {
        $pdo = Database::getInstance();
        $orgId = $_SESSION['organization_id'];
        $days = min(90, max(1, (int)($_GET['days'] ?? 30)));
        $from = date('Y-m-d', strtotime("-{$days} days"));
        $p = ['o' => $orgId, 'f' => $from];

        $run = function ($sql, $params) use ($pdo) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        };

        $byMethod = $run(
            "SELECT method, COUNT(*) AS receipts, SUM(amount) AS total
             FROM payments WHERE organization_id = :o AND DATE(paid_at) >= :f
             GROUP BY method ORDER BY total DESC", $p);

        $byDay = $run(
            "SELECT DATE(paid_at) AS day, COUNT(*) AS receipts, SUM(amount) AS total
             FROM payments WHERE organization_id = :o AND DATE(paid_at) >= :f
             GROUP BY DATE(paid_at) ORDER BY day DESC", $p);

        $invoiced = $run(
            "SELECT status, COUNT(*) AS c, SUM(total) AS invoiced, SUM(balance) AS outstanding
             FROM invoices WHERE organization_id = :o AND DATE(created_at) >= :f
             GROUP BY status", $p);

        $claims = $run(
            "SELECT status, COUNT(*) AS c,
                    SUM(amount_claimed) AS claimed, SUM(amount_approved) AS approved
             FROM insurance_claims WHERE organization_id = :o AND DATE(created_at) >= :f
             GROUP BY status", $p);

        $topPayers = $run(
            "SELECT ins.name, SUM(p.amount) AS total, COUNT(*) AS receipts
             FROM payments p
             JOIN invoices i ON i.id IN (SELECT invoice_id FROM payment_allocations a WHERE a.payment_id = p.id)
             LEFT JOIN insurers ins ON i.payer_insurance_id = ins.id
             WHERE p.organization_id = :o AND DATE(p.paid_at) >= :f
             GROUP BY ins.name ORDER BY total DESC LIMIT 10", $p);

        if (($_GET['export'] ?? '') === 'csv') {
            $rows = [];
            foreach ($byDay as $r) {
                $rows[] = [$r->day, $r->receipts, $r->total];
            }
            csv_download("finance-report-{$days}d.csv",
                ['Date', 'Receipts', 'Total KES'], $rows);
        }

        $this->view('reports.finance', [
            'days' => $days,
            'byMethod' => $byMethod,
            'byDay' => $byDay,
            'invoiced' => $invoiced,
            'claims' => $claims,
            'topPayers' => $topPayers,
        ]);
    }

    /**
     * MOH 705 style daily outpatient morbidity summary:
     * diagnosis grouped into disease buckets by age band, sex and attendance type.
     */
    public function moh705()
    {
        $orgId = $_SESSION['organization_id'];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');

        $buckets = self::diseaseBuckets();
        $bands = ['<5', '5-14', '15-44', '45-59', '60+'];

        // rows[bucket][new|revisit][band][M|F] counts
        $rows = [];
        foreach ($buckets as $label => $kw) {
            foreach (['new', 'revisit'] as $att) {
                foreach ($bands as $b) {
                    $rows[$label][$att][$b] = ['M' => 0, 'F' => 0];
                }
            }
        }

        // visits/patients are not org-scoped (single-site data model)
        $stmt = Database::getInstance()->prepare(
            "SELECT v.diagnosis, v.visit_date, p.gender, p.birth_date,
                    (SELECT COUNT(*) FROM visits v2
                     WHERE v2.patient_id = v.patient_id AND v2.visit_date < v.visit_date) AS prior
             FROM visits v JOIN patients p ON p.id = v.patient_id
             WHERE v.status = 'completed' AND v.diagnosis IS NOT NULL
               AND v.visit_date >= :f AND v.visit_date < DATE_ADD(:t, INTERVAL 1 DAY)"
        );
        $stmt->execute(['f' => $from, 't' => $to]);

        $total = ['new' => 0, 'revisit' => 0];
        foreach ($stmt->fetchAll() as $v) {
            $label = self::bucketFor($v->diagnosis, $buckets);
            $age = $v->birth_date ? (int)floor((time() - strtotime($v->birth_date)) / 31557600) : null;
            $band = $age === null ? '15-44'
                : ($age < 5 ? '<5' : ($age < 15 ? '5-14' : ($age < 45 ? '15-44' : ($age < 60 ? '45-59' : '60+'))));
            $sex = in_array($v->gender, ['male', 'female'], true) ? ($v->gender === 'male' ? 'M' : 'F') : 'M';
            $att = ((int)$v->prior === 0) ? 'new' : 'revisit';
            $rows[$label][$att][$band][$sex]++;
            $total[$att]++;
        }

        if (($_GET['export'] ?? '') === 'csv') {
            $head = ['Attendance', 'Condition'];
            foreach ($bands as $b) { $head[] = "$b M"; $head[] = "$b F"; }
            $head[] = 'Total';
            $out = [];
            foreach ($rows as $label => $d) {
                foreach (['new' => 'New', 'revisit' => 'Re-attendance'] as $att => $attLabel) {
                    $rowTotal = array_sum(array_map('array_sum', $d[$att]));
                    if ($rowTotal === 0) continue;
                    $line = [$attLabel, $label];
                    foreach ($bands as $b) { $line[] = $d[$att][$b]['M']; $line[] = $d[$att][$b]['F']; }
                    $line[] = $rowTotal;
                    $out[] = $line;
                }
            }
            csv_download("moh705-{$from}-to-{$to}.csv", $head, $out);
        }

        $this->view('reports.moh705', compact('from', 'to', 'rows', 'bands', 'total'));
    }

    /** MOH 718 style lab workload: tests performed, positivity/abnormality flags. */
    public function moh718()
    {
        $orgId = $_SESSION['organization_id'];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
        $pdo = Database::getInstance();

        $run = function ($sql, $p) use ($pdo) {
            $s = $pdo->prepare($sql);
            $s->execute($p);
            return $s->fetchAll();
        };
        $p = ['o' => $orgId, 'f' => $from, 't' => date('Y-m-d', strtotime($to . ' +1 day'))];

        $byTest = $run(
            "SELECT t.code, t.name,
                    COUNT(i.id) AS done,
                    SUM(i.status IN ('resulted','verified')) AS resulted,
                    SUM(i.result_flag = 'normal') AS normal,
                    SUM(i.result_flag = 'abnormal') AS abnormal,
                    SUM(i.result_flag = 'critical') AS critical
             FROM lab_request_items i
             JOIN lab_tests t ON t.id = i.lab_test_id
             JOIN lab_requests r ON r.id = i.request_id
             WHERE r.organization_id = :o AND r.created_at >= :f AND r.created_at < :t
             GROUP BY t.id ORDER BY done DESC", $p);

        $byDay = $run(
            "SELECT DATE(r.created_at) AS day, COUNT(i.id) AS tests
             FROM lab_request_items i JOIN lab_requests r ON r.id = i.request_id
             WHERE r.organization_id = :o AND r.created_at >= :f AND r.created_at < :t
             GROUP BY DATE(r.created_at) ORDER BY day DESC", $p);

        if (($_GET['export'] ?? '') === 'csv') {
            $out = [];
            foreach ($byTest as $t) {
                $out[] = [$t->code, $t->name, $t->done, $t->resulted,
                          $t->normal, $t->abnormal, $t->critical];
            }
            csv_download("moh718-{$from}-to-{$to}.csv",
                ['Code', 'Test', 'Ordered', 'Resulted', 'Normal', 'Abnormal', 'Critical'], $out);
        }

        $this->view('reports.moh718', compact('from', 'to', 'byTest', 'byDay'));
    }

    private static function diseaseBuckets()
    {
        return [
            'Malaria' => ['malaria'],
            'Pneumonia' => ['pneumonia', 'pneumonic'],
            'Respiratory (URTI/LRTI)' => ['urti', 'lrti', 'respirat', 'cough', 'flu', 'bronch', 'asthma', 'pharyng', 'tonsill', 'sinus'],
            'Diarrhoea/gastroenteritis' => ['diarrh', 'gastro', 'vomit', 'dysentery', 'cholera'],
            'Urinary tract infection' => ['uti', 'urinary', 'cystitis'],
            'Hypertension' => ['hypertens', 'htn', 'blood pressure'],
            'Diabetes' => ['diabet', 'dm type'],
            'Skin conditions' => ['skin', 'rash', 'dermat', 'eczema', 'scabies', 'fungal'],
            'Injuries/trauma' => ['injur', 'trauma', 'wound', 'fracture', 'laceration', 'burn', 'cut', 'assault'],
            'Eye conditions' => ['eye', 'conjuncti', 'cataract'],
            'Ear/nose/throat' => ['ear', 'otitis', 'nose', 'epistaxis', 'ent '],
            'Dental conditions' => ['dental', 'tooth', 'teeth', 'caries', 'gum'],
            'Reproductive/obstetric' => ['preg', 'obstet', 'antenatal', 'anc', 'gynae', 'labour', 'delivery', 'abortion', 'std', 'sti'],
            'Typhoid' => ['typhoid', 'enteric'],
            'Worms/parasites' => ['worm', 'parasite', 'bilharz'],
            'Mental health' => ['depress', 'anxiet', 'mental', 'schizo', 'epilep', 'convuls', 'seizure'],
            'Other' => [],
        ];
    }

    private static function bucketFor($diagnosis, $buckets)
    {
        $d = strtolower((string)$diagnosis);
        foreach ($buckets as $label => $keywords) {
            if ($label === 'Other') continue;
            foreach ($keywords as $kw) {
                if (strpos($d, $kw) !== false) return $label;
            }
        }
        return 'Other';
    }

    /**
     * MOH 706 - laboratory services summary.
     * Counts verified items against versioned indicators through
     * lab_moh_mappings; lines with no mapping stay blank, not zero.
     */
    public function moh706()
    {
        $orgId = $_SESSION['organization_id'];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
        $version = '2020_REV';
        $pdo = Database::getInstance();

        $indicators = $pdo->prepare(
            "SELECT * FROM moh_report_indicators
             WHERE form_code = 'MOH_706' AND form_version = :v AND is_active = 1
             ORDER BY sort_order"
        );
        $indicators->execute(['v' => $version]);
        $indicators = $indicators->fetchAll();

        $end = date('Y-m-d', strtotime($to . ' +1 day'));
        $rows = $pdo->prepare(
            "SELECT m.moh_indicator_id, m.aggregation_rule, m.encounter_filter,
                    i.id AS item_id, i.result_flag
             FROM lab_moh_mappings m
             JOIN lab_request_items i
               ON (m.lab_test_id IS NULL OR i.lab_test_id = m.lab_test_id)
             JOIN lab_requests r ON r.id = i.request_id AND r.organization_id = :o2
             WHERE m.organization_id = :o
               AND (
                    (m.aggregation_rule = 'COUNT_REFERRED'
                        AND i.is_referred_out = 1
                        AND i.created_at >= :f AND i.created_at < :t)
                 OR (m.aggregation_rule != 'COUNT_REFERRED'
                        AND i.status = 'verified' AND i.is_referred_out = 0
                        AND i.verified_at >= :f2 AND i.verified_at < :t2
                        AND (m.encounter_filter = 'ALL' OR r.encounter_type = m.encounter_filter))
               )"
        );
        $rows->execute(['o' => $orgId, 'o2' => $orgId, 'f' => $from, 't' => $end, 'f2' => $from, 't2' => $end]);

        $counts = [];
        foreach ($rows->fetchAll() as $r) {
            $hit = match ($r->aggregation_rule) {
                'COUNT_ALL_VERIFIED' => true,
                'COUNT_POSITIVE' => $r->result_flag === 'positive',
                'COUNT_ABNORMAL' => in_array($r->result_flag, ['abnormal', 'critical'], true),
                'COUNT_REFERRED' => true,
                default => false,
            };
            if ($hit) {
                $counts[$r->moh_indicator_id][$r->item_id] = true;
            }
        }

        $sections = [];
        foreach ($indicators as $ind) {
            $n = isset($counts[$ind->id]) ? count($counts[$ind->id]) : null;
            $sections[$ind->section_name][] = (object)[
                'code' => $ind->indicator_code, 'name' => $ind->indicator_name, 'count' => $n
            ];
        }

        if (($_GET['export'] ?? '') === 'csv') {
            $out = [];
            foreach ($sections as $sec => $lines) {
                foreach ($lines as $l) {
                    $out[] = [$sec, $l->code, $l->name, $l->count === null ? '' : $l->count];
                }
            }
            csv_download("moh706-{$from}-to-{$to}.csv", ['Section', 'Code', 'Indicator', 'Count'], $out);
        }

        $this->view('reports.moh706', compact('from', 'to', 'sections', 'version'));
    }

    /**
     * MOH 717 Section C.1 - lab workload split routine/special x OP/IP,
     * plus headline workload counts for the rest of the form.
     */
    public function moh717()
    {
        $orgId = $_SESSION['organization_id'];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
        $pdo = Database::getInstance();
        $end = date('Y-m-d', strtotime($to . ' +1 day'));

        $run = function ($sql, $p) use ($pdo) {
            $s = $pdo->prepare($sql);
            $s->execute($p);
            return $s->fetchAll();
        };

        $labGrid = $run(
            "SELECT t.service_tier, r.encounter_type, COUNT(i.id) AS n
             FROM lab_request_items i
             JOIN lab_requests r ON r.id = i.request_id
             JOIN lab_tests t ON t.id = i.lab_test_id
             WHERE r.organization_id = :o AND i.status = 'verified' AND i.is_referred_out = 0
               AND i.verified_at >= :f AND i.verified_at < :t
             GROUP BY t.service_tier, r.encounter_type",
            ['o' => $orgId, 'f' => $from, 't' => $end]);

        $grid = ['ROUTINE' => ['OUTPATIENT' => 0, 'INPATIENT' => 0],
                 'SPECIAL' => ['OUTPATIENT' => 0, 'INPATIENT' => 0]];
        foreach ($labGrid as $g) {
            if (isset($grid[$g->service_tier][$g->encounter_type])) {
                $grid[$g->service_tier][$g->encounter_type] = (int)$g->n;
            }
        }

        $workload = [
            'Outpatient visits completed' => $run(
                "SELECT COUNT(*) AS n FROM visits
                 WHERE status = 'completed' AND visit_date >= :f AND visit_date < :t",
                ['f' => $from, 't' => $end])[0]->n,
            'Admissions' => $run(
                "SELECT COUNT(*) AS n FROM admissions
                 WHERE admitted_at >= :f AND admitted_at < :t",
                ['f' => $from, 't' => $end])[0]->n,
            'Imaging requests' => $run(
                "SELECT COUNT(*) AS n FROM imaging_orders
                 WHERE organization_id = :o AND created_at >= :f AND created_at < :t",
                ['o' => $orgId, 'f' => $from, 't' => $end])[0]->n,
        ];

        if (($_GET['export'] ?? '') === 'csv') {
            $out = [
                ['Lab tests - routine', $grid['ROUTINE']['OUTPATIENT'], $grid['ROUTINE']['INPATIENT'],
                 $grid['ROUTINE']['OUTPATIENT'] + $grid['ROUTINE']['INPATIENT']],
                ['Lab tests - special', $grid['SPECIAL']['OUTPATIENT'], $grid['SPECIAL']['INPATIENT'],
                 $grid['SPECIAL']['OUTPATIENT'] + $grid['SPECIAL']['INPATIENT']],
            ];
            foreach ($workload as $k => $v) { $out[] = [$k, '', '', $v]; }
            csv_download("moh717-{$from}-to-{$to}.csv", ['Service', 'Outpatient', 'Inpatient', 'Total'], $out);
        }

        $this->view('reports.moh717', compact('from', 'to', 'grid', 'workload'));
    }

    /**
     * MOH 240 - daily laboratory bench register: chronological ledger
     * of collected items with demographics and outcomes.
     */
    public function moh240()
    {
        $orgId = $_SESSION['organization_id'];
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
        $cat = trim($_GET['cat'] ?? '');
        $pdo = Database::getInstance();
        $end = date('Y-m-d', strtotime($to . ' +1 day'));

        $cats = $pdo->query(
            "SELECT DISTINCT department_category FROM lab_tests
             WHERE department_category IS NOT NULL ORDER BY department_category"
        )->fetchAll(PDO::FETCH_COLUMN);

        $sql = "SELECT i.daily_lab_serial, i.collected_at, i.status, i.result_value,
                       i.result_flag, i.is_referred_out, i.referral_lab_name,
                       t.code AS test_code, t.name AS test_name, t.specimen_type,
                       t.department_category,
                       p.patient_no, p.name AS patient_name, p.gender, p.birth_date,
                       r.request_no, r.encounter_type
                FROM lab_request_items i
                JOIN lab_requests r ON r.id = i.request_id
                JOIN lab_tests t ON t.id = i.lab_test_id
                JOIN patients p ON p.id = r.patient_id
                WHERE r.organization_id = :o AND i.created_at >= :f AND i.created_at < :t";
        $params = ['o' => $orgId, 'f' => $from, 't' => $end];
        if ($cat !== '' && in_array($cat, $cats, true)) {
            $sql .= " AND t.department_category = :cat";
            $params['cat'] = $cat;
        }
        $sql .= " ORDER BY i.daily_lab_serial IS NULL, i.daily_lab_serial, i.id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $entries = $stmt->fetchAll();

        if (($_GET['export'] ?? '') === 'csv') {
            $out = [];
            foreach ($entries as $e) {
                $out[] = [
                    $e->daily_lab_serial, $e->request_no, $e->patient_no, $e->patient_name,
                    $e->gender, $e->birth_date, $e->test_name, $e->specimen_type,
                    $e->result_value, $e->result_flag, $e->status,
                    $e->is_referred_out ? ($e->referral_lab_name ?: 'external') : '',
                ];
            }
            csv_download("moh240-{$from}-to-{$to}.csv",
                ['Serial', 'Request', 'Patient no', 'Patient', 'Sex', 'DOB',
                 'Test', 'Specimen', 'Result', 'Flag', 'Status', 'Referred to'], $out);
        }

        $this->view('reports.moh240', compact('from', 'to', 'cat', 'cats', 'entries'));
    }
}
