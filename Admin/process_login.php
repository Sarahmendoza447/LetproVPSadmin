<?php

    session_start();

    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $hash = trim($_POST['hash'] ?? '');

        $_SESSION['temp_email'] = $email;

        require_once '../db_connect.php';

        if (!$conn) {
            $_SESSION['login_error'] = "Connection failed: Database connection error";
            header("Location: ../index.php");
            exit();
        }

        // ADMIN LOGIN
        if (!empty($hash)) {
            $sql = "SELECT a.*, ad.* FROM account a
                    INNER JOIN admin ad ON a.accountid = ad.accountid
                    WHERE a.hash = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $hash);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $_SESSION['admin_id'] = $row['adminid'];
                $_SESSION['admin_accountid'] = $row['accountid'];
                $_SESSION['admin_name'] = $row['fname'] . " " . $row['mi'] . " " . $row['lname'];
                $_SESSION['admin_email'] = $row['email'];
                $_SESSION['user_type'] = 'admin';
                unset($_SESSION['temp_email']);
                header("Location: Admin_Dashboard.php");
                exit();
            } else {
                $_SESSION['login_error'] = "Invalid admin credentials";
                header("Location: ../index.php");
                exit();
            }
            $stmt->close();
        }

        if (empty($email) || empty($password)) {
            $_SESSION['login_error'] = "Please enter both email and password";
            header("Location: ../index.php");
            exit();
        }

        $sql = "SELECT * FROM account WHERE email = ? AND role = 'Admin'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows == 1) {
            $row = $result->fetch_assoc();
            // Check password against hash column only
            if (password_verify($password, $row['hash'])) {
                $admin_sql = "SELECT * FROM admin WHERE accountid = ?";
                $admin_stmt = $conn->prepare($admin_sql);
                $admin_stmt->bind_param("i", $row['accountid']);
                $admin_stmt->execute();
                $admin_result = $admin_stmt->get_result();
                if ($admin_result && $admin_result->num_rows == 1) {
                    $admin = $admin_result->fetch_assoc();
                    $_SESSION['admin_id'] = $admin['adminid'];
                    $_SESSION['admin_accountid'] = $admin['accountid'];
                    $_SESSION['admin_lname'] = $admin['lname'];
                    $_SESSION['admin_fname'] = $admin['fname'];
                    $_SESSION['admin_mi'] = $admin['mi'];
                    $_SESSION['admin_email'] = $row['email'];
                    $_SESSION['user_type'] = $row['role'];
                    unset($_SESSION['temp_email']);
                    header("Location: Admin_Dashboard.php");
                    exit();
                } 
                else {
                    $_SESSION['login_error'] = "Admin details not found.";
                    header("Location: ../index.php");
                    exit();
                }
            } 
            else {
                $_SESSION['login_error'] = "Invalid password";
                header("Location: ../index.php");
                exit();
            }
        } 
        else {
            $_SESSION['login_error'] = "Email not found or you don't have admin access";
            header("Location: ../index.php");
            exit();
        }

        $stmt->close();
        $conn->close();
    } else {
        header("Location: ../index.php");
        exit();
    }
?>

