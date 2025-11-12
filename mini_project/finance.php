<?php
session_start();
include_once 'conn.php'; 

// 1. Check if student is logged in.
if (!isset($_SESSION['email'])) {
    header("Location: login.php"); // Redirect to student login if not logged in
    exit();
}

$email = $_SESSION['email'];
$student_id = null; 

// 2. Fetch Student Info (program_id, program_name)
$stmt_student = $conn->prepare("
    SELECT s.program_id, p.program_name 
    FROM student s
    LEFT JOIN program p ON s.program_id = p.program_id
    WHERE s.email = ? LIMIT 1
");
$stmt_student->bind_param("s", $email);
$stmt_student->execute();
$result_student = $stmt_student->get_result();

if ($result_student->num_rows === 0) {
    exit("Error: Could not find student data.");
}
$student = $result_student->fetch_assoc();
$program_id = $student['program_id'];
$program_name = $student['program_name'] ?? 'N/A';
$stmt_student->close();


// 3. Fetch all fees for the student's program and group them by semester
$fees_by_semester = [];
$total_program_fee = 0;

if ($program_id) {
    $stmt_fees = $conn->prepare("
        SELECT semester, fee_description, amount 
        FROM program_fees 
        WHERE program_id = ? 
        ORDER BY semester ASC, fee_description ASC
    ");
    $stmt_fees->bind_param("i", $program_id);
    $stmt_fees->execute();
    $result_fees = $stmt_fees->get_result();

    while($row = $result_fees->fetch_assoc()) {
        $semester_key = (int)$row['semester'];
        $fees_by_semester[$semester_key][] = $row;
        $total_program_fee += $row['amount'];
    }
    $stmt_fees->close();
}
$conn->close();
// Sort by semester number (key)
ksort($fees_by_semester);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Overview</title>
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
        .main-content h1 { color: #1e3d7b; margin-bottom: 10px; }
        .program-name {
            font-size: 18px;
            font-weight: 500;
            color: #555;
            margin-bottom: 30px;
        }

        /* Total Summary Card */
        .total-summary-card {
            background: #1e3d7b;
            color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 35px;
            text-align: center;
        }
        .total-summary-card h3 {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 10px;
            text-transform: uppercase;
            opacity: 0.8;
        }
        .total-summary-card .total-value {
            font-size: 44px;
            font-weight: 700;
        }

        /* NEW UI: Fee Grid */
        .fee-grid {
            display: grid;
            /* Creates a responsive grid that fits as many 320px+ cards as it can */
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
        }

        .fee-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #eee;
            overflow: hidden;
            display: flex;
            flex-direction: column; /* Ensures footer stays at bottom */
        }
        .fee-card h3 {
            background: #f8f9fa;
            color: #1e3d7b;
            padding: 15px 20px;
            margin: 0;
            font-size: 18px;
            border-bottom: 1px solid #eee;
        }
        .fee-table {
            width: 100%;
            border-collapse: collapse;
        }
        .fee-table td {
            padding: 12px 20px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        .fee-table tr:last-child td {
            border-bottom: none;
        }
        .fee-table .fee-description {
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }
        .fee-table .fee-amount {
            font-weight: 600;
            color: #1e3d7b;
            text-align: right;
            width: 30%;
            font-size: 14px;
        }
        /* Card Footer for Subtotal */
        .fee-card-footer {
            margin-top: auto; /* Pushes to bottom */
            background: #f8f9fa;
            padding: 15px 20px;
            border-top: 2px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .fee-card-footer .footer-label {
            font-weight: 700;
            color: #1e3d7b;
            font-size: 16px;
        }
        .fee-card-footer .footer-amount {
            font-weight: 700;
            color: #1e3d7b;
            font-size: 18px;
        }

        .no-fees {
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
    <a href="finance.php" class="active"><i class='bx bxs-wallet'></i>Finance</a>
    <a href="result.php"><i class='bx bxs-book-content'></i>Exam Result</a>
    <!-- REMOVED Announcements link from sidebar -->
</div>

<!-- Main Content Area -->
<div class="main-content">
    <h1>Finance Overview</h1>
    <p class="program-name"><?php echo htmlspecialchars($program_name); ?></p>
    
    <!-- Total Program Fee Card -->
    <div class="total-summary-card">
        <h3>Estimated Total Program Fee</h3>
        <div class="total-value">RM <?php echo number_format($total_program_fee, 2); ?></div>
    </div>

    <!-- NEW Fee Grid Layout -->
    <div class="fee-grid">
        <?php if (empty($fees_by_semester)): ?>
            <div class="no-fees">No fee structure has been defined for this program yet.</div>
        <?php else: ?>
            <?php foreach ($fees_by_semester as $semester => $fees): ?>
                <?php
                    // Calculate subtotal for this card
                    $semester_subtotal = 0;
                    foreach ($fees as $fee) {
                        $semester_subtotal += $fee['amount'];
                    }
                ?>
                <div class="fee-card">
                    <!-- Card Header -->
                    <h3>
                        <?php 
                        if ($semester == 0) {
                            echo "One-Time Fees";
                        } else {
                            echo "Semester " . htmlspecialchars($semester) . " Fees";
                        }
                        ?>
                    </h3>
                    
                    <!-- Card Body (Table) -->
                    <table class="fee-table">
                        <tbody>
                            <?php foreach ($fees as $fee): ?>
                                <tr>
                                    <td class="fee-description"><?php echo htmlspecialchars($fee['fee_description']); ?></td>
                                    <td class="fee-amount">RM <?php echo number_format($fee['amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- Card Footer (Subtotal) -->
                    <div class="fee-card-footer">
                        <span class="footer-label">
                            <?php 
                            if ($semester == 0) {
                                echo "One-Time Total:";
                            } else {
                                echo "Semester Total:";
                            }
                            ?>
                        </span>
                        <span class="footer-amount">RM <?php echo number_format($semester_subtotal, 2); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>