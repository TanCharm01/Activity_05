<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$msg = "";
$error = "";

// Handle Join Request
if (isset($_POST['join_course'])) {
    $course_id = $_POST['course_id'];

    // Check if already enrolled or pending
    $stmt = $conn->prepare("SELECT enrollment_id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $error = "You have already requested to join this course.";
    } else {
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("ii", $student_id, $course_id);
        if ($stmt->execute()) {
            $msg = "Request sent successfully! Awaiting faculty approval.";
        } else {
            $error = "Failed to send request.";
        }
    }
    $stmt->close();
}

// Fetch All Courses (excluding already enrolled ones ideally, but simpler to show all with status)
// Left Join to check status
$query = "
    SELECT c.*, u.fullname as faculty_name, e.status as enrollment_status 
    FROM courses c 
    JOIN users u ON c.faculty_id = u.user_id 
    LEFT JOIN enrollments e ON c.course_id = e.course_id AND e.student_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$all_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Course - Ashesi Attendance</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">Ashesi Student</div>
            <nav>
                <ul>
                    <li><a href="dashboard.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">dashboard</span> Dashboard</a></li>
                    <li><a href="join_course.php" class="active"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">school</span> Join Course</a></li>
                    <li><a href="mark_attendance.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">check_circle</span> Mark
                            Attendance</a></li>
                    <li><a href="attendance_report.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">bar_chart</span> Reports</a></li>
                    <li><a href="../logout.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">logout</span> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Join New Courses</h1>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-success"><?php echo $msg; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card-grid">
                <?php foreach ($all_courses as $course): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($course['course_name']); ?></h3>
                        <p><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>
                        <p><strong>Faculty:</strong> <?php echo htmlspecialchars($course['faculty_name']); ?></p>

                        <div style="margin-top: 1rem;">
                            <?php if ($course['enrollment_status'] == 'approved'): ?>
                                <button class="btn-small" style="background-color: #137333; cursor: default;">Enrolled</button>
                            <?php elseif ($course['enrollment_status'] == 'pending'): ?>
                                <button class="btn-small" style="background-color: #856404; cursor: default;">Request
                                    Pending</button>
                            <?php elseif ($course['enrollment_status'] == 'rejected'): ?>
                                <button class="btn-small" style="background-color: #d93025; cursor: default;">Request
                                    Rejected</button>
                            <?php else: ?>
                                <form action="" method="POST">
                                    <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                    <button type="submit" name="join_course" class="btn-small">Request to Join</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>

</html>