<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['fullname'];

// Fetch Enrolled Courses
$query = "
    SELECT c.course_id, c.course_name, c.course_code 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.course_id 
    WHERE e.student_id = ? AND e.status = 'approved'
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$enrolled_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate Attendance for each course
foreach ($enrolled_courses as &$course) {
    // Total sessions passed
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM sessions WHERE course_id = ? AND session_date <= CURDATE()");
    $stmt->bind_param("i", $course['course_id']);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Attended sessions (present or late)
    // Note: If 'absent' is explicitly marked, it's not attended. If no record, it's absent? 
    // Usually, strict systems count 'present'/'late' as attended.
    // If a session happened but no record exists, it is effectively absent.
    $stmt = $conn->prepare("SELECT COUNT(*) as attended FROM attendance a JOIN sessions s ON a.session_id = s.session_id WHERE s.course_id = ? AND a.student_id = ? AND (a.status = 'present' OR a.status = 'late')");
    $stmt->bind_param("ii", $course['course_id'], $student_id);
    $stmt->execute();
    $attended = $stmt->get_result()->fetch_assoc()['attended'];
    $stmt->close();

    $course['attendance_pct'] = ($total > 0) ? round(($attended / $total) * 100) : 100; // Default 100 if no sessions
}
unset($course);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Ashesi Attendance</title>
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
                    <li><a href="dashboard.php" class="active"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">dashboard</span> Dashboard</a></li>
                    <li><a href="join_course.php"><span class="material-icons"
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
                <h1>Welcome, <?php echo htmlspecialchars($student_name); ?></h1>
            </header>

            <section class="content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h2>My Courses</h2>
                    <a href="join_course.php" class="btn-small">Find Courses</a>
                </div>

                <div class="card-grid">
                    <?php if (count($enrolled_courses) > 0): ?>
                        <?php foreach ($enrolled_courses as $course): ?>
                            <div class="card">
                                <h3><?php echo htmlspecialchars($course['course_name']); ?></h3>
                                <p><strong>Code:</strong> <?php echo htmlspecialchars($course['course_code']); ?></p>

                                <div style="margin: 1.5rem 0;">
                                    <div
                                        style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                                        <span>Attendance</span>
                                        <span
                                            style="font-weight: bold; <?php echo ($course['attendance_pct'] < 75) ? 'color: red;' : 'color: green;'; ?>"><?php echo $course['attendance_pct']; ?>%</span>
                                    </div>
                                    <div style="background: #eee; height: 8px; border-radius: 4px; overflow: hidden;">
                                        <div
                                            style="background: <?php echo ($course['attendance_pct'] < 75) ? '#d93025' : '#137333'; ?>; width: <?php echo $course['attendance_pct']; ?>%; height: 100%;">
                                        </div>
                                    </div>
                                </div>

                                <a href="attendance_report.php?course_id=<?php echo $course['course_id']; ?>" class="btn-small"
                                    style="background-color: var(--ashesi-grey);">View Report</a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="card" style="grid-column: 1 / -1; text-align: center; color: var(--ashesi-grey);">
                            <p>You are not enrolled in any courses.</p>
                            <a href="join_course.php" class="btn-small">Join a Course</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>

</html>