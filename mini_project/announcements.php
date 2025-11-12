<?php
session_start();
include_once 'conn.php'; // Your database connection

// 1. Check if student is logged in.
// We use 'email' as this was in your original student login logic.
if (!isset($_SESSION['email'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

$email = $_SESSION['email'];

// 2. Fetch student info for the sidebar (using prepared statement)
$student = null;
$stmt_student = $conn->prepare("SELECT full_name, profile_pic FROM student WHERE email = ?");
$stmt_student->bind_param("s", $email);
$stmt_student->execute();
$result_student = $stmt_student->get_result();
if ($result_student) {
    $student = $result_student->fetch_assoc();
}
$stmt_student->close();

// Fallback if student data is missing, but they are logged in
$student_name = $student['full_name'] ?? 'Student';
$profile_pic = $student['profile_pic'] ?? 'uploads/default.png';


// 3. Fetch all announcements
$announcements = [];
// We join with the admin table to show who posted it
$sql = "SELECT a.title, a.content, a.created_at, ad.full_name AS admin_name
        FROM announcements a
        JOIN admin ad ON a.admin_id = ad.admin_id
        ORDER BY a.created_at DESC"; // Newest posts first
        
$result_announcements = $conn->query($sql);
if ($result_announcements) {
    while($row = $result_announcements->fetch_assoc()) {
        $announcements[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* Shared Student Portal Styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background: #f5f6fa; }
        .sidebar { width: 250px; background: #1e3d7b; color: #fff; display: flex; flex-direction: column; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 22px; }
        .sidebar a { color: #fff; text-decoration: none; padding: 12px 20px; display: flex; align-items: center; transition: 0.3s; }
        .sidebar a i { margin-right: 10px; font-size: 20px; }
        .sidebar a:hover, .sidebar a.active { background: #2f4ea1; }
        
        .main-content { flex: 1; padding: 30px 40px; overflow-y: auto; }
        .main-content h1 { color: #1e3d7b; margin-bottom: 30px; }

        /* Announcement List Styles */
        .announcement-container {
            max-width: 900px;
        }
        .announcement-post {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            border: 1px solid #eee;
            overflow: hidden; /* To contain the header */
        }
        .post-header {
            padding: 20px 25px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        .post-header h2 {
            color: #1e3d7b;
            margin-bottom: 5px;
        }
        .post-meta {
            font-size: 13px;
            color: #777;
        }
        .post-meta strong {
            color: #555;
        }
        .post-content {
            padding: 25px;
            font-size: 15px;
            color: #333;
            line-height: 1.7;
            /* This next line ensures line breaks from the admin are shown */
            white-space: pre-wrap;
        }
        .no-announcements {
            text-align: center;
            padding: 40px;
            background: #fff;
            border-radius: 10px;
            color: #777;
            font-size: 16px;
        }
    </style>
</head>
<body>

<!-- Student Sidebar -->
<div class="sidebar">
    <h2>Student Portal</h2>
    <a href="home.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="course.php"><i class='bx bxs-graduation'></i>Academic</a>
    <a href="finance.php"><i class='bx bxs-wallet'></i>Finance</a>
    <a href="result.php"><i class='bx bxs-book-content'></i>Exam Result</a>
    <!-- Note: We'll make the "Announcements" card on home.php the main link,
         so no active link is needed here, but you could add one if you want. -->
</div>

<!-- Main Content Area -->
<div class="main-content">
    <h1>Announcements</h1>

    <div class="announcement-container">
        <?php if (empty($announcements)): ?>
            <div class="no-announcements">
                <i class='bx bxs-info-circle' style="font-size: 24px; margin-bottom: 10px;"></i>
                <p>There are no announcements at this time.</p>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $post): ?>
                <div class="announcement-post">
                    <div class="post-header">
                        <h2><?php echo htmlspecialchars($post['title']); ?></h2>
                        <div class="post-meta">
                            Posted by <strong><?php echo htmlspecialchars($post['admin_name']); ?></strong>
                            on <?php echo date('F j, Y \a\t g:i a', strtotime($post['created_at'])); ?>
                        </div>
                    </div>
                    <div class="post-content">
                        <?php 
                            // Using nl2br to convert newlines (from textarea) to <br> tags,
                            // and htmlspecialchars to prevent XSS attacks.
                            echo nl2br(htmlspecialchars($post['content'])); 
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
