<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

$conn = $con;

$message = '';
$message_type = 'danger';

$full_name = '';
$email = '';
$phone = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page.';

    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (
            $full_name === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            $message = 'Please fill in all required fields.';

        } elseif (
            strlen($full_name) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20
        ) {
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

                // Check existing email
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

                    // Hash password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Customer role ID
                    $role_id = 2;

                    // Insert new user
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

                        $full_name = '';
                        $email = '';
                        $phone = '';

                        $_SESSION['csrf_token'] =
                            bin2hex(random_bytes(32));

                    } else  {

    error_log("Registration failed: " . $stmt->error);

    $message = 'Registration failed. Please try again later.';
}

                    $stmt->close();
                }

            } catch (mysqli_sql_exception $e){

    error_log("Registration database error: " . $e->getMessage());

    $message = 'Something went wrong during registration. Please try again later.';
}
       
    }
}

// Page title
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

                <input type="hidden" name="csrf_token"
                    value="<?php echo e($_SESSION['csrf_token']); ?>">

                <div class="form-group mb-3">
                    <label for="full_name" class="form-label">
                        Full Name *
                    </label>

                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control-custom"
                        maxlength="100"
                        placeholder="Enter your full name"
                        value="<?php echo e($full_name); ?>"
                        autocomplete="name"
                        required>
                </div>

                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        Email Address *
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control-custom"
                        maxlength="150"
                        placeholder="Enter your email address"
                        value="<?php echo e($email); ?>"
                        autocomplete="email"
                        required>
                </div>

                <div class="form-group mb-3">
                    <label for="phone" class="form-label">
                        Phone Number
                        <span class="text-muted">(Optional)</span>
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        class="form-control-custom"
                        maxlength="13"
                        placeholder="0912345678 or +251912345678"
                        value="<?php echo e($phone); ?>"
                        autocomplete="tel">

                    <small class="text-muted">
                        Enter a valid Ethiopian mobile number.
                    </small>
                </div>

                <div class="form-group mb-3">
                    <label for="password" class="form-label">
                        Password *
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control-custom"
                        minlength="8"
                        placeholder="Create a strong password"
                        autocomplete="new-password"
                        required>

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

                <div class="form-group mb-4">
                    <label for="confirm_password" class="form-label">
                        Confirm Password *
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        class="form-control-custom"
                        minlength="8"
                        placeholder="Enter your password again"
                        autocomplete="new-password"
                        required>
                </div>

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