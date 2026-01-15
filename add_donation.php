<?php 
include 'header.php';
include 'db.php';
include 'functions.php';

// Check permissions
if (!is_manager()) {
    echo '<div class="alert alert-danger">Access denied.</div>';
    include 'footer.php';
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    $source = secure_input($_POST['source']);
    $date = secure_input($_POST['date']);
    $category = secure_input($_POST['category']);
    $notes = secure_input($_POST['notes']);
    
    // Validation
    if ($amount <= 0) {
        $message = '<div class="alert alert-danger">Amount must be positive.</div>';
    } else {
        $sql = "INSERT INTO donations (amount, source, date, category, notes, user_id) VALUES (?, ?, ?, ?, ?, ?)";
        $result = execute_query($sql, [$amount, $source, $date, $category, $notes, $user_id], "dssssi");
        
        if (isset($result['error'])) {
            $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
        } else {
            $message = '<div class="alert alert-success">Donation added successfully!</div>';
            // Clear form
            $_POST = array();
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h4><i class="fas fa-plus-circle"></i> Add New Donation</h4>
            </div>
            <div class="card-body">
                <?php echo $message; ?>
                <form method="POST" id="donationForm">
                    <div class="mb-3">
                        <label class="form-label"> Amount *(<?php echo CURRENCY_CODE; ?>)</label>
                        <input type="number" name="amount" class="form-control" required step="1" min="1"
                               value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-building"></i> Source*</label>
                        <input type="text" name="source" class="form-control" required
                               value="<?php echo isset($_POST['source']) ? htmlspecialchars($_POST['source']) : ''; ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-calendar"></i> Date</label>
                        <input type="date" name="date" class="form-control" required
                               value="<?php echo isset($_POST['date']) ? htmlspecialchars($_POST['date']) : date('Y-m-d'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-tag"></i> Category</label>
                        <select name="category" class="form-control">
                            <option value="Cash" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Cash') ? 'selected' : ''; ?>>Cash</option>
                            <option value="Online" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Online') ? 'selected' : ''; ?>>Online</option>
                            <option value="Check" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Check') ? 'selected' : ''; ?>>Cheque</option>
                            <option value="Other" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-sticky-note"></i> Notes</label>
                        <textarea name="notes" class="form-control" rows="3"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Submit Donation</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('donationForm').addEventListener('submit', function(e) {
        const amount = document.querySelector('[name=amount]').value;
        if (amount <= 0) {
            alert('Amount must be positive.');
            e.preventDefault();
        }
    });
</script>

<?php include 'footer.php'; ?>