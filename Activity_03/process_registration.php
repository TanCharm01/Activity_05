<?php
// =============================================
// Registration Processing - Ashesi Attendance
// =============================================

include 'db_connect.php';
$pageTitle = "Registration Processing";

// Get data from the form
$fullName = trim($_POST['fullName'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Validate input
if (empty($fullName) || empty($email) || empty($password)) {
    die('<div class="message error">❌ All fields are required.</div>');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('<div class="message error">❌ Invalid email format.</div>');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="fidashboard.css" rel="stylesheet">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <style>
        .data-table { width: 100%; margin-top: 1.5rem; border-collapse: collapse; }
        .data-table th, .data-table td { border: 1px solid #e2e8f0; padding: 0.75rem; text-align: left; }
        .data-table th { background-color: #f8fafc; }
        .message { background-color: #dcfce7; color: #166534; padding: 1rem; border-radius: 6px; margin-top: 1.5rem; }
        .error { background-color: #fee2e2; color: #991b1b; }
        .btn { display: inline-block; background-color: #2563eb; color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500; }
        .btn:hover { background-color: #1d4ed8; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <h1>Ashesi Attendance System</h1>
            <a href="dashboard.php" style="color:white; text-decoration:none;">Back to Dashboard</a>
        </div>
    </nav>

    <div class="container" style="max-width: 800px; margin: 2rem auto;">
        <h2>Submitted Registration Data</h2>
        <p>The following data was received from the form:</p>

        <table class="data-table">
            <tr><th>Field Name</th><th>Value</th></tr>
            <tr><td>Full Name</td><td><?php echo htmlspecialchars($fullName); ?></td></tr>
            <tr><td>Email</td><td><?php echo htmlspecialchars($email); ?></td></tr>
            <tr><td>Password</td><td>[Hidden for security]</td></tr>
        </table>

        <?php
        // Hash the password securely
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert data safely into the database
        $stmt = $conn->prepare("INSERT INTO users (fullName, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $fullName, $email, $hashedPassword);

        if ($stmt->execute()) {
            echo '<div class="message">✅ New user registered successfully! Redirecting...</div>';
            header("refresh:3;url=user_list.php");
            exit;
        } else {
            echo '<div class="message error">❌ Registration failed. Please try again later.</div>';
            error_log("Database error: " . $stmt->error);
        }

        $stmt->close();
        $conn->close();
        ?>
        <br>
        <a href="user_list.php" class="btn">View All Registered Users</a>
    </div>
</body>
</html>
