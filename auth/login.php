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

// Page title for the shared header
$pageTitle = 'Login | CampusEats';

require_once '../includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-12 col-md-8 col-lg-5">

        <div class="ui-card">

            <div class="text-center mb-4">
                <h2 class="ui-card-title">Welcome Back</h2>
                <p>Sign in to your CampusEats account.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert-custom alert-danger-custom mb-3" role="alert">
                    <?php echo e($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <input type="email" id="email" name="email" class="form-control-custom" maxlength="150"
                        placeholder="Enter your email address" value="<?php echo e($_POST['email'] ?? ''); ?>"
                        autocomplete="email" required>
                </div>

                <div class="form-group mb-3">
                    <label for="password" class="form-label">
                        Password
                    </label>

                    <input type="password" id="password" name="password" class="form-control-custom"
                        placeholder="Enter your password" autocomplete="current-password" required>
                </div>

                <div class="text-end mb-4">
                    <a href="forgot_password.php" class="auth-link">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" class="btn-custom btn-primary-custom w-100">
                    Login
                </button>

            </form>

            <div class="text-center mt-4">
                <p>
                    Don't have an account?
                    <a href="register.php" class="auth-link">
                        Register here
                    </a>
                </p>
            </div>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>