<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'faculty') {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$course_id = $_GET['id'];
$faculty_id = $_SESSION['user_id'];

// Verify ownership
$stmt = $conn->prepare("SELECT * FROM courses WHERE course_id = ? AND faculty_id = ?");
$stmt->bind_param("ii", $course_id, $faculty_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    die("Course not found or access denied.");
}

// Handle Enrollment Actions (Approve/Reject)
if (isset($_POST['action']) && isset($_POST['enrollment_id'])) {
    $enrollment_id = $_POST['enrollment_id'];
    $status = ($_POST['action'] == 'approve') ? 'approved' : 'rejected';

    $stmt = $conn->prepare("UPDATE enrollments SET status = ? WHERE enrollment_id = ? AND course_id = ?");
    $stmt->bind_param("sii", $status, $enrollment_id, $course_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Student " . $status . ".";
}

// Handle Session Creation
if (isset($_POST['create_session'])) {
    $date = $_POST['session_date'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];

    // Generate simple 4-digit code initially or leave empty until asked
    // Let's generate it now for simplicity or allow manual generation later.
    // Plan said "creating a code for students". I'll generate it on demand in mark_attendance.

    $stmt = $conn->prepare("INSERT INTO sessions (course_id, session_date, start_time, end_time) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $course_id, $date, $start, $end);
    if ($stmt->execute()) {
        $msg = "Session created successfully.";
    } else {
        $error = "Failed to create session.";
    }
    $stmt->close();
}

// Fetch Pending Enrollments
$stmt = $conn->prepare("
    SELECT e.enrollment_id, u.fullname, u.email 
    FROM enrollments e 
    JOIN users u ON e.student_id = u.user_id 
    WHERE e.course_id = ? AND e.status = 'pending'
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$pending_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch Sessions
$stmt = $conn->prepare("SELECT * FROM sessions WHERE course_id = ? ORDER BY session_date DESC, start_time DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch Enrolled Students Count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments WHERE course_id = ? AND status = 'approved'");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$student_count = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Course - <?php echo htmlspecialchars($course['course_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .section-header {
            margin-top: 2rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .list-group {
            list-style: none;
        }

        .list-item {
            background: #fff;
            padding: 1rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .badge {
            background: #eee;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">Ashesi Faculty</div>
            <nav>
                <ul>
                    <li><a href="dashboard.php"><span class="material-icons"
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
                <div>
                    <a href="dashboard.php" style="text-decoration:none; color: var(--ashesi-red);">&larr; Back to
                        Dashboard</a>
                    <h1 style="margin-top:0.5rem;"><?php echo htmlspecialchars($course['course_name']); ?> <span
                            style="font-size:1rem; color:grey;">(<?php echo $course['course_code']; ?>)</span></h1>
                </div>
            </header>

            <?php if (isset($msg)): ?>
                <div class="alert alert-success"><?php echo $msg; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card-grid">
                <div class="card">
                    <h3>Total Enrolled</h3>
                    <p style="font-size: 2rem; font-weight: bold; color: var(--text-color);">
                        <?php echo $student_count; ?></p>
                </div>
                <!-- Create Session Form -->
                <div class="card" style="grid-column: span 2;">
                    <h3>Create New Session</h3>
                    <form action="" method="POST" style="display: flex; gap: 1rem; align-items: flex-end;">
                        <div style="flex:1;">
                            <label style="display:block; font-size:0.8rem; margin-bottom:0.2rem;">Date</label>
                            <input type="date" name="session_date" required style="width:100%; padding:0.5rem;">
                        </div>
                        <div style="flex:1;">
                            <label style="display:block; font-size:0.8rem; margin-bottom:0.2rem;">Start Time</label>
                            <input type="time" name="start_time" required style="width:100%; padding:0.5rem;">
                        </div>
                        <div style="flex:1;">
                            <label style="display:block; font-size:0.8rem; margin-bottom:0.2rem;">End Time</label>
                            <input type="time" name="end_time" required style="width:100%; padding:0.5rem;">
                        </div>
                        <button type="submit" name="create_session" class="btn-small">Add Session</button>
                    </form>
                </div>
            </div>

            <!-- Enrollment Requests -->
            <?php if (count($pending_requests) > 0): ?>
                <div class="section-header">
                    <h2>Pending Join Requests</h2>
                </div>
                <div class="card" style="padding:0;">
                    <ul class="list-group">
                        <?php foreach ($pending_requests as $req): ?>
                            <li class="list-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($req['fullname']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($req['email']); ?></small>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <form action="" method="POST" style="display:inline;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $req['enrollment_id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn-small"
                                            style="background-color: #137333;">Approve</button>
                                    </form>
                                    <form action="" method="POST" style="display:inline;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $req['enrollment_id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn-small"
                                            style="background-color: #d93025;">Reject</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Sessions List -->
            <div class="section-header">
                <h2>Class Sessions</h2>
            </div>
            <div class="card" style="padding:0;">
                <?php if (count($sessions) > 0): ?>
                    <ul class="list-group">
                        <?php foreach ($sessions as $sess): ?>
                            <li class="list-item">
                                <div>
                                    <strong><?php echo date('F j, Y', strtotime($sess['session_date'])); ?></strong>
                                    <span
                                        class="badge"><?php echo date('g:i A', strtotime($sess['start_time'])) . ' - ' . date('g:i A', strtotime($sess['end_time'])); ?></span>
                                    <?php if ($sess['session_code']): ?>
                                        <span class="badge" style="background: #e8f0fe; color: #1a73e8;">Code:
                                            <?php echo $sess['session_code']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="mark_attendance.php?session_id=<?php echo $sess['session_id']; ?>"
                                    class="btn-small">Manage / Mark</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div style="padding: 1.5rem; text-align: center; color: var(--ashesi-grey);">No sessions created yet.
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</body>

</html>