<?php
// This page provides a form for new users to register.
// The form data is sent to 'process_registration.php'.
$pageTitle = "User Registration";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="fidashboard.css" rel="stylesheet">
    <title><?php echo $pageTitle; ?></title>
    <style>
        /* Add some specific styles for our form */
        .form-container { background: white; padding: 2rem; border-radius: 8px; max-width: 600px; margin: 2rem auto; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 6px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <h1>Ashesi Attendance System</h1>
            <a href="dashboard.php" style="color:white; text-decoration:none;">Back to Dashboard</a>
        </div>
    </nav>

    <div class="container">
        <div class="form-container">
            <h2>Create a New User Account</h2>
            <form action="process_registration.php" method="POST">
                <div class="form-group">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" name="fullName" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Register</button>
            </form>
        </div>
    </div>
</body>
</html>