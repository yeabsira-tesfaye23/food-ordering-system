<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
$conn=$con;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Get submitted information
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 2. Validate input
    if ($email === '' || $password === '') {

        $message = 'Please enter your email and password.';

    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = 'Please enter a valid email address.';

    } else {

        // 3. Find the user and their role
        $stmt = $conn->prepare(
            "SELECT users.id, users.full_name, users.email,
                    users.password_hash, users.status,
                    roles.role_name
             FROM users
             JOIN roles ON users.role_id = roles.id
             WHERE users.email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // 4. Verify password and account status
            if (
                password_verify($password, $user['password_hash']) &&
                $user['status'] === 'active'
            ) {

                // 5. Create a new session ID
                session_regenerate_id(true);

                // 6. Store user information in the session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role_name'];

                // 7. Redirect after successful login
                header("Location: ../index.php");
                exit();

            } else {

                $message = 'Invalid email or password, or account inactive.';
            }

        } else {

            $message = 'Invalid email or password, or account inactive.';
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
    <title>Student Login</title>
</head>

<body>

    <h2>Student Login</h2>

    <p><?php echo htmlspecialchars($message); ?></p>

    <form method="POST" action="">

        <label>Email:</label><br>
        <input type="email" name="email" maxlength="150" required>
        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required>
        <br><br>

        <button type="submit">Login</button>

        <p>
            <a href="forgot_password.php">Forgot Password?</a>
        </p>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</body>

</html>