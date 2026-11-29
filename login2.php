<?php
session_start();

include('conn.php');

/* INITIAL ADMIN SETUP (runs once) */
$checkAdmin = mysqli_query($conn, 
    "SELECT 1 FROM login WHERE usertype = 'Admin' LIMIT 1"
);

if (mysqli_num_rows($checkAdmin) === 0) {
    mysqli_query($conn, "
        INSERT INTO login (username, userpass, usertype, usercreated_at)
        VALUES ('admin', 'admin123', 'Admin', NOW())
    ");
}

/* REGISTER BUTTON */
if (isset($_POST['register'])) {
    header("Location: register.php");
    exit();
}

/* LOGIN BUTTON */
if (isset($_POST['submit'])) {

    if (!empty($_POST['username']) && !empty($_POST['userpass'])) {

        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $userpass = mysqli_real_escape_string($conn, $_POST['userpass']);

        /* GET USER INCLUDING userID */
        $sql = "
            SELECT userID, username, usertype
            FROM login
            WHERE username = '$username'
              AND userpass = '$userpass'
            LIMIT 1
        ";

        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) === 1) {

            $row = mysqli_fetch_assoc($result);

            $_SESSION['username'] = $row['username'];
            $_SESSION['usertype'] = $row['usertype'];
            $_SESSION['userID']   = $row['userID']; 

            /* INSERT LOGIN RECORD */
            mysqli_query($conn, "
                INSERT INTO logrec (userID, login_at)
                VALUES ({$row['userID']}, NOW())
            ");

            /* REDIRECT BASED ON USERTYPE */
            if ($row['usertype'] === 'Admin') {
                header("Location: dashboard.php");
                exit();
            } else {
                header("Location: index.php");
                exit();
            }

        } else {
            echo "<script>alert('Incorrect username or password');</script>";
        }

    } else {
        echo "<script>alert('Please provide username and password');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Library Management System</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__ . '/css/style.css'); ?>">
</head>

<!-- Added inline background image styles here -->
<body class="login-body">

    <div class="login-wrapper">
        <!-- Right Side: Form (Removed the Left Branding side) -->
        <div class="login-form-container">
            <h2>Library Login</h2>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input class="login-form" type="text" name="username" placeholder="Enter your username" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input class="login-form" type="password" name="userpass" placeholder="Enter your password" required>
                </div>

                <div class="button-group">
                    <button class="button-login1 btn-primary" type="submit" name="submit">Log In</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>