<?php
session_start();
include('conn.php');

// Auth guard - Admin only
if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'Admin') {
    header("Location: login2.php"); 
    exit();
}

$isAdmin = true; // We already verified above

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
    
    // --- ADD USER ---
    if (isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $userpass = trim($_POST['userpass']);
        $usertype = $_POST['usertype'];

        if (!empty($username) && !empty($userpass)) {
            // Check if username already exists
            $check = $conn->prepare("SELECT userID FROM login WHERE username=?");
            $check->bind_param("s", $username);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $_SESSION['msg'] = "Error: Username '$username' already exists.";
                $_SESSION['msg_type'] = "danger";
            } else {
                $stmt = $conn->prepare("INSERT INTO login (username, userpass, usertype) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $userpass, $usertype);
                
                if ($stmt->execute()) {
                    $_SESSION['msg'] = "User account created successfully!";
                    $_SESSION['msg_type'] = "success";
                } else {
                    $_SESSION['msg'] = "Error creating user: " . $conn->error;
                    $_SESSION['msg_type'] = "danger";
                }
                $stmt->close();
            }
            $check->close();
        }
        header("Location: admindisplay.php");
        exit;
    }

    // --- EDIT USER ---
    if (isset($_POST['edit_submit'])) {
        $userID = $_POST['userID'];
        $username = trim($_POST['username']);
        $userpass = trim($_POST['userpass']);
        $usertype = $_POST['usertype'];

        // Prevent admin from demoting themselves and locking themselves out
        if ($userID == $_SESSION['userID'] && $usertype !== 'Admin') {
            $_SESSION['msg'] = "Error: You cannot remove your own Admin privileges.";
            $_SESSION['msg_type'] = "danger";
        } else {
            $stmt = $conn->prepare("UPDATE login SET username=?, userpass=?, usertype=? WHERE userID=?");
            $stmt->bind_param("sssi", $username, $userpass, $usertype, $userID);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "User updated successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error updating user: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: admindisplay.php");
        exit;
    }

    // --- DELETE USER ---
    if (isset($_POST['delete_user'])) {
        $userID = $_POST['userID'];
        
        if ($userID == $_SESSION['userID']) {
            $_SESSION['msg'] = "Error: You cannot delete your own account.";
            $_SESSION['msg_type'] = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM login WHERE userID=?");
            $stmt->bind_param("i", $userID);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "User account deleted successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error deleting user: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: admindisplay.php");
        exit;
    }
}

// ---- Fetch Users for Table ----
$query = "SELECT * FROM login ORDER BY userID ASC";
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
    <title>User Management | Library Management System</title>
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
                <a href="admindisplay.php" class="active">User Management</a>
            <?php endif; ?>
            <a href="profile.php">My Profile</a>
            <a href="login2.php" class="logout-btn">Logout</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="margin: 0;">User Management</h2>
            <button class="add_button btn-primary btn-sm" style="padding: 10px 16px; font-size: 0.95rem;" id="openAddModal">Add User</button>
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
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Role</th>
                        <th>Date Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="6" class="empty">Error loading users: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="6" class="empty">No users found.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            // Changed 'badge-info' to 'badge-success' so Staff gets a green pill
                            $badgeClass = $row['usertype'] === 'Admin' ? 'badge-overdue' : 'badge-success';
                        ?>
                            <tr>
                                <td><?= e($row['userID']) ?></td>
                                <td><strong><?= e($row['username']) ?></strong></td>
                                <td><?= e($row['userpass']) ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($row['usertype']) ?></span></td>
                                <td><?= e(date('M d, Y', strtotime($row['usercreated_at']))) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- EDIT BUTTON -->
                                        <button type="button" class="btn btn-ghost btn-sm open-edit-modal"
                                            data-id="<?= e($row['userID']) ?>"
                                            data-username="<?= e($row['username']) ?>"
                                            data-userpass="<?= e($row['userpass']) ?>"
                                            data-usertype="<?= e($row['usertype']) ?>"
                                        >Edit</button>

                                        <!-- DELETE BUTTON -->
                                        <?php if ($row['userID'] != $_SESSION['userID']): ?>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to DELETE this user account?');">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="userID" value="<?= e($row['userID']) ?>">
                                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 0.75rem; color: #9ca3af; font-style: italic;">Current User</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ========== ADD USER MODAL ========== -->
        <div class="modal" id="addModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Add New User</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Username <span style="color:red">*</span></p>
                    <input type="text" class="input-form" name="username" required autocomplete="off">

                    <p>Password <span style="color:red">*</span></p>
                    <input type="text" class="input-form" name="userpass" required autocomplete="off">

                    <p>Role</p>
                    <select class="input-form" name="usertype" required>
                        <option value="Staff">Staff</option>
                        <option value="Admin">Admin</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="add_user" class="btn btn-primary">Save User</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== EDIT USER MODAL ========== -->
        <div class="modal" id="editModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit User</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>User ID</p>
                    <input type="text" class="input-form" id="edituserID" name="userID" readonly>

                    <p>Username <span style="color:red">*</span></p>
                    <input type="text" class="input-form" id="editusername" name="username" required autocomplete="off">

                    <p>Password <span style="color:red">*</span></p>
                    <input type="text" class="input-form" id="edituserpass" name="userpass" required autocomplete="off">

                    <p>Role</p>
                    <select class="input-form" id="editusertype" name="usertype" required>
                        <option value="Staff">Staff</option>
                        <option value="Admin">Admin</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="edit_submit" class="btn btn-primary">Update User</button>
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

                setVal('edituserID',   d.id);
                setVal('editusername', d.username);
                setVal('edituserpass', d.userpass);
                setVal('editusertype', d.usertype);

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