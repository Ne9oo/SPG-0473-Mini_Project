<?php
session_start();
include 'conn.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'];

// 1. Fetch student info and program ID (USING PREPARED STATEMENT)
$sql = "SELECT s.full_name, s.profile_pic, s.program_id, p.program_name 
        FROM student s 
        JOIN program p ON s.program_id = p.program_id 
        WHERE s.email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    exit("Error: Could not retrieve student data.");
}

$student_program_id = $student['program_id'];
$programName = $student['program_name'] ?? 'N/A';

// 2. Fetch courses for the student's program (USING PREPARED STATEMENT)
$courses_sql = "SELECT course_code, course_name, semester, credits 
                FROM course 
                WHERE program_id = ? 
                ORDER BY semester ASC, course_code ASC"; // Added secondary sort
$stmt_courses = $conn->prepare($courses_sql);
$stmt_courses->bind_param("i", $student_program_id);
$stmt_courses->execute();
$courses_result = $stmt_courses->get_result();

$courses_by_semester = [];
if ($courses_result->num_rows > 0) {
    while($course = $courses_result->fetch_assoc()) {
        $courses_by_semester[$course['semester']][] = $course;
    }
}
$stmt_courses->close();
$conn->close();

// Profile picture handling
$profilePic = !empty($student['profile_pic']) ? $student['profile_pic'] : 'uploads/default.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Course List</title>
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
        color: #fff; /* This ensures the sidebar title is white */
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

    /* MAIN CONTENT */
    .main-content {
        flex: 1; 
        padding: 40px 60px;
        background: #fff;
        overflow-y: auto;
    }

    .main-content h2 {
        color: #1e3d7b; /* Set back to the standard dark blue */
        margin-bottom: 20px;
    }
    
    .semester-section {
        margin-bottom: 30px;
        border: 1px solid #ccc;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        background: #fff; /* Ensure it's white */
    }
    
    .semester-section h3 {
        color: #2f4ea1;
        margin-bottom: 15px;
        border-bottom: 2px solid #2f4ea1;
        padding-bottom: 5px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: left; /* Left alignment for all cells */
    }

    th {
        background-color: #f2f2f2;
        color: #333;
    }

    /* Column Widths */
    .semester-section table th:nth-child(1),
    .semester-section table td:nth-child(1) {
        width: 15%; 
        min-width: 100px;
    }
    
    .semester-section table th:nth-child(3),
    .semester-section table td:nth-child(3) {
        width: 10%; 
        min-width: 80px;
        text-align: center; /* Center-align the credits */
    }
</style>
</head>
<body>

<!-- === UPDATED SIDEBAR === -->
<div class="sidebar">
    <h2>Student Portal</h2>
    <a href="home.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="course.php" class="active"><i class='bx bxs-graduation'></i>Academic</a>
    <a href="finance.php"><i class='bx bxs-wallet'></i>Finance</a>
    <a href="result.php"><i class='bx bxs-book-content'></i>Exam Result</a>
    <!-- "View Lecturers" link removed -->
</div>

<div class="main-content">
    <h2>Course List - <?php echo htmlspecialchars($programName); ?></h2>

    <?php if (empty($courses_by_semester)): ?>
        <p>There are no courses currently listed for your enrolled program.</p>
    <?php else: ?>
        <?php foreach ($courses_by_semester as $semester => $courses): ?>
            <div class="semester-section" id="semester-<?php echo htmlspecialchars($semester); ?>">
                <h3>Semester <?php echo htmlspecialchars($semester); ?></h3>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td style="text-align: center;"><?php echo htmlspecialchars($course['credits']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>