<?php
session_start();

// If the admin session is NOT set, redirect them back to the login page
if (!isset($_SESSION['admin_username'])) {
    header("Location: admin_login.php");
    exit();
}

include 'conn.php'; 

// Fetch the username from the session
$admin_username = $_SESSION['admin_username'];

// Fetch total student count
$student_count_sql = "SELECT COUNT(*) AS total_students FROM student";
$student_result = $conn->query($student_count_sql);
$total_students = $student_result ? $student_result->fetch_assoc()['total_students'] : 0;

// Fetch total program count (kept for the System Overview panel)
$program_count_sql = "SELECT COUNT(*) AS total_programs FROM program";
$program_result = $conn->query($program_count_sql);
$total_programs = $program_result ? $program_result->fetch_assoc()['total_programs'] : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* General Styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background: #f5f6fa; } 
        
        /* Sidebar Styling */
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
            font-size: 24px; 
            letter-spacing: 1px; 
            font-weight: 700;
        }
        .sidebar a { 
            color: #fff; 
            text-decoration: none; 
            padding: 12px 20px; 
            display: flex; 
            align-items: center; 
            transition: 0.3s; 
            font-size: 16px;
        }
        .sidebar a i { 
            margin-right: 12px; 
            font-size: 20px; 
        }
        .sidebar a:hover, .sidebar a.active { 
            background: #2f4ea1; 
            padding-left: 20px; 
        }

        /* Main Content */
        .main-content { 
            flex: 1; 
            padding: 30px 40px; 
            overflow-y: auto; 
            background: #f5f6fa;
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #1e3d7b;
            font-size: 28px;
            font-weight: 700;
        }
        .header .user-info {
            font-size: 14px;
            color: #555;
            background: #fff;
            padding: 8px 15px;
            border-radius: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .header .user-info strong {
            color: #1e3d7b;
        }

        /* Quick Actions Grid */
        .quick-actions {
            /* This property ensures the three remaining cards spread nicely */
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px;
            margin-bottom: 30px;
        }
        .action-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            text-decoration: none;
            color: #333;
            border: 1px solid #eee;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(30, 61, 123, 0.1);
        }
        .action-card i {
            font-size: 36px;
            padding: 15px;
            border-radius: 50%;
            margin-bottom: 15px;
            color: #fff;
        }
        .action-card h3 {
            font-size: 16px;
            font-weight: 600;
            color: #1e3d7b;
        }
        /* Card-specific colors */
        .action-card.students i { background: #3498db; }
        .action-card.results i { background: #2ecc71; }
        /* Removed .action-card.programs */
        .action-card.announcements i { background: #e74c3c; } 

        /* Dashboard Panels */
        .panels-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .panel {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #eee;
        }
        .panel h2 {
            font-size: 18px;
            color: #1e3d7b;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        /* Stats Overview Panel */
        .stats-overview {
            display: flex;
            justify-content: space-around;
        }
        .stat-item {
            text-align: center;
        }
        .stat-item i {
            font-size: 28px;
            color: #1e3d7b;
        }
        .stat-item .value {
            font-size: 32px;
            font-weight: 700;
            color: #1e3d7b;
            margin: 5px 0;
        }
        .stat-item .label {
            font-size: 14px;
            color: #777;
        }

        /* Activity Feed Panel (Mockup) */
        .activity-feed ul {
            list-style: none;
        }
        .activity-feed li {
            padding: 12px 0;
            border-bottom: 1px dashed #eee;
            display: flex;
            align-items: center;
        }
        .activity-feed li:last-child {
            border-bottom: none;
        }
        .activity-feed i {
            font-size: 18px;
            margin-right: 15px;
            color: #3498db;
        }
        .activity-feed p {
            font-size: 14px;
            color: #555;
        }
        .activity-feed .time {
            font-size: 12px;
            color: #aaa;
            margin-left: auto;
        }

        /* Mobile Adjustments */
        @media (max-width: 992px) {
            .panels-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .sidebar { 
                width: 100%; 
                height: auto; 
                position: relative; 
            }
            .main-content { 
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar: Updated links to match the previous request -->
<div class="sidebar">
    <h2>Admin Portal</h2>
    <a href="admin_dashboard.php" class="active"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="manage_students.php"><i class='bx bxs-group'></i>Manage Students</a>
    <a href="manage_results.php"><i class='bx bxs-calculator'></i>Manage Results</a>
    <a href="admin_logout.php"><i class='bx bx-log-out'></i>Logout</a>
</div>

<div class="main-content">
    <div class="header">
        <h1>Dashboard</h1>
        <div class="user-info">Logged in as: <strong><?php echo htmlspecialchars($admin_username); ?></strong></div>
    </div>
    
    <!-- Quick Actions (View Programs card removed) -->
    <div class="quick-actions">
        <a href="manage_students.php" class="action-card students">
            <i class='bx bxs-group'></i>
            <h3>Manage Students</h3>
        </a>
        <a href="manage_results.php" class="action-card results">
            <i class='bx bxs-calculator'></i>
            <h3>Manage Results</h3>
        </a>
        <a href="manage_announcements.php" class="action-card announcements">
            <i class='bx bxs-megaphone'></i>
            <h3>Make Announcement</h3>
        </a>
    </div>

    <!-- Main Panels -->
    <div class="panels-grid">
        
        <!-- Left Panel: Stats & Overview -->
        <div class="panel">
            <h2>System Overview</h2>
            <div class="stats-overview">
                <div class="stat-item">
                    <i class='bx bxs-user-detail'></i>
                    <p class="value"><?php echo $total_students; ?></p>
                    <span class="label">Total Students</span>
                </div>
                <div class="stat-item">
                    <i class='bx bxs-book-content'></i>
                    <p class="value"><?php echo $total_programs; ?></p>
                    <span class="label">Total Programs</span>
                </div>
                <div class="stat-item">
                    <i class='bx bxs-check-square'></i>
                    <p class="value">0</p>
                    <span class="label">Results Pending</span>
                </div>
            </div>
            <!-- Placeholder for a chart -->
            <div style="height: 150px; background: #f9f9f9; border-radius: 8px; margin-top: 30px; display: flex; align-items: center; justify-content: center; color: #aaa;">
                Student Enrollment Chart (Placeholder)
            </div>
        </div>

        <!-- Right Panel: Activity Feed -->
        <div class="panel">
            <h2>Recent Activity</h2>
            <div class="activity-feed">
                <ul>
                    <li>
                        <i class='bx bx-log-in' style="color: #2ecc71;"></i>
                        <p><strong>You</strong> logged in</p>
                        <span class="time">Just now</span>
                    </li>
                    <li>
                        <i class='bx bx-user-plus' style="color: #3498db;"></i>
                        <p>New student registered (Jane Doe)</p>
                        <span class="time">15m ago</span>
                    </li>
                    <li>
                        <i class='bx bx-edit' style="color: #f1c40f;"></i>
                        <p>Marks updated for <strong>John Smith</strong></p>
                        <span class="time">1h ago</span>
                    </li>
                    <li>
                        <i class='bx bx-error' style="color: #e74c3c;"></i>
                        <p>Failed login attempt</p>
                        <span class="time">3h ago</span>
                    </li>
                </ul>
            </div>
        </div>

    </div>

</div>

</body>
</html>