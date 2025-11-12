<?php
session_start();

if (isset($_SESSION['email'])) {
    header("Location: home.php");
    exit();
}

include 'conn.php';
$message = "";

// Fetch programs for the dropdown
$programs = [];
$program_result = $conn->query("SELECT program_id, program_name FROM program");
if ($program_result->num_rows > 0) {
    while($row = $program_result->fetch_assoc()) {
        $programs[] = $row;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $program_id = $_POST['program_id'];

    if (!preg_match("/^[0-9]+$/", $phone)) {
        echo "<script>alert('Phone number must contain only numbers!');</script>";
        exit();
    }

    $sql = "INSERT INTO student (full_name, email, password, phone, address, dob, gender, program_id)
            VALUES ('$full_name', '$email', '$password', '$phone', '$address', '$dob', '$gender', '$program_id')";

    if ($conn->query($sql) === TRUE) {
        $message = "Registration successful! You can now login.";
    } else {
        $message = "Error: " . $conn->error;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Registration</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: linear-gradient(120deg, #a8edea, #fed6e3);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            background: #fff;
            width: 420px;
            border-radius: 12px;
            padding: 35px 40px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .container h1 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
        }

        .input-box {
            margin-bottom: 18px;
            position: relative;
        }

        .input-box input, .input-box select {
            width: 100%;
            padding: 10px 15px;
            border: 1.5px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }

        .input-box input:focus, .input-box select:focus {
            border-color: #6c63ff;
            outline: none;
        }

        .btn {
            width: 100%;
            padding: 10px;
            background: #6c63ff;
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn:hover {
            background: #554eea;
        }

        .login-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .login-link a {
            color: #6c63ff;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .message {
            text-align: center;
            color: green;
            font-weight: bold;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="container">
    <form method="POST" action="">
        <h1>Register</h1>

        <?php if (!empty($message)) echo "<p class='message'>$message</p>"; ?>

        <div class="input-box">
            <input type="text" name="full_name" placeholder="Full Name" required>
        </div>
        <div class="input-box">
            <input type="email" name="email" placeholder="Email" required>
        </div>
        <div class="input-box">
            <input type="password" name="password" placeholder="Password" required>
        </div>
        <div class="input-box">
            <input type="text" name="phone" placeholder="Phone Number" required>
        </div>
        <div class="input-box">
            <input type="text" name="address" placeholder="Address" required>
        </div>
        <div class="input-box">
            <input type="date" name="dob" required>
        </div>
        <div class="input-box">
            <select name="gender" required>
                <option value="" disabled selected>Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </div>
        <div class="input-box">
            <select name="program_id" required>
                <option value="" disabled selected>Select Program</option>
                <?php foreach ($programs as $program): ?>
                    <option value="<?php echo htmlspecialchars($program['program_id']); ?>">
                        <?php echo htmlspecialchars($program['program_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn">Register</button>

        <div class="login-link">
            <p>Already have an account? <a href="login.php">Login</a></p>
        </div>
    </form>
</div>

</body>
</html>