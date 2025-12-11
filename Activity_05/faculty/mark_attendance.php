<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'faculty') {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['session_id'])) {
    header("Location: dashboard.php");
    exit();
}

$session_id = $_GET['session_id'];

// Fetch Session & Course Details
$stmt = $conn->prepare("
    SELECT s.*, c.course_name, c.course_id 
    FROM sessions s 
    JOIN courses c ON s.course_id = c.course_id 
    WHERE s.session_id = ?
");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$session) {
    die("Session not found.");
}

// Handle Code Generation
if (isset($_POST['generate_code'])) {
    $new_code = rand(10000, 99999);
    $stmt = $conn->prepare("UPDATE sessions SET session_code = ? WHERE session_id = ?");
    $stmt->bind_param("si", $new_code, $session_id);
    if ($stmt->execute()) {
        $msg = "Attendance Code Generated: " . $new_code;
        $session['session_code'] = $new_code; // Update local var
    }
    $stmt->close();
}

// Handle Manual Attendance Save
if (isset($_POST['save_attendance'])) {
    $attendance_data = $_POST['attendance']; // Array [student_id => status]

    $stmt = $conn->prepare("
        INSERT INTO attendance (session_id, student_id, status) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE status = VALUES(status)
    ");

    foreach ($attendance_data as $s_id => $status) {
        $stmt->bind_param("iis", $session_id, $s_id, $status);
        $stmt->execute();
    }
    $stmt->close();
    $msg = "Attendance records updated.";
}

// Fetch Students and their Attendance Status
$query = "
    SELECT u.user_id, u.fullname, u.email, a.status as attendance_status 
    FROM enrollments e 
    JOIN users u ON e.student_id = u.user_id 
    LEFT JOIN attendance a ON a.student_id = u.user_id AND a.session_id = ?
    WHERE e.course_id = ? AND e.status = 'approved'
    ORDER BY u.fullname ASC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $session_id, $session['course_id']);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - <?php echo htmlspecialchars($session['course_name']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .attendance-table th,
        .attendance-table td {
            text-align: left;
            padding: 0.8rem;
            border-bottom: 1px solid #eee;
        }

        .attendance-table th {
            background-color: #f9f9f9;
            color: var(--ashesi-grey);
            font-weight: 600;
        }

        .status-select {
            padding: 0.4rem;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .code-display {
            font-size: 3rem;
            font-weight: bold;
            color: var(--ashesi-red);
            text-align: center;
            margin: 1rem 0;
            letter-spacing: 5px;
        }

        .mode-toggle {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
        }

        .mode-btn {
            background: none;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            color: var(--ashesi-grey);
            padding-bottom: 0.5rem;
        }

        .mode-btn.active {
            color: var(--ashesi-red);
            border-bottom: 2px solid var(--ashesi-red);
            font-weight: bold;
        }
    </style>
    <script>
        function switchMode(mode) {
            document.getElementById('manual-section').style.display = mode === 'manual' ? 'block' : 'none';
            document.getElementById('code-section').style.display = mode === 'code' ? 'block' : 'none';
            document.querySelectorAll('.mode-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById('btn-' + mode).classList.add('active');
        }
    </script>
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
                    <a href="manage_course.php?id=<?php echo $session['course_id']; ?>"
                        style="text-decoration:none; color: var(--ashesi-red);">&larr; Back to Course</a>
                    <h1 style="margin-top:0.5rem;">Mark Attendance</h1>
                    <p><?php echo date('F j, Y', strtotime($session['session_date'])); ?> |
                        <?php echo date('g:i A', strtotime($session['start_time'])); ?></p>
                </div>
            </header>

            <?php if (isset($msg)): ?>
                <div class="alert alert-success"><?php echo $msg; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="mode-toggle">
                    <button id="btn-manual" class="mode-btn active" onclick="switchMode('manual')">Manual
                        Marking</button>
                    <button id="btn-code" class="mode-btn" onclick="switchMode('code')">Self-Check Code</button>
                </div>

                <!-- Code Section -->
                <div id="code-section" style="display: none; text-align: center;">
                    <p>Share this code with students to let them mark their own attendance.</p>

                    <?php if ($session['session_code']): ?>
                        <div class="code-display"><?php echo $session['session_code']; ?></div>
                    <?php else: ?>
                        <div class="code-display">----</div>
                        <form action="" method="POST">
                            <button type="submit" name="generate_code" class="btn-primary"
                                style="max-width: 200px;">Generate Code</button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Manual Section -->
                <div id="manual-section">
                    <form action="" method="POST">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($students) > 0): ?>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars($student['fullname']); ?><br>
                                                <small
                                                    style="color: grey;"><?php echo htmlspecialchars($student['email']); ?></small>
                                            </td>
                                            <td>
                                                <select name="attendance[<?php echo $student['user_id']; ?>]"
                                                    class="status-select">
                                                    <option value="present" <?php echo ($student['attendance_status'] == 'present') ? 'selected' : ''; ?>>Present
                                                    </option>
                                                    <option value="absent" <?php echo ($student['attendance_status'] == 'absent') ? 'selected' : ''; ?>>Absent</option>
                                                    <option value="late" <?php echo ($student['attendance_status'] == 'late') ? 'selected' : ''; ?>>Late</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="2" style="text-align: center; padding: 2rem;">No students enrolled yet.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <?php if (count($students) > 0): ?>
                            <div style="margin-top: 1.5rem; text-align: right;">
                                <button type="submit" name="save_attendance" class="btn-primary"
                                    style="max-width: 200px;">Save Changes</button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>

</html>