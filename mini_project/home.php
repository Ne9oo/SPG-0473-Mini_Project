<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include 'conn.php';
$email = $_SESSION['email'];

// Fetch student info and program name
$sql = "SELECT s.*, p.program_name FROM student s JOIN program p ON s.program_id = p.program_id WHERE s.email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// Profile picture handling
$profilePic = !empty($student['profile_pic']) ? $student['profile_pic'] : 'uploads/default.png';

// Store program name
$programName = $student['program_name'] ?? 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Portal Dashboard</title>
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

        /* Sidebar */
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

        /* Topbar */
        .topbar {
            background: #fff;
            height: 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 25px;
            border-bottom: 1px solid #ddd;
            width: 100%;
        }

        .topbar h1 {
            font-size: 22px;
            color: #1e3d7b;
        }

        .topbar .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .topbar .user-info span {
            color: #333;
            font-weight: 500;
        }

        .user-info img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #1e3d7b;
        }

        .topbar .logout-btn {
            background: #e74c3c;
            color: #fff;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.3s;
        }

        .topbar .logout-btn:hover {
            background: #c0392b;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .content {
            padding: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.2s;
            cursor: pointer; /* Added cursor pointer to all cards */
        }

        .card:hover {
            transform: translateY(-4px);
        }

        .card i {
            font-size: 40px;
            color: #1e3d7b;
            margin-bottom: 10px;
        }

        .card h3 {
            color: #333;
            margin-bottom: 5px;
        }

        .card p {
            color: #555;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Student Portal</h2>
        <a href="home.php" class="active"><i class='bx bxs-dashboard'></i>Dashboard</a>
        <a href="course.php"><i class='bx bxs-graduation'></i>Academic</a>
        <a href="finance.php"><i class='bx bxs-wallet'></i>Finance</a>
        <a href="result.php"><i class='bx bxs-book-content'></i>Exam Result</a>
    </div>

    <div class="main-content">
        <div class="topbar">
            <h1>Dashboard</h1>
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($profilePic); ?>" alt="Profile Picture">
                <span>Welcome, <?php echo htmlspecialchars($student['full_name']); ?></span>
                <form method="POST" action="logout.php" style="display:inline;">
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>

        <div class="content">
            <div class="cards">
                <div class="card" onclick="window.location.href='profile.php'">
                    <i class='bx bxs-user-detail'></i>
                    <h3>My Profile</h3>
                    <p>View and update your personal information.</p>
                </div>
                
                <!-- NEW "View Lecturers" Card -->
                <div class="card" onclick="window.location.href='view_lecturer.php'">
                    <i class='bx bxs-user-voice'></i>
                    <h3>View Lecturers</h3>
                    <p>See lecturers and the courses they teach.</p>
                </div>
                
                <div class="card" onclick="window.location.href='announcements.php'">
                    <i class='bx bxs-megaphone'></i>
                    <h3>Announcements</h3>
                    <p>Stay updated with the latest campus news.</p>
                </div>
                <div class="card" onclick="window.location.href='result.php'">
                    <i class='bx bxs-report'></i>
                    <h3>Results</h3>
                    <p>Check your academic results and grades.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Removed the broken JavaScript -->

</body>
</html>