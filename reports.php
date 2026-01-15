<?php
// Safe session start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Load required files once
require_once 'config.php';
require_once 'db.php';
require_once 'functions.php';

$user_id = $_SESSION['user_id'] ?? 0;
$role = $_SESSION['role'] ?? 'user';

// Build WHERE clause based on role
$where = "1";
if ($role == 'manager') {
    $where = "user_id IN (SELECT id FROM users WHERE role IN ('donor','manager'))";
} elseif ($role == 'donor') {
    $where = "user_id = $user_id";
}

// Filters and Search
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$category = $_GET['category'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$search = $_GET['search'] ?? '';

$filter = "";
if (!empty($start_date)) $filter .= " AND date >= '" . secure_input($start_date) . "'";
if (!empty($end_date)) $filter .= " AND date <= '" . secure_input($end_date) . "'";
if (!empty($category)) $filter .= " AND category = '" . secure_input($category) . "'";
if (!empty($user_filter) && $role == 'admin') $filter .= " AND user_id = " . intval($user_filter);
if (!empty($search)) $filter .= " AND (description LIKE '%" . secure_input($search) . "%' OR source LIKE '%" . secure_input($search) . "%')";

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Total count
$count_query = "SELECT COUNT(*) as count FROM (
    SELECT id FROM donations WHERE $where $filter
    UNION ALL
    SELECT id FROM expenses WHERE $where $filter
) as combined";
$count_result = execute_query($count_query);
$total = $count_result[0]['count'] ?? 0;
$pages = ceil($total / $limit);

// Get donations/expenses totals
$donations_query = "SELECT SUM(amount) as total FROM donations WHERE $where $filter";
$expenses_query = "SELECT SUM(amount) as total FROM expenses WHERE $where $filter";
$donations_result = execute_query($donations_query);
$expenses_result = execute_query($expenses_query);
$donations = $donations_result[0]['total'] ?? 0;
$expenses = $expenses_result[0]['total'] ?? 0;
$net = $donations - $expenses;

// Download handler (CSV / Excel / PDF)
if (isset($_GET['download'])) {
    if (!file_exists('vendor/autoload.php')) {
        die('<div class="alert alert-danger">Error: Composer libraries not installed. Run <code>composer install</code>.</div>');
    }
    require 'vendor/autoload.php';

    $type = $_GET['download'];
    $data_query = "SELECT 'Donation' as type, amount, category, date, source as detail, user_id FROM donations WHERE $where $filter
                   UNION ALL
                   SELECT 'Expense', amount, category, date, description, user_id FROM expenses WHERE $where $filter
                   ORDER BY date DESC";
    $data_result = execute_query($data_query);

    if ($type == 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Type', 'Amount (' . CURRENCY_CODE . ')', 'Category', 'Date', 'Detail']);
        if ($data_result) {
            foreach ($data_result as $row) {
                fputcsv($output, $row);
            }
        }
        fclose($output);
        exit;
    } elseif ($type == 'excel') {
        $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Financial Report');

        $sheet->fromArray(['Type','Amount ('.CURRENCY_CODE.')','Category','Date','Detail'], NULL, 'A1');

        $rowNum = 2;
        if ($data_result) {
            foreach ($data_result as $row) {
                $sheet->setCellValue('A'.$rowNum, $row['type']);
                $sheet->setCellValue('B'.$rowNum, $row['amount']);
                $sheet->setCellValue('C'.$rowNum, $row['category']);
                $sheet->setCellValue('D'.$rowNum, $row['date']);
                $sheet->setCellValue('E'.$rowNum, $row['detail']);
                              $rowNum++;
            }
        }

        foreach(range('A','F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="report_'.date('Y-m-d').'.xlsx"');
        $writer->save('php://output');
        exit;
    } elseif ($type == 'pdf') {
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(SITE_NAME);
        $pdf->SetAuthor(SITE_NAME);
        $pdf->SetTitle('Financial Report');
        $pdf->AddPage();

        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0,10,"Muhammad_Asif-Financial Report",0,1,'C');
        $pdf->SetFont('helvetica','',12);
        $pdf->Cell(0,10,'Generated on: '.date('Y-m-d H:i:s'),0,1,'C');
        $pdf->Ln(5);

        $pdf->SetFont('helvetica','B',12);
        $pdf->Cell(30,10,'Type',1,0,'C');
        $pdf->Cell(40,10,'Amount',1,0,'C');
        $pdf->Cell(40,10,'Category',1,0,'C');
        $pdf->Cell(40,10,'Date',1,0,'C');
        $pdf->Cell(40,10,'Detail',1,1,'C');

        $pdf->SetFont('helvetica','',10);
        if ($data_result) {
            foreach ($data_result as $row) {
                $pdf->Cell(30,10,$row['type'],1,0,'C');
                $pdf->Cell(40,10,CURRENCY_SYMBOL.number_format($row['amount'],2),1,0,'R');
                $pdf->Cell(40,10,$row['category'],1,0,'C');
                $pdf->Cell(40,10,$row['date'],1,0,'C');
                $pdf->Cell(40,10,substr($row['detail'],0,20),1,1,'L');
            }
        }

        $pdf->Output('report_'.date('Y-m-d').'.pdf','D');
        exit;
    }
}

// Display page
$activities_query = "SELECT 'Donation' as type, amount, category, date, source as detail, id FROM donations WHERE $where $filter
                     UNION ALL
                     SELECT 'Expense', amount, category, date, description, id FROM expenses WHERE $where $filter
                     ORDER BY date DESC LIMIT $limit OFFSET $offset";
$activities = execute_query($activities_query);
$users_list = ($role=='admin') ? execute_query("SELECT id,username FROM users") : null;

// Include header/footer once
include_once 'header.php';
?>

<div class="card">
    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <h4><i class="fas fa-chart-bar"></i> Advanced Reports</h4>
    </div>
    <div class="card-body">
        <!-- Summary -->
        <div class="row mb-3">
            <div class="col-md-4"><div class="alert alert-success">Donations: <?php echo CURRENCY_SYMBOL.number_format($donations,2); ?></div></div>
            <div class="col-md-4"><div class="alert alert-danger">Expenses: <?php echo CURRENCY_SYMBOL.number_format($expenses,2); ?></div></div>
            <div class="col-md-4"><div class="alert alert-info">Net Balance: <?php echo CURRENCY_SYMBOL.number_format($net,2); ?></div></div>
        </div>

        <!-- Filters -->
        <form method="GET" class="row g-3 mb-4">
            <input type="hidden" name="page" value="1">
            <div class="col-md-2"><input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="form-control"></div>
            <div class="col-md-2"><input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="form-control"></div>
            <div class="col-md-2">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <option value="Food" <?php echo ($category=='Food')?'selected':''; ?>>Food</option>
                    <option value="Travel" <?php echo ($category=='Travel')?'selected':''; ?>>Travel</option>
                    <option value="Office" <?php echo ($category=='Office')?'selected':''; ?>>Office</option>
                    <option value="Other" <?php echo ($category=='Other')?'selected':''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control" placeholder="Search"></div>
            <?php if($role=='admin' && $users_list): ?>
            <div class="col-md-2">
                <select name="user_id" class="form-control">
                    <option value="">All Users</option>
                    <?php foreach($users_list as $u): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo ($user_filter==$u['id'])?'selected':''; ?>><?php echo htmlspecialchars($u['username']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2"><button type="submit" class="btn btn-primary">Filter</button> <a href="reports.php" class="btn btn-secondary">Clear</a></div>
        </form>

        <!-- Downloads -->
        <div class="mb-4">
            <h5>Reports Download in these Format:</h5>
            <a href="?download=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-success me-2">CSV</a>
            <a href="?download=excel&<?php echo http_build_query($_GET); ?>" class="btn btn-primary me-2">Excel</a>
            <a href="?download=pdf&<?php echo http_build_query($_GET); ?>" class="btn btn-danger">PDF</a>
        </div>

        <!-- Table -->
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Type</th><th>Amount</th><th>Category</th><th>Date</th><th>Detail</th><?php if($role=='admin') echo '<th>Actions</th>'; ?>
                </tr>
            </thead>
            <tbody>
                <?php if($activities && count($activities)>0): foreach($activities as $row): ?>
                    <tr>
                        <td><?php echo $row['type']; ?></td>
                        <td><?php echo CURRENCY_SYMBOL.number_format($row['amount'],2); ?></td>
                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                        <td><?php echo $row['date']; ?></td>
                        <td><?php echo htmlspecialchars($row['detail']); ?></td>
                        <?php if($role=='admin'): ?>
                        <td><a href="edit_<?php echo strtolower($row['type']); ?>.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Edit</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="<?php echo ($role=='admin')?6:5; ?>" class="text-center">No records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if($pages>1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for($i=1;$i<=$pages;$i++): ?>
                        <li class="page-item <?php echo ($i==$page)?'active':''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php include_once 'footer.php'; ?>
