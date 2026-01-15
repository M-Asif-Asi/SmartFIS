<?php include 'header.php'; ?>
<?php include 'db.php'; ?>  <!-- Added to fix $conn error -->
<?php
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Permissions
$can_add = in_array($role, ['admin', 'manager']);
$can_edit = $role == 'admin';
$can_manage_users = $role == 'admin';

// Fetch data based on role
$query_suffix = $role == 'admin' ? "" : ($role == 'manager' ? "WHERE user_id IN (SELECT id FROM users WHERE role IN ('donor', 'manager'))" : "WHERE user_id = $user_id");
$donations = $conn->query("SELECT SUM(amount) as total FROM donations $query_suffix")->fetch_assoc()['total'] ?? 0;
$expenses = $conn->query("SELECT SUM(amount) as total FROM expenses $query_suffix")->fetch_assoc()['total'] ?? 0;
$net = $donations - $expenses;
$recent_activities = $conn->query("SELECT 'Donation' as type, amount, date FROM donations $query_suffix UNION SELECT 'Expense', amount, date FROM expenses $query_suffix ORDER BY date DESC LIMIT 10");
$monthly_trend = $conn->query("SELECT MONTH(date) as month, SUM(amount) as d_total FROM donations $query_suffix GROUP BY MONTH(date)");
$users = $can_manage_users ? $conn->query("SELECT * FROM users") : null;
?>
<h1 class="mb-4"><i class="fas fa-tachometer-alt"></i> Advanced Dashboard (<?php echo $role; ?>)</h1>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5><i class="fas fa-dollar-sign"></i> Total Donations</h5>
                <h3><?php echo CURRENCY_SYMBOL . number_format($donations, 2); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5><i class="fas fa-credit-card"></i> Total Expenses</h5>
                <h3><?php echo CURRENCY_SYMBOL . number_format($expenses, 2); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5><i class="fas fa-balance-scale"></i> Net Balance</h5>
                <h3><?php echo CURRENCY_SYMBOL . number_format($net, 2); ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5><i class="fas fa-calendar-alt"></i> This Month</h5>
                <h3><?php echo date('M Y'); ?></h3>
            </div>
        </div>
    </div>
</div>
<!-- Charts -->
<div class="row mb-4">
    <div class="col-md-6">
        <canvas id="doughnutChart"></canvas>
    </div>
    <div class="col-md-6">
        <canvas id="lineChart"></canvas>
    </div>
</div>
<script>
    // Doughnut Chart
    const doughnutCtx = document.getElementById('doughnutChart').getContext('2d');
    new Chart(doughnutCtx, {
        type: 'doughnut',
        data: {
            labels: ['Donations', 'Expenses'],
            datasets: [{ data: [<?php echo $donations; ?>, <?php echo $expenses; ?>], backgroundColor: ['#28a745', '#dc3545'] }]
        },
        options: { responsive: true, plugins: { title: { display: true, text: 'Overall Breakdown' } } }
    });

    // Line Chart for Monthly Trends
    const lineCtx = document.getElementById('lineChart').getContext('2d');
    new Chart(lineCtx, {
        type: 'line',
        data: {
            labels: [<?php while ($row = $monthly_trend->fetch_assoc()) echo "'Month " . $row['month'] . "',"; ?>],
            datasets: [{ label: 'Monthly Donations', data: [<?php $monthly_trend->data_seek(0); while ($row = $monthly_trend->fetch_assoc()) echo $row['d_total'] . ","; ?>], borderColor: '#007bff' }]
        },
        options: { responsive: true, plugins: { title: { display: true, text: 'Monthly Trends' } } }
    });
</script>

<!-- Recent Activities -->
<h2><i class="fas fa-history"></i> Recent Activities</h2>
<table class="table table-striped">
    <thead>
        <tr>
            <th>Type</th>
            <th>Amount</th>
            <th>Date</th>
            <?php if ($can_edit): ?><th>Actions</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $recent_activities->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['type']; ?></td>
                <td><?php echo CURRENCY_SYMBOL . $row['amount']; ?></td>
                <td><?php echo $row['date']; ?></td>
                <?php if ($can_edit): ?>
                    <td><a href="edit_<?php echo strtolower($row['type']); ?>.php?id=1" class="btn btn-sm btn-primary">Edit</a></td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<!-- Role-Specific Sections -->
<?php if ($can_manage_users && $users): ?>
    <h2><i class="fas fa-users"></i> User Management</h2>
    <table class="table">
        <thead><tr><th>Username</th><th>Role</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while ($row = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['username']; ?></td>
                    <td><?php echo $row['role']; ?></td>
                <td><a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a></td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php endif; ?>

<?php include 'footer.php'; ?>