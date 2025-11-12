<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include 'conn.php';
$email = $_SESSION['email'];

// --- Fetch all lecturers ---
$lecturers = [];
$lecturer_sql = "SELECT * FROM lecturer ORDER BY full_name ASC";
$lecturer_result = $conn->query($lecturer_sql);
if ($lecturer_result->num_rows > 0) {
    while($row = $lecturer_result->fetch_assoc()) {
        $lecturers[$row['lecturer_id']] = $row;
    }
}

// --- Fetch all courses and group them by lecturer_id ---
$courses_by_lecturer = [];
$course_sql = "SELECT lecturer_id, course_code, course_name FROM course WHERE lecturer_id IS NOT NULL";
$course_result = $conn->query($course_sql);
if ($course_result->num_rows > 0) {
    while($row = $course_result->fetch_assoc()) {
        $courses_by_lecturer[$row['lecturer_id']][] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Lecturers</title>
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
            height: 100vh; /* Full height */
            overflow-y: auto; /* Scroll if needed */
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 22px;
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

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px 40px;
            overflow-y: auto;
        }

        .main-content h1 {
            color: #1e3d7b;
            margin-bottom: 20px;
        }

        /* Search Bar */
        .search-container {
            margin-bottom: 20px;
            position: relative;
        }
        .search-container input {
            width: 100%;
            padding: 12px 20px 12px 40px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 16px;
        }
        .search-container i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
            font-size: 20px;
        }

        /* Lecturer List */
        .lecturer-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .lecturer-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border: 1px solid #eee;
            overflow: hidden; /* To contain the accordion panel */
        }

        .lecturer-header {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            background: #fdfdfd;
        }

        .lecturer-header:hover {
            background: #f9f9f9;
        }

        .lecturer-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .lecturer-info i {
            font-size: 32px;
            color: #1e3d7b;
            background: #f0f4ff;
            padding: 10px;
            border-radius: 50%;
        }

        .lecturer-info h3 {
            font-size: 18px;
            color: #1e3d7b;
            margin: 0;
        }

        .lecturer-info p {
            font-size: 14px;
            color: #555;
            margin: 0;
        }
        
        .lecturer-header .toggle-icon {
            font-size: 24px;
            color: #1e3d7b;
            transition: transform 0.3s;
        }
        .lecturer-header.active .toggle-icon {
            transform: rotate(180deg);
        }

        /* Course list (accordion panel) */
        .course-panel {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-out;
            background: #fdfdfd;
            border-top: 1px solid #f0f0f0;
        }
        .course-panel.active {
            max-height: 500px; /* Set a max height */
            overflow-y: auto; /* Allow scrolling if list is too long */
        }

        .course-panel ul {
            list-style: none;
            padding: 15px 20px;
        }
        .course-panel li {
            font-size: 14px;
            color: #333;
            padding: 8px 10px;
            border-bottom: 1px dashed #eee;
        }
        .course-panel li:last-child {
            border-bottom: none;
        }
        .course-panel li .course-code {
            font-weight: 600;
            color: #1e3d7b;
            display: inline-block;
            width: 80px;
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
    <!-- "View Lecturers" link is REMOVED from this page's sidebar -->
</div>

<div class="main-content">
    <h1>Lecturer Directory</h1>

    <div class="search-container">
        <i class='bx bx-search'></i>
        <input type="text" id="lecturerSearch" onkeyup="filterLecturers()" placeholder="Search by lecturer name, course name, or course code...">
    </div>

    <div class="lecturer-list" id="lecturerListContainer">
        <?php if (empty($lecturers)): ?>
            <p>No lecturers found in the directory.</p>
        <?php else: ?>
            <?php foreach ($lecturers as $id => $lecturer): 
                
                // --- Create a searchable string of all courses ---
                $course_search_string = '';
                if (isset($courses_by_lecturer[$id])) {
                    foreach ($courses_by_lecturer[$id] as $course) {
                        // Add both code and name to the search string
                        $course_search_string .= strtolower($course['course_code']) . ' ' . strtolower($course['course_name']) . ' ';
                    }
                }
            ?>
                <div class="lecturer-card" 
                     data-name="<?php echo htmlspecialchars(strtolower($lecturer['full_name'])); ?>" 
                     data-courses="<?php echo htmlspecialchars(trim($course_search_string)); ?>">
                    
                    <div class="lecturer-header" onclick="toggleAccordion(this)">
                        <div class="lecturer-info">
                            <i class='bx bxs-user-circle'></i>
                            <div>
                                <h3><?php echo htmlspecialchars($lecturer['full_name']); ?></h3>
                                <p><?php echo htmlspecialchars($lecturer['specialty']); ?></p>
                            </div>
                        </div>
                        <i class='bx bx-chevron-down toggle-icon'></i>
                    </div>
                    <div class="course-panel">
                        <ul>
                            <?php if (isset($courses_by_lecturer[$id])): ?>
                                <?php foreach ($courses_by_lecturer[$id] as $course): ?>
                                    <li>
                                        <span class="course-code"><?php echo htmlspecialchars($course['course_code']); ?></span>
                                        <?php echo htmlspecialchars($course['course_name']); ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li>No courses assigned to this lecturer.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    // JavaScript for accordion
    function toggleAccordion(headerElement) {
        const panel = headerElement.nextElementSibling;
        const isActive = headerElement.classList.toggle('active');
        
        if (isActive) {
            panel.classList.add('active');
            panel.style.maxHeight = panel.scrollHeight + "px";
        } else {
            panel.classList.remove('active');
            panel.style.maxHeight = 0;
        }
    }

    // JavaScript for search filter
    function filterLecturers() {
        const input = document.getElementById('lecturerSearch');
        const filter = input.value.toLowerCase();
        const list = document.getElementById('lecturerListContainer');
        const cards = list.getElementsByClassName('lecturer-card');

        for (let i = 0; i < cards.length; i++) {
            const name = cards[i].getAttribute('data-name');
            const courses = cards[i].getAttribute('data-courses');
            
            if (name.indexOf(filter) > -1 || courses.indexOf(filter) > -1) {
                cards[i].style.display = "";
            } else {
                cards[i].style.display = "none";
            }
        }
    }
</script>

</body>
</html> 