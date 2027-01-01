<?php
// controllers/api/ApiV1Mpesa.php
// M-Pesa Daraja endpoints.
//
//   POST /api/v1/mpesa/callback   Daraja STK callback (PUBLIC route -
//                                 validated by transaction lookup)
//   GET  /api/v1/mpesa/status?checkout_request_id=...  (authed)
//   POST /api/v1/mpesa           initiate STK push  (authed, perm manage_billing)
//   GET  /api/v1/mpesa           list transactions  (authed, perm manage_billing)

class ApiV1Mpesa extends ApiV1Base
{
    /** Public Daraja callback - no Bearer token. */
    public function postCallback()
    {
        $body = $this->body();
        try {
            $handled = Mpesa::handleCallback($body);
        } catch (Throwable $e) {
            error_log('mpesa callback error: ' . $e->getMessage());
            // Still 200: Daraja retries on non-2xx and a retry won't fix a
            // genuine processing bug; the error is logged.
            $handled = true;
        }
        $this->ok(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    /** GET /api/v1/mpesa - transaction list for billing staff. */
    public function index()
    {
        if (!$this->requirePerm('manage_billing')) return;
        $stmt = $this->pdo->prepare(
            "SELECT t.*, i.invoice_no FROM mpesa_transactions t
             JOIN invoices i ON t.invoice_id = i.id
             WHERE t.organization_id = :o ORDER BY t.id DESC LIMIT 50"
        );
        $stmt->execute(['o' => ApiAuth::user()->organization_id]);
        $this->ok(['transactions' => $stmt->fetchAll()]);
    }

    /** POST /api/v1/mpesa - initiate an STK push. Body: invoice_id, phone, amount. */
    public function store()
    {
        if (!$this->requirePerm('manage_billing')) return;
        $body = $this->body();
        $invoiceId = (int)($body['invoice_id'] ?? 0);
        $phone = trim((string)($body['phone'] ?? ''));
        $amount = (float)($body['amount'] ?? 0);
        if (!$invoiceId || $phone === '' || $amount <= 0) {
            $this->error(422, 'validation_failed', 'invoice_id, phone and amount are required');
            return;
        }
        try {
            $txnId = Mpesa::stkPush(
                $invoiceId, $phone, $amount,
                ApiAuth::user()->organization_id, ApiAuth::user()->id
            );
            $this->created(['transaction_id' => $txnId, 'status' => 'pending']);
        } catch (Throwable $e) {
            $this->error(502, 'mpesa_error', $e->getMessage());
        }
    }

    /**
     * GET /api/v1/mpesa/status?checkout_request_id=... - poll Daraja and
     * settle locally when the callback cannot reach this server.
     */
    public function getStatus()
    {
        if (!$this->requirePerm('manage_billing')) return;
        $checkoutId = trim((string)($_GET['checkout_request_id'] ?? ''));
        if ($checkoutId === '') {
            $this->error(422, 'validation_failed', 'checkout_request_id is required');
            return;
        }
        $stmt = $this->pdo->prepare(
            "SELECT * FROM mpesa_transactions WHERE checkout_request_id = :c"
        );
        $stmt->execute(['c' => $checkoutId]);
        $txn = $stmt->fetch();
        if (!$txn) {
            $this->error(404, 'not_found', 'Unknown checkout request');
            return;
        }
        if ($txn->status !== 'pending') {
            $this->ok(['status' => $txn->status, 'mpesa_receipt' => $txn->mpesa_receipt]);
            return;
        }
        try {
            $q = Mpesa::stkQuery($checkoutId);
            $code = (string)($q['ResultCode'] ?? '');
            if ($code === '0') {
                // Settle via the same path a callback would take
                Mpesa::handleCallback(['Body' => ['stkCallback' => [
                    'CheckoutRequestID' => $checkoutId,
                    'ResultCode' => 0,
                    'ResultDesc' => $q['ResultDesc'] ?? 'Success',
                    'CallbackMetadata' => ['Item' => []],
                ]]]);
                $txn = $this->pdo->prepare(
                    "SELECT * FROM mpesa_transactions WHERE id = :i"
                );
                $txn->execute(['i' => $txn->id]);
                $txn = $txn->fetch();
            }
            $this->ok([
                'status' => $txn->status,
                'mpesa_receipt' => $txn->mpesa_receipt,
                'result_desc' => $q['ResultDesc'] ?? null,
            ]);
        } catch (Throwable $e) {
            $this->error(502, 'mpesa_error', $e->getMessage());
        }
    }
}
