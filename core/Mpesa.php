<?php
// core/Mpesa.php - Safaricom Daraja M-Pesa integration.
//
// Configuration: Control > Facility settings (mpesa_env, mpesa_shortcode,
// mpesa_consumer_key, mpesa_consumer_secret, mpesa_passkey) with the same
// MPESA_* env names as fallbacks. mpesa_env = sandbox | live.
//
// Two confirmation paths, both supported:
//   1. Daraja callback -> POST /api/v1/mpesa/callback (public route)
//   2. mpesa.poll cron job queries pending transactions - for LAN
//      deployments that Daraja cannot reach.

class Mpesa
{
    /** Settings table first, env fallback. */
    private static function cfg($key, $default = null)
    {
        $v = setting(strtolower($key), '');
        return $v !== '' ? $v : Env::get($key, $default);
    }

    public static function isConfigured()
    {
        return self::cfg('MPESA_SHORTCODE') && self::cfg('MPESA_PASSKEY')
            && self::cfg('MPESA_CONSUMER_KEY') && self::cfg('MPESA_CONSUMER_SECRET');
    }

    private static function baseUrl()
    {
        return self::cfg('MPESA_ENV', 'sandbox') === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /** OAuth bearer token (cached ~55 minutes in settings table). */
    private static function token()
    {
        $pdo = Database::getInstance();
        $cached = $pdo->prepare(
            "SELECT value FROM settings WHERE key_name = 'mpesa_token_cache'"
        );
        $cached->execute();
        $row = json_decode((string)$cached->fetchColumn(), true);
        if ($row && ($row['expires'] ?? 0) > time() + 30) {
            return $row['token'];
        }

        $ch = curl_init(self::baseUrl() . '/oauth/v1/generate?grant_type=client_credentials');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode(
                    self::cfg('MPESA_CONSUMER_KEY') . ':' . self::cfg('MPESA_CONSUMER_SECRET')
                ),
            ],
        ]);
        $resp = json_decode(curl_exec($ch) ?: '', true);
        curl_close($ch);
        if (empty($resp['access_token'])) {
            throw new RuntimeException('Daraja auth failed: ' . json_encode($resp));
        }

        $cache = json_encode([
            'token' => $resp['access_token'],
            'expires' => time() + (int)($resp['expires_in'] ?? 3300),
        ]);
        $pdo->prepare(
            "INSERT INTO settings (key_name, value) VALUES ('mpesa_token_cache', :v)
             ON DUPLICATE KEY UPDATE value = VALUES(value)"
        )->execute(['v' => $cache]);

        return $resp['access_token'];
    }

    /**
     * Initiate an STK push (customer prompt) for an invoice.
     * Returns the new mpesa_transactions row id.
     */
    public static function stkPush($invoiceId, $phone, $amount, $orgId, $userId = null)
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('M-Pesa is not configured (see docs/integrations.md)');
        }
        $phone = Sms::normalizePhone($phone);
        if (!Sms::isSendable($phone)) {
            throw new RuntimeException("Invalid phone number: {$phone}");
        }

        $shortcode = self::cfg('MPESA_SHORTCODE');
        $timestamp = date('YmdHis');
        $password = base64_encode($shortcode . self::cfg('MPESA_PASSKEY') . $timestamp);
        $callback = Env::get('MPESA_CALLBACK_URL')
            ?: rtrim(Env::get('APP_URL', ''), '/') . '/api/v1/mpesa/callback';

        $payload = [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int)ceil($amount),
            'PartyA' => $phone,
            'PartyB' => $shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $callback,
            'AccountReference' => 'INV-' . $invoiceId,
            'TransactionDesc' => 'Hospital invoice payment',
        ];

        $resp = self::apiPost('/mpesa/stkpush/v1/processrequest', $payload);
        if (!empty($resp['ResponseCode']) && $resp['ResponseCode'] !== '0') {
            throw new RuntimeException('STK push rejected: ' . ($resp['errorMessage'] ?? json_encode($resp)));
        }
        $checkout = $resp['CheckoutRequestID'] ?? null;
        if (!$checkout) {
            throw new RuntimeException('No CheckoutRequestID in Daraja response');
        }

        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO mpesa_transactions
             (organization_id, invoice_id, phone, amount, merchant_request_id,
              checkout_request_id, status, initiated_by)
             VALUES (:o, :i, :p, :a, :m, :c, 'pending', :u)"
        )->execute([
            'o' => $orgId, 'i' => $invoiceId, 'p' => $phone, 'a' => $amount,
            'm' => $resp['MerchantRequestID'] ?? null, 'c' => $checkout, 'u' => $userId,
        ]);
        return (int)$pdo->lastInsertId();
    }

    /** Query the status of an STK push (used by the poll job + UI button). */
    public static function stkQuery($checkoutRequestId)
    {
        $shortcode = self::cfg('MPESA_SHORTCODE');
        $timestamp = date('YmdHis');
        $password = base64_encode($shortcode . self::cfg('MPESA_PASSKEY') . $timestamp);

        return self::apiPost('/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ]);
    }

    /**
     * Poll every still-pending transaction older than $minAgeSec.
     * Settles or marks failed/timeout. Returns counts.
     */
    public static function pollPending($minAgeSec = 90)
    {
        $pdo = Database::getInstance();
        $rows = $pdo->prepare(
            "SELECT * FROM mpesa_transactions WHERE status = 'pending'
             AND created_at < DATE_SUB(NOW(), INTERVAL :s SECOND)"
        );
        $rows->execute(['s' => $minAgeSec]);

        $settled = $failed = $still = 0;
        foreach ($rows->fetchAll() as $txn) {
            try {
                $q = self::stkQuery($txn->checkout_request_id);
                $code = (string)($q['ResultCode'] ?? '');
                if ($code === '0') {
                    self::settle($txn, [], $q);
                    $settled++;
                } elseif ($code === '') {
                    $still++; // query inconclusive
                } elseif (in_array($code, ['1032', '1037'], true)) {
                    // user cancelled / phone unreachable
                    self::markFailed($txn, (int)$code, $q['ResultDesc'] ?? 'cancelled');
                    $failed++;
                } else {
                    self::markFailed($txn, (int)$code, $q['ResultDesc'] ?? 'unknown');
                    $failed++;
                }
            } catch (Throwable $e) {
                $still++;
                error_log('mpesa poll error: ' . $e->getMessage());
            }
        }
        return ['settled' => $settled, 'failed' => $failed, 'pending' => $still];
    }

    /**
     * Handle a Daraja STK callback body (array from JSON).
     * Returns true when the transaction was settled.
     */
    public static function handleCallback(array $body)
    {
        $cb = $body['Body']['stkCallback'] ?? null;
        if (!$cb || empty($cb['CheckoutRequestID'])) {
            return false;
        }
        $pdo = Database::getInstance();
        $txn = $pdo->prepare(
            "SELECT * FROM mpesa_transactions WHERE checkout_request_id = :c"
        );
        $txn->execute(['c' => $cb['CheckoutRequestID']]);
        $txn = $txn->fetch();
        if (!$txn) {
            return false; // unknown push: not ours
        }
        if ($txn->status !== 'pending') {
            return true; // already settled/closed, idempotent ack
        }

        $code = (int)($cb['ResultCode'] ?? -1);
        if ($code !== 0) {
            self::markFailed($txn, $code, $cb['ResultDesc'] ?? 'failed');
            return true;
        }

        $meta = [];
        foreach (($cb['CallbackMetadata']['Item'] ?? []) as $item) {
            $meta[$item['Name']] = $item['Value'] ?? null;
        }
        self::settle($txn, $meta, $cb);
        return true;
    }

    /** Record payment + allocation + settle the invoice. */
    private static function settle($txn, $meta, $raw)
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $receipt = $meta['MpesaReceiptNumber'] ?? null;
            $paid = isset($meta['Amount']) ? (float)$meta['Amount'] : (float)$txn->amount;

            $invModel = new Invoice();
            $inv = $invModel->find($txn->invoice_id);
            $receiptNo = (new DocumentCounter())->next('receipt', $txn->organization_id);
            $pay = new Payment();
            $paymentId = $pay->create([
                'organization_id' => $txn->organization_id,
                'receipt_no' => $receiptNo,
                'payer_type' => 'patient',
                'patient_id' => $inv ? $inv->patient_id : null,
                'method' => 'mpesa',
                'amount' => $paid,
                'transaction_code' => $receipt,
                'phone' => $meta['PhoneNumber'] ?? $txn->phone,
                'paid_at' => date('Y-m-d H:i:s'),
                'received_by' => $txn->initiated_by,
                'notes' => 'M-Pesa STK push',
            ]);

            $pdo->prepare(
                "INSERT INTO payment_allocations (payment_id, invoice_id, amount)
                 VALUES (:p, :i, :a)"
            )->execute(['p' => $paymentId, 'i' => $txn->invoice_id, 'a' => $paid]);

            $invModel->refreshTotals($txn->invoice_id);

            $pdo->prepare(
                "UPDATE mpesa_transactions
                 SET status = 'success', mpesa_receipt = :r, result_code = 0,
                     result_desc = :d, payment_id = :p WHERE id = :id"
            )->execute([
                'r' => $receipt,
                'd' => substr((string)($raw['ResultDesc'] ?? 'Success'), 0, 255),
                'p' => $paymentId, 'id' => $txn->id,
            ]);

            $inv = $invModel->find($txn->invoice_id);
            if ($inv && $inv->status === 'paid' && $inv->visit_id) {
                (new QueueEntry())->advance($inv->visit_id, 'checkout', $txn->organization_id);
            }

            $pdo->commit();

            Audit::log('mpesa.settled', "Receipt $receipt on invoice #{$txn->invoice_id}");
            Notify::send($txn->organization_id, 'M-Pesa payment received',
                "Receipt {$receiptNo} ({$receipt}) KES {$paid} on invoice #{$txn->invoice_id}",
                ['perm' => 'manage_billing', 'type' => 'success', 'link' => 'billing/views/' . $txn->invoice_id]);
            Webhook::dispatch($txn->organization_id, 'payment.recorded', [
                'payment_id' => $paymentId, 'receipt_no' => $receiptNo,
                'invoice_id' => (int)$txn->invoice_id, 'method' => 'mpesa',
                'amount' => $paid, 'mpesa_receipt' => $receipt,
            ]);
            if (setting('sms_receipts', '0') === '1' && $inv && $inv->patient_id) {
                $pat = $pdo->prepare("SELECT phone FROM patients WHERE id = :p");
                $pat->execute(['p' => $inv->patient_id]);
                $to = $pat->fetchColumn();
                if ($to) {
                    Sms::send($to, "Payment of KES {$paid} received. Receipt {$receiptNo}.",
                        $txn->organization_id);
                }
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function markFailed($txn, $code, $desc)
    {
        Database::getInstance()->prepare(
            "UPDATE mpesa_transactions
             SET status = 'failed', result_code = :c, result_desc = :d WHERE id = :id"
        )->execute(['c' => $code, 'd' => substr((string)$desc, 0, 255), 'id' => $txn->id]);
    }

    private static function apiPost($path, array $payload)
    {
        $ch = curl_init(self::baseUrl() . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . self::token(),
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            throw new RuntimeException("Daraja transport failed: $err");
        }
        $data = json_decode($resp, true);
        return is_array($data) ? $data : ['raw' => $resp];
    }
}
