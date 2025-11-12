<?php
session_start();
include 'conn.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];

// Fetch student info AND program name
$sql = "SELECT s.*, p.program_name FROM student s JOIN program p ON s.program_id = p.program_id WHERE s.email = '$email' LIMIT 1";
$result = $conn->query($sql);
$student = $result->fetch_assoc();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];

    // Handle image upload
    if (!empty($_FILES['profile_pic']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = uniqid() . "_" . basename($_FILES["profile_pic"]["name"]);
        $target_file = $target_dir . $file_name;
        move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file);
        $update_sql = "UPDATE student SET full_name='$full_name', phone='$phone', address='$address', dob='$dob', gender='$gender', profile_pic='$target_file' WHERE email='$email'";
    } else {
        $update_sql = "UPDATE student SET full_name='$full_name', phone='$phone', address='$address', dob='$dob', gender='$gender' WHERE email='$email'";
    }

    if ($conn->query($update_sql)) {
        echo "<script>alert('Profile updated successfully!'); window.location='profile.php';</script>";
    } else {
        echo "<script>alert('Error updating profile.');</script>";
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($current_password === $student['password']) {
        if ($new_password === $confirm_password) {
            $conn->query("UPDATE student SET password='$new_password' WHERE email='$email'");
            echo "<script>alert('Password changed successfully!'); window.location='profile.php';</script>";
        } else {
            echo "<script>alert('New passwords do not match!');</script>";
        }
    } else {
        echo "<script>alert('Current password is incorrect!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile</title>
<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        display: flex;
        height: 100vh;
        background: #f5f6fa;
    }

    /* MAIN DASHBOARD SIDEBAR */
    .sidebar {
        width: 250px;
        background: #1e3d7b;
        color: #fff;
        display: flex;
        flex-direction: column;
        padding-top: 20px;
    }

    .sidebar h2 {
        text-align: center;
        margin-bottom: 30px;
        font-size: 22px;
        letter-spacing: 1px;
    }

    .sidebar a {
        color: #fff;
        text-decoration: none;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        transition: 0.3s;
    }

    .sidebar a i {
        margin-right: 10px;
        font-size: 20px;
    }

    .sidebar a:hover, .sidebar a.active {
        background: #2f4ea1;
    }
    
    /* Submenu (hidden by default) */
    .submenu {
        display: none;
        background: #2f4ea1;
        padding-left: 30px;
        flex-direction: column;
    }

    .submenu a {
        padding: 8px 20px;
        font-size: 14px;
    }

    .submenu a:hover {
        background: #3d5ad1;
    }

    .show {
        display: flex;
    }

    /* PROFILE INNER SIDEBAR */
    .profile-sidebar {
        width: 260px;
        background: #e3e7ed;
        padding: 30px 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .profile-sidebar img {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #1e3d7b;
        margin-bottom: 10px;
    }

    .profile-sidebar h3 {
        color: #1e3d7b;
        font-size: 16px;
        text-align: center;
        margin-bottom: 5px;
        text-transform: uppercase;
    }
    
    /* NEW: Display Program Name */
    .profile-sidebar .program-name {
        font-size: 12px; 
        color: #777;
        margin-bottom: 15px;
        text-align: center;
    }

    .profile-sidebar p {
        font-size: 13px;
        color: #555;
        margin-bottom: 25px;
    }

    .profile-sidebar a {
        color: #1e3d7b;
        text-decoration: none;
        display: flex;
        align-items: center;
        width: 100%;
        padding: 10px 15px;
        border-radius: 6px;
        transition: background 0.3s;
        font-weight: 500;
    }

    .profile-sidebar a:hover, .profile-sidebar a.active {
        background: #cfd6e3;
    }

    .profile-sidebar a i {
        margin-right: 8px;
        font-size: 18px;
    }

    /* MAIN CONTENT */
    .main-content {
        flex: 1;
        padding: 40px 60px;
        background: #fff;
        overflow-y: auto;
    }

    h2 {
        color: #ffffffff;
        margin-bottom: 20px;
    }

    form {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px 40px;
    }

    label {
        font-weight: 500;
        color: #333;
    }

    input, select {
        width: 100%;
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 6px;
        margin-top: 5px;
        margin-bottom: 15px;
    }

    .btn-update {
        grid-column: span 2;
        justify-self: center;
        background: #1e3d7b;
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 16px;
    }

    .btn-update:hover {
        background: #2f4ea1;
    }

    #password-section {
        display: none;
    }
</style>
</head>
<body>

<div class="sidebar">
    <h2>Student Portal</h2>
    <a href="home.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="course.php"><i class='bx bxs-graduation'></i>Academic</a>
    <a href="finance.php"><i class='bx bxs-wallet'></i>Finance</a>
    <a href="result.php"><i class='bx bxs-book-content'></i>Exam Result</a>
</div>

<div class="profile-sidebar">
    <img src="<?php echo $student['profile_pic'] ? $student['profile_pic'] : 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'; ?>" alt="Profile Picture">
    <h3><?php echo strtoupper(htmlspecialchars($student['full_name'])); ?></h3>
    <p class="program-name"><?php echo htmlspecialchars($student['program_name'] ?? 'N/A'); ?></p> <p><?php echo htmlspecialchars($student['student_id'] ?? 'STUDENT ID'); ?></p>

    <a href="#" id="aboutBtn" class="active"><i class='bx bx-user'></i>About</a>
    <a href="#" id="passwordBtn"><i class='bx bx-lock'></i>Change Password</a>
</div>

<div class="main-content">
    <div id="profile-section">
        <h2>Personal Information</h2>
        <form method="POST" enctype="multipart/form-data">
            <div>
                <label>Profile Picture</label>
                <input type="file" name="profile_pic" accept="image/*">
            </div>

            <div>
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
            </div>

            <div>
                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>">
            </div>

            <div>
                <label>Address</label>
                <input type="text" name="address" value="<?php echo htmlspecialchars($student['address']); ?>">
            </div>

            <div>
                <label>Date of Birth</label>
                <input type="date" name="dob" value="<?php echo htmlspecialchars($student['dob']); ?>">
            </div>

            <div>
                <label>Gender</label>
                <select name="gender">
                    <option value="Male" <?php if ($student['gender'] == 'Male') echo 'selected'; ?>>Male</option>
                    <option value="Female" <?php if ($student['gender'] == 'Female') echo 'selected'; ?>>Female</option>
                    <option value="Other" <?php if ($student['gender'] == 'Other') echo 'selected'; ?>>Other</option>
                </select>
            </div>

            <button type="submit" name="update_profile" class="btn-update">Update Profile</button>
        </form>
    </div>

    <div id="password-section">
        <h2>Change Password</h2>
        <form method="POST">
            <div>
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>

            <div>
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>

            <div>
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>

            <button type="submit" name="change_password" class="btn-update">Change Password</button>
        </form>
    </div>
</div>

<script>
    const aboutBtn = document.getElementById('aboutBtn');
    const passwordBtn = document.getElementById('passwordBtn');
    const profileSection = document.getElementById('profile-section');
    const passwordSection = document.getElementById('password-section');

    aboutBtn.addEventListener('click', () => {
        profileSection.style.display = 'block';
        passwordSection.style.display = 'none';
        aboutBtn.classList.add('active');
        passwordBtn.classList.remove('active');
    });

    passwordBtn.addEventListener('click', () => {
        profileSection.style.display = 'none';
        passwordSection.style.display = 'block';
        passwordBtn.classList.add('active');
        aboutBtn.classList.remove('active');
    });

    // Toggle submenu on dashboard sidebar
    document.getElementById('academic-btn').addEventListener('click', function() {
        document.getElementById('academic-menu').classList.toggle('show');
    });
</script>

</body>
</html>