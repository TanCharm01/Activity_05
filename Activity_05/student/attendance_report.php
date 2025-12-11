<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$courses = [];
$report_data = [];
$selected_course = null;

// Fetch enrolled courses for dropdown
$stmt = $conn->prepare("SELECT c.course_id, c.course_name FROM enrollments e JOIN courses c ON e.course_id = c.course_id WHERE e.student_id = ? AND e.status = 'approved'");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (isset($_GET['course_id'])) {
    $course_id = $_GET['course_id'];

    // Verify enrollment
    $stmt = $conn->prepare("SELECT enrollment_id FROM enrollments WHERE student_id = ? AND course_id = ? AND status = 'approved'");
    $stmt->bind_param("ii", $student_id, $course_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();

        // Fetch course details
        $stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ?");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $selected_course = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Fetch All Past Sessions for this course
        $stmt = $conn->prepare("
            SELECT s.session_id, s.session_date, s.start_time, a.status, a.marked_at 
            FROM sessions s 
            LEFT JOIN attendance a ON s.session_id = a.session_id AND a.student_id = ? 
            WHERE s.course_id = ? AND s.session_date <= CURDATE() 
            ORDER BY s.session_date DESC
        ");
        $stmt->bind_param("ii", $student_id, $course_id);
        $stmt->execute();
        $report_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - Ashesi Student</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script>
        function selectCourse(id) {
            window.location.href = "attendance_report.php?course_id=" + id;
        }
    </script>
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
                    <li><a href="join_course.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">school</span> Join Course</a></li>
                    <li><a href="mark_attendance.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">check_circle</span> Mark
                            Attendance</a></li>
                    <li><a href="attendance_report.php" class="active"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">bar_chart</span> Reports</a></li>
                    <li><a href="../logout.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">logout</span> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Attendance Report</h1>
            </header>

            <div class="card" style="margin-bottom: 2rem;">
                <label>Select Course:</label>
                <select onchange="selectCourse(this.value)" style="padding: 0.5rem; border-radius: 4px;">
                    <option value="">-- Choose a Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo $c['course_id']; ?>" <?php echo (isset($selected_course) && $selected_course['course_id'] == $c['course_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($selected_course): ?>
                <div class="card">
                    <h3>History for <?php echo htmlspecialchars($selected_course['course_name']); ?></h3>

                    <table style="width:100%; border-collapse: collapse; margin-top: 1rem;">
                        <thead>
                            <tr style="background: #f9f9f9; text-align: left;">
                                <th style="padding: 0.8rem; border-bottom: 2px solid #eee;">Date</th>
                                <th style="padding: 0.8rem; border-bottom: 2px solid #eee;">Time</th>
                                <th style="padding: 0.8rem; border-bottom: 2px solid #eee;">Status</th>
                                <th style="padding: 0.8rem; border-bottom: 2px solid #eee;">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report_data as $row): ?>
                                <?php
                                $status_color = 'grey';
                                $status_text = 'Absent';
                                if ($row['status'] == 'present') {
                                    $status_color = 'green';
                                    $status_text = 'Present';
                                } elseif ($row['status'] == 'late') {
                                    $status_color = 'orange';
                                    $status_text = 'Late';
                                } elseif ($row['status'] == 'absent') {
                                    $status_color = 'red';
                                    $status_text = 'Absent';
                                }
                                // If status is null, it means no record in attendance table for this session -> Absent
                                if (!$row['status']) {
                                    $status_color = 'red';
                                    $status_text = 'Absent';
                                }
                                ?>
                                <tr>
                                    <td style="padding: 0.8rem; border-bottom: 1px solid #eee;">
                                        <?php echo date('M d, Y', strtotime($row['session_date'])); ?></td>
                                    <td style="padding: 0.8rem; border-bottom: 1px solid #eee;">
                                        <?php echo date('g:i A', strtotime($row['start_time'])); ?></td>
                                    <td style="padding: 0.8rem; border-bottom: 1px solid #eee;">
                                        <span
                                            style="color: <?php echo $status_color; ?>; font-weight: bold;"><?php echo $status_text; ?></span>
                                    </td>
                                    <td style="padding: 0.8rem; border-bottom: 1px solid #eee;">
                                        <?php echo $row['marked_at'] ? date('H:i:s', strtotime($row['marked_at'])) : '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif (empty($selected_course) && isset($_GET['course_id'])): ?>
                <div class="alert alert-error">Details could not be found.</div>
            <?php endif; ?>
        </main>
    </div>
</body>

</html>