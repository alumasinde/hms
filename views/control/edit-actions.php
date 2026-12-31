<!-- views/control/edit-actions.php -->
<div class="control-container">
    <div class="page-header">
        <h1>Manage actions</h1>
        <a href="<?php echo BASE_URL; ?>dashboard" class="btn-back">Back</a>
    </div>

    <?php if (Session::hasFlash('success')): ?>
        <div class="alert alert-success"><?php echo Session::flash('success'); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3>Add / Edit action</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="<?php echo BASE_URL; ?>control/editActionsPost/<?php echo $type; ?>/<?php echo $id; ?>">
                <div class="form-group">
                    <label>Action name</label>
                    <input type="text" name="action_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">Save</button>
            </form>
        </div>
    </div>

    <!-- Current actions list -->
    <div class="card">
        <div class="card-header">
            <h3>Current actions</h3>
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Creation date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($actions as $action): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($action->action_name); ?></td>
                            <td><?php echo htmlspecialchars($action->description); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $action->status == 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo $action->status == 'active' ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d', strtotime($action->created_at)); ?></td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>control/editActions/type/<?php echo $action->id; ?>" class="btn-sm">Edit</a>
                                <button onclick="deleteAction(<?php echo $action->id; ?>)" class="btn-sm btn-danger">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function deleteAction(id) {
        if (confirm('Are you sure you want to delete this action?')) {
            fetch('<?php echo BASE_URL; ?>control/deleteAction/' + id, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
        }
    }
</script>