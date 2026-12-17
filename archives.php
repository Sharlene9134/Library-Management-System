<?php
session_start();

$isAdmin = (isset($_SESSION['usertype']) && $_SESSION['usertype'] === 'Admin');
include 'conn.php';

// Function to safely escape output
function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// ---- CSRF Token Generation ----
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

// =========================================================
// HANDLE FORM SUBMISSIONS (RESTORE & DELETE)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- RESTORE TRANSACTION ---
    if (isset($_POST['restore_transaction'])) {
        $id = $_POST['Transaction_ID'];
        
        // Restore to Ongoing
        $stmt = $conn->prepare("UPDATE transaction SET Status='Ongoing', Returned_date=NULL, Time_Returned=NULL, Returned_Staff_ID=NULL WHERE Transaction_ID=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Make the book Borrowed again
            $conn->query("UPDATE book b JOIN transaction t ON b.Book_ID = t.Book_ID SET b.Status='Borrowed' WHERE t.Transaction_ID = $id");
            $_SESSION['msg'] = "Transaction #$id has been restored to Ongoing.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error restoring transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: archives.php");
        exit;
    }

    // --- DELETE TRANSACTION ---
    if (isset($_POST['delete_transaction'])) {
        $id = $_POST['Transaction_ID'];
        
        $stmt = $conn->prepare("DELETE FROM transaction WHERE Transaction_ID=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['msg'] = "Transaction #$id has been permanently deleted from the archives.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error deleting transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: archives.php");
        exit;
    }
}

// =========================================================
// FETCH ARCHIVED TRANSACTIONS
// =========================================================
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT t.*, b.Title, br.Name AS Borrower_Name, s1.Name AS Borrowed_Staff 
    FROM transaction t
    LEFT JOIN book b ON t.Book_ID = b.Book_ID
    LEFT JOIN borrower br ON t.Borrower_ID = br.Borrower_ID
    LEFT JOIN staff s1 ON t.Borrowed_Staff_ID = s1.Staff_ID
    WHERE t.Status IN ('Completed', 'Cancelled')
";

if (!empty($search)) {
    $safe_search = $conn->real_escape_string($search);
    $query .= " AND (b.Title LIKE '%$safe_search%' OR br.Name LIKE '%$safe_search%' OR t.Transaction_ID LIKE '%$safe_search%')";
}

$query .= " ORDER BY t.Transaction_ID DESC";
$result = mysqli_query($conn, $query);

// Check for session messages
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archives | Library Management System</title>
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
            <a href="archives.php" class="active">Archives</a>
            <?php if ($isAdmin): ?>
                <a href="admindisplay.php">User Management</a>
            <?php endif; ?>
            <a href="profile.php">My Profile</a>
            <a href="login2.php" class="logout-btn">Logout</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">Transaction Archives</h2>
        </div>

        <!-- Alert Messages -->
        <?php if ($msg): ?>
            <div class="alert alert-<?= e($msg_type) ?>" style="padding: 12px; margin-bottom: 20px; border-radius: 6px; font-weight: 600; 
                background-color: <?= $msg_type === 'success' ? '#d1fae5' : '#fee2e2' ?>; 
                color: <?= $msg_type === 'success' ? '#065f46' : '#991b1b' ?>;">
                <?= e($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="table-container" style="margin-bottom: 20px; padding: 15px 20px;">
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <input type="text" name="search" class="login-form" placeholder="Search by Book Title, Borrower Name, or Tx ID..." value="<?= e($search) ?>" style="max-width: 400px;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="archives.php" class="btn btn-ghost" style="padding: 10px 20px; text-decoration: none;">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Archives Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Tx ID</th>
                        <th>Book Title</th>
                        <th>Borrower</th>
                        <th>Date Borrowed</th>
                        <th>Returned Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="7" class="empty">Error loading archives: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="7" class="empty">No archived records found.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            $badgeClass = $row['Status'] === 'Completed' ? 'badge-success' : 'badge-overdue';
                        ?>
                            <tr>
                                <td><?= e($row['Transaction_ID']) ?></td>
                                <td><?= e($row['Title'] ?: 'Unknown Book') ?></td>
                                <td><?= e($row['Borrower_Name'] ?: 'Unknown Borrower') ?></td>
                                <td><?= e($row['Borrowed_date']) ?></td>
                                <td><?= e($row['Returned_date'] ?: '—') ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($row['Status']) ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- RESTORE BUTTON -->
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Restore this transaction back to Ongoing? (Use this if it was cancelled or completed by mistake)');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="Transaction_ID" value="<?= e($row['Transaction_ID']) ?>">
                                            <button type="submit" name="restore_transaction" class="btn btn-warn btn-sm">Restore</button>
                                        </form>

                                        <!-- PERMANENT DELETE BUTTON -->
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to PERMANENTLY DELETE this record? This cannot be undone.');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="Transaction_ID" value="<?= e($row['Transaction_ID']) ?>">
                                            <button type="submit" name="delete_transaction" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>