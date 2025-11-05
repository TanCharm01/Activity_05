<?php
// ==============================================
// Ashesi Attendance System - Faculty Dashboard
// ==============================================

// Include database connection
include 'db_connect.php';

// Verify database connection
if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}

// Dynamic page variables
$pageTitle = "Faculty Attendance Dashboard";
$pageHeader = "Ashesi Attendance System";
$facultyName = "Prof. Angela Chanakira";
$facultyInitials = "AC";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="fidashboard.css" rel="stylesheet">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="navbar-content">
            <h1><?php echo htmlspecialchars($pageHeader); ?></h1>
            <div class="navbar-user">
                <?php echo htmlspecialchars($facultyName); ?>
                <div class="user-avatar"><?php echo htmlspecialchars($facultyInitials); ?></div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container">
        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('courses', event)">My Courses</button>
            <button class="tab" onclick="switchTab('sessions', event)">Class Sessions</button>
            <button class="tab" onclick="switchTab('reports', event)">Reports</button>
            <a href="register.php" class="tab">Register User</a>
            <a href="user_list.php" class="tab">User List</a>
        </div>

        <!-- Courses Tab -->
        <div id="courses" class="tab-content active">
            <div class="course-grid">
                <?php
                // Fetch course data
                $sql = "SELECT code, name, students, schedule FROM courses";
                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo '<div class="course-card" onclick="alert(\'Viewing ' . htmlspecialchars($row['code']) . '\')">';
                        echo '    <div class="course-code">' . htmlspecialchars($row['code']) . '</div>';
                        echo '    <div class="course-name">' . htmlspecialchars($row['name']) . '</div>';
                        echo '    <div class="course-info">';
                        echo '        <span>' . htmlspecialchars($row['students']) . ' Students</span>';
                        echo '        <span>' . htmlspecialchars($row['schedule']) . '</span>';
                        echo '    </div>';
                        echo '</div>';
                    }
                } else {
                    echo "<p>No courses found.</p>";
                }
                ?>
            </div>
        </div>

        <!-- Sessions Tab -->
        <div id="sessions" class="tab-content">
            <div class="session-list">
                <div class="session-header">
                    <h2>Recent Class Sessions</h2>
                    <button class="btn btn-primary" onclick="alert('Start new attendance session')">+ New Session</button>
                </div>
                <?php
                // Fetch session data
                $sql = "SELECT title, meta, present, absent, attendance, badge FROM sessions ORDER BY id DESC";
                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo '<div class="session-item">';
                        echo '    <div class="session-details">';
                        echo '        <h3>' . htmlspecialchars($row['title']) . '</h3>';
                        echo '        <p class="session-meta">' . htmlspecialchars($row['meta']) . '</p>';
                        echo '    </div>';
                        echo '    <div class="session-stats">';
                        echo '        <div class="stat"><div class="stat-value">' . htmlspecialchars($row['present']) . '</div><div class="stat-label">Present</div></div>';
                        echo '        <div class="stat"><div class="stat-value">' . htmlspecialchars($row['absent']) . '</div><div class="stat-label">Absent</div></div>';
                        echo '        <div><span class="attendance-badge ' . htmlspecialchars($row['badge']) . '">' . htmlspecialchars($row['attendance']) . '</span></div>';
                        echo '    </div>';
                        echo '</div>';
                    }
                } else {
                    echo "<p>No sessions found.</p>";
                }
                ?>
            </div>
        </div>

        <!-- Reports Tab -->
        <div id="reports" class="tab-content">
            <p>No reports available yet.</p>
        </div>
    </div>

    <!-- JavaScript for Tab Switching -->
    <script>
        function switchTab(tabName, event) {
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>

<?php
// Close the database connection
$conn->close();
?>
