<?php 
include 'header.php';
include 'db.php';
include 'functions.php';

// Check permissions - only admin and manager can add expenses
if (!is_manager()) {
    echo '<div class="alert alert-danger">Access denied. Only managers and admins can add expenses.</div>';
    include 'footer.php';
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $amount = floatval($_POST['amount']);
    $description = secure_input($_POST['description']);
    $date = secure_input($_POST['date']);
    $payment_method = secure_input($_POST['payment_method']);
    $manual_category = isset($_POST['manual_category']) ? secure_input($_POST['manual_category']) : '';
    
    // File upload handling
    $receipt_filename = '';
    $receipt_error = '';
    
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'];
        $max_file_size = 5 * 1024 * 1024; // 5MB
        $file_name = $_FILES['receipt']['name'];
        $file_tmp = $_FILES['receipt']['tmp_name'];
        $file_size = $_FILES['receipt']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validate file
        if (!in_array($file_ext, $allowed_extensions)) {
            $receipt_error = 'File type not allowed. Allowed types: ' . implode(', ', $allowed_extensions);
        } elseif ($file_size > $max_file_size) {
            $receipt_error = 'File size too large. Maximum size is 5MB.';
        } else {
            // Generate unique filename
            $receipt_filename = 'receipt_' . time() . '_' . $user_id . '.' . $file_ext;
            $upload_path = 'uploads/' . $receipt_filename;
            
            // Create uploads directory if it doesn't exist
            if (!file_exists('uploads')) {
                mkdir('uploads', 0777, true);
            }
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // File uploaded successfully
            } else {
                $receipt_error = 'Failed to upload file.';
            }
        }
    } elseif (isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
        $receipt_error = 'File upload error: ' . $_FILES['receipt']['error'];
    }
    
    // Validation
    $errors = [];
    
    if ($amount <= 0) {
        $errors[] = 'Amount must be positive.';
    }
    
    if (empty($description)) {
        $errors[] = 'Description is required.';
    }
    
    if (empty($date)) {
        $errors[] = 'Date is required.';
    }
    
    if (!empty($receipt_error)) {
        $errors[] = $receipt_error;
    }
    
    // Smart categorization
    $category = 'Other';
    $description_lower = strtolower($description);
    
    if (!empty($manual_category)) {
        $category = $manual_category;
    } else {
        // Auto-categorization based on description
        $category_keywords = [
            'Food' => ['food', 'meal', 'restaurant', 'grocery', 'lunch', 'dinner', 'breakfast', 'coffee', 'snack'],
            'Travel' => ['travel', 'transport', 'fuel', 'gas', 'taxi', 'uber', 'bus', 'train', 'flight', 'hotel', 'lodging'],
            'Office' => ['office', 'stationery', 'printer', 'paper', 'ink', 'supplies', 'equipment', 'software', 'subscription'],
            'Maintenance' => ['maintenance', 'repair', 'service', 'fix', 'tool'],
            'Utilities' => ['electricity', 'water', 'internet', 'phone', 'electric', 'utility', 'bill'],
            'Salary' => ['salary', 'wage', 'payment', 'stipend', 'compensation']
        ];
        
        foreach ($category_keywords as $cat => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($description_lower, $keyword) !== false) {
                    $category = $cat;
                    break 2; // Break both loops
                }
            }
        }
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        $sql = "INSERT INTO expenses (amount, category, description, date, payment_method, receipt, user_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $result = execute_query($sql, [
            $amount, 
            $category, 
            $description, 
            $date, 
            $payment_method, 
            $receipt_filename, 
            $user_id
        ], "dsssssi");
        
        if (isset($result['error'])) {
            $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
        } else {
            $message = '<div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Expense added successfully! 
                Auto-categorized as: <strong>' . $category . '</strong>
            </div>';
            $success = true;
            
            // Clear form after successful submission
            $_POST = array();
        }
    } else {
        // Display validation errors
        $error_html = '<ul>';
        foreach ($errors as $error) {
            $error_html .= '<li>' . htmlspecialchars($error) . '</li>';
        }
        $error_html .= '</ul>';
        $message = '<div class="alert alert-danger"><strong>Please fix the following errors:</strong>' . $error_html . '</div>';
    }
}
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h4><i class="fas fa-minus-circle"></i> Add New Expense</h4>
                </div>
                <div class="card-body">
                    <?php echo $message; ?>
                    
                    <form method="POST" enctype="multipart/form-data" id="expenseForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"> Amount (<?php echo CURRENCY_CODE; ?>) *</label>
                                <input type="number" name="amount" class="form-control" required step="1" min="1"
                                       value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>">
                               
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="fas fa-calendar"></i> Date *</label>
                                <input type="date" name="date" class="form-control" required
                                       value="<?php echo isset($_POST['date']) ? htmlspecialchars($_POST['date']) : date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-sticky-note"></i> Description *</label>
                            <input type="text" name="description" class="form-control" required
                                   value="<?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?>"
                                   placeholder="Office supplies purchase, Travel to meeting, etc.">
                            
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="fas fa-credit-card"></i> Payment Method *</label>
                                <select name="payment_method" class="form-control" required>
                                    <option value="">Select Method</option>
                                    <option value="Cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Card') ? 'selected' : ''; ?>>Card</option>
                                    <option value="Bank Transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                    <option value="Mobile Payment" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Mobile Payment') ? 'selected' : ''; ?>>Mobile Payment</option>
                                    <option value="Other" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><i class="fas fa-tag"></i> Category *</label>
                                <select name="manual_category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="Food" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Food') ? 'selected' : ''; ?>>Food</option>
                                    <option value="Travel" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Travel') ? 'selected' : ''; ?>>Travel</option>
                                    <option value="Office" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Office') ? 'selected' : ''; ?>>Office</option>
                                    <option value="Maintenance" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                    <option value="Utilities" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Utilities') ? 'selected' : ''; ?>>Utilities</option>
                                    <option value="Salary" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Salary') ? 'selected' : ''; ?>>Salary</option>
                                    <option value="Other" <?php echo (isset($_POST['manual_category']) && $_POST['manual_category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                               
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-file-upload"></i> Receipt (Optional)</label>
                            <input type="file" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx">
                            <small class="text-muted">Max file size: 5MB. Allowed formats: JPG, PNG, GIF, PDF, DOC, DOCX</small>
                        </div>
                        
                                              
                        <div class="d-flex justify-content-between mt-4">
                            <button type="submit" class="btn btn-danger btn-lg">
                                <i class="fas fa-save"></i> Submit Expense
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Recent Expenses Preview -->
            <?php if (!$success): ?>
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h5><i class="fas fa-history"></i> Recent Expenses</h5>
                </div>
                <div class="card-body">
                    <?php
                    $recent_expenses = execute_query(
                        "SELECT description, amount, category, date 
                         FROM expenses 
                         WHERE user_id = ? 
                         ORDER BY date DESC 
                         LIMIT 5",
                        [$user_id],
                        "i"
                    );
                    
                    if ($recent_expenses && count($recent_expenses) > 0):
                    ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Category</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_expenses as $expense): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                        <td><?php echo CURRENCY_SYMBOL . number_format($expense['amount'], 2); ?></td>
                                        <td><span class="badge bg-info"><?php echo $expense['category']; ?></span></td>
                                        <td><?php echo $expense['date']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No recent expenses found.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Form validation
document.getElementById('expenseForm').addEventListener('submit', function(e) {
    let hasError = false;
    const amount = document.querySelector('[name=amount]').value;
    const description = document.querySelector('[name=description]').value.trim();
    const date = document.querySelector('[name=date]').value;
    const paymentMethod = document.querySelector('[name=payment_method]').value;
    
    // Clear previous error highlights
    document.querySelectorAll('.is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });
    
    // Validate amount
    if (amount <= 0 || amount === '') {
        document.querySelector('[name=amount]').classList.add('is-invalid');
        hasError = true;
    }
    
    // Validate description
    if (description === '') {
        document.querySelector('[name=description]').classList.add('is-invalid');
        hasError = true;
    }
    
    // Validate date
    if (date === '') {
        document.querySelector('[name=date]').classList.add('is-invalid');
        hasError = true;
    }
    
    // Validate payment method
    if (paymentMethod === '') {
        document.querySelector('[name=payment_method]').classList.add('is-invalid');
        hasError = true;
    }
    
    // Validate file size
    const fileInput = document.querySelector('[name=receipt]');
    if (fileInput.files.length > 0) {
        const fileSize = fileInput.files[0].size;
        const maxSize = 5 * 1024 * 1024; // 5MB
        
        if (fileSize > maxSize) {
            alert('File size exceeds 5MB limit.');
            fileInput.classList.add('is-invalid');
            hasError = true;
        }
    }
    
    if (hasError) {
        e.preventDefault();
        alert('Please fill all required fields correctly.');
    }
});

// Date picker defaults to today
document.addEventListener('DOMContentLoaded', function() {
    const dateField = document.querySelector('[name=date]');
    if (!dateField.value) {
        dateField.value = new Date().toISOString().split('T')[0];
    }
    
    // Auto-select category based on description
    const descriptionField = document.querySelector('[name=description]');
    const categoryField = document.querySelector('[name=manual_category]');
    
    descriptionField.addEventListener('blur', function() {
        if (categoryField.value === '') {
            const desc = this.value.toLowerCase();
            let suggestedCategory = 'Other';
            
            if (desc.includes('food') || desc.includes('meal') || desc.includes('restaurant') || desc.includes('grocery')) {
                suggestedCategory = 'Food';
            } else if (desc.includes('travel') || desc.includes('transport') || desc.includes('fuel') || desc.includes('taxi') || desc.includes('hotel')) {
                suggestedCategory = 'Travel';
            } else if (desc.includes('office') || desc.includes('stationery') || desc.includes('printer') || desc.includes('supplies')) {
                suggestedCategory = 'Office';
            } else if (desc.includes('electricity') || desc.includes('water') || desc.includes('internet') || desc.includes('phone')) {
                suggestedCategory = 'Utilities';
            }
            
            // Show suggestion
            if (suggestedCategory !== 'Other') {
                const suggestionDiv = document.getElementById('categorySuggestion');
                if (!suggestionDiv) {
                    const newDiv = document.createElement('div');
                    newDiv.id = 'categorySuggestion';
                    newDiv.className = 'alert alert-info mt-2';
                    newDiv.innerHTML = `<small>Suggested category: <strong>${suggestedCategory}</strong>. 
                                       <a href="#" onclick="document.querySelector('[name=manual_category]').value='${suggestedCategory}'; this.parentElement.remove(); return false;">
                                       Apply suggestion</a></small>`;
                    categoryField.parentNode.appendChild(newDiv);
                }
            }
        }
    });
});

// File preview (for images)
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        const fileExt = input.files[0].name.split('.').pop().toLowerCase();
        const imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        reader.onload = function(e) {
            if (imageExtensions.includes(fileExt)) {
                // Remove existing preview
                const existingPreview = document.getElementById('filePreview');
                if (existingPreview) existingPreview.remove();
                
                // Create new preview
                const previewDiv = document.createElement('div');
                previewDiv.id = 'filePreview';
                previewDiv.className = 'mt-2';
                previewDiv.innerHTML = `
                    <img src="${e.target.result}" class="img-thumbnail" style="max-height: 150px;">
                    <small class="d-block mt-1">Preview</small>
                `;
                input.parentNode.appendChild(previewDiv);
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Attach file preview to file input
document.querySelector('[name=receipt]').addEventListener('change', function() {
    previewImage(this);
});
</script>

<?php include 'footer.php'; ?>