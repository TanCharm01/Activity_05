<?php
// This page fetches and displays a list of all users from the database.
// This fulfills the requirement to display real data from a MySQL table.
include 'db_connect.php';
$pageTitle = "Registered User List";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="fidashboard.css" rel="stylesheet">
    <title><?php echo $pageTitle; ?></title>
    <style>
        .user-table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
        .user-table th, .user-table td { padding: 1rem; text-align: left; border-bottom: 1px solid #e2e8f0; }
        .user-table th { background-color: #f8fafc; font-size: 0.875rem; text-transform: uppercase; }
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
        <h2>List of Registered Users</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Registration Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $sql = "SELECT id, fullName, email, registrationDate FROM users ORDER BY id DESC";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        // Loop through each user and display their data in a table row
                        while($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . $row['id'] . "</td>";
                            echo "<td>" . htmlspecialchars($row['fullName']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                            echo "<td>" . $row['registrationDate'] . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>No users found.</td></tr>";
                    }
                    $conn->close();
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>