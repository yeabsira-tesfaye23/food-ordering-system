<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$message_type = 'danger';

$full_name = '';
$email = '';
$phone = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Verify CSRF token.
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } else {

        // 2. Receive form data.
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // 3. Validate required fields.
        if (
            $full_name === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            $message = 'Please fill in all required fields.';

            // 4. Check field lengths.
        } elseif (
            strlen($full_name) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20
        ) {
            $message = 'One or more fields exceed the allowed length.';

            // 5. Validate name.
        } elseif (
            !preg_match(
                "/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u",
                $full_name
            )
        ) {
            $message = 'Please enter a valid name using letters.';

            // 6. Validate email.
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';

            // 7. Validate Ethiopian mobile number.
        } elseif (
            $phone !== '' &&
            !preg_match('/^(?:0[79][0-9]{8}|\+251[79][0-9]{8})$/', $phone)
        ) {
            $message = 'Please enter a valid Ethiopian mobile number, such as 0912345678 or +251912345678.';

            // 8. Check password length.
        } elseif (strlen($password) < 8) {
            $message = 'Password must contain at least 8 characters.';

            // 9. Require uppercase letter.
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $message = 'Password must contain at least one uppercase letter.';

            // 10. Require lowercase letter.
        } elseif (!preg_match('/[a-z]/', $password)) {
            $message = 'Password must contain at least one lowercase letter.';

            // 11. Require number.
        } elseif (!preg_match('/[0-9]/', $password)) {
            $message = 'Password must contain at least one number.';

            // 12. Require special character.
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $message = 'Password must contain at least one special character.';

            // 13. Confirm password.
        } elseif ($password !== $confirm_password) {
            $message = 'Passwords do not match.';

        } else {

            try {

                // 14. Check whether email already exists.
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

                    // 15. Hash the password.
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // 16. Assign customer role.
                    $role_id = 2;

                    // 17. Insert new user.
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
                        $message_type = 'success';

                        // Generate a fresh CSRF token.
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Clear form fields.
                        $full_name = '';
                        $email = '';
                        $phone = '';

                    } else {
                        $message = 'Registration failed. Please try again.';
                    }

                    $stmt->close();
                }

            } catch (mysqli_sql_exception $e) {

                if ($e->getCode() === 1062) {
                    $message = 'This email is already registered.';
                } else {
                    $message = 'A database error occurred. Please try again.';
                }
            }
        }
    }
}

// Page title for the shared header.
$pageTitle = 'Register | CampusEats';

require_once '../includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-12 col-md-9 col-lg-7 col-xl-6">

        <div class="ui-card">

            <div class="text-center mb-4">
                <h2 class="ui-card-title">Create Your Account</h2>

                <p>
                    Join CampusEats and start ordering your favorite food.
                </p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert-custom alert-<?php echo e($message_type); ?>-custom" role="alert">
                    <?php echo e($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                <!-- Full Name -->
                <div class="form-group mb-3">
                    <label for="full_name" class="form-label">
                        Full Name *
                    </label>

                    <input type="text" id="full_name" name="full_name" class="form-control-custom" maxlength="100"
                        placeholder="Enter your full name" value="<?php echo e($full_name); ?>" autocomplete="name"
                        required>
                </div>

                <!-- Email -->
                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        Email Address *
                    </label>

                    <input type="email" id="email" name="email" class="form-control-custom" maxlength="150"
                        placeholder="Enter your email address" value="<?php echo e($email); ?>" autocomplete="email"
                        required>
                </div>

                <!-- Phone Number -->
                <div class="form-group mb-3">
                    <label for="phone" class="form-label">
                        Phone Number
                        <span class="text-muted">(Optional)</span>
                    </label>

                    <input type="tel" id="phone" name="phone" class="form-control-custom" maxlength="13"
                        placeholder="0912345678 or +251912345678" value="<?php echo e($phone); ?>" autocomplete="tel">

                    <small class="text-muted">
                        Enter a valid Ethiopian mobile number.
                    </small>
                </div>

                <!-- Password -->
                <div class="form-group mb-3">
                    <label for="password" class="form-label">
                        Password *
                    </label>

                    <input type="password" id="password" name="password" class="form-control-custom" minlength="8"
                        placeholder="Create a strong password" autocomplete="new-password" required>

                    <small class="text-muted d-block mt-2">
                        Your password must contain:
                    </small>

                    <ul class="text-muted small mt-1 mb-0">
                        <li>At least 8 characters</li>
                        <li>At least one uppercase letter (A-Z)</li>
                        <li>At least one lowercase letter (a-z)</li>
                        <li>At least one number (0-9)</li>
                        <li>At least one special character</li>
                    </ul>
                </div>

                <!-- Confirm Password -->
                <div class="form-group mb-4">
                    <label for="confirm_password" class="form-label">
                        Confirm Password *
                    </label>

                    <input type="password" id="confirm_password" name="confirm_password" class="form-control-custom"
                        minlength="8" placeholder="Enter your password again" autocomplete="new-password" required>
                </div>

                <!-- Register Button -->
                <button type="submit" class="btn-custom btn-primary-custom w-100">
                    Create Account
                </button>

            </form>

            <div class="text-center mt-4">
                <p>
                    Already have an account?
                    <a href="login.php" class="auth-link">
                        Login here
                    </a>
                </p>
            </div>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>