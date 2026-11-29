<?php
session_start();

$isAdmin = (isset($_SESSION['usertype']) && $_SESSION['usertype'] === 'Admin');
include 'conn.php';

// Function to safely escape output
function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// =========================================================
// HANDLE REPORT FILTERS
// =========================================================
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Base Query
$query = "
    SELECT t.*, b.Title, br.Name AS Borrower_Name, s1.Name AS Borrowed_Staff, s2.Name AS Returned_Staff
    FROM transaction t
    LEFT JOIN book b ON t.Book_ID = b.Book_ID
    LEFT JOIN borrower br ON t.Borrower_ID = br.Borrower_ID
    LEFT JOIN staff s1 ON t.Borrowed_Staff_ID = s1.Staff_ID
    LEFT JOIN staff s2 ON t.Returned_Staff_ID = s2.Staff_ID
    WHERE 1=1
";

// Append filters to query
if (!empty($start_date)) {
    $query .= " AND t.Borrowed_date >= '" . $conn->real_escape_string($start_date) . "'";
}
if (!empty($end_date)) {
    $query .= " AND t.Borrowed_date <= '" . $conn->real_escape_string($end_date) . "'";
}
if (!empty($status_filter)) {
    $query .= " AND t.Status = '" . $conn->real_escape_string($status_filter) . "'";
}

$query .= " ORDER BY t.Transaction_ID DESC";
$result = mysqli_query($conn, $query);

// Calculate Summary Stats for the filtered view
$total_tx = 0;
$completed_tx = 0;
$ongoing_tx = 0;
$cancelled_tx = 0;

$data = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
        $total_tx++;
        if ($row['Status'] === 'Completed') $completed_tx++;
        if ($row['Status'] === 'Ongoing') $ongoing_tx++;
        if ($row['Status'] === 'Cancelled') $cancelled_tx++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Library Management System</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>">
    
    <!-- Print Styles -->
    <style>
        @media print {
            body { background: white; }
            header, aside, .no-print, form { display: none !important; }
            main { padding: 0; margin: 0; width: 100%; }
            .table-container { box-shadow: none; border: none; padding: 0; }
            table { width: 100%; border-collapse: collapse; font-size: 12px; }
            th, td { border: 1px solid #000 !important; padding: 6px !important; }
            .badge { border: 1px solid #000; padding: 2px 5px; }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header>
        <h1>Library Management System</h1>
    </header>

    <!-- Sidebar -->
    <aside>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="transaction.php">Transactions</a>
            <a href="books.php">Books</a>
            <a href="borrower.php">Borrowers</a>
            <a href="staff.php">Staff</a>
            <a href="reports.php" class="active">Reports</a>
            <a href="archives.php">Archives</a>
            <?php if ($isAdmin): ?>
                <a href="admindisplay.php">User Management</a>
            <?php endif; ?>
            <a href="login2.php" class="logout-btn">Logout</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">Transaction Reports</h2>
            <button onclick="window.print()" class="btn btn-primary btn-sm no-print" style="padding: 10px 16px; font-size: 0.95rem;">
                🖨️ Print / Save PDF
            </button>
        </div>

        <!-- Filter Form -->
        <div class="table-container no-print" style="margin-bottom: 20px; padding: 20px;">
            <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                
                <div>
                    <label style="display:block; font-size:0.8rem; color:#6b7280; margin-bottom:5px; font-weight:600;">Start Date</label>
                    <input type="date" name="start_date" class="login-form" value="<?= e($start_date) ?>" style="padding: 8px 12px; min-width: 150px;">
                </div>
                
                <div>
                    <label style="display:block; font-size:0.8rem; color:#6b7280; margin-bottom:5px; font-weight:600;">End Date</label>
                    <input type="date" name="end_date" class="login-form" value="<?= e($end_date) ?>" style="padding: 8px 12px; min-width: 150px;">
                </div>

                <div>
                    <label style="display:block; font-size:0.8rem; color:#6b7280; margin-bottom:5px; font-weight:600;">Status</label>
                    <select name="status" class="login-form" style="padding: 8px 12px; min-width: 150px;">
                        <option value="">All Statuses</option>
                        <option value="Ongoing" <?= $status_filter === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
                        <option value="Completed" <?= $status_filter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Cancelled" <?= $status_filter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">Filter</button>
                    <a href="reports.php" class="btn btn-ghost" style="padding: 10px 20px; text-decoration:none;">Reset</a>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="card-container no-print" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 25px;">
            <div class="card" style="border-top-color: #0a6e52;">
                <h3>Total Transactions</h3>
                <p><?= $total_tx ?></p>
            </div>
            <div class="card" style="border-top-color: #059669;">
                <h3>Completed</h3>
                <p style="color: #059669;"><?= $completed_tx ?></p>
            </div>
            <div class="card" style="border-top-color: #d97706;">
                <h3>Ongoing</h3>
                <p style="color: #d97706;"><?= $ongoing_tx ?></p>
            </div>
            <div class="card" style="border-top-color: #dc2626;">
                <h3>Cancelled</h3>
                <p style="color: #dc2626;"><?= $cancelled_tx ?></p>
            </div>
        </div>

        <h3 class="no-print" style="margin-bottom: 15px; color: #1f2a37;">Report Data</h3>
        
        <!-- Report Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Tx ID</th>
                        <th>Book Title</th>
                        <th>Borrower</th>
                        <th>Date Borrowed</th>
                        <th>Due Date</th>
                        <th>Returned Date</th>
                        <th>Borrowed By</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="8" class="empty">No records found matching your filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): 
                            $isOverdue = $row['Status'] === 'Ongoing' && !empty($row['Due_date']) && date('Y-m-d') > $row['Due_date'];
                            
                            // Status Colors
                            $badgeClass = 'badge-inactive';
                            if ($row['Status'] === 'Completed') $badgeClass = 'badge-success';
                            if ($row['Status'] === 'Ongoing') $badgeClass = 'badge-warning';
                            if ($row['Status'] === 'Cancelled') $badgeClass = 'badge-overdue';
                        ?>
                            <tr>
                                <td><?= e($row['Transaction_ID']) ?></td>
                                <td><?= e($row['Title'] ?: $row['Book_ID']) ?></td>
                                <td><?= e($row['Borrower_Name'] ?: $row['Borrower_ID']) ?></td>
                                <td><?= e($row['Borrowed_date']) ?></td>
                                <td>
                                    <?= e($row['Due_date']) ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-overdue" style="margin-left:5px;">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['Returned_date'] ?: '—') ?></td>
                                <td><?= e($row['Borrowed_Staff'] ?: $row['Borrowed_Staff_ID']) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($row['Status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>