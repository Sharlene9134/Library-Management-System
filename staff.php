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
    
    // --- ADD STAFF ---
    if (isset($_POST['add_staff'])) {
        $name = trim($_POST['Name']);
        $contact = trim($_POST['Contact']);
        $address = trim($_POST['Address']);
        $designation = trim($_POST['Designation']);
        $status = $_POST['status'];

        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO staff (Name, Contact, Address, Designation, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $contact, $address, $designation, $status);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Staff member added successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error adding staff: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: staff.php");
        exit;
    }

    // --- EDIT STAFF ---
    if (isset($_POST['edit_staff'])) {
        $id = $_POST['Staff_ID'];
        $name = trim($_POST['Name']);
        $contact = trim($_POST['Contact']);
        $address = trim($_POST['Address']);
        $designation = trim($_POST['Designation']);
        $status = $_POST['status'];

        if (!empty($id) && !empty($name)) {
            $stmt = $conn->prepare("UPDATE staff SET Name=?, Contact=?, Address=?, Designation=?, status=? WHERE Staff_ID=?");
            $stmt->bind_param("sssssi", $name, $contact, $address, $designation, $status, $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Staff member updated successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error updating staff: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: staff.php");
        exit;
    }

    // --- DELETE STAFF ---
    if (isset($_POST['delete_staff'])) {
        $id = $_POST['Staff_ID'];
        
        // Check if staff member is tied to any transactions
        $check = $conn->query("SELECT COUNT(*) as tx_count FROM transaction WHERE Borrowed_Staff_ID = $id OR Returned_Staff_ID = $id")->fetch_assoc();
        
        if ($check && $check['tx_count'] > 0) {
            $_SESSION['msg'] = "Cannot delete: This staff member is tied to existing transactions. Consider marking them as 'Inactive' instead.";
            $_SESSION['msg_type'] = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM staff WHERE Staff_ID=?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['msg'] = "Staff member deleted successfully!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['msg'] = "Error deleting staff: " . $conn->error;
                $_SESSION['msg_type'] = "danger";
            }
            $stmt->close();
        }
        header("Location: staff.php");
        exit;
    }
}

// ---- Fetch Staff for Table ----
$query = "SELECT * FROM staff ORDER BY Staff_ID DESC";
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
    <title>Staff | Library Management System</title>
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
            <a href="staff.php" class="active">Staff</a>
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
            <h2 style="margin: 0;">Staff List</h2>
            <button class="add_button btn-primary btn-sm" style="padding: 10px 16px; font-size: 0.95rem;" id="openAddModal">Add Staff</button>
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
                        <th>Staff ID</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$result): ?>
                        <tr><td colspan="6" class="empty">Error loading staff: <?= e(mysqli_error($conn)) ?></td></tr>
                    <?php elseif (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="6" class="empty">No staff members found in the system.</td></tr>
                    <?php else: ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): 
                            $badgeClass = $row['status'] === 'Active' ? 'badge-success' : 'badge-inactive';
                        ?>
                            <tr>
                                <td><?= e($row['Staff_ID']) ?></td>
                                <td><?= e($row['Name']) ?></td>
                                <td><?= e($row['Designation'] ?: '—') ?></td>
                                <td><?= e($row['Contact'] ?: '—') ?></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($row['status']) ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- EDIT BUTTON -->
                                        <button type="button" class="btn btn-ghost btn-sm open-edit-modal"
                                            data-id="<?= e($row['Staff_ID']) ?>"
                                            data-name="<?= e($row['Name']) ?>"
                                            data-contact="<?= e($row['Contact']) ?>"
                                            data-address="<?= e($row['Address']) ?>"
                                            data-designation="<?= e($row['Designation']) ?>"
                                            data-status="<?= e($row['status']) ?>"
                                        >Edit</button>

                                        <!-- DELETE BUTTON -->
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to DELETE this staff member?');">
                                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="Staff_ID" value="<?= e($row['Staff_ID']) ?>">
                                            <button type="submit" name="delete_staff" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ========== ADD MODAL ========== -->
        <div class="modal" id="addModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Add New Staff</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Name <span style="color:red">*</span></p>
                    <input type="text" class="input-form" name="Name" required autocomplete="off">

                    <p>Designation</p>
                    <input type="text" class="input-form" name="Designation" placeholder="e.g. Librarian, Assistant" autocomplete="off">

                    <p>Contact Number</p>
                    <input type="text" class="input-form" name="Contact" autocomplete="off">

                    <p>Address</p>
                    <input type="text" class="input-form" name="Address" autocomplete="off">

                    <p>Status</p>
                    <select class="input-form" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="add_staff" class="btn btn-primary">Save Staff</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========== EDIT MODAL ========== -->
        <div class="modal" id="editModal">
            <div class="modal-inner">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit Staff</h2>
                <form method="POST">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    
                    <p>Staff ID</p>
                    <input type="text" class="input-form" id="editStaff_ID" name="Staff_ID" readonly>

                    <p>Name <span style="color:red">*</span></p>
                    <input type="text" class="input-form" id="editName" name="Name" required autocomplete="off">

                    <p>Designation</p>
                    <input type="text" class="input-form" id="editDesignation" name="Designation" autocomplete="off">

                    <p>Contact Number</p>
                    <input type="text" class="input-form" id="editContact" name="Contact" autocomplete="off">

                    <p>Address</p>
                    <input type="text" class="input-form" id="editAddress" name="Address" autocomplete="off">

                    <p>Status</p>
                    <select class="input-form" id="editStatus" name="status" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" name="edit_staff" class="btn btn-primary">Update Staff</button>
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

                setVal('editStaff_ID',    d.id);
                setVal('editName',        d.name);
                setVal('editContact',     d.contact);
                setVal('editAddress',     d.address);
                setVal('editDesignation', d.designation);
                setVal('editStatus',      d.status);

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