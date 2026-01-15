<?php
include 'header.php';
include 'db.php';

// Only admin can edit
if ($_SESSION['role'] != 'admin') {
    header('Location: dashboard.php');
    exit;
}

$id = intval($_GET['id']);
$message = '';
$donation = null;

// Fetch existing data
if ($id > 0) {
    $result = $conn->query("SELECT * FROM donations WHERE id=$id");
    $donation = $result->fetch_assoc();
    if (!$donation) {
        $message = '<div class="alert alert-danger">Donation not found.</div>';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $donation) {
    $amount = floatval($_POST['amount']);
    $source = $conn->real_escape_string($_POST['source']);
    $date = $conn->real_escape_string($_POST['date']);
    $category = $conn->real_escape_string($_POST['category']);
    $notes = $conn->real_escape_string($_POST['notes']);
    
    $conn->query("UPDATE donations SET amount=$amount, source='$source', date='$date', category='$category', notes='$notes' WHERE id=$id");
    $message = '<div class="alert alert-success">Donation updated successfully!</div>';
    // Refresh data
    $result = $conn->query("SELECT * FROM donations WHERE id=$id");
    $donation = $result->fetch_assoc();
}
?>

<div class="container">
    <h2><i class="fas fa-edit"></i> Edit Donation #<?php echo $id; ?></h2>
    <?php echo $message; ?>
    
    <?php if ($donation): ?>
    <form method="POST" class="mt-4">
        <div class="mb-3">
            <label>Amount (<?php echo CURRENCY_CODE; ?>)</label>
            <input type="number" name="amount" class="form-control" step="0.01" value="<?php echo $donation['amount']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Source</label>
            <input type="text" name="source" class="form-control" value="<?php echo htmlspecialchars($donation['source']); ?>" required>
        </div>
        <div class="mb-3">
            <label>Date</label>
            <input type="date" name="date" class="form-control" value="<?php echo $donation['date']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Category</label>
            <select name="category" class="form-control">
                <option value="Cash" <?php echo $donation['category'] == 'Cash' ? 'selected' : ''; ?>>Cash</option>
                <option value="Online" <?php echo $donation['category'] == 'Online' ? 'selected' : ''; ?>>Online</option>
                <option value="Check" <?php echo $donation['category'] == 'Check' ? 'selected' : ''; ?>>Check</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Notes</label>
            <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($donation['notes']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Update Donation</button>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </form>
    <?php else: ?>
    <div class="alert alert-warning">No donation data available to edit.</div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>