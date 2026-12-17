<?php
session_start();
include 'conn.php';

// Auth Guard
if (!isset($_SESSION['userID'])) {
    header("Location: login2.php");
    exit();
}

$isAdmin = (isset($_SESSION['usertype']) && $_SESSION['usertype'] === 'Admin');

function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$userID = $_SESSION['userID'];
$msg = '';
$msg_type = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : NULL;
    $address = trim($_POST['address']);
    $contact = trim($_POST['contact']);
    $position = trim($_POST['position']);
    
    $stmt = $conn->prepare("SELECT userpass, profile_pic FROM login WHERE userID = ?");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $current_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $current_pic = $current_data['profile_pic'];
    $current_pass = $current_data['userpass'];
    $update_password = false;
    $new_password = $current_pass;

    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = $_FILES['profile_pic']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = "user_" . $userID . "_" . time() . "." . $fileExtension;
            $uploadFileDir = './profile/';
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                if ($current_pic !== 'default.png' && file_exists($uploadFileDir . $current_pic)) {
                    unlink($uploadFileDir . $current_pic);
                }
                $current_pic = $newFileName;
            } else {
                $msg = "Error moving the uploaded file. Check folder permissions.";
                $msg_type = "danger";
            }
        } else {
            $msg = "Invalid file type. Please upload JPG, PNG, or GIF.";
            $msg_type = "danger";
        }
    }

    $new_pass = trim($_POST['new_password']);
    $confirm_pass = trim($_POST['confirm_password']);

    if (!empty($new_pass) || !empty($confirm_pass)) {
        if ($new_pass === $confirm_pass) {
            if (!empty($new_pass)) {
                $update_password = true;
                $new_password = $new_pass;
            }
        } else {
            $msg = "Passwords do not match!";
            $msg_type = "danger";
        }
    }

    if (empty($msg)) {
        if ($update_password) {
            $stmt = $conn->prepare("UPDATE login SET full_name=?, age=?, address=?, contact=?, position=?, profile_pic=?, userpass=? WHERE userID=?");
            $stmt->bind_param("sisssssi", $full_name, $age, $address, $contact, $position, $current_pic, $new_password, $userID);
        } else {
            $stmt = $conn->prepare("UPDATE login SET full_name=?, age=?, address=?, contact=?, position=?, profile_pic=? WHERE userID=?");
            $stmt->bind_param("sissssi", $full_name, $age, $address, $contact, $position, $current_pic, $userID);
        }

        if ($stmt->execute()) {
            $msg = "Profile updated successfully!";
            $msg_type = "success";
        } else {
            $msg = "Error updating profile: " . $conn->error;
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT * FROM login WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Library System</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>">
    <style>
        /* New Split Layout */
        .profile-card {
            background: #fff;
            max-width: 750px;
            margin: 20px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border-top: 5px solid #0a6e52;
        }

        .profile-content {
            display: flex;
            gap: 40px;
            align-items: flex-start;
        }

        /* Left Side: Image, Name, Role */
        .profile-left {
            text-align: center;
            width: 200px;
        }

        .profile-left img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #f3f4f6;
            margin-bottom: 15px;
        }

        .profile-left h2 {
            margin: 0;
            color: #1f2a37;
            font-size: 1.4rem;
        }

        .profile-left .role {
            color: #6b7280;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 5px;
        }

        /* Right Side: Information List */
        .profile-right {
            flex: 1;
            padding-top: 10px;
            padding-left: 40px;
            border-left: 1px solid #e5e7eb;
        }

        .profile-info-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed #e5e7eb;
        }

        .profile-info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #4b5563;
            font-size: 0.95rem;
        }

        .info-val {
            color: #1f2a37;
            font-weight: 500;
            font-size: 0.95rem;
            text-align: right;
        }

        /* Bottom Edit Button */
        .profile-footer {
            margin-top: 30px;
            text-align: right;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
    </style>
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
            <a href="borrower.php">Borrowers</a>
            <a href="staff.php">Staff</a>
            <a href="reports.php">Reports</a>
            <a href="archives.php">Archives</a>
            <?php if ($isAdmin): ?>
                <a href="admindisplay.php">User Management</a>
            <?php endif; ?>
            <a href="profile.php" class="active">My Profile</a>
            <a href="login2.php" class="logout-btn">Logout</a>
        </nav>
    </aside>

    <main>
        <h2 style="max-width: 750px; margin: 0 auto 20px;">My Profile</h2>

        <?php if ($msg): ?>
            <div class="alert" style="max-width: 750px; margin: 0 auto 20px; padding: 12px; border-radius: 6px; font-weight: 600; 
                background-color: <?= $msg_type === 'success' ? '#d1fae5' : '#fee2e2' ?>; 
                color: <?= $msg_type === 'success' ? '#065f46' : '#991b1b' ?>;">
                <?= e($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-content">
                
                <!-- LEFT SIDE -->
                <div class="profile-left">
                    <img src="profile/<?= e($user['profile_pic'] ?: 'default.png') ?>" alt="Profile Picture">
                    <h2><?= e($user['full_name'] ?: $user['username']) ?></h2>
                    <div class="role"><?= e($user['usertype']) ?><?= $user['position'] ? ' • ' . e($user['position']) : '' ?></div>
                </div>

                <!-- RIGHT SIDE -->
                <div class="profile-right">
                    <div class="profile-info-item">
                        <div class="info-label">Age</div>
                        <div class="info-val"><?= e($user['age'] ?: '—') ?></div>
                    </div>
                    <div class="profile-info-item">
                        <div class="info-label">Contact Number</div>
                        <div class="info-val"><?= e($user['contact'] ?: '—') ?></div>
                    </div>
                    <div class="profile-info-item">
                        <div class="info-label">Address</div>
                        <div class="info-val"><?= e($user['address'] ?: '—') ?></div>
                    </div>
                </div>

            </div>

            <!-- BOTTOM EDIT BUTTON -->
            <div class="profile-footer">
                <button class="btn btn-primary" id="openEditModal" style="padding: 10px 24px;">Edit Profile</button>
            </div>
        </div>

        <!-- ========== EDIT PROFILE MODAL ========== -->
        <div class="modal" id="editProfileModal">
            <div class="modal-inner" style="max-width: 600px;">
                <span class="close-btn" data-close>&times;</span>
                <h2>Edit Profile</h2>
                <form method="POST" enctype="multipart/form-data">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <p>Full Name</p>
                            <input type="text" name="full_name" class="input-form" value="<?= e($user['full_name']) ?>">
                        </div>
                        <div>
                            <p>Age</p>
                            <input type="number" name="age" class="input-form" value="<?= e($user['age']) ?>">
                        </div>
                        <div>
                            <p>Contact Number</p>
                            <input type="text" name="contact" class="input-form" value="<?= e($user['contact']) ?>">
                        </div>
                        <div>
                            <p>Position</p>
                            <input type="text" name="position" class="input-form" value="<?= e($user['position']) ?>">
                        </div>
                    </div>
                    
                    <p>Address</p>
                    <input type="text" name="address" class="input-form" value="<?= e($user['address']) ?>">

                    <p>Update Profile Picture</p>
                    <input type="file" name="profile_pic" accept="image/*" class="input-form" style="padding: 8px;">

                    <hr style="border: none; border-top: 1px dashed #e5e7eb; margin: 20px 0;">
                    
                    <p style="text-transform:none; letter-spacing:0; font-size:.9rem; color:#374151; margin-bottom: 10px;">
                        Fill in the fields below <strong>only if you want to change your password</strong>.
                    </p>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <p>New Password</p>
                            <input type="password" name="new_password" class="input-form" placeholder="Leave blank to keep current">
                        </div>
                        <div>
                            <p>Confirm Password</p>
                            <input type="password" name="confirm_password" class="input-form" placeholder="Re-type new password">
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        const modal = document.getElementById('editProfileModal');
        const openBtn = document.getElementById('openEditModal');
        const closeBtns = document.querySelectorAll('[data-close]');

        openBtn.addEventListener('click', () => modal.classList.add('open'));
        closeBtns.forEach(btn => btn.addEventListener('click', () => modal.classList.remove('open')));
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('open');
        });
    </script>
</body>
</html>