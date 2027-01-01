<?php
// core/notify.php
// Persistent staff notifications. Target either a user (user_id) or
// everyone holding a permission (perm_key).

class Notify
{
    /**
     * Create a notification. Exactly one of $userId / $permKey is used.
     */
    public static function send($orgId, $title, $body = '', $opts = [])
    {
        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO notifications (organization_id, user_id, perm_key, type, title, body, link)
             VALUES (:o, :u, :p, :t, :title, :b, :l)"
        )->execute([
            'o' => $orgId,
            'u' => $opts['user_id'] ?? null,
            'p' => $opts['perm'] ?? null,
            't' => $opts['type'] ?? 'info',
            'title' => $title,
            'b' => $body ?: null,
            'l' => $opts['link'] ?? null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Unread notifications for the signed-in user: their own plus
     * permission-targeted ones they qualify for.
     */
    public static function unreadForUser($userId, $orgId)
    {
        $perms = Auth::permissions();
        $pdo = Database::getInstance();
        $rows = $pdo->prepare(
            "SELECT * FROM notifications
             WHERE organization_id = :o AND read_at IS NULL
               AND (user_id = :u OR (user_id IS NULL AND perm_key IS NOT NULL))
             ORDER BY created_at DESC LIMIT 50"
        );
        $rows->execute(['o' => $orgId, 'u' => $userId]);
        return array_values(array_filter($rows->fetchAll(), function ($n) use ($perms) {
            return $n->user_id !== null || isset($perms[$n->perm_key]);
        }));
    }

    public static function markRead($id, $userId)
    {
        Database::getInstance()->prepare(
            "UPDATE notifications SET read_at = NOW()
             WHERE id = :id AND (user_id = :u OR user_id IS NULL)"
        )->execute(['id' => $id, 'u' => $userId]);
    }

    public static function markAllRead($userId, $orgId)
    {
        Database::getInstance()->prepare(
            "UPDATE notifications n SET read_at = NOW()
             WHERE n.organization_id = :o AND n.read_at IS NULL
               AND (n.user_id = :u OR n.user_id IS NULL)"
        )->execute(['o' => $orgId, 'u' => $userId]);
    }
}
