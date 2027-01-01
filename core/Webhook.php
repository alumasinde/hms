<?php
// core/webhook.php
// Outbound webhooks: queue a signed delivery per subscribed endpoint.
// Deliveries are POSTed by the 'webhooks.deliver' job (cron.php).

class Webhook
{
    /**
     * Dispatch an event to every active endpoint that subscribes to it.
     * Returns the number of deliveries queued.
     */
    public static function dispatch($orgId, $event, $data = [])
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "SELECT * FROM webhook_endpoints WHERE organization_id = :o AND is_active = 1"
        );
        $stmt->execute(['o' => $orgId]);

        $payload = json_encode([
            'event' => $event,
            'data' => $data,
            'sent_at' => date('c'),
        ]);

        $count = 0;
        foreach ($stmt->fetchAll() as $ep) {
            $events = json_decode($ep->events, true) ?: [];
            if (!in_array($event, $events, true) && !in_array('*', $events, true)) continue;
            $pdo->prepare(
                "INSERT INTO webhook_deliveries (endpoint_id, event, payload, status)
                 VALUES (:e, :ev, :p, 'pending')"
            )->execute(['e' => $ep->id, 'ev' => $event, 'p' => $payload]);
            $count++;
        }
        return $count;
    }

    /**
     * Deliver pending webhook deliveries (called by the job runner).
     * Signed with HMAC-SHA256 when the endpoint has a secret.
     */
    public static function deliverPending($limit = 20)
    {
        $pdo = Database::getInstance();
        $rows = $pdo->query(
            "SELECT d.*, e.url, e.secret FROM webhook_deliveries d
             JOIN webhook_endpoints e ON d.endpoint_id = e.id
             WHERE d.status = 'pending' AND d.attempts < 5 AND e.is_active = 1
             ORDER BY d.id LIMIT " . (int)$limit
        )->fetchAll();

        $sent = 0;
        foreach ($rows as $d) {
            $headers = [
                'Content-Type: application/json',
                'X-HIMS-Event: ' . $d->event,
                'X-HIMS-Delivery: ' . $d->id,
            ];
            if ($d->secret) {
                $headers[] = 'X-HIMS-Signature: sha256=' . hash_hmac('sha256', $d->payload, $d->secret);
            }

            $code = 0;
            $err = null;
            try {
                $ctx = stream_context_create(['http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $d->payload,
                    'timeout' => 10,
                    'ignore_errors' => true,
                ]]);
                $result = @file_get_contents($d->url, false, $ctx);
                if ($result === false) {
                    $err = 'request failed';
                } else {
                    $line = $http_response_header[0] ?? '';
                    preg_match('/\s(\d{3})\s/', $line, $m);
                    $code = (int)($m[1] ?? 0);
                }
            } catch (Throwable $e) {
                $err = $e->getMessage();
            }

            $ok = $code >= 200 && $code < 300;
            $pdo->prepare(
                "UPDATE webhook_deliveries
                 SET status = :s, attempts = attempts + 1, response_code = :c,
                     last_error = :e, delivered_at = " . ($ok ? 'NOW()' : 'NULL') . "
                 WHERE id = :id"
            )->execute([
                's' => $ok ? 'delivered' : 'pending',
                'c' => $code ?: null,
                'e' => $ok ? null : substr($err ?? "HTTP $code", 0, 500),
                'id' => $d->id,
            ]);
            if ($ok) $sent++;
        }
        return $sent;
    }
}
