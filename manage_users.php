<?php
include 'header.php';
include 'db.php';
include 'functions.php';

// Security: Only admin can access
if (!is_admin()) {
    header('Location: dashboard.php');
    exit;
}

// Handle User Actions
$message = '';
$edit_user = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $username = secure_input($_POST['username']);
    $email = secure_input($_POST['email']);
    $role = secure_input($_POST['role']);
    
    // Check if username already exists (for new users or when changing username)
    if ($id == 0) {
        $check = execute_query("SELECT id FROM users WHERE username = ?", [$username], "s");
        if ($check && count($check) > 0) {
            $message = '<div class="alert alert-danger">Username already exists.</div>';
        }
    }
    
    if (empty($message)) {
        if ($id > 0) {
            // Update existing user
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql = "UPDATE users SET username = ?, email = ?, role = ?, password = ? WHERE id = ?";
                $result = execute_query($sql, [$username, $email, $role, $password, $id], "ssssi");
            } else {
                $sql = "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?";
                $result = execute_query($sql, [$username, $email, $role, $id], "sssi");
            }
            if (!isset($result['error'])) {
                $message = '<div class="alert alert-success">User updated successfully!</div>';
                // If editing current user's own profile, update session
                if ($id == $_SESSION['user_id']) {
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $role;
                }
            } else {
                $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
            }
        } else {
            // Add new user
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
            $result = execute_query($sql, [$username, $password, $email, $role], "ssss");
            if (!isset($result['error'])) {
                $message = '<div class="alert alert-success">User added successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
            }
        }
    }
}

// Handle edit request
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = execute_query("SELECT id, username, email, role FROM users WHERE id = ?", [$edit_id], "i");
    if ($result && count($result) > 0) {
        $edit_user = $result[0];
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    // Prevent admin from deleting themselves
    if ($delete_id != $_SESSION['user_id']) {
        $result = execute_query("DELETE FROM users WHERE id = ?", [$delete_id], "i");
        if (!isset($result['error'])) {
            $message = '<div class="alert alert-warning">User deleted successfully.</div>';
        } else {
            $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">You cannot delete your own account.</div>';
    }
}

// Fetch all users
$users = execute_query("SELECT id, username, email, role, created_at FROM users ORDER BY id DESC");
?>

<div class="container">
    <h2 class="mb-4"><i class="fas fa-users-cog"></i> User Management</h2>
    
    <?php echo $message; ?>
    
    <!-- Add/Edit Form -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 id="formTitle">
                <i class="fas fa-user-edit"></i> 
                <?php echo $edit_user ? 'Edit User: ' . htmlspecialchars($edit_user['username']) : 'Add New User'; ?>
            </h5>
        </div>
        <div class="card-body">
            <form method="POST" id="userForm">
                <input type="hidden" name="id" id="userId" value="<?php echo $edit_user ? $edit_user['id'] : 0; ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" id="inputUsername" class="form-control" required
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="inputEmail" class="form-control" required
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Role *</label>
                        <select name="role" id="inputRole" class="form-control" required>
                            <option value="donor" <?php echo ($edit_user && $edit_user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                            <option value="manager" <?php echo ($edit_user && $edit_user['role'] == 'manager') ? 'selected' : ''; ?>>Manager</option>
                            <option value="admin" <?php echo ($edit_user && $edit_user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Password <?php echo $edit_user ? '(leave blank to keep unchanged)' : '*'; ?></label>
                        <input type="password" name="password" id="inputPassword" class="form-control" 
                               <?php echo $edit_user ? '' : 'required'; ?> minlength="6">
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-save"></i> 
                            <?php echo $edit_user ? 'Update User' : 'Save User'; ?>
                        </button>
                        <button type="button" class="btn btn-secondary me-2" onclick="resetForm()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <?php if ($edit_user): ?>
                            <a href="manage_users.php" class="btn btn-outline-secondary">
                                <i class="fas fa-list"></i> View All
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-header bg-info text-white">
            <h5><i class="fas fa-users"></i> All System Users</h5>
        </div>
        <div class="card-body">
            <?php if ($users && count($users) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $row): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row['username']); ?>
                                    <?php if ($row['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-warning">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $row['role'] == 'admin' ? 'danger' : 
                                               ($row['role'] == 'manager' ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning me-1">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete user <?php echo htmlspecialchars($row['username']); ?>?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No users found in the system.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('userForm').reset();
    document.getElementById('userId').value = 0;
    document.getElementById('inputPassword').required = true;
    window.location.href = 'manage_users.php';
}

// Set page title based on form mode
document.addEventListener('DOMContentLoaded', function() {
    const userId = document.getElementById('userId').value;
    if (userId > 0) {
        document.getElementById('formTitle').textContent = 'Edit User';
    }
});
</script>

<?php include 'footer.php'; ?>