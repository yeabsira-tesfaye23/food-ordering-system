```php
<?php

require_once '../includes/auth.php';
require_once '../config/database.php';
$conn=$con;
$message = '';
$full_name = '';
$email = '';
$phone = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } else {

        // Get form information.
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validate required fields.
        if (
            $full_name === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            $message = 'Please fill in all required fields.';

        } elseif (strlen($full_name) > 100 ||
                  strlen($email) > 150 ||
                  strlen($phone) > 20) {

            $message = 'One or more fields are too long.';

        } elseif (!preg_match(
            "/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u",
            $full_name
        )) {
            $message = 'Please enter a valid full name.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';

        } elseif (
            $phone !== '' &&
            !preg_match('/^(?:0[79][0-9]{8}|\+251[79][0-9]{8})$/', $phone)
        ) {
            $message = 'Please enter a valid Ethiopian phone number.';

        } elseif (strlen($password) < 8) {
            $message = 'Password must contain at least 8 characters.';

        } elseif (!preg_match('/[A-Z]/', $password)) {
            $message = 'Password must contain an uppercase letter.';

        } elseif (!preg_match('/[a-z]/', $password)) {
            $message = 'Password must contain a lowercase letter.';

        } elseif (!preg_match('/[0-9]/', $password)) {
            $message = 'Password must contain a number.';

        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $message = 'Password must contain a special character.';

        } elseif ($password !== $confirm_password) {
            $message = 'Passwords do not match.';

        } else {

            try {

                // Check existing email.
                $check = $conn->prepare(
                    "SELECT id FROM users WHERE email = ?"
                );

                $check->bind_param("s", $email);
                $check->execute();

                $result = $check->get_result();
                $email_exists = $result->num_rows > 0;

                $check->close();

                if ($email_exists) {

                    $message = 'This email is already registered.';

                } else {

                    // Hash password.
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Customer role ID.
                    $role_id = 2;

                    // Insert new user.
                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (full_name, email, phone, password_hash, role_id)
                        VALUES (?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssssi",
                        $full_name,
                        $email,
                        $phone,
                        $password_hash,
                        $role_id
                    );

                    if ($stmt->execute()) {

                        $message = 'Registration successful! You can now log in.';

                        $full_name = '';
                        $email = '';
                        $phone = '';

                        $_SESSION['csrf_token'] =
                            bin2hex(random_bytes(32));

                    } else {

                        $message = 'Registration failed: ' .
                            htmlspecialchars($stmt->error);
                    }

                    $stmt->close();
                }

            } catch (mysqli_sql_exception $e) {

                $message = 'Database error: ' .
                    htmlspecialchars($e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration</title>
</head>

<body>

    <h2>Create Your Account</h2>

    <?php if ($message !== ''): ?>
        <p>
            <?php echo $message; ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
        >

        <label>Full Name:</label><br>
        <input
            type="text"
            name="full_name"
            maxlength="100"
            value="<?php echo htmlspecialchars($full_name); ?>"
            required
        >
        <br><br>

        <label>Email:</label><br>
        <input
            type="email"
            name="email"
            maxlength="150"
            value="<?php echo htmlspecialchars($email); ?>"
            required
        >
        <br><br>

        <label>Phone Number:</label><br>
        <input
            type="tel"
            name="phone"
            maxlength="13"
            placeholder="0912345678 or +251912345678"
            value="<?php echo htmlspecialchars($phone); ?>"
        >
        <br><br>

        <label>Password:</label><br>
        <input
            type="password"
            name="password"
            minlength="8"
            required
        >

        <p>
            Password must contain at least 8 characters,
            an uppercase letter, a lowercase letter,
            a number, and a special character.
        </p>

        <label>Confirm Password:</label><br>
        <input
            type="password"
            name="confirm_password"
            minlength="8"
            required
        >
        <br><br>

        <button type="submit">Register</button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login here</a>
    </p>

</body>

</html>
```