<?php
session_start();
include_once 'conn.php'; 

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch all students and their program name
$students_sql = "SELECT s.student_id, s.full_name, s.email, p.program_name 
                 FROM student s
                 LEFT JOIN program p ON s.program_id = p.program_id
                 ORDER BY s.full_name ASC";
$students_result = $conn->query($students_sql);
$students = [];
if ($students_result) {
    while($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Student Results</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* Shared Admin Styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background: #f5f6fa; }
        .sidebar { width: 250px; background: #1e3d7b; color: #fff; display: flex; flex-direction: column; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 24px; }
        .sidebar a { color: #fff; text-decoration: none; padding: 12px 20px; display: flex; align-items: center; transition: 0.3s; }
        .sidebar a i { margin-right: 12px; font-size: 20px; }
        .sidebar a:hover, .sidebar a.active { background: #2f4ea1; }
        
        .main-content { flex: 1; padding: 30px 40px; overflow-y: auto; }
        .main-content h1 { color: #1e3d7b; margin-bottom: 30px; }
        
        /* Table Styles */
        .content-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }
        .content-table th, .content-table td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        .content-table th {
            background-color: #f8f9fa;
            color: #1e3d7b;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
        }
        .content-table tr:hover {
            background-color: #f9f9f9;
        }
        .content-table tr:last-child td {
            border-bottom: none;
        }
        .action-btn {
            background: #ffc107;
            color: #1e3d7b;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.3s;
        }
        .action-btn:hover {
            background: #ffca2c;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Portal</h2>
    <a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="manage_students.php"><i class='bx bxs-group'></i>Manage Students</a>
    <a href="manage_results.php" class="active"><i class='bx bxs-calculator'></i>Manage Results</a>
    <a href="admin_logout.php"><i class='bx bx-log-out'></i>Logout</a>
</div>

<div class="main-content">
    <h1>Manage Student Results</h1>
    
    <table class="content-table">
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Program</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #777;">No students found in the database.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                        <td><?php echo htmlspecialchars($student['program_name'] ?? 'N/A'); ?></td>
                        <td>
                            <a href="mark_entry.php?student_id=<?php echo $student['student_id']; ?>" class="action-btn">
                                <i class='bx bxs-edit' style="vertical-align: middle;"></i> Enter/View Marks
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>

