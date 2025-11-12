<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_username']) || !isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'conn.php';
$admin_id = $_SESSION['admin_id'];
$message = '';
$error = '';

// Handle POST Request (Create New Announcement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_announcement'])) {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';

    if (!empty($title) && !empty($content)) {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("INSERT INTO announcements (admin_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $admin_id, $title, $content);
        
        if ($stmt->execute()) {
            $message = "Announcement posted successfully!";
        } else {
            $error = "Error posting announcement: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Title and content cannot be empty.";
    }
}

// Handle GET Request (Delete Announcement)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $announcement_id = $_GET['id'];
    
    // Use prepared statement
    $stmt = $conn->prepare("DELETE FROM announcements WHERE announcement_id = ?");
    $stmt->bind_param("i", $announcement_id);
    
    if ($stmt->execute()) {
        $message = "Announcement deleted successfully!";
    } else {
        $error = "Error deleting announcement: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch All Announcements to Display
$announcements = [];
$sql = "SELECT a.announcement_id, a.title, a.content, a.created_at, ad.full_name
        FROM announcements a
        JOIN admin ad ON a.admin_id = ad.admin_id
        ORDER BY a.created_at DESC";
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        /* Shared Styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { display: flex; height: 100vh; background: #f5f6fa; }
        .sidebar { width: 250px; background: #1e3d7b; color: #fff; display: flex; flex-direction: column; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 24px; }
        .sidebar a { color: #fff; text-decoration: none; padding: 12px 20px; display: flex; align-items: center; transition: 0.3s; }
        .sidebar a i { margin-right: 12px; font-size: 20px; }
        .sidebar a:hover, .sidebar a.active { background: #2f4ea1; }
        
        .main-content { flex: 1; padding: 30px 40px; overflow-y: auto; }
        .main-content h1 { color: #1e3d7b; margin-bottom: 30px; }

        /* Form & List Styles */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }
        .form-container, .list-container {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #eee;
        }
        .form-container h2, .list-container h2 {
            font-size: 18px;
            color: #1e3d7b;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .input-group {
            margin-bottom: 15px;
        }
        .input-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        .input-group input, .input-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .input-group textarea {
            height: 150px;
            resize: vertical;
        }
        .btn-submit {
            background: #2ecc71;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: background 0.3s;
        }
        .btn-submit:hover {
            background: #27ae60;
        }

        /* Announcement List */
        .announcement-item {
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 15px;
            position: relative;
        }
        .announcement-item h3 {
            color: #1e3d7b;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .announcement-item p {
            font-size: 14px;
            color: #555;
            margin-bottom: 10px;
            white-space: pre-wrap; /* Preserves line breaks from textarea */
        }
        .announcement-meta {
            font-size: 12px;
            color: #999;
        }
        .delete-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            color: #e74c3c;
            text-decoration: none;
            font-size: 18px;
        }
        .delete-btn:hover {
            color: #c0392b;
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

        @media (max-width: 992px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Portal</h2>
    <a href="admin_dashboard.php"><i class='bx bxs-dashboard'></i>Dashboard</a>
    <a href="manage_students.php"><i class='bx bxs-group'></i>Manage Students</a>
    <a href="manage_results.php"><i class='bx bxs-calculator'></i>Manage Results</a>
    <a href="admin_logout.php"><i class='bx bx-log-out'></i>Logout</a>
</div>

<div class="main-content">
    <h1>Manage Announcements</h1>

    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="content-grid">
        <!-- Form Container -->
        <div class="form-container">
            <h2>Create New Announcement</h2>
            <form method="POST" action="manage_announcements.php">
                <div class="input-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="input-group">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" required></textarea>
                </div>
                <button type="submit" name="post_announcement" class="btn-submit">Post Announcement</button>
            </form>
        </div>

        <!-- List Container -->
        <div class="list-container">
            <h2>Posted Announcements</h2>
            <?php if (empty($announcements)): ?>
                <p>No announcements have been posted yet.</p>
            <?php else: ?>
                <?php foreach ($announcements as $post): ?>
                    <div class="announcement-item">
                        <a href="manage_announcements.php?action=delete&id=<?php echo $post['announcement_id']; ?>" 
                           class="delete-btn" 
                           onclick="return confirm('Are you sure you want to delete this announcement?');">
                           <i class='bx bxs-trash'></i>
                        </a>
                        <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                        <div class="announcement-meta">
                            Posted by <strong><?php echo htmlspecialchars($post['full_name']); ?></strong> on 
                            <?php echo date('F j, Y \a\t g:i a', strtotime($post['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
