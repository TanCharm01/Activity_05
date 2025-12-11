<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'faculty') {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $course_name = trim($_POST['course_name']);
    $course_code = trim($_POST['course_code']);
    $faculty_id = $_SESSION['user_id'];

    if (empty($course_name) || empty($course_code)) {
        $error = "All fields are required.";
    } else {
        // Check duplicate code
        $stmt = $conn->prepare("SELECT course_id FROM courses WHERE course_code = ?");
        $stmt->bind_param("s", $course_code);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Course code already exists.";
        } else {
            $stmt = $conn->prepare("INSERT INTO courses (course_name, course_code, faculty_id) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $course_name, $course_code, $faculty_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "Course '$course_name' created successfully.";
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Failed to create course: " . $conn->error;
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course - Ashesi Attendance</title>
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
                    <li><a href="dashboard.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">dashboard</span> Dashboard</a></li>
                    <li><a href="create_course.php" class="active"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">add_box</span> Create Course</a></li>
                    <li><a href="../logout.php"><span class="material-icons"
                                style="vertical-align: middle; margin-right: 8px;">logout</span> Logout</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <h1>Create New Course</h1>
            </header>

            <div class="card" style="max-width: 600px; margin: 0 auto;">
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="create_course.php" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="course_name">Course Name</label>
                        <input type="text" id="course_name" name="course_name" required
                            placeholder="e.g. Web Technologies">
                    </div>
                    <div class="form-group">
                        <label for="course_code">Course Code</label>
                        <input type="text" id="course_code" name="course_code" required placeholder="e.g. CS312">
                    </div>
                    <button type="submit" class="btn-primary">Create Course</button>
                    <a href="dashboard.php"
                        style="display:block; text-align:center; margin-top:1rem; color:var(--ashesi-grey); text-decoration:none;">Cancel</a>
                </form>
            </div>
        </main>
    </div>
</body>

</html>