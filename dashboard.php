<?php
session_start();

// ---- Auth guard (uncomment & adjust for your system) ----
// if (!isset($_SESSION['usertype'])) { header('Location: login2.php'); exit; }

$isAdmin = (isset($_SESSION['usertype']) && $_SESSION['usertype'] === 'Admin');
include 'conn.php';

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// ---- Fetch Dashboard Statistics ----
$stats = [
    'total_books'     => 0,
    'available_books' => 0,
    'ongoing_tx'      => 0,
    'overdue_tx'      => 0,
    'borrowers'       => 0,
    'borrowed_books'  => 0,
    'staff'           => 0,
    'overdue_books'   => 0
];

// 1. Book Stats
$r = mysqli_query($conn, "SELECT Status, COUNT(*) as count FROM book GROUP BY Status");
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $stats['total_books'] += $row['count'];
        if ($row['Status'] === 'Available') $stats['available_books'] = $row['count'];
    }
}

// 2. Ongoing Transactions & Overdue
$today = date('Y-m-d');
$r = mysqli_query($conn, "SELECT Due_date FROM transaction WHERE Status='Ongoing'");
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $stats['ongoing_tx']++;
        if (!empty($row['Due_date']) && $today > $row['Due_date']) {
            $stats['overdue_tx']++;
        }
    }
}

// 3. Borrower Count
$r = mysqli_query($conn, "SELECT COUNT(*) as count FROM borrower");
if ($r) {
    $row = mysqli_fetch_assoc($r);
    $stats['borrowers'] = $row['count'] ?? 0;
}

// 4. Borrowed Books Count (Books that are currently out)
$r = mysqli_query($conn, "SELECT COUNT(*) as count FROM transaction WHERE Status='Ongoing'");
if ($r) {
    $row = mysqli_fetch_assoc($r);
    $stats['borrowed_books'] = $row['count'] ?? 0;
}

// 5. Total Staff Count
$r = mysqli_query($conn, "SELECT COUNT(*) as count FROM staff");
if ($r) {
    $row = mysqli_fetch_assoc($r);
    $stats['staff'] = $row['count'] ?? 0;
}

// 6. Overdue Books Count (Ongoing transactions where the Due Date is before today)
$r = mysqli_query($conn, "SELECT COUNT(*) as count FROM transaction WHERE Status='Ongoing' AND Due_date < CURDATE()");
if ($r) {
    $row = mysqli_fetch_assoc($r);
    $stats['overdue_books'] = $row['count'] ?? 0;
}

// ---- Fetch Recent Overdue Transactions for Quick View ----
$overdueQuery = "
    SELECT t.Transaction_ID, t.Book_ID, t.Borrower_ID, t.Due_date, b.Title 
    FROM transaction t
    JOIN book b ON t.Book_ID = b.Book_ID
    WHERE t.Status = 'Ongoing' AND t.Due_date < '$today'
    ORDER BY t.Due_date ASC
    LIMIT 5
";
$overdueResult = mysqli_query($conn, $overdueQuery);

// ---- Recently Added Books (last 7 days) ----
$recentBooksQuery = "
    SELECT Book_ID, Title, Author, Status, Date_Added
    FROM book
    WHERE Date_Added >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ORDER BY Date_Added DESC, Book_ID DESC
    LIMIT 10
";
$recentBooksResult = mysqli_query($conn, $recentBooksQuery);

// ---- Recent Transactions (last 7 days) ----
$recentTxQuery = "
    SELECT t.Transaction_ID, t.Book_ID, t.Borrower_ID, t.Borrowed_date,
           t.Due_date, t.Status, b.Title, br.Name AS Borrower_Name
        FROM transaction t
        LEFT JOIN book b      ON t.Book_ID = b.Book_ID
        LEFT JOIN borrower br ON t.Borrower_ID = br.Borrower_ID
        WHERE t.Borrowed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ORDER BY t.Borrowed_date DESC, t.Transaction_ID DESC
        LIMIT 10
";
$recentTxResult = mysqli_query($conn, $recentTxQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>">
</head>

<body>
    <!-- Header -->
    <header>
        <h1>Library Management System</h1>
        
        <!-- Include the notification bell right here -->
        <?php include 'notifications.php'; ?>
    </header>

    <!-- Sidebar -->
    <aside>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="transaction.php">Transactions</a>
            <a href="books.php">Books</a>
            <a href="borrower.php">Borrowers</a>
            <a href="staff.php">Staff</a>
            <a href="reports.php">Reports</a>
            <a href="archives.php">Archives</a>
            <?php if ($isAdmin): ?>
                <a href="admindisplay.php">User Management</a>
            <?php endif; ?>
            <a href="profile.php">My Profile</a>
            <a href="login2.php" class="logout-btn">Logout</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main>
        <h2>Dashboard</h2>

        <!-- Container -->
        <div class="container">
            <!-- Cards -->
            <div class="card-container">
                <div class="card">
                    <h3>Total Books</h3>
                    <p><?php echo $stats['total_books']; ?></p>
                </div>

                <div class="card">
                    <h3>Available Books</h3>
                    <p><?php echo $stats['available_books']; ?></p>
                </div>

                <div class="card">
                    <h3>Borrowed Books</h3>
                    <p><?php echo $stats['borrowed_books']; ?></p>
                </div>

                <div class="card">
                    <h3>Total Borrowers</h3>
                    <p><?php echo $stats['borrowers']; ?></p>
                </div>

                <div class="card">
                    <h3>Total Staff</h3>
                    <p><?php echo $stats['staff']; ?></p>
                </div>

                <div class="card">
                    <h3>Overdue Books</h3>
                    <p><?php echo $stats['overdue_books']; ?></p>
                </div>
            </div>

            <!-- ============ RECENT TRANSACTIONS ============ -->
            <h3 style="margin: 30px 0 12px;">Recent Transactions (Last 7 Days)</h3>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Book</th>
                            <th>Borrower</th>
                            <th>Borrowed Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recentTxResult): ?>
                            <tr><td colspan="6" class="empty">Error: <?= e(mysqli_error($conn)) ?></td></tr>
                        <?php elseif (mysqli_num_rows($recentTxResult) === 0): ?>
                            <tr><td colspan="6" class="empty">No transactions in the last 7 days.</td></tr>
                        <?php else: ?>
                            <?php while ($row = mysqli_fetch_assoc($recentTxResult)):
                                $isOverdue = $row['Status'] === 'Ongoing'
                                        && !empty($row['Due_date'])
                                        && date('Y-m-d') > $row['Due_date'];
                                $badgeClass = $isOverdue ? 'badge-overdue'
                                            : ($row['Status'] === 'Ongoing' ? 'badge-info' : 'badge-success');
                                $badgeText  = $isOverdue ? 'OVERDUE' : $row['Status'];
                            ?>
                                <tr>
                                    <td>#<?= e($row['Transaction_ID']) ?></td>
                                    <td><?= e($row['Title'] ?? $row['Book_ID']) ?></td>
                                    <td><?= e($row['Borrower_Name'] ?? $row['Borrower_ID']) ?></td>
                                    <td><?= e($row['Borrowed_date']) ?></td>
                                    <td><?= e($row['Due_date']) ?></td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= e($badgeText) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ============ RECENTLY ADDED BOOKS ============ -->
            <h3 style="margin: 30px 0 12px;">Recently Added Books (Last 7 Days)</h3>

            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Date Added</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$recentBooksResult): ?>
                            <tr><td colspan="5" class="empty">Error: <?= e(mysqli_error($conn)) ?></td></tr>
                        <?php elseif (mysqli_num_rows($recentBooksResult) === 0): ?>
                            <tr><td colspan="5" class="empty">No books added in the last 7 days.</td></tr>
                        <?php else: ?>
                            <?php while ($row = mysqli_fetch_assoc($recentBooksResult)):
                                $statusClass = $row['Status'] === 'Available' ? 'badge-success'
                                            : ($row['Status'] === 'Borrowed' ? 'badge-info' : 'badge-inactive');
                            ?>
                                <tr>
                                    <td><?= e($row['Book_ID']) ?></td>
                                    <td><?= e($row['Title']) ?></td>
                                    <td><?= e($row['Author'] ?? '—') ?></td>
                                    <td><span class="badge <?= $statusClass ?>"><?= e($row['Status']) ?></span></td>
                                    <td><?= e($row['Date_Added']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>