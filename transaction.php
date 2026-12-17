<?php
session_start();

$isAdmin = (isset($_SESSION['usertype']) && $_SESSION['usertype'] === 'Admin');
include 'conn.php';

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

// =========================================================
// FETCH DATA FOR DROPDOWNS
// =========================================================
$availableBooksArray = [];
$r = mysqli_query($conn, "SELECT Book_ID, Title FROM book WHERE Status='Available'");
while ($b = mysqli_fetch_assoc($r)) $availableBooksArray[] = $b;

$allBooksArray = [];
$r = mysqli_query($conn, "SELECT Book_ID, Title, Status FROM book");
while ($b = mysqli_fetch_assoc($r)) $allBooksArray[] = $b;

$borrowersArray = [];
$r = mysqli_query($conn, "SELECT Borrower_ID, Name FROM borrower");
while ($b = mysqli_fetch_assoc($r)) $borrowersArray[] = $b;

$staffsArray = [];
$r = mysqli_query($conn, "SELECT Staff_ID, Name FROM staff WHERE status='Active'");
while ($s = mysqli_fetch_assoc($r)) $staffsArray[] = $s;

// =========================================================
// HANDLE FORM SUBMISSIONS
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- CREATE TRANSACTION ---
    if (isset($_POST['create_submit'])) {
        $book_id = $_POST['Book_ID'];
        $borrower_id = $_POST['Borrower_ID'];
        $borrowed_date = $_POST['Borrowed_date'];
        $time_borrowed = $_POST['Time_Borrowed'];
        $borrowed_staff_id = $_POST['Borrowed_Staff_ID'];
        $due_date = $_POST['Due_date'];

        $stmt = $conn->prepare("INSERT INTO transaction (Book_ID, Borrower_ID, Borrowed_date, Time_Borrowed, Borrowed_Staff_ID, Due_date, Status) VALUES (?, ?, ?, ?, ?, ?, 'Ongoing')");
        $stmt->bind_param("iissis", $book_id, $borrower_id, $borrowed_date, $time_borrowed, $borrowed_staff_id, $due_date);
        
        if ($stmt->execute()) {
            $conn->query("UPDATE book SET Status='Borrowed' WHERE Book_ID=$book_id");
            $_SESSION['msg'] = "Transaction created successfully!";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error creating transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: transaction.php");
        exit;
    }

    // --- EDIT TRANSACTION ---
    if (isset($_POST['edit_submit'])) {
        $id = $_POST['Transaction_ID'];
        $book_id = $_POST['Book_ID'];
        $borrower_id = $_POST['Borrower_ID'];
        $borrowed_date = $_POST['Borrowed_date'];
        $time_borrowed = $_POST['Time_Borrowed'];
        $borrowed_staff_id = $_POST['Borrowed_Staff_ID'];
        $due_date = $_POST['Due_date'];
        $returned_date = !empty($_POST['Returned_date']) ? $_POST['Returned_date'] : NULL;
        $time_returned = !empty($_POST['Time_Returned']) ? $_POST['Time_Returned'] : NULL;
        $returned_staff_id = !empty($_POST['Returned_Staff_ID']) ? $_POST['Returned_Staff_ID'] : NULL;

        $stmt = $conn->prepare("UPDATE transaction SET Book_ID=?, Borrower_ID=?, Borrowed_date=?, Time_Borrowed=?, Borrowed_Staff_ID=?, Due_date=?, Returned_date=?, Time_Returned=?, Returned_Staff_ID=? WHERE Transaction_ID=?");
        $stmt->bind_param("iississssi", $book_id, $borrower_id, $borrowed_date, $time_borrowed, $borrowed_staff_id, $due_date, $returned_date, $time_returned, $returned_staff_id, $id);
        
        if ($stmt->execute()) {
            $_SESSION['msg'] = "Transaction updated successfully!";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error updating transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: transaction.php");
        exit;
    }

    // --- SUBMIT / COMPLETE TRANSACTION (Return Book) ---
    if (isset($_POST['submit_transaction_id'])) {
        $id = $_POST['submit_transaction_id'];
        
        $res = $conn->query("SELECT Book_ID FROM transaction WHERE Transaction_ID = $id");
        $row = $res->fetch_assoc();
        $book_id = $row['Book_ID'];

        $stmt = $conn->prepare("UPDATE transaction SET Status='Completed', Returned_date=CURDATE(), Time_Returned=CURTIME() WHERE Transaction_ID=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $conn->query("UPDATE book SET Status='Available' WHERE Book_ID=$book_id");
            $_SESSION['msg'] = "Transaction completed! Book marked as Available.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error completing transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: transaction.php");
        exit;
    }

    // --- CANCEL TRANSACTION ---
    if (isset($_POST['cancel_transaction_id'])) {
        $id = $_POST['cancel_transaction_id'];
        
        $res = $conn->query("SELECT Book_ID FROM transaction WHERE Transaction_ID = $id");
        $row = $res->fetch_assoc();
        $book_id = $row['Book_ID'];

        $stmt = $conn->prepare("UPDATE transaction SET Status='Cancelled' WHERE Transaction_ID=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $conn->query("UPDATE book SET Status='Available' WHERE Book_ID=$book_id");
            $_SESSION['msg'] = "Transaction cancelled. Book marked as Available.";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['msg'] = "Error cancelling transaction: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
        }
        $stmt->close();
        header("Location: transaction.php");
        exit;
    }
}

$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);

// =========================================================
// SEARCH LOGIC FOR TRANSACTIONS (Only ONE query now)
// =========================================================
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT t.*, b.Title, br.Name AS Borrower_Name
    FROM transaction t
    LEFT JOIN book b ON t.Book_ID = b.Book_ID
    LEFT JOIN borrower br ON t.Borrower_ID = br.Borrower_ID
    WHERE t.Status = 'Ongoing'
";

if (!empty($search)) {
    $safe_search = $conn->real_escape_string($search);
    $sql .= " AND (b.Title LIKE '%$safe_search%' OR br.Name LIKE '%$safe_search%' OR t.Transaction_ID LIKE '%$safe_search%')";
}

$sql .= " ORDER BY t.Transaction_ID DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions | Library Management System</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>">
</head>

<body>
    <header>
        <h1>Library Management System</h1>
        
        <!-- Include the notification bell right here -->
        <?php include 'notifications.php'; ?>
    </header>

    <aside>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="transaction.php" class="active">Transactions</a>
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

    <main>
        <!-- HEADER & SEARCH -->
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px;">
            <h2 style="margin: 0;">Transactions</h2>
            
            <form method="GET" style="display: flex; gap: 10px; flex-grow: 1; max-width: 400px; margin: 0 auto;">
                <input type="text" name="search" class="login-form" placeholder="Search book or borrower..." value="<?= e($search) ?>" style="width: 100%; padding: 8px 12px; margin: 0;">
                <button type="submit" class="btn btn-primary" style="padding: 8px 16px; white-space: nowrap;">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="transaction.php" class="btn btn-ghost" style="padding: 8px 16px; text-decoration: none; white-space: nowrap;">Clear</a>
                <?php endif; ?>
            </form>

            <button class="add_button btn btn-primary" style="padding: 10px 16px; white-space: nowrap;" id="openCreateModal">Add Transaction</button>
        </div>

        <!-- ALERT MESSAGES -->
        <?php if ($msg): ?>
            <div class="alert" style="padding: 12px; margin-bottom: 20px; border-radius: 6px; font-weight: 600; 
                background-color: <?= $msg_type === 'success' ? '#d1fae5' : '#fee2e2' ?>; 
                color: <?= $msg_type === 'success' ? '#065f46' : '#991b1b' ?>;">
                <?= e($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Add overflow-x: auto so the table scrolls nicely if it's too wide -->
        <div class="table-container" style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Borrower</th>
                        <th>Borrowed Date</th>
                        <th>Time</th>
                        <th>Staff</th>
                        <th>Due Date</th>
                        <th>Returned</th>
                        <th>Time Returned</th>
                        <th>Return Staff</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="10" class="empty">Error loading transactions: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="10" class="empty">No ongoing transactions found.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)):
                            $isOverdue = !empty($row['Due_date']) && date('Y-m-d') > $row['Due_date'];
                        ?>
                            <tr>
                                <!-- Show Title & Borrower Name instead of IDs -->
                                <td><?= e($row['Title'] ?: 'Unknown Book') ?></td>
                                <td><?= e($row['Borrower_Name'] ?: 'Unknown Borrower') ?></td>
                                <td><?= e($row['Borrowed_date']) ?></td>
                                <td><?= e($row['Time_Borrowed']) ?></td>
                                <td><?= e($row['Borrowed_Staff_ID']) ?></td>
                                <td>
                                    <?= e($row['Due_date']) ?>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge badge-overdue">OVERDUE</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($row['Returned_date'] ?: '—') ?></td>
                                <td><?= e($row['Time_Returned'] ?: '—') ?></td>
                                <td><?= e($row['Returned_Staff_ID'] ?: '—') ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-ghost btn-sm open-modal"
                                            data-modal="editModal"
                                            data-id="<?= e($row['Transaction_ID']) ?>"
                                            data-book_id="<?= e($row['Book_ID']) ?>"
                                            data-borrower_id="<?= e($row['Borrower_ID']) ?>"
                                            data-borrowed_date="<?= e($row['Borrowed_date']) ?>"
                                            data-time_borrowed="<?= e($row['Time_Borrowed']) ?>"
                                            data-borrowed_staff_id="<?= e($row['Borrowed_Staff_ID']) ?>"
                                            data-due_date="<?= e($row['Due_date']) ?>"
                                            data-returned_date="<?= e($row['Returned_date']) ?>"
                                            data-time_returned="<?= e($row['Time_Returned']) ?>"
                                            data-returned_staff_id="<?= e($row['Returned_Staff_ID']) ?>"
                                        >Edit</button>

                                        <form method="POST" class="inline-form" onsubmit="return confirm('Submit this transaction as COMPLETED?');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="submit_transaction_id" value="<?= e($row['Transaction_ID']) ?>">
                                            <button type="submit" class="btn btn-warn btn-sm">Submit</button>
                                        </form>

                                        <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to CANCEL this transaction?');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="cancel_transaction_id" value="<?= e($row['Transaction_ID']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ========== EDIT MODAL ========== -->
        <div class="modal" id="editModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit Transaction</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                    <p>Transaction ID</p>
                    <input type="text" class="input-form" id="editTransaction_ID" name="Transaction_ID" readonly>

                    <p>Book ID</p>
                    <select class="input-form" id="editBook_ID" name="Book_ID" required>
                        <option value="">-- Select Book --</option>
                        <?php foreach ($allBooksArray as $book): ?>
                            <option value="<?= e($book['Book_ID']) ?>">
                                <?= e($book['Book_ID']." - ".$book['Title']) ?>
                                <?= $book['Status'] !== 'Available' ? ' ('.$book['Status'].')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <p>Borrower ID</p>
                    <select class="input-form" id="editBorrower_ID" name="Borrower_ID" required>
                        <option value="">-- Select Borrower --</option>
                        <?php foreach ($borrowersArray as $b): ?>
                            <option value="<?= e($b['Borrower_ID']) ?>"><?= e($b['Borrower_ID']." - ".$b['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p>Borrowed Date</p>
                    <input type="date" class="input-form" id="editBorrowed_date" name="Borrowed_date" required>

                    <p>Time Borrowed</p>
                    <input type="time" class="input-form" id="editTime_Borrowed" name="Time_Borrowed" required>

                    <p>Borrowed Staff ID</p>
                    <select class="input-form" id="editBorrowed_Staff_ID" name="Borrowed_Staff_ID" required>
                        <option value="">-- Select Staff --</option>
                        <?php foreach ($staffsArray as $s): ?>
                            <option value="<?= e($s['Staff_ID']) ?>"><?= e($s['Staff_ID']." - ".$s['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p>Due Date</p>
                    <input type="date" class="input-form" id="editDue_date" name="Due_date" required>

                    <hr style="border:none;border-top:1px dashed var(--border);margin:18px 0;">
                    <p style="text-transform:none;letter-spacing:0;font-size:.9rem;color:#374151;">
                        Fill in the fields below <strong>only when returning</strong> the book.
                    </p>

                    <p>Returned Date</p>
                    <input type="date" class="input-form" id="editReturned_date" name="Returned_date">

                    <p>Time Returned</p>
                    <input type="time" class="input-form" id="editTime_Returned" name="Time_Returned">

                    <p>Returned Staff ID</p>
                    <select class="input-form" id="editReturned_Staff_ID" name="Returned_Staff_ID">
                        <option value="">-- Optional --</option>
                        <?php foreach ($staffsArray as $s): ?>
                            <option value="<?= e($s['Staff_ID']) ?>"><?= e($s['Staff_ID']." - ".$s['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="edit_submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== CREATE MODAL ========== -->
        <div class="modal" id="createModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Create Transaction</h2>
                <form method="POST" id="createForm">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

                    <p>Book ID</p>
                    <select class="input-form" id="createBook_ID" name="Book_ID" required>
                        <option value="">-- Select Book --</option>
                        <?php foreach ($availableBooksArray as $book): ?>
                            <option value="<?= e($book['Book_ID']) ?>"><?= e($book['Book_ID']." - ".$book['Title']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p>Borrower ID</p>
                    <select class="input-form" id="createBorrower_ID" name="Borrower_ID" required>
                        <option value="">-- Select Borrower --</option>
                        <?php foreach ($borrowersArray as $b): ?>
                            <option value="<?= e($b['Borrower_ID']) ?>"><?= e($b['Borrower_ID']." - ".$b['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p>Borrowed Date</p>
                    <input type="date" class="input-form" id="createBorrowed_date" name="Borrowed_date" required>

                    <p>Time Borrowed</p>
                    <input type="time" class="input-form" id="createTime_Borrowed" name="Time_Borrowed" required>

                    <p>Borrowed Staff ID</p>
                    <select class="input-form" id="createBorrowed_Staff_ID" name="Borrowed_Staff_ID" required>
                        <option value="">-- Select Staff --</option>
                        <?php foreach ($staffsArray as $s): ?>
                            <option value="<?= e($s['Staff_ID']) ?>"><?= e($s['Staff_ID']." - ".$s['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <p>Due Date</p>
                    <input type="date" class="input-form" id="createDue_date" name="Due_date" required>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="create_submit" class="btn btn-primary">Save Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <script>
    (function () {
        const openModal  = (id) => document.getElementById(id).classList.add('open');
        const closeModal = (modal) => modal.classList.remove('open');

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', e => {
                if (e.target === modal) closeModal(modal);
            });
            modal.querySelectorAll('[data-close]').forEach(btn =>
                btn.addEventListener('click', () => closeModal(modal))
            );
        });

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.open').forEach(closeModal);
            }
        });

        document.querySelectorAll('.open-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                const d = this.dataset;
                const modal = document.getElementById(d.modal);
                if (!modal) return;

                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                };

                setVal('editTransaction_ID',    d.id);
                setVal('editBook_ID',           d.book_id);
                setVal('editBorrower_ID',       d.borrower_id);
                setVal('editBorrowed_date',     d.borrowed_date);
                setVal('editTime_Borrowed',     d.time_borrowed);
                setVal('editBorrowed_Staff_ID', d.borrowed_staff_id);
                setVal('editDue_date',          d.due_date);
                setVal('editReturned_date',     d.returned_date);
                setVal('editTime_Returned',     d.time_returned);
                setVal('editReturned_Staff_ID', d.returned_staff_id);

                openModal(d.modal);
            });
        });

        const createBtn = document.getElementById('openCreateModal');
        if (createBtn) {
            createBtn.addEventListener('click', function () {
                const form = document.getElementById('createForm');
                if (form) form.reset();
                openModal('createModal');
            });
        }
    })();
    </script>
</body>
</html>