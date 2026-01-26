<?php
// Include the database connection file (change this to your database connection file)
require_once 'db.php';

session_start();

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // SQL query to check if the username exists in the database
    $sql = "SELECT * FROM employees WHERE employee_code = ?"; // Use employee_code for employee login
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $username); // Bind the username
        $stmt->execute();
        $result = $stmt->get_result();
        
        // If user exists, check the password
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verify the password (assuming password is hashed in the database)
            if (password_verify($password, $user['password'])) {
                // Start a session for the logged-in user
                $_SESSION['employee_id'] = $user['employee_id'];
                $_SESSION['employee_code'] = $user['employee_code'];
                $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
                $_SESSION['is_admin'] = $user['is_admin'] ?? false;
                
                // Redirect to the appropriate dashboard based on user role
                if ($_SESSION['is_admin']) {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }

        // Close statement
        $stmt->close();
    }
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Error</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-danger">
            <strong>Error!</strong> <?= isset($error) ? $error : 'Something went wrong!' ?>
        </div>
        <a href="login.html" class="btn btn-primary">Back to Login</a>
    </div>

    <!-- Bootstrap JS and jQuery -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
</body>
</html>
