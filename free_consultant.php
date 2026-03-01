<?php
header('Content-Type: application/json');

// Database configuration
$host = 'localhost';
$user = 'root';
$password = ''; // Default XAMPP password is empty
$dbname = 'iiec_db';

// Create connection
$conn = new mysqli($host, $user, $password);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) !== TRUE) {
    die(json_encode(['status' => 'error', 'message' => 'Error creating database: ' . $conn->error]));
}

// Select database
$conn->select_db($dbname);

// Create table if it doesn't exist
$table_sql = "CREATE TABLE IF NOT EXISTS free_consultants (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if ($conn->query($table_sql) !== TRUE) {
    die(json_encode(['status' => 'error', 'message' => 'Error creating table: ' . $conn->error]));
}

// Process the form data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username'] ?? '');
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $captcha = trim($_POST['captcha'] ?? '');
    $captcha_expected = trim($_POST['captcha_expected'] ?? '');

    // Basic validation
    if (empty($username) || empty($email) || empty($captcha)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit;
    }

    // Captcha validation
    if ($captcha !== $captcha_expected) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect Captcha. Please try again.']);
        exit;
    }

    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit;
    }

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO free_consultants (username, email) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $email);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Consultation requested successfully. Our team will contact you soon!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $stmt->error]);
    }
    
    $stmt->close();
}
$conn->close();
?>
