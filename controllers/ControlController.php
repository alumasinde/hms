<?php
// controllers/ControlController.php

class ControlController extends Controller
{
    /**
     * Define access permissions for each method
     */
    public function middleware()
    {
        return [
            'updateEditor' => [ROLE_ADMIN],
            'updateEditorPost' => [ROLE_ADMIN],
            'editEditor' => [ROLE_ADMIN],
            'editEditorPost' => [ROLE_ADMIN],
            'changeActivity' => [ROLE_ADMIN],
            'changeActivityPost' => [ROLE_ADMIN],
            'editSignature' => [ROLE_ADMIN],
            'editSignaturePost' => [ROLE_ADMIN],
            'editActions' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST],
            'editActionsPost' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST],
            'editAchievement' => [ROLE_ADMIN, ROLE_DOCTOR],
            'editAchievementPost' => [ROLE_ADMIN, ROLE_DOCTOR],
            'editProduction' => [ROLE_ADMIN, ROLE_PHARMACIST],
            'editProductionPost' => [ROLE_ADMIN, ROLE_PHARMACIST],
            'api' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST],
            'staff' => [ROLE_ADMIN],
            'toggleUser' => [ROLE_ADMIN],
            'activityLog' => [ROLE_ADMIN],
            'roles' => [ROLE_ADMIN],
            'saveRolePermissions' => [ROLE_ADMIN]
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

        $this->logActivity(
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
        $logs = $pdo->query("
            SELECT l.*, u.name AS user_name
            FROM activity_logs l
            LEFT JOIN users u ON l.user_id = u.id
            ORDER BY l.created_at DESC
            LIMIT 200
        ")->fetchAll();

        $this->view('control.activity-log', ['logs' => $logs]);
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
            $this->logActivity('Role permissions updated', "{$role->name}: " . count($permIds) . ' permissions');
            Session::flash('success', "Permissions updated for {$role->name}");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Role permissions save failed: ' . $e->getMessage());
            Session::flash('error', 'Could not update permissions');
        }
        $this->redirect('control/roles');
    }

    // ==================== Add editor ====================
    public function updateEditor()
    {
        // Show the form
        $this->view('control.update-editor');
    }

    public function updateEditorPost()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $role = $_POST['role'] ?? 'editor';

            // Validate the input
            if (empty($name) || empty($email)) {
                Session::flash('error', 'Name and email are required');
                $this->redirect('control/updateEditor');
                return;
            }

            try {
                $pdo = Database::getInstance();

                // Check the email is not already used
                $check = $pdo->prepare("SELECT id FROM editors WHERE email = ?");
                $check->execute([$email]);
                if ($check->fetch()) {
                    Session::flash('error', 'Email already in use');
                    $this->redirect('control/updateEditor');
                    return;
                }

                $stmt = $pdo->prepare("
                    INSERT INTO editors (name, email, phone, role, is_active) 
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->execute([$name, $email, $phone, $role]);

                // Log the activity
                $this->logActivity('New editor added', "Editor added: $name");

                Session::flash('success', 'Editor added successfully');
                $this->redirect('dashboard');
            } catch (PDOException $e) {
                error_log("Error adding editor: " . $e->getMessage());
                Session::flash('error', 'A database error occurred');
                $this->redirect('control/updateEditor');
            }
        }
    }

    // ==================== Edit editor ====================
    public function editEditor($id = null)
    {
        if (!$id) {
            $this->redirect('dashboard');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM editors WHERE id = ?");
        $stmt->execute([$id]);
        $editor = $stmt->fetch();

        if (!$editor) {
            Session::flash('error', 'Editor not found');
            $this->redirect('dashboard');
        }

        $this->view('control.edit-editor', ['editor' => $editor]);
    }

    public function editEditorPost($id = null)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            $this->redirect('dashboard');
        }

        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';

        if (empty($name) || empty($email)) {
            Session::flash('error', 'Name and email are required');
            $this->redirect('control/editEditor/' . $id);
            return;
        }

        try {
            $pdo = Database::getInstance();

            // Check the email is not used by another user
            $check = $pdo->prepare("SELECT id FROM editors WHERE email = ? AND id != ?");
            $check->execute([$email, $id]);
            if ($check->fetch()) {
                Session::flash('error', 'Email already in use');
                $this->redirect('control/editEditor/' . $id);
                return;
            }

            $stmt = $pdo->prepare("
                UPDATE editors SET name = ?, email = ?, phone = ? WHERE id = ?
            ");
            $stmt->execute([$name, $email, $phone, $id]);

            Session::flash('success', 'Editor updated successfully');
            $this->redirect('dashboard');
        } catch (PDOException $e) {
            error_log("Error updating editor: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/editEditor/' . $id);
        }
    }

    // ==================== Change status ====================
    public function changeActivity()
    {
        $pdo = Database::getInstance();
        // Fetch the list of editors
        $editors = $pdo->query("SELECT id, name, is_active FROM editors")->fetchAll();
        $this->view('control.change-activity', ['editors' => $editors]);
    }

    public function changeActivityPost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }

        $editorId = $_POST['editor_id'] ?? 0;
        $status = $_POST['status'] ?? 0;

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("UPDATE editors SET is_active = ? WHERE id = ?");
            $stmt->execute([$status, $editorId]);

            Session::flash('success', 'Status changed successfully');
            $this->redirect('dashboard');
        } catch (PDOException $e) {
            error_log("Error changing activity: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/changeActivity');
        }
    }

    // ==================== Edit signature ====================
    public function editSignature()
    {
        $pdo = Database::getInstance();
        $editors = $pdo->query("SELECT id, name, signature FROM editors")->fetchAll();
        $this->view('control.edit-signature', ['editors' => $editors]);
    }

    public function editSignaturePost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }

        $editorId = $_POST['editor_id'] ?? 0;
        $signature = $_POST['signature'] ?? '';

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("UPDATE editors SET signature = ? WHERE id = ?");
            $stmt->execute([$signature, $editorId]);

            Session::flash('success', 'Signature updated successfully');
            $this->redirect('dashboard');
        } catch (PDOException $e) {
            error_log("Error updating signature: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/editSignature');
        }
    }

    // ==================== Edit actions ====================
    public function editActions($type = null, $id = null)
    {
        $pdo = Database::getInstance();
        // Fetch the list of actions
        $actions = $pdo->query("SELECT * FROM actions ORDER BY created_at DESC")->fetchAll();
        $this->view('control.edit-actions', [
            'actions' => $actions,
            'type' => $type,
            'id' => $id
        ]);
    }

    public function editActionsPost($type = null, $id = null)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }

        $actionName = $_POST['action_name'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'active';

        if (empty($actionName)) {
            Session::flash('error', 'Action name is required');
            $this->redirect('control/editActions');
            return;
        }

        try {
            $pdo = Database::getInstance();

            if ($id && is_numeric($id)) {
                // Update an existing action
                $stmt = $pdo->prepare("
                    UPDATE actions SET action_name = ?, description = ?, status = ? WHERE id = ?
                ");
                $stmt->execute([$actionName, $description, $status, $id]);
                $message = 'Action updated successfully';
            } else {
                // Add a new action
                $stmt = $pdo->prepare("
                    INSERT INTO actions (action_name, description, status, created_by) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$actionName, $description, $status, Auth::id()]);
                $message = 'Action added successfully';
            }

            Session::flash('success', $message);
            $this->redirect('control/editActions');
        } catch (PDOException $e) {
            error_log("Error saving action: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/editActions');
        }
    }

    // ==================== Edit achievement ====================
    public function editAchievement($id = null)
    {
        $pdo = Database::getInstance();

        // Fetch users (to pick the achievement owner)
        $users = $pdo->query("SELECT id, name FROM users")->fetchAll();

        $achievement = null;
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM achievements WHERE id = ?");
            $stmt->execute([$id]);
            $achievement = $stmt->fetch();
        }

        $this->view('control.edit-achievement', [
            'users' => $users,
            'achievement' => $achievement,
            'id' => $id
        ]);
    }

    public function editAchievementPost($id = null)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }

        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $userId = $_POST['user_id'] ?? 0;
        $achievementDate = $_POST['achievement_date'] ?? date('Y-m-d');
        $status = $_POST['status'] ?? 'pending';
        $notes = $_POST['notes'] ?? '';

        if (empty($title) || empty($userId)) {
            Session::flash('error', 'Achievement title and user are required');
            $this->redirect('control/editAchievement/' . $id);
            return;
        }

        try {
            $pdo = Database::getInstance();

            if ($id && is_numeric($id)) {
                $stmt = $pdo->prepare("
                    UPDATE achievements 
                    SET title = ?, description = ?, user_id = ?, achievement_date = ?, status = ?, notes = ?
                    WHERE id = ?
                ");
                $stmt->execute([$title, $description, $userId, $achievementDate, $status, $notes, $id]);
                $message = 'Achievement updated successfully';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO achievements (title, description, user_id, achievement_date, status, notes) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $description, $userId, $achievementDate, $status, $notes]);
                $message = 'Achievement added successfully';
            }

            Session::flash('success', $message);
            $this->redirect('control/editAchievement');
        } catch (PDOException $e) {
            error_log("Error saving achievement: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/editAchievement/' . $id);
        }
    }

    // ==================== Edit production ====================
    public function editProduction($id = null)
    {
        $production = null;
        if ($id) {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("SELECT * FROM productions WHERE id = ?");
            $stmt->execute([$id]);
            $production = $stmt->fetch();
        }

        $this->view('control.edit-production', ['production' => $production, 'id' => $id]);
    }

    public function editProductionPost($id = null)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('dashboard');
        }

        $productName = $_POST['product_name'] ?? '';
        $quantity = $_POST['quantity'] ?? 0;
        $unit = $_POST['unit'] ?? 'piece';
        $productionDate = $_POST['production_date'] ?? date('Y-m-d');
        $notes = $_POST['notes'] ?? '';

        if (empty($productName) || $quantity <= 0) {
            Session::flash('error', 'Product name and quantity are required');
            $this->redirect('control/editProduction/' . $id);
            return;
        }

        try {
            $pdo = Database::getInstance();

            if ($id && is_numeric($id)) {
                $stmt = $pdo->prepare("
                    UPDATE productions 
                    SET product_name = ?, quantity = ?, unit = ?, production_date = ?, notes = ?
                    WHERE id = ?
                ");
                $stmt->execute([$productName, $quantity, $unit, $productionDate, $notes, $id]);
                $message = 'Production updated successfully';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO productions (product_name, quantity, unit, production_date, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$productName, $quantity, $unit, $productionDate, $notes, Auth::id()]);
                $message = 'Production added successfully';
            }

            Session::flash('success', $message);
            $this->redirect('control/editProduction');
        } catch (PDOException $e) {
            error_log("Error saving production: " . $e->getMessage());
            Session::flash('error', 'A database error occurred');
            $this->redirect('control/editProduction/' . $id);
        }
    }

    // ==================== Delete action (optional) ====================
    public function deleteAction($id)
    {
        if (!Auth::has_role(ROLE_ADMIN)) {
            $this->json(['error' => 'Not authorized'], 403);
        }

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("DELETE FROM actions WHERE id = ?");
            $stmt->execute([$id]);

            $this->json(['success' => true, 'message' => 'Deleted successfully']);
        } catch (PDOException $e) {
            $this->json(['error' => 'Delete failed'], 500);
        }
    }

    // ==================== API for quick requests ====================
    public function api()
    {
        if (!$this->isAjax()) {
            $this->json(['error' => 'Invalid request'], 400);
        }

        $action = $_POST['action'] ?? '';
        $id = $_POST['id'] ?? 0;
        $data = $_POST['data'] ?? [];

        switch ($action) {
            case 'quick_toggle_active':
                // Toggle an editor active status
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare("UPDATE editors SET is_active = NOT is_active WHERE id = ?");
                $stmt->execute([$id]);
                $this->json(['success' => true, 'message' => 'Status changed']);
                break;

            case 'quick_delete_action':
                // Quick-delete an action
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare("DELETE FROM actions WHERE id = ?");
                $stmt->execute([$id]);
                $this->json(['success' => true, 'message' => 'Deleted']);
                break;

            default:
                $this->json(['error' => 'Unknown action']);
        }
    }

    // Helper to log activities
    private function logActivity($action, $description)
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, ip_address) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                Auth::id(),
                $action,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);
        } catch (Exception $e) {
            error_log("Error logging activity: " . $e->getMessage());
        }
    }
}
