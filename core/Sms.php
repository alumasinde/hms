<?php
// core/Sms.php - outbound SMS via Africa's Talking or Twilio.
//
// Configuration: Control > Facility settings (sms_gateway, sms_api_key,
// sms_username, sms_sender_id) with env fallbacks. Gateway values:
//   africastalking | twilio | log (default: log)
// For Twilio, store the credentials as "SID:TOKEN" in sms_api_key and
// the From number in sms_sender_id.
//
// 'log' provider records every message in message_log without sending -
// lets a facility run the full workflow before a gateway contract exists.
// Every attempt is written to message_log regardless of outcome.

class Sms
{
    /**
     * Send an SMS. Returns the message_log row id.
     * Transport failures are logged and reported in the return value;
     * callers get the log id and can check status rather than throwing.
     */
    public static function send($to, $message, $orgId = null, $subject = null)
    {
        $to = self::normalizePhone($to);
        $provider = strtolower(setting('sms_gateway', Env::get('SMS_PROVIDER', 'log')));

        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO message_log (organization_id, channel, recipient, subject, body, status, provider)
             VALUES (:o, 'sms', :r, :s, :b, 'queued', :p)"
        )->execute([
            'o' => $orgId, 'r' => $to, 's' => $subject,
            'b' => substr($message, 0, 1600), 'p' => $provider,
        ]);
        $logId = (int)$pdo->lastInsertId();

        try {
            switch ($provider) {
                case 'africastalking':
                    $ref = self::sendAfricaTalking($to, $message);
                    break;
                case 'twilio':
                    $ref = self::sendTwilio($to, $message);
                    break;
                default:
                    $ref = null;
            }
            $status = $provider === 'log' ? 'logged' : 'sent';
            $pdo->prepare(
                "UPDATE message_log SET status = :s, provider_ref = :r, sent_at = NOW() WHERE id = :id"
            )->execute(['s' => $status, 'r' => $ref, 'id' => $logId]);
        } catch (Throwable $e) {
            $pdo->prepare(
                "UPDATE message_log SET status = 'failed', error = :e WHERE id = :id"
            )->execute(['e' => substr($e->getMessage(), 0, 500), 'id' => $logId]);
            error_log("SMS to {$to} failed: " . $e->getMessage());
        }
        return $logId;
    }

    /** Normalize to international MSISDN. Kenyan 07xx/01xx -> 254xx. */
    public static function normalizePhone($phone)
    {
        $p = preg_replace('/\D+/', '', (string)$phone);
        if (strpos($p, '0') === 0 && strlen($p) === 10) {
            $p = '254' . substr($p, 1);
        } elseif (strpos($p, '7') === 0 && strlen($p) === 9) {
            $p = '254' . $p;
        } elseif (strpos($p, '1') === 0 && strlen($p) === 9) {
            $p = '254' . $p;
        }
        return $p;
    }

    /** Human-readable patient-facing formatter check for tests/UX. */
    public static function isSendable($phone)
    {
        return strlen(self::normalizePhone($phone)) >= 11;
    }

    private static function sendAfricaTalking($to, $message)
    {
        $key = setting('sms_api_key', '') ?: Env::get('AT_API_KEY');
        $user = setting('sms_username', '') ?: Env::get('AT_USERNAME');
        if (!$key || !$user) {
            throw new RuntimeException('SMS api key/username not configured');
        }
        $sandbox = Env::get('AT_SANDBOX', '0') === '1' || $user === 'sandbox';
        $host = $sandbox ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';

        $fields = ['username' => $user, 'to' => '+' . $to, 'message' => $message];
        $sender = setting('sms_sender_id', '') ?: Env::get('AT_SENDER_ID', '');
        if ($sender !== '') {
            $fields['from'] = $sender;
        }

        $resp = self::post(
            "https://{$host}/version1/messaging",
            http_build_query($fields),
            [
                "apiKey: {$key}",
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ]
        );
        $data = json_decode($resp, true);
        $status = $data['SMSMessageData']['Recipients'][0]['status'] ?? null;
        if ($status === 'Success' || $status === 'Sent') {
            return $data['SMSMessageData']['Recipients'][0]['messageId'] ?? null;
        }
        throw new RuntimeException(
            'Africa\'s Talking rejected: ' . ($data['SMSMessageData']['Message'] ?? substr($resp, 0, 200))
        );
    }

    private static function sendTwilio($to, $message)
    {
        // sms_api_key stores "SID:TOKEN" (or the SID alone with TWILIO_TOKEN in env)
        $apiKey = setting('sms_api_key', '');
        $sid = null;
        $token = null;
        if (strpos($apiKey, ':') !== false) {
            [$sid, $token] = explode(':', $apiKey, 2);
        } elseif ($apiKey !== '') {
            $sid = $apiKey;
        }
        $sid = $sid ?: Env::get('TWILIO_SID');
        $token = $token ?: Env::get('TWILIO_TOKEN');
        $from = setting('sms_sender_id', '') ?: Env::get('TWILIO_FROM');
        if (!$sid || !$token || !$from) {
            throw new RuntimeException('Twilio credentials not configured');
        }
        $resp = self::post(
            "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json",
            http_build_query(['From' => $from, 'To' => '+' . $to, 'Body' => $message]),
            ['Authorization: Basic ' . base64_encode("{$sid}:{$token}")],
            true
        );
        $data = json_decode($resp, true);
        if (isset($data['sid'])) {
            return $data['sid'];
        }
        throw new RuntimeException('Twilio rejected: ' . ($data['message'] ?? substr($resp, 0, 200)));
    }

    private static function post($url, $body, array $headers, $allowHttpError = false)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            throw new RuntimeException("SMS transport failed: $err");
        }
        if ($code >= 400 && !$allowHttpError) {
            throw new RuntimeException("HTTP $code: " . substr($resp, 0, 200));
        }
        return $resp;
    }
}
