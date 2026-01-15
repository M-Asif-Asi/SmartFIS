<?php
include 'header.php';
include 'db.php';
include 'functions.php';

// Only admin can edit
if (!is_admin()) {
    header('Location: dashboard.php');
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$expense = null;

// Fetch existing data
if ($id > 0) {
    $result = execute_query("SELECT * FROM expenses WHERE id = ?", [$id], "i");
    if ($result && !isset($result['error']) && count($result) > 0) {
        $expense = $result[0];
    } else {
        $message = '<div class="alert alert-danger">Expense not found.</div>';
    }
} else {
    header('Location: reports.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $expense) {
    $amount = floatval($_POST['amount']);
    $description = secure_input($_POST['description']);
    $date = secure_input($_POST['date']);
    $payment_method = secure_input($_POST['payment_method']);
    $category = secure_input($_POST['category']);
    
    $sql = "UPDATE expenses SET amount = ?, description = ?, date = ?, payment_method = ?, category = ? WHERE id = ?";
    $result = execute_query($sql, [$amount, $description, $date, $payment_method, $category, $id], "dssssi");
    
    if (isset($result['error'])) {
        $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
    } else {
        $message = '<div class="alert alert-success">Expense updated successfully!</div>';
        // Refresh data
        $result = execute_query("SELECT * FROM expenses WHERE id = ?", [$id], "i");
        $expense = $result[0];
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h4><i class="fas fa-edit"></i> Edit Expense #<?php echo $id; ?></h4>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    
                    <?php if ($expense): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Amount (<?php echo CURRENCY_CODE; ?>)</label>
                            <input type="number" name="amount" class="form-control" step="0.01" 
                                   value="<?php echo htmlspecialchars($expense['amount']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control" 
                                   value="<?php echo htmlspecialchars($expense['description']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-control" 
                                   value="<?php echo $expense['date']; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-control">
                                <option value="Cash" <?php echo ($expense['payment_method'] == 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                <option value="Card" <?php echo ($expense['payment_method'] == 'Card') ? 'selected' : ''; ?>>Card</option>
                                <option value="Bank Transfer" <?php echo ($expense['payment_method'] == 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                <option value="Other" <?php echo ($expense['payment_method'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-control">
                                <option value="Food" <?php echo ($expense['category'] == 'Food') ? 'selected' : ''; ?>>Food</option>
                                <option value="Travel" <?php echo ($expense['category'] == 'Travel') ? 'selected' : ''; ?>>Travel</option>
                                <option value="Office" <?php echo ($expense['category'] == 'Office') ? 'selected' : ''; ?>>Office</option>
                                <option value="Other" <?php echo ($expense['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Current Receipt</label>
                            <?php if (!empty($expense['receipt'])): ?>
                                <p class="form-control-static">
                                    <a href="uploads/<?php echo htmlspecialchars($expense['receipt']); ?>" target="_blank">
                                        <i class="fas fa-file-pdf"></i> View Receipt
                                    </a>
                                </p>
                            <?php else: ?>
                                <p class="form-control-static text-muted">No receipt uploaded</p>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-save"></i> Update Expense
                            </button>
                            <a href="reports.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Reports
                            </a>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-warning">No expense data available to edit.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>