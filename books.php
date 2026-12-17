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
// HANDLE FORM SUBMISSIONS
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- ADD BOOK ---
    if (isset($_POST['add_book'])) {
        $title = trim($_POST['Title']);
        $author = trim($_POST['Author']);
        $category = trim($_POST['Category']);
        $status = $_POST['Status'];
        $date_added = date('Y-m-d'); // Automatically set today's date

        if (!empty($title)) {
            $stmt = $conn->prepare("INSERT INTO book (Title, Author, Category, Status, Date_Added) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $title, $author, $category, $status, $date_added);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Book added successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error adding book: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: books.php");
        exit;
    }

    // --- EDIT BOOK ---
    if (isset($_POST['edit_book'])) {
        $id = $_POST['Book_ID'];
        $title = trim($_POST['Title']);
        $author = trim($_POST['Author']);
        $category = trim($_POST['Category']);
        $status = $_POST['Status'];

        if (!empty($id) && !empty($title)) {
            $stmt = $conn->prepare("UPDATE book SET Title=?, Author=?, Category=?, Status=? WHERE Book_ID=?");
            $stmt->bind_param("ssssi", $title, $author, $category, $status, $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Book updated successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error updating book: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: books.php");
        exit;
    }

    // --- DELETE BOOK ---
    if (isset($_POST['delete_book'])) {
        $id = $_POST['Book_ID'];
        
        // Optional: Check if book is currently borrowed before deleting
        $check = $conn->query("SELECT Status FROM book WHERE Book_ID = $id")->fetch_assoc();
        if ($check && $check['Status'] === 'Borrowed') {
            $_SESSION['msg'] = "Cannot delete: Book is currently borrowed.";
            $_SESSION['msg_type'] = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM book WHERE Book_ID=?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Book deleted successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error deleting book: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: books.php");
        exit;
    }
}

// ---- Fetch Books for Table ----
$query = "SELECT * FROM book ORDER BY Book_ID DESC";
$result = mysqli_query($conn, $query);

// Check for session messages
$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);

// =========================================================
// SEARCH & PAGINATION LOGIC
// =========================================================
$search = trim($_GET['search'] ?? '');
$limit = 10; // Number of books per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Build the WHERE clause based on search
$where_clause = "";
if (!empty($search)) {
    $safe_search = $conn->real_escape_string($search);
    $where_clause = " WHERE Title LIKE '%$safe_search%' OR Author LIKE '%$safe_search%' OR Category LIKE '%$safe_search%'";
}

// Get total number of pages (with search applied)
$total_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM book" . $where_clause);
$total_rows = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch books for the current page (with search applied)
$query = "SELECT * FROM book" . $where_clause . " ORDER BY Book_ID DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books | Library Management System</title>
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
            <a href="books.php" class="active">Books</a>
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
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">Book List</h2>
            
            <!-- SEARCH FORM -->
            <form method="GET" style="display: flex; gap: 10px;">
                <input type="text" name="search" class="login-form" placeholder="Search title, author..." value="<?= e($search) ?>" style="width: 250px; padding: 8px 12px;">
                <button type="submit" class="btn btn-primary" style="padding: 8px 16px;">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="books.php" class="btn btn-ghost" style="padding: 8px 16px; text-decoration: none;">Clear</a>
                <?php endif; ?>
            </form>
            
            <button class="add_button btn-primary btn-sm" style="padding: 10px 16px; font-size: 0.95rem;" id="openAddModal">Add Book</button>
        </div>

        <!-- Alert Messages -->
        <?php if ($msg): ?>
            <div class="alert alert-<?= e($msg_type) ?>" style="padding: 12px; margin-bottom: 20px; border-radius: 6px; font-weight: 600; 
                background-color: <?= $msg_type === 'success' ? '#d1fae5' : '#fee2e2' ?>; 
                color: <?= $msg_type === 'success' ? '#065f46' : '#991b1b' ?>;">
                <?= e($msg) ?>
            </div>
        <?php endif; ?>

        

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="6" class="empty">Error loading books: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="6" class="empty">No books found in the system.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            // Determine badge color based on status
                            $badgeClass = 'badge-inactive';
                            if ($row['Status'] === 'Available') $badgeClass = 'badge-success';
                            if ($row['Status'] === 'Borrowed') $badgeClass = 'badge-warning';
                        ?>
                            <tr>
                                <td><?= e($row['Book_ID']) ?></td>
                                <td><?= e($row['Title']) ?></td>
                                <td><?= e($row['Author'] ?: '—') ?></td>
                                <td><?= e($row['Category'] ?: '—') ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($row['Status']) ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- EDIT BUTTON -->
                                        <button type="button" class="btn btn-ghost btn-sm open-edit-modal"
                                            data-id="<?= e($row['Book_ID']) ?>"
                                            data-title="<?= e($row['Title']) ?>"
                                            data-author="<?= e($row['Author']) ?>"
                                            data-category="<?= e($row['Category']) ?>"
                                            data-status="<?= e($row['Status']) ?>"
                                        >Edit</button>

                                        <!-- DELETE BUTTON -->
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to DELETE this book? This cannot be undone.');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="Book_ID" value="<?= e($row['Book_ID']) ?>">
                                            <button type="submit" name="delete_book" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINATION CONTROLS -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <a href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" class="page-link <?= ($page <= 1) ? 'disabled' : '' ?>">&laquo; Prev</a>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?search=<?= urlencode($search) ?>&page=<?= $i ?>" class="page-link <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <a href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" class="page-link <?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next &raquo;</a>
            </div>
        <?php endif; ?>

        <!-- ========== ADD MODAL ========== -->
        <div class="modal" id="addModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Add New Book</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Title <span style="color:red">*</span></p>
                    <input type="text" class="input-form" name="Title" required autocomplete="off">

                    <p>Author</p>
                    <input type="text" class="input-form" name="Author" autocomplete="off">

                    <p>Category</p>
                    <input type="text" class="input-form" name="Category" autocomplete="off">

                    <p>Status</p>
                    <select class="input-form" name="Status" required>
                        <option value="Available">Available</option>
                        <option value="Borrowed">Borrowed</option>
                        <option value="Lost">Lost</option>
                        <option value="Damaged">Damaged</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="add_book" class="btn btn-primary">Save Book</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== EDIT MODAL ========== -->
        <div class="modal" id="editModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit Book</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Book ID</p>
                    <input type="text" class="input-form" id="editBook_ID" name="Book_ID" readonly>

                    <p>Title <span style="color:red">*</span></p>
                    <input type="text" class="input-form" id="editTitle" name="Title" required autocomplete="off">

                    <p>Author</p>
                    <input type="text" class="input-form" id="editAuthor" name="Author" autocomplete="off">

                    <p>Category</p>
                    <input type="text" class="input-form" id="editCategory" name="Category" autocomplete="off">

                    <p>Status</p>
                    <select class="input-form" id="editStatus" name="Status" required>
                        <option value="Available">Available</option>
                        <option value="Borrowed">Borrowed</option>
                        <option value="Lost">Lost</option>
                        <option value="Damaged">Damaged</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="edit_book" class="btn btn-primary">Update Book</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
    (function () {
        // ---- Modal open/close helpers ----
        const openModal  = (id) => document.getElementById(id).classList.add('open');
        const closeModal = (modal) => modal.classList.remove('open');

        // Close on X / Cancel buttons / backdrop
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', e => {
                if (e.target === modal) closeModal(modal);
            });
            modal.querySelectorAll('[data-close]').forEach(btn =>
                btn.addEventListener('click', () => closeModal(modal))
            );
        });

        // ESC to close
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.open').forEach(closeModal);
            }
        });

        // ---- Open EDIT with row data ----
        document.querySelectorAll('.open-edit-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                const d = this.dataset;
                const modal = document.getElementById('editModal');
                if (!modal) return;

                // Populate fields
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                };

                setVal('editBook_ID',  d.id);
                setVal('editTitle',    d.title);
                setVal('editAuthor',   d.author);
                setVal('editCategory', d.category);
                setVal('editStatus',   d.status);

                openModal('editModal');
            });
        });

        // ---- Open ADD modal ----
        const addBtn = document.getElementById('openAddModal');
        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const form = document.querySelector('#addModal form');
                if (form) form.reset();
                openModal('addModal');
            });
        }
    })();
    </script>
</body>
</html>