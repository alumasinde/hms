<?php
// core/audit.php
// Central audit trail writer. Records security-relevant events to
// activity_logs (user, action, description, ip). Never throws.

class Audit
{
    /**
     * Write an audit record.
     * @param string $action     Short verb, e.g. 'patient.viewed'
     * @param string $details    Human readable context
     * @param int|null $userId   Acting user (defaults to session user)
     */
    public static function log($action, $details = '', $userId = null)
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "INSERT INTO activity_logs (user_id, action, description, ip_address)
                 VALUES (:u, :a, :d, :ip)"
            );
            $stmt->execute([
                'u'  => $userId ?? Auth::id(),
                'a'  => substr($action, 0, 255),
                'd'  => $details,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
        } catch (Exception $e) {
            error_log('Audit write failed: ' . $e->getMessage());
        }
    }
}
