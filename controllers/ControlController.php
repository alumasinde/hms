<?php
// controllers/ControlController.php
// Administration: staff accounts, roles & permissions, activity log.

class ControlController extends Controller
{
    /**
     * Define access permissions for each method
     */
    public function middleware()
    {
        return [
            'staff'               => [ROLE_ADMIN],
            'createStaff'         => [ROLE_ADMIN],
            'storeStaff'          => [ROLE_ADMIN],
            'resetUserPassword'   => [ROLE_ADMIN],
            'toggleUser'          => [ROLE_ADMIN],
            'activityLog'         => [ROLE_ADMIN],
            'roles'               => [ROLE_ADMIN],
            'saveRolePermissions' => [ROLE_ADMIN],
            'departments'         => [ROLE_ADMIN],
            'storeDepartment'     => [ROLE_ADMIN],
            'toggleDepartment'    => [ROLE_ADMIN],
            'settings'            => [ROLE_ADMIN],
            'storeSetting'        => [ROLE_ADMIN],
            'apiTokens'           => ['perm:manage_api_tokens'],
            'storeApiToken'       => ['perm:manage_api_tokens'],
            'revokeApiToken'      => ['perm:manage_api_tokens'],
            'webhooks'            => ['perm:manage_webhooks'],
            'storeWebhook'        => ['perm:manage_webhooks'],
            'toggleWebhook'       => ['perm:manage_webhooks'],
            'deleteWebhook'       => ['perm:manage_webhooks'],
            'changePassword'      => ['__auth'],
            'updatePassword'      => ['__auth']
        ];
    }

    // ==================== Staff management (users + roles) ====================
    public function staff()
    {
        $pdo = Database::getInstance();
        $staff = $pdo->query("
            SELECT u.id, u.name, u.email, u.phone, u.is_active, u.last_login,
                   GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') AS roles
            FROM users u
            LEFT JOIN user_roles ur ON u.id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.id
            GROUP BY u.id
            ORDER BY u.name
        ")->fetchAll();

        $this->view('control.staff', ['staff' => $staff]);
    }

    /**
     * New staff account form
     */
    public function createStaff()
    {
        $pdo = Database::getInstance();
        $roles = $pdo->query("SELECT id, name FROM roles ORDER BY name")->fetchAll();
        $this->view('control.staff-create', ['roles' => $roles]);
    }

    /**
     * Create a staff account with roles
     */
    public function storeStaff()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/staff');
        }

        $validator = new Validation($_POST);
        $validator->required('name')->required('email')->email('email')
                  ->required('password')->min('password', 8);

        $roleIds = array_map('intval', $_POST['roles'] ?? []);

        if (!$validator->passes() || empty($roleIds)) {
            Session::flash('error', 'Name, valid email, password (8+ chars) and at least one role are required');
            $this->redirect('control/createStaff');
            return;
        }

        $pdo = Database::getInstance();

        // Only assign roles that exist
        $validRoleIds = array_column($pdo->query("SELECT id FROM roles")->fetchAll(), 'id');
        $roleIds = array_values(array_intersect($roleIds, $validRoleIds));
        if (empty($roleIds)) {
            Session::flash('error', 'Select at least one valid role');
            $this->redirect('control/createStaff');
            return;
        }

        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([trim($_POST['email'])]);
        if ($check->fetch()) {
            Session::flash('error', 'Email already in use');
            $this->redirect('control/createStaff');
            return;
        }

        $userId = (new User())->createWithRoles([
            'organization_id' => $_SESSION['organization_id'] ?? 1,
            'name'     => trim($_POST['name']),
            'email'    => trim($_POST['email']),
            'phone'    => trim($_POST['phone'] ?? '') ?: null,
            'password' => password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]),
            'is_active' => 1
        ], $roleIds);

        if ($userId) {
            Audit::log('Staff account created', trim($_POST['name']) . ' <' . trim($_POST['email']) . '>');
            Session::flash('success', 'Staff account created');
            $this->redirect('control/staff');
        } else {
            Session::flash('error', 'Could not create the account');
            $this->redirect('control/createStaff');
        }
    }

    /**
     * Admin resets a staff member's password
     */
    public function resetUserPassword($id)
    {
        $id = validateId($id, 'control/staff');
        $password = $_POST['password'] ?? '';

        if (strlen($password) < 8) {
            Session::flash('error', 'Password must be at least 8 characters');
            $this->redirect('control/staff');
            return;
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            Session::flash('error', 'User not found');
            $this->redirect('control/staff');
            return;
        }

        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]), $id]);

        Audit::log('Password reset (admin)', $user->name . ' (id ' . $id . ')');
        Session::flash('success', 'Password reset for ' . $user->name);
        $this->redirect('control/staff');
    }

    /**
     * Self-service password change form
     */
    public function changePassword()
    {
        $this->view('control.change-password');
    }

    /**
     * Save self-service password change (verifies current password)
     */
    public function updatePassword()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/changePassword');
        }

        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 8 || $new !== $confirm) {
            Session::flash('error', 'New password must be 8+ characters and match the confirmation');
            $this->redirect('control/changePassword');
            return;
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([Auth::id()]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current, $user->password)) {
            Session::flash('error', 'Current password is incorrect');
            $this->redirect('control/changePassword');
            return;
        }

        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]), Auth::id()]);

        Audit::log('Password changed', 'Self-service password change');
        Session::flash('success', 'Password updated');
        $this->redirect('dashboard');
    }

    /**
     * Activate / deactivate a user account (cannot deactivate yourself)
     */
    public function toggleUser($id)
    {
        $id = validateId($id, 'control/staff');

        if ((int)$id === (int)Auth::id()) {
            Session::flash('error', 'You cannot deactivate your own account');
            $this->redirect('control/staff');
            return;
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT is_active, name FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        if (!$user) {
            Session::flash('error', 'User not found');
            $this->redirect('control/staff');
            return;
        }

        $newState = $user->is_active ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")
            ->execute([$newState, $id]);

        Audit::log(
            $newState ? 'User activated' : 'User deactivated',
            "{$user->name} (id $id)"
        );

        Session::flash('success', 'Account updated');
        $this->redirect('control/staff');
    }

    // ==================== Activity log viewer ====================
    public function activityLog()
    {
        $pdo = Database::getInstance();
        [$logs, $pager] = paginate($pdo,
            "SELECT l.*, u.name AS user_name
             FROM activity_logs l
             LEFT JOIN users u ON l.user_id = u.id
             ORDER BY l.created_at DESC",
            [], 50);

        $this->view('control.activity-log', ['logs' => $logs, 'pager' => $pager]);
    }

    // ==================== Roles & permissions ====================
    /**
     * Role -> permission matrix editor
     */
    public function roles()
    {
        $pdo = Database::getInstance();
        $roles = $pdo->query("SELECT id, name FROM roles ORDER BY name")->fetchAll();
        $permissions = $pdo->query("SELECT id, key_name, description FROM permissions ORDER BY key_name")->fetchAll();

        $assigned = [];
        foreach ($pdo->query("SELECT role_id, permission_id FROM role_permissions")->fetchAll() as $rp) {
            $assigned[$rp->role_id][$rp->permission_id] = true;
        }

        $this->view('control.roles', [
            'roles' => $roles,
            'permissions' => $permissions,
            'assigned' => $assigned
        ]);
    }

    /**
     * Save one role's permission set (checkbox list of permission ids)
     */
    public function saveRolePermissions($roleId)
    {
        $roleId = validateId($roleId, 'control/roles');
        $pdo = Database::getInstance();

        $role = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
        $role->execute([$roleId]);
        $role = $role->fetch();
        if (!$role) {
            Session::flash('error', 'Role not found');
            $this->redirect('control/roles');
            return;
        }

        $permIds = array_map('intval', $_POST['permissions'] ?? []);
        $validIds = array_column(
            $pdo->query("SELECT id FROM permissions")->fetchAll(),
            'id'
        );
        $permIds = array_values(array_intersect($permIds, $validIds));

        try {
            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?")->execute([$roleId]);
            $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            foreach ($permIds as $pid) {
                $stmt->execute([$roleId, $pid]);
            }
            $pdo->commit();
            Audit::log('Role permissions updated', "{$role->name}: " . count($permIds) . ' permissions');
            Session::flash('success', "Permissions updated for {$role->name}");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Role permissions save failed: ' . $e->getMessage());
            Session::flash('error', 'Could not update permissions');
        }
        $this->redirect('control/roles');
    }

    // ==================== Departments ====================
    public function departments()
    {
        $pdo = Database::getInstance();
        $orgId = $_SESSION['organization_id'] ?? 0;
        $stmt = $pdo->prepare(
            "SELECT * FROM departments WHERE organization_id = :o ORDER BY name"
        );
        $stmt->execute(['o' => $orgId]);
        $this->view('control.departments', ['departments' => $stmt->fetchAll()]);
    }

    public function storeDepartment()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/departments');
        }
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            Session::flash('error', 'Department name is required');
            $this->redirect('control/departments');
            return;
        }

        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO departments (organization_id, name, code, is_active)
             VALUES (:o, :n, :c, 1)"
        )->execute([
            'o' => $_SESSION['organization_id'] ?? 1,
            'n' => $name,
            'c' => trim($_POST['code'] ?? '') ?: null
        ]);

        Audit::log('Department created', $name);
        Session::flash('success', 'Department added');
        $this->redirect('control/departments');
    }

    public function toggleDepartment($id)
    {
        $id = validateId($id, 'control/departments');
        $pdo = Database::getInstance();
        $pdo->prepare("UPDATE departments SET is_active = 1 - is_active WHERE id = ?")
            ->execute([$id]);
        Session::flash('success', 'Department updated');
        $this->redirect('control/departments');
    }

    // ==================== Facility settings ====================
    public function settings()
    {
        $pdo = Database::getInstance();
        $rows = $pdo->query("SELECT key_name, value FROM settings ORDER BY key_name")->fetchAll();
        $settings = [];
        foreach ($rows as $r) {
            $settings[$r->key_name] = $r->value;
        }
        $this->view('control.settings', ['settings' => $settings]);
    }

    public function storeSetting()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/settings');
        }

        $allowed = [
            'facility_name', 'facility_phone', 'facility_email',
            'facility_address', 'default_consultation_fee',
            'appointment_reminder_hours',
            'sms_gateway', 'sms_username', 'sms_sender_id', 'sms_from',
            'mpesa_env', 'mpesa_shortcode',
        ];
        $checkboxes = ['low_stock_digest', 'sms_receipts', 'sms_lab_results', 'sms_reminders'];
        // Secrets: only overwritten when a non-empty value is submitted
        $secrets = ['sms_api_key', 'mpesa_consumer_key', 'mpesa_consumer_secret', 'mpesa_passkey',
                    'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass'];

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "INSERT INTO settings (key_name, value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE value = VALUES(value)"
        );
        $saved = 0;
        foreach ($allowed as $key) {
            if (array_key_exists($key, $_POST)) {
                $stmt->execute(['k' => $key, 'v' => trim((string)$_POST[$key])]);
                $saved++;
            }
        }
        foreach ($checkboxes as $key) {
            $stmt->execute(['k' => $key, 'v' => isset($_POST[$key]) ? '1' : '0']);
            $saved++;
        }
        foreach ($secrets as $key) {
            if (array_key_exists($key, $_POST) && trim((string)$_POST[$key]) !== '') {
                $stmt->execute(['k' => $key, 'v' => trim((string)$_POST[$key])]);
                $saved++;
            }
        }

        Audit::log('Settings updated', $saved . ' keys');
        Session::flash('success', 'Settings saved');
        $this->redirect('control/settings');
    }

    // ==================== API tokens (/api/v1) ====================
    public function apiTokens()
    {
        $pdo = Database::getInstance();
        $orgId = $_SESSION['organization_id'] ?? 0;

        $stmt = $pdo->prepare(
            "SELECT t.id, t.name, t.token_prefix, t.scopes, t.rate_limit,
                    t.last_used_at, t.expires_at, t.revoked_at, t.created_at,
                    u.name AS user_name
             FROM api_tokens t JOIN users u ON t.user_id = u.id
             WHERE t.organization_id = :o ORDER BY t.created_at DESC"
        );
        $stmt->execute(['o' => $orgId]);

        $users = $pdo->prepare(
            "SELECT u.id, u.name FROM users u
             JOIN user_roles ur ON u.id = ur.user_id
             WHERE u.organization_id = :o AND u.is_active = 1
             GROUP BY u.id ORDER BY u.name"
        );
        $users->execute(['o' => $orgId]);

        $this->view('control.api-tokens', [
            'tokens' => $stmt->fetchAll(),
            'users' => $users->fetchAll(),
            'permissions' => $pdo->query(
                "SELECT key_name, description FROM permissions ORDER BY key_name"
            )->fetchAll()
        ]);
    }

    public function storeApiToken()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/apiTokens');
        }

        $name = trim($_POST['name'] ?? '');
        $userId = (int)($_POST['user_id'] ?? 0);
        $orgId = $_SESSION['organization_id'] ?? 0;

        $pdo = Database::getInstance();
        $check = $pdo->prepare(
            "SELECT id FROM users WHERE id = :u AND organization_id = :o AND is_active = 1"
        );
        $check->execute(['u' => $userId, 'o' => $orgId]);

        if ($name === '' || !$check->fetch()) {
            Session::flash('error', 'Token name and a valid user are required');
            $this->redirect('control/apiTokens');
            return;
        }

        $scopes = null;
        $picked = $_POST['scopes'] ?? [];
        if (is_array($picked) && $picked) {
            $valid = array_column(
                $pdo->query("SELECT key_name FROM permissions")->fetchAll(),
                'key_name'
            );
            $scopes = json_encode(array_values(array_intersect($picked, $valid)));
        }

        $token = 'hms_' . bin2hex(random_bytes(24));
        $pdo->prepare(
            "INSERT INTO api_tokens
             (organization_id, user_id, name, token_hash, token_prefix, scopes,
              rate_limit, expires_at, created_by)
             VALUES (:o, :u, :n, :h, :p, :s, :r, :e, :c)"
        )->execute([
            'o' => $orgId,
            'u' => $userId,
            'n' => $name,
            'h' => hash('sha256', $token),
            'p' => substr($token, 0, 12),
            's' => $scopes,
            'r' => max(1, (int)($_POST['rate_limit'] ?? 240)),
            'e' => ($_POST['expires_at'] ?? '') ?: null,
            'c' => Auth::id()
        ]);

        Audit::log('API token created', "'$name' for user #$userId");
        Session::flash('success', 'Token created. Copy it now, it will not be shown again: ' . $token);
        $this->redirect('control/apiTokens');
    }

    public function revokeApiToken($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/apiTokens');
        }
        $id = validateId($id, 'control/apiTokens');

        $pdo = Database::getInstance();
        $pdo->prepare(
            "UPDATE api_tokens SET revoked_at = NOW()
             WHERE id = :id AND organization_id = :o"
        )->execute(['id' => $id, 'o' => $_SESSION['organization_id'] ?? 0]);

        Audit::log('API token revoked', "Token #$id");
        Session::flash('success', 'Token revoked');
        $this->redirect('control/apiTokens');
    }

    // ==================== Outbound webhooks ====================
    private static $webhookEvents = [
        'lab.request.verified', 'imaging.verified', 'payment.recorded',
        'prescription.dispensed', 'invoice.created', 'ipd.admitted', 'ipd.discharged',
        'claim.status_changed', 'appointment.created', 'stock.low',
    ];

    public function webhooks()
    {
        $pdo = Database::getInstance();
        $orgId = $_SESSION['organization_id'] ?? 0;

        $stmt = $pdo->prepare(
            "SELECT e.*, (SELECT COUNT(*) FROM webhook_deliveries d WHERE d.endpoint_id = e.id) AS deliveries,
                    (SELECT COUNT(*) FROM webhook_deliveries d WHERE d.endpoint_id = e.id AND d.status = 'delivered') AS delivered
             FROM webhook_endpoints e WHERE e.organization_id = :o ORDER BY e.created_at DESC"
        );
        $stmt->execute(['o' => $orgId]);

        $this->view('control.webhooks', [
            'endpoints' => $stmt->fetchAll(),
            'events' => self::$webhookEvents,
        ]);
    }

    public function storeWebhook()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/webhooks');
        }

        $url = trim($_POST['url'] ?? '');
        $events = array_values(array_intersect(
            array_map('strval', (array)($_POST['events'] ?? [])),
            self::$webhookEvents
        ));

        if (!filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            || empty($events)) {
            Session::flash('error', 'A valid URL and at least one event are required');
            $this->redirect('control/webhooks');
            return;
        }

        Database::getInstance()->prepare(
            "INSERT INTO webhook_endpoints (organization_id, url, secret, events, created_by)
             VALUES (:o, :u, :s, :e, :c)"
        )->execute([
            'o' => $_SESSION['organization_id'] ?? 0,
            'u' => $url,
            's' => trim($_POST['secret'] ?? '') ?: null,
            'e' => json_encode($events),
            'c' => Auth::id(),
        ]);

        Audit::log('Webhook endpoint added', $url);
        Session::flash('success', 'Webhook endpoint registered');
        $this->redirect('control/webhooks');
    }

    public function toggleWebhook($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/webhooks');
        }
        $id = validateId($id, 'control/webhooks');
        Database::getInstance()->prepare(
            "UPDATE webhook_endpoints SET is_active = 1 - is_active
             WHERE id = :id AND organization_id = :o"
        )->execute(['id' => $id, 'o' => $_SESSION['organization_id'] ?? 0]);
        $this->redirect('control/webhooks');
    }

    public function deleteWebhook($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('control/webhooks');
        }
        $id = validateId($id, 'control/webhooks');
        Database::getInstance()->prepare(
            "DELETE FROM webhook_endpoints WHERE id = :id AND organization_id = :o"
        )->execute(['id' => $id, 'o' => $_SESSION['organization_id'] ?? 0]);
        Audit::log('Webhook endpoint deleted', "Endpoint #$id");
        $this->redirect('control/webhooks');
    }
}
