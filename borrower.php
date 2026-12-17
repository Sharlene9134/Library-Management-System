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
// HANDLE FORM SUBMISSIONS
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['add_borrower'])) {
        $name = trim($_POST['Name']);
        $contact = trim($_POST['Contact']);
        $address = trim($_POST['Address']);
        $course = trim($_POST['Course']);
        $section = trim($_POST['Section']);

        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO borrower (Name, Contact, Address, Course, Section) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $contact, $address, $course, $section);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Borrower added successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error adding borrower: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: borrower.php");
        exit;
    }

    if (isset($_POST['edit_borrower'])) {
        $id = $_POST['Borrower_ID'];
        $name = trim($_POST['Name']);
        $contact = trim($_POST['Contact']);
        $address = trim($_POST['Address']);
        $course = trim($_POST['Course']);
        $section = trim($_POST['Section']);

        if (!empty($id) && !empty($name)) {
            $stmt = $conn->prepare("UPDATE borrower SET Name=?, Contact=?, Address=?, Course=?, Section=? WHERE Borrower_ID=?");
            $stmt->bind_param("sssssi", $name, $contact, $address, $course, $section, $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Borrower updated successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error updating borrower: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: borrower.php");
        exit;
    }

    if (isset($_POST['delete_borrower'])) {
        $id = $_POST['Borrower_ID'];
        
        $check = $conn->query("SELECT COUNT(*) as active FROM transaction WHERE Borrower_ID = $id AND Status = 'Ongoing'")->fetch_assoc();
        
        if ($check && $check['active'] > 0) {
            $_SESSION['msg'] = "Cannot delete: Borrower has active (ongoing) transactions.";
            $_SESSION['msg_type'] = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM borrower WHERE Borrower_ID=?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Borrower deleted successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error deleting borrower: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: borrower.php");
        exit;
    }
}

// =========================================================
// SEARCH & PAGINATION LOGIC
// =========================================================
$search = trim($_GET['search'] ?? '');
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Build the WHERE clause
$where_clause = "";
if (!empty($search)) {
    $safe_search = $conn->real_escape_string($search);
    $where_clause = " WHERE Name LIKE '%$safe_search%' OR Course LIKE '%$safe_search%' OR Section LIKE '%$safe_search%'";
}

$total_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM borrower" . $where_clause);
$total_rows = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_rows / $limit);

$query = "SELECT * FROM borrower" . $where_clause . " ORDER BY Borrower_ID DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);

$msg = $_SESSION['msg'] ?? '';
$msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['msg'], $_SESSION['msg_type']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowers | Library Management System</title>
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
            <a href="transaction.php">Transactions</a>
            <a href="books.php">Books</a>
            <a href="borrower.php" class="active">Borrowers</a>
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">Borrower List</h2>
            
            <!-- SEARCH FORM -->
            <form method="GET" style="display: flex; gap: 10px;">
                <input type="text" name="search" class="login-form" placeholder="Search name, course..." value="<?= e($search) ?>" style="width: 250px; padding: 8px 12px;">
                <button type="submit" class="btn btn-primary" style="padding: 8px 16px;">Search</button>
                <?php if(!empty($search)): ?>
                    <a href="borrower.php" class="btn btn-ghost" style="padding: 8px 16px; text-decoration: none;">Clear</a>
                <?php endif; ?>
            </form>

            <button class="add_button btn-primary btn-sm" style="padding: 10px 16px; font-size: 0.95rem;" id="openAddModal">Add Borrower</button>
        </div>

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
                        <th>Borrower ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Course</th>
                        <th>Section</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="6" class="empty">Error loading borrowers: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="6" class="empty">No borrowers found in the system.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= e($row['Borrower_ID']) ?></td>
                                <td><?= e($row['Name']) ?></td>
                                <td><?= e($row['Contact'] ?: '—') ?></td>
                                <td><?= e($row['Course'] ?: '—') ?></td>
                                <td><?= e($row['Section'] ?: '—') ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-ghost btn-sm open-edit-modal"
                                            data-id="<?= e($row['Borrower_ID']) ?>"
                                            data-name="<?= e($row['Name']) ?>"
                                            data-contact="<?= e($row['Contact']) ?>"
                                            data-address="<?= e($row['Address']) ?>"
                                            data-course="<?= e($row['Course']) ?>"
                                            data-section="<?= e($row['Section']) ?>"
                                        >Edit</button>

                                        <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to DELETE this borrower?');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="Borrower_ID" value="<?= e($row['Borrower_ID']) ?>">
                                            <button type="submit" name="delete_borrower" class="btn btn-danger btn-sm">Delete</button>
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
                <!-- Previous Button -->
                <a href="?page=<?= $page - 1 ?>" class="page-link <?= ($page <= 1) ? 'disabled' : '' ?>">&laquo; Prev</a>
                
                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="page-link <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <!-- Next Button -->
                <a href="?page=<?= $page + 1 ?>" class="page-link <?= ($page >= $total_pages) ? 'disabled' : '' ?>">Next &raquo;</a>
            </div>
            <?php endif; ?>

        <!-- ========== ADD MODAL ========== -->
        <div class="modal" id="addModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Add New Borrower</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Name <span style="color:red">*</span></p>
                    <input type="text" class="input-form" name="Name" required autocomplete="off">

                    <p>Contact Number</p>
                    <input type="text" class="input-form" name="Contact" autocomplete="off">

                    <p>Address</p>
                    <input type="text" class="input-form" name="Address" autocomplete="off">

                    <p>Course</p>
                    <input type="text" class="input-form" name="Course" autocomplete="off">

                    <p>Section</p>
                    <input type="text" class="input-form" name="Section" autocomplete="off">

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="add_borrower" class="btn btn-primary">Save Borrower</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== EDIT MODAL ========== -->
        <div class="modal" id="editModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit Borrower</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Borrower ID</p>
                    <input type="text" class="input-form" id="editBorrower_ID" name="Borrower_ID" readonly>

                    <p>Name <span style="color:red">*</span></p>
                    <input type="text" class="input-form" id="editName" name="Name" required autocomplete="off">

                    <p>Contact Number</p>
                    <input type="text" class="input-form" id="editContact" name="Contact" autocomplete="off">

                    <p>Address</p>
                    <input type="text" class="input-form" id="editAddress" name="Address" autocomplete="off">

                    <p>Course</p>
                    <input type="text" class="input-form" id="editCourse" name="Course" autocomplete="off">

                    <p>Section</p>
                    <input type="text" class="input-form" id="editSection" name="Section" autocomplete="off">

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="edit_borrower" class="btn btn-primary">Update Borrower</button>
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

        document.querySelectorAll('.open-edit-modal').forEach(btn => {
            btn.addEventListener('click', function () {
                const d = this.dataset;
                const modal = document.getElementById('editModal');
                if (!modal) return;

                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                };

                setVal('editBorrower_ID', d.id);
                setVal('editName',        d.name);
                setVal('editContact',     d.contact);
                setVal('editAddress',     d.address);
                setVal('editCourse',      d.course);
                setVal('editSection',     d.section);

                openModal('editModal');
            });
        });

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