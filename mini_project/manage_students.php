<?php
session_start();
include 'conn.php'; 

// 1. Check if Admin is logged in 
if (!isset($_SESSION['admin_username'])) {
    // Redirect to admin_login.php if not authenticated
    header("Location: admin_login.php"); 
    exit();
}

$message = '';
$error = '';

// Handle GET Request (Delete Student)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $student_id_to_delete = $_GET['id'];
    
    // 1. Delete student from the 'student' table
    $stmt_delete = $conn->prepare("DELETE FROM student WHERE student_id = ?");
    $stmt_delete->bind_param("i", $student_id_to_delete);
    
    if ($stmt_delete->execute()) {
        $message = "Student (ID: $student_id_to_delete) deleted successfully!";
    } else {
        // Handle common foreign key constraint error (if results still exist)
        if ($conn->errno == 1451) {
            $error = "Error: Cannot delete student (ID: $student_id_to_delete) because they have existing **exam results**. Please delete those results first via Manage Results, or ensure the database is configured to cascade delete.";
        } else {
            $error = "Error deleting student: " . $stmt_delete->error;
        }
    }
    $stmt_delete->close();
}


// 2. Fetch all students with their program names
// Use LEFT JOIN in case a student does not have an assigned program_id
$stmt = $conn->prepare("
    SELECT s.student_id, s.full_name, s.email, s.phone, p.program_name 
    FROM student s
    LEFT JOIN program p ON s.program_id = p.program_id
    ORDER BY s.student_id ASC
");
$stmt->execute();
$result = $stmt->get_result();
$students = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Close connection if no more database operations are needed
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <!-- Use Boxicons for consistent icon style -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* General Styles - Consistent with Admin Portal Design */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background: #f5f6fa; } 
        
        /* Sidebar Styling */
        .sidebar { 
            width: 250px; 
            background: #1e3d7b; /* Dark Blue */
            color: #fff; 
            display: flex; 
            flex-direction: column; 
            padding-top: 20px; 
            height: 100vh;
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
            background: #2f4ea1; /* Lighter Blue on hover/active */
            padding-left: 25px; /* Subtle movement */
        }
        /* Removed the specific style pushing Logout down to the bottom */

        /* Main Content */
        .main-content { 
            flex: 1; 
            padding: 30px 40px; 
            overflow-y: auto; 
        }
        
        .main-content h1 {
            color: #1e3d7b;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
        }

        /* Messages */
        .message {
            padding: 15px;
            border-radius: 6px;
            font-weight: 500;
            margin-bottom: 20px;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Table Styles */
        .content-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden; 
        }
        .content-table table {
            width: 100%;
            border-collapse: collapse;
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
        
        /* Action buttons */
        .action-btn {
            padding: 8px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            cursor: pointer;
        }
        .btn-delete {
            background-color: #e74c3c; /* Red */
            color: #fff;
            border: 1px solid #e74c3c;
        }
        .btn-delete:hover {
            background-color: #c0392b; /* Darker Red */
        }
        .no-students {
            text-align: center;
            padding: 40px;
            color: #777;
            font-size: 16px;
        }
    </style>
</head>
<body>

<!-- Admin Sidebar (Updated Navigation Links) -->
<div class="sidebar">
    <h2>Admin Portal</h2>
    <a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="manage_students.php" class="active"><i class='bx bxs-group'></i>Manage Students</a>
    <a href="manage_results.php"><i class='bx bxs-calculator'></i>Manage Results</a>
    <!-- Logout button moved up and no longer using margin-top: auto -->
    <a href="admin_logout.php"><i class='bx bx-log-out'></i>Logout</a>
</div>

<!-- Main Content Area -->
<div class="main-content">
    <h1>Manage Students</h1>

    <!-- Display Success/Error Messages -->
    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="content-table">
        <?php if (empty($students)): ?>
            <p class="no-students">No students are registered in the system yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Program</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            <td><?php echo htmlspecialchars($student['program_name'] ?? 'N/A'); ?></td>
                            <td>
                                <!-- Delete Button with JavaScript Confirmation -->
                                <a href="manage_students.php?action=delete&id=<?php echo $student['student_id']; ?>" 
                                   class="action-btn btn-delete" 
                                   onclick="return confirm('WARNING: Are you sure you want to delete this student? This action is irreversible and may fail if the student has existing results records.');">
                                   <i class='bx bxs-trash'></i>Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>