<?php
session_start();
include_once 'conn.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: admin_login.php");
    exit();
}

// Get student ID from URL and validate it
$student_id = $_GET['student_id'] ?? null;
if (!$student_id || !is_numeric($student_id)) {
    header("Location: manage_results.php");
    exit();
}

$message = '';
$error = '';

// GRADE/POINT CALCULATION FUNCTION
function calculate_grade_info(int $marks): array {
    if ($marks >= 85) return ['grade' => 'A', 'point' => 4.00];
    if ($marks >= 80) return ['grade' => 'A-', 'point' => 3.67];
    if ($marks >= 75) return ['grade' => 'B+', 'point' => 3.33];
    if ($marks >= 70) return ['grade' => 'B', 'point' => 3.00];
    if ($marks >= 65) return ['grade' => 'B-', 'point' => 2.67];
    if ($marks >= 60) return ['grade' => 'C+', 'point' => 2.33];
    if ($marks >= 55) return ['grade' => 'C', 'point' => 2.00];
    if ($marks >= 50) return ['grade' => 'D', 'point' => 1.00];
    return ['grade' => 'F', 'point' => 0.00];
}

// GPA/CGPA RECALCULATION FUNCTION
// This function calculates and SAVES the GPA/CGPA to the student table
function recalculate_gpa_cgpa($conn, $student_id, $program_id) {
    // 1. Fetch all *valid* results for this student, joined with the course credits
    // We join on 'course' to get the credits for the student's specific program
    $stmt = $conn->prepare("
        SELECT er.semester, er.grade_point, c.credits
        FROM exam_result er
        JOIN course c ON er.course_code = c.course_code AND c.program_id = ?
        WHERE er.student_id = ? AND er.marks IS NOT NULL AND er.marks >= 0
    ");
    $stmt->bind_param("ii", $program_id, $student_id);
    $stmt->execute();
    $all_results = $stmt->get_result();

    if ($all_results->num_rows === 0) {
        // No results yet, set GPA/CGPA to 0
        $stmt_update = $conn->prepare("UPDATE student SET current_gpa = 0.00, cgpa = 0.00 WHERE student_id = ?");
        $stmt_update->bind_param("i", $student_id);
        $stmt_update->execute();
        return;
    }

    $total_points = 0;
    $total_credits = 0;
    $latest_semester = 0;
    $semester_data = [];

    while ($row = $all_results->fetch_assoc()) {
        $semester = (int)$row['semester'];
        $points = $row['grade_point'] * $row['credits'];
        $credits = (int)$row['credits'];

        // Aggregate data per semester
        if (!isset($semester_data[$semester])) {
            $semester_data[$semester] = ['points' => 0, 'credits' => 0];
        }
        $semester_data[$semester]['points'] += $points;
        $semester_data[$semester]['credits'] += $credits;

        // Find the latest semester that has results
        if ($semester > $latest_semester) {
            $latest_semester = $semester;
        }
    }

    // 2. Calculate CGPA (Cumulative)
    foreach ($semester_data as $data) {
        $total_points += $data['points'];
        $total_credits += $data['credits'];
    }
    // Ensure no division by zero if total_credits is 0
    $cgpa = ($total_credits > 0) ? ($total_points / $total_credits) : 0;

    // 3. Calculate GPA (for the latest semester with results)
    $latest_sem_credits = $semester_data[$latest_semester]['credits'] ?? 0;
    $latest_sem_points = $semester_data[$latest_semester]['points'] ?? 0;
    // Ensure no division by zero
    $gpa = ($latest_sem_credits > 0) ? ($latest_sem_points / $latest_sem_credits) : 0;

    // 4. Update the student table with new GPA and CGPA
    $stmt_update = $conn->prepare("UPDATE student SET current_gpa = ?, cgpa = ? WHERE student_id = ?");
    $stmt_update->bind_param("ddi", $gpa, $cgpa, $student_id);
    $stmt_update->execute();
}

// HANDLE FORM SUBMISSION (POST REQUEST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $marks_data = $_POST['marks'] ?? [];
    $semesters_data = $_POST['semesters'] ?? [];
    $current_program_id = $_POST['program_id']; // Get program_id from hidden input

    $conn->begin_transaction();
    $success = true;

    foreach ($marks_data as $course_code => $raw_mark) {
        // Only process courses that had a mark submitted
        if (trim($raw_mark) !== '') {
            $marks = (int)$raw_mark;
            $semester = (int)$semesters_data[$course_code];

            // 1. Auto-Calculate Grade/Point
            $grade_info = calculate_grade_info($marks);
            $grade = $grade_info['grade'];
            $grade_point = $grade_info['point'];

            // 2. Prepare statement to UPSERT (Update or Insert) the result
            $stmt = $conn->prepare("
                INSERT INTO exam_result (student_id, course_code, semester, marks, grade, grade_point)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    semester = VALUES(semester), 
                    marks = VALUES(marks), 
                    grade = VALUES(grade), 
                    grade_point = VALUES(grade_point)
            ");
            // "isissd" -> integer, string, integer, string, string, double
            // Corrected: "isissd" -> student_id (i), course_code (s), semester (i), marks (i), grade (s), grade_point (d)
            $stmt->bind_param("isissd", $student_id, $course_code, $semester, $marks, $grade, $grade_point);
            
            if (!$stmt->execute()) {
                $success = false;
                $error = "Database error for course $course_code: " . $stmt->error;
                break; // Exit loop on failure
            }
        }
    }

    if ($success) {
        // 3. Recalculate GPA/CGPA after all marks are saved
        recalculate_gpa_cgpa($conn, $student_id, $current_program_id);
        
        $conn->commit();
        $message = "Results updated and GPA/CGPA recalculated successfully!";
    } else {
        $conn->rollback();
        // Error message is already set from the loop
    }
}

// FETCH DATA FOR PAGE (GET REQUEST)

// 1. Fetch Student Details & Program ID (Securely)
$stmt_student = $conn->prepare("
    SELECT s.full_name, p.program_name, s.program_id 
    FROM student s
    LEFT JOIN program p ON s.program_id = p.program_id
    WHERE s.student_id = ?
");
$stmt_student->bind_param("i", $student_id);
$stmt_student->execute();
$student_info_result = $stmt_student->get_result();

if ($student_info_result->num_rows === 0) {
    header("Location: manage_results.php?error=student_not_found");
    exit();
}
$student_info = $student_info_result->fetch_assoc();
$program_id = $student_info['program_id'];

// 2. Fetch Student's Course List (based on their program_id, using 'credits' column)
$courses_by_semester = [];
if ($program_id) {
    $stmt_courses = $conn->prepare("
        SELECT course_code, course_name, credits, semester
        FROM course 
        WHERE program_id = ? 
        ORDER BY semester ASC, course_code ASC
    ");
    $stmt_courses->bind_param("i", $program_id);
    $stmt_courses->execute();
    $courses_result = $stmt_courses->get_result();
    
    while($row = $courses_result->fetch_assoc()) {
        $courses_by_semester[$row['semester']][] = $row;
    }
}

// 3. Fetch Existing Exam Results for this Student
$stmt_results = $conn->prepare("SELECT course_code, marks FROM exam_result WHERE student_id = ?");
$stmt_results->bind_param("i", $student_id);
$stmt_results->execute();
$existing_results_result = $stmt_results->get_result();
$existing_results = [];
while($row = $existing_results_result->fetch_assoc()) {
    $existing_results[$row['course_code']] = $row;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Marks</title>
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
        
        /* Form & Table Styles */
        .student-header {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #eee;
        }
        .student-header h2 {
            color: #1e3d7b;
            margin: 0 0 5px 0;
        }
        .student-header p {
            font-size: 16px;
            color: #555;
        }
        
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

        .marks-table {
            width: 100%;
            border-collapse: collapse;
        }
        .marks-table th, .marks-table td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        .marks-table th {
            color: #555;
            font-weight: 600;
        }
        .marks-table tr:last-child td {
            border-bottom: none;
        }
        
        .marks-table input[type="number"] {
            width: 90px;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            text-align: center;
            font-size: 14px;
        }
        .marks-table input:focus {
            border-color: #1e3d7b;
            outline: none;
            box-shadow: 0 0 5px rgba(30, 61, 123, 0.1);
        }
        
        .read-only-data {
            color: #555;
            font-weight: 500;
            padding-left: 20px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .submit-btn {
            background: #2ecc71; /* Green Save Button */
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: background 0.3s;
        }
        .submit-btn:hover {
            background: #27ae60;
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
    <a href="manage_results.php" style="display:inline-block; margin-bottom: 15px; color:#1e3d7b; text-decoration: none; font-weight: 600;">
        <i class='bx bx-arrow-back'></i> Back to Student List
    </a>

    <div class="student-header">
        <h2><?php echo htmlspecialchars($student_info['full_name']); ?></h2>
        <p>
            <strong>ID:</strong> <?php echo htmlspecialchars($student_id); ?> | 
            <strong>Program:</strong> <?php echo htmlspecialchars($student_info['program_name'] ?? 'Not Assigned'); ?>
        </p>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (empty($courses_by_semester)): ?>
        <div class="message error">This student is not assigned to a program or their program has no courses. Please update the student record.</div>
    <?php else: ?>
    <form method="POST" action="mark_entry.php?student_id=<?php echo htmlspecialchars($student_id); ?>">
        <!-- Hidden input to pass program_id on submit -->
        <input type="hidden" name="program_id" value="<?php echo htmlspecialchars($program_id); ?>">
        
        <?php foreach ($courses_by_semester as $semester => $courses): ?>
        <div class="semester-group">
            <h3>Semester <?php echo htmlspecialchars($semester); ?></h3>
            <table class="marks-table">
                <thead>
                    <tr>
                        <th style="width: 15%;">Course Code</th>
                        <th>Course Name</th>
                        <th style="width: 10%;">Credits</th>
                        <th style="width: 15%; text-align: center;">Marks (0-100)</th>
                        <th style="width: 10%; text-align: center;">Grade</th>
                        <th style="width: 15%; text-align: center;">Grade Point</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): 
                        $code = $course['course_code'];
                        // Get saved mark, or default to empty string
                        $saved_mark = $existing_results[$code]['marks'] ?? '';
                        
                        // Calculate grade info based on saved mark, or default to '-'
                        $grade_info = (trim($saved_mark) !== '') ? calculate_grade_info((int)$saved_mark) : ['grade' => '-', 'point' => 0.00];
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($code); ?></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td class="read-only-data" style="text-align: center;"><?php echo htmlspecialchars($course['credits']); ?></td>
                            
                            <td style="text-align: center;">
                                <input 
                                    type="number" 
                                    name="marks[<?php echo $code; ?>]" 
                                    value="<?php echo htmlspecialchars($saved_mark); ?>"
                                    min="0" 
                                    max="100" 
                                    placeholder="N/A"
                                    oninput="updateGradeDisplay(this, 'grade-<?php echo $code; ?>', 'point-<?php echo $code; ?>')"
                                >
                                <!-- Hidden input for fixed semester data -->
                                <input type="hidden" name="semesters[<?php echo $code; ?>]" value="<?php echo htmlspecialchars($course['semester']); ?>">
                            </td>
                            
                            <td style="text-align: center;" class="read-only-data" id="grade-<?php echo $code; ?>">
                                <?php echo $grade_info['grade']; ?>
                            </td>
                            <td style="text-align: center;" class="read-only-data" id="point-<?php echo $code; ?>">
                                <?php echo number_format($grade_info['point'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>

        <div class="form-actions">
            <button type="submit" class="submit-btn">Save Marks & Recalculate GPA/CGPA</button>
        </div>
    </form>
    <?php endif; ?>
</div>

<script>
    // JavaScript function to auto-calculate and display the grade and point based on marks input
    function getGradeInfo(marks) {
        if (marks === null || marks === "" || marks < 0 || marks > 100) {
            return { grade: '-', point: 0.00 };
        }
        
        marks = parseInt(marks);
        
        // Use the same grading logic as the PHP backend
        if (marks >= 85) return { grade: 'A', point: 4.00 };
        if (marks >= 80) return { grade: 'A-', point: 3.67 };
        if (marks >= 75) return { grade: 'B+', point: 3.33 };
        if (marks >= 70) return { grade: 'B', point: 3.00 };
        if (marks >= 65) return { grade: 'B-', point: 2.67 };
        if (marks >= 60) return { grade: 'C+', point: 2.33 };
        if (marks >= 55) return { grade: 'C', point: 2.00 };
        if (marks >= 50) return { grade: 'D', point: 1.00 };
        return { grade: 'F', point: 0.00 };
    }

    function updateGradeDisplay(inputElement, gradeId, pointId) {
        const marks = inputElement.value;
        const info = getGradeInfo(marks);

        document.getElementById(gradeId).textContent = info.grade;
        document.getElementById(pointId).textContent = info.point.toFixed(2);
    }
</script>

</body>
</html>

