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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $code = trim($_POST['attendance_code']);

    // Find active session with this code
    // Ensure student is enrolled in the course and approved
    // And session is active (conceptually, I implemented 'status' column in sessions but didn't use it much, but let's assume 'active' or just existing code)
    // Also check date? Typically code is for TODAY.

    $stmt = $conn->prepare("
        SELECT s.session_id, c.course_name 
        FROM sessions s
        JOIN enrollments e ON s.course_id = e.course_id
        JOIN courses c ON s.course_id = c.course_id
        WHERE s.session_code = ? 
        AND e.student_id = ? 
        AND e.status = 'approved'
        AND s.session_date = CURDATE()
    ");
    $stmt->bind_param("si", $code, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $session = $result->fetch_assoc();
        $session_id = $session['session_id'];

        // Mark as present
        $stmt = $conn->prepare("
            INSERT INTO attendance (session_id, student_id, status) 
            VALUES (?, ?, 'present') 
            ON DUPLICATE KEY UPDATE status = 'present'
        ");
        $stmt->bind_param("ii", $session_id, $student_id);

        if ($stmt->execute()) {
            $msg = "Success! Marked present for " . $session['course_name'];
        } else {
            $error = "Failed to mark attendance.";
        }
    } else {
        $error = "Invalid code, or you are not enrolled in a course with a session today requiring this code.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Ashesi Student</title>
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
                    <li><a href="join_course.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">school</span> Join Course</a></li>
                    <li><a href="mark_attendance.php" class="active"><span class="material-icons"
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
                <h1>Mark Your Attendance</h1>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-success"><?php echo $msg; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card" style="max-width: 500px; margin: 0 auto; text-align: center;">
                <h3>Enter Class Code</h3>
                <p>Please enter the code provided by your lecturer to mark yourself present.</p>

                <form action="" method="POST" style="margin-top: 2rem;">
                    <div class="form-group">
                        <input type="text" name="attendance_code" placeholder="e.g. 12345" required
                            style="font-size: 1.5rem; letter-spacing: 5px; text-align: center; padding: 1rem;">
                    </div>
                    <button type="submit" class="btn-primary" style="margin-top: 1rem;">Submit Code</button>
                </form>
            </div>
        </main>
    </div>
</body>

</html>