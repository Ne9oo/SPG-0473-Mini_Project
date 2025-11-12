<?php
session_start();
include_once 'conn.php'; 

// 1. Check if student is logged in.
if (!isset($_SESSION['email'])) {
    header("Location: login.php"); // Redirect to student login if not logged in
    exit();
}

$email = $_SESSION['email'];
$student_id = null; // Initialize student_id

// 2. Fetch Student Info (Name, ID, GPA, CGPA) using Prepared Statement
$stmt_student = $conn->prepare("
    SELECT s.student_id, s.full_name, s.current_gpa, s.cgpa, s.profile_pic, s.program_id 
    FROM student s 
    WHERE s.email = ? LIMIT 1
");
$stmt_student->bind_param("s", $email);
$stmt_student->execute();
$result_student = $stmt_student->get_result();

if ($result_student->num_rows === 0) {
    // This should not happen if session is set, but a good fallback.
    exit("Error: Could not find student data for the logged-in user.");
}
$student = $result_student->fetch_assoc();
$student_id = $student['student_id'];
$program_id = $student['program_id']; // Get the student's program_id
$profile_pic = $student['profile_pic'] ?? 'uploads/default.png';
$stmt_student->close();


// 3. Fetch Detailed Course Results by Semester using Prepared Statement
$stmt_results = $conn->prepare("
    SELECT er.semester, er.course_code, c.course_name, c.credits, er.marks, er.grade, er.grade_point
    FROM exam_result er
    JOIN course c ON er.course_code = c.course_code AND c.program_id = ?
    WHERE er.student_id = ?
    ORDER BY er.semester ASC, c.course_code ASC
");
$stmt_results->bind_param("ii", $program_id, $student_id);
$stmt_results->execute();
$results_data = $stmt_results->get_result();

$results_by_semester = [];
$semester_gpa_data = []; // NEW: Array to hold GPA calculation data

while($row = $results_data->fetch_assoc()) {
    $semester = $row['semester'];
    $credits = (int)$row['credits'];
    $grade_point = (float)$row['grade_point'];

    // Store the course row for display
    $results_by_semester[$semester][] = $row;

    // NEW: Initialize and aggregate data for GPA calculation
    if (!isset($semester_gpa_data[$semester])) {
        $semester_gpa_data[$semester] = [
            'total_points' => 0,
            'total_credits' => 0
        ];
    }
    
    // Add this course's contribution to the semester totals
    $semester_gpa_data[$semester]['total_points'] += ($grade_point * $credits);
    $semester_gpa_data[$semester]['total_credits'] += $credits;
}
$stmt_results->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results</title>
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

        /* Result Specific Styles */
        .gpa-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 35px;
        }
        .gpa-card {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #eee;
            text-align: center;
        }
        .gpa-card h3 {
            color: #555;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .gpa-card .gpa-value {
            font-size: 44px;
            font-weight: 700;
            color: #1e3d7b;
        }
        .gpa-card.cgpa .gpa-value {
            color: #27ae60; /* Green for CGPA */
        }

        /* Detailed Results */
        .semester-group {
            margin-bottom: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #eee;
            overflow: hidden;
        }
        .semester-group h3 {
            background: #f8f9fa;
            color: #1e3d7b;
            padding: 15px 20px;
            margin: 0;
            font-size: 18px;
            border-bottom: 1px solid #eee;
        }
        .results-table {
            width: 100%;
            border-collapse: collapse;
        }
        .results-table th, .results-table td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        .results-table th {
            color: #555;
            font-weight: 600;
        }
        .results-table tr:last-child td {
            border-bottom: none;
        }
        .grade-highlight {
            font-weight: 700;
            color: #1e3d7b;
        }
        .no-results {
            text-align: center;
            padding: 40px;
            color: #777;
            font-size: 16px;
        }

        /* Semester GPA Footer Row Style */
        .results-table tfoot tr {
            background-color: #f8f9fa;
            border-top: 2px solid #ddd;
        }
        .results-table tfoot td {
            font-weight: 700;
            color: #1e3d7b;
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
    <a href="result.php" class="active"><i class='bx bxs-book-content'></i>Exam Result</a>
    <!-- REMOVED Announcements link from sidebar -->
</div>

<!-- Main Content Area -->
<div class="main-content">
    <h1>Academic Results</h1>
    
    <!-- GPA Summary Cards -->
    <div class="gpa-summary">
        <div class="gpa-card gpa">
            <h3>Current Semester GPA</h3>
            <div class="gpa-value"><?php echo number_format($student['current_gpa'], 2); ?></div>
        </div>
        <!-- **** THIS IS THE HTML TYPO FIX ****
             Changed 'class.' to 'class=' 
        -->
        <div class="gpa-card cgpa">
            <h3>Cumulative GPA (CGPA)</h3>
            <div class="gpa-value"><?php echo number_format($student['cgpa'], 2); ?></div>
        </div>
    </div>

    <!-- Detailed Semester Results -->
    <h2>Detailed Results</h2>

    <?php if (empty($results_by_semester)): ?>
        <div class="semester-group">
             <p class="no-results">No exam results have been recorded for you yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($results_by_semester as $semester => $courses): ?>
            <div class="semester-group">
                <h3>Semester <?php echo htmlspecialchars($semester); ?></h3>
                <table class="results-table">
                    <thead>
                        <tr>
                            <th style="width: 15%;">Code</th>
                            <th>Course Name</th>
                            <th style="width: 10%; text-align: center;">Credits</th>
                            <th style="width: 10%; text-align: center;">Marks</th>
                            <th style="width: 10%; text-align: center;">Grade</th>
                            <th style="width: 15%; text-align: center;">Grade Point</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td style="text-align: center;"><?php echo htmlspecialchars($course['credits']); ?></td>
                                <td style="text-align: center;"><?php echo htmlspecialchars($course['marks']); ?></td>
                                <td style="text-align: center;" class="grade-highlight">
                                    <?php echo htmlspecialchars($course['grade']); ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php echo number_format($course['grade_point'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <!-- Table Footer for Semester GPA -->
                    <tfoot>
                        <?php
                            // Get the pre-calculated totals for this semester
                            $sem_data = $semester_gpa_data[$semester];
                            $sem_gpa = 0;
                            if ($sem_data['total_credits'] > 0) {
                                $sem_gpa = $sem_data['total_points'] / $sem_data['total_credits'];
                            }
                        ?>
                        <tr>
                            <td colspan="5" style="text-align: right; font-size: 16px;">
                                <strong>Semester <?php echo $semester; ?> GPA:</strong>
                            </td>
                            <td style="text-align: center; font-size: 16px;">
                                <strong><?php echo number_format($sem_gpa, 2); ?></strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>

