<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'faculty') {
    header("Location: ../index.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$faculty_name = $_SESSION['fullname'];

// Fetch courses
$stmt = $conn->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $faculty_id);
if ($stmt->execute()) {
    $result = $stmt->get_result();
    $courses = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $courses = [];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard - Ashesi Attendance</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                Ashesi Faculty
            </div>
            <nav>
                <ul>
                    <li><a href="dashboard.php" class="active"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">dashboard</span> Dashboard</a></li>
                    <li><a href="create_course.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">add_box</span> Create Course</a></li>
                    <li><a href="../logout.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">logout</span> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Welcome, <?php echo htmlspecialchars($faculty_name); ?></h1>
            </header>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <section class="content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>Your Courses</h2>
                    <a href="create_course.php" class="btn-small"> + New Course</a>
                </div>

                <div class="card-grid">
                    <?php if (count($courses) > 0): ?>
                        <?php foreach ($courses as $course): ?>
                            <div class="card">
                                <h3><?php echo htmlspecialchars($course['course_name']); ?></h3>
                                <p><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>
                                <a href="manage_course.php?id=<?php echo $course['course_id']; ?>" class="btn-small"
                                    style="background-color: var(--ashesi-grey);">Manage Course</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card" style="grid-column: 1 / -1; text-align: center; color: var(--ashesi-grey);">
                            <p>You haven't created any courses yet.</p>
                            <a href="create_course.php" class="btn-small">Create First Course</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>

</html>