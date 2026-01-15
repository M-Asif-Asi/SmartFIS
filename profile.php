<?php
include 'header.php';
include 'db.php';
include 'functions.php';

$user_id = $_SESSION['user_id'];
$message = '';

// Fetch user data
$result = execute_query("SELECT username, email, role, created_at FROM users WHERE id = ?", [$user_id], "i");
$user = $result[0];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = secure_input($_POST['username']);
    $email = secure_input($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    
    $has_errors = false;
    
    // Verify current password if changing password
    if (!empty($new_password)) {
        $check = execute_query("SELECT password FROM users WHERE id = ?", [$user_id], "i");
        if ($check && password_verify($current_password, $check[0]['password'])) {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
            $params = [$username, $email, $password_hash, $user_id];
            $types = "sssi";
        } else {
            $message = '<div class="alert alert-danger">Current password is incorrect.</div>';
            $has_errors = true;
        }
    } else {
        $sql = "UPDATE users SET username = ?, email = ? WHERE id = ?";
        $params = [$username, $email, $user_id];
        $types = "ssi";
    }
    
    if (!$has_errors) {
        $result = execute_query($sql, $params, $types);
        if (!isset($result['error'])) {
            $message = '<div class="alert alert-success">Profile updated successfully!</div>';
            // Update session
            $_SESSION['username'] = $username;
            // Refresh user data
            $result = execute_query("SELECT username, email, role, created_at FROM users WHERE id = ?", [$user_id], "i");
            $user = $result[0];
        } else {
            $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
        }
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h4><i class="fas fa-user-edit"></i> My Profile</h4>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo ucfirst($user['role']); ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Member Since</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled>
                            </div>
                        </div>
                        
                        <hr>
                        <h5>Change Password</h5>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control">
                                <small class="text-muted">Required only if changing password</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" minlength="6">
                                <small class="text-muted">Leave blank to keep current password</small>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>