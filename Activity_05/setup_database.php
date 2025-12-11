<?php
require_once 'config/db.php';

// 1. Create Database
$sql = "CREATE DATABASE IF NOT EXISTS ashesi_attendance";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully.<br>";
} else {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db('ashesi_attendance');

// 2. Create Users Table
$sql = "CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'faculty') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully.<br>";
} else {
    echo "Error creating table 'users': " . $conn->error . "<br>";
}

// 3. Create Courses Table
$sql = "CREATE TABLE IF NOT EXISTS courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(100) NOT NULL,
    course_code VARCHAR(20) UNIQUE NOT NULL,
    faculty_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES users(user_id) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'courses' created successfully.<br>";
} else {
    echo "Error creating table 'courses': " . $conn->error . "<br>";
}

// 4. Create Enrollments Table (Many-to-Many: Students <-> Courses)
// Includes 'status' for request handling (pending/approved)
$sql = "CREATE TABLE IF NOT EXISTS enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    course_id INT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
    UNIQUE(student_id, course_id)
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'enrollments' created successfully.<br>";
} else {
    echo "Error creating table 'enrollments': " . $conn->error . "<br>";
}

// 5. Create Sessions Table (A Class Session)
$sql = "CREATE TABLE IF NOT EXISTS sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    session_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    session_code VARCHAR(10) NULL, -- Code for attendance
    status ENUM('active', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'sessions' created successfully.<br>";
} else {
    echo "Error creating table 'sessions': " . $conn->error . "<br>";
}

// 6. Create Attendance Table
$sql = "CREATE TABLE IF NOT EXISTS attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT,
    student_id INT,
    status ENUM('present', 'absent', 'late') DEFAULT 'present',
    marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(session_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE(session_id, student_id)
)";
if ($conn->query($sql) === TRUE) {
    echo "Table 'attendance' created successfully.<br>";
} else {
    echo "Error creating table 'attendance': " . $conn->error . "<br>";
}

$conn->close();
echo "Database setup completed.";
?>
