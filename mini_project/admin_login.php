<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['admin_username'])) {
    header("Location: admin_dashboard.php");
    exit();
}

include 'conn.php'; // Database connection

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Select admin details based on the provided username
    $sql = "SELECT admin_id, password FROM admin WHERE username = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        // 's' means the variable is a string
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            
            if ($admin['password'] === $password) { 
                // Authentication successful
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_username'] = $username;
                
                // Redirect to the dashboard
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
        $stmt->close();
    } else {
        $error = "Database query preparation failed.";
    }
}

// HTML Structure
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: linear-gradient(135deg, #1e3d7b, #3c65b5); }
        
        .login-container {
            width: 380px;
            padding: 40px;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
        }
        .login-container h2 {
            font-size: 28px;
            color: #1e3d7b;
            margin-bottom: 30px;
            font-weight: 700;
        }
        .input-box {
            position: relative;
            width: 100%;
            height: 50px;
            margin: 30px 0;
        }
        .input-box input {
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            border-bottom: 2px solid #ccc;
            padding: 0 35px 0 5px;
            font-size: 16px;
            color: #333;
            transition: border-bottom 0.3s;
        }
        .input-box input:focus,
        .input-box input:valid {
            border-bottom: 2px solid #1e3d7b;
        }
        .input-box label {
            position: absolute;
            top: 50%;
            left: 5px;
            transform: translateY(-50%);
            font-size: 16px;
            color: #777;
            pointer-events: none;
            transition: 0.3s;
        }
        .input-box input:focus ~ label,
        .input-box input:valid ~ label {
            top: -5px;
            font-size: 12px;
            color: #1e3d7b;
        }
        .input-box i {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: #777;
        }

        .btn {
            width: 100%;
            height: 45px;
            background: #1e3d7b;
            border: none;
            outline: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            color: #fff;
            font-weight: 600;
            transition: 0.3s;
            margin-top: 15px;
        }
        .btn:hover {
            background: #2f56a0;
        }
        .error {
            color: #e74c3c;
            margin-bottom: 15px;
            font-size: 14px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <form method="POST" action="admin_login.php">
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="input-box">
                <input type="text" name="username" required autocomplete="username">
                <label>Username</label>
                <i class='bx bxs-user'></i>
            </div>
            <div class="input-box">
                <input type="password" name="password" required autocomplete="current-password">
                <label>Password</label>
                <i class='bx bxs-lock-alt'></i>
            </div>
            
            <button type="submit" class="btn">Login</button>
        </form>
    </div>
</body>
</html>
