<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

$message = '';
$message_type = 'danger';

// Get the reset token.
$token = $_POST['token'] ?? $_GET['token'] ?? '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate token format.
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $message = 'Invalid or missing password reset link.';
} else {

    // Hash the token before checking the database.
    $token_hash = hash('sha256', $token);

    // Check whether the token exists and has not expired.
    $stmt = $conn->prepare(
        "SELECT user_id
         FROM password_reset_tokens
         WHERE token_hash = ?
         AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->bind_param("s", $token_hash);
    $stmt->execute();

    $result = $stmt->get_result();
    $valid_token = $result->fetch_assoc();

    $stmt->close();

    if (!$valid_token) {
        $message = 'This password reset link is invalid or has expired.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Check CSRF token.
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            $message = 'Invalid request. Please try again.';
        } else {

            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            // Password strength validation.
            if (strlen($password) < 8) {
                $message = 'Password must contain at least 8 characters.';
            } elseif (!preg_match('/[A-Z]/', $password)) {
                $message = 'Password must contain at least one uppercase letter.';
            } elseif (!preg_match('/[a-z]/', $password)) {
                $message = 'Password must contain at least one lowercase letter.';
            } elseif (!preg_match('/[0-9]/', $password)) {
                $message = 'Password must contain at least one number.';
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $message = 'Password must contain at least one special character.';
            } elseif ($password !== $confirm_password) {
                $message = 'Passwords do not match.';
            } else {

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $conn->begin_transaction();

                    // Lock and recheck the token to prevent reuse.
                    $stmt = $conn->prepare(
                        "SELECT user_id
                         FROM password_reset_tokens
                         WHERE token_hash = ?
                         AND expires_at > NOW()
                         LIMIT 1
                         FOR UPDATE"
                    );

                    $stmt->bind_param("s", $token_hash);
                    $stmt->execute();

                    $result = $stmt->get_result();
                    $token_record = $result->fetch_assoc();

                    $stmt->close();

                    if (!$token_record) {
                        throw new Exception(
                            'This password reset link is invalid or has expired.'
                        );
                    }

                    $user_id = (int) $token_record['user_id'];

                    // Update the user's password.
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET password_hash = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param("si", $password_hash, $user_id);
                    $stmt->execute();
                    $stmt->close();

                    // Delete used reset tokens.
                    $stmt = $conn->prepare(
                        "DELETE FROM password_reset_tokens
                         WHERE user_id = ?"
                    );

                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    $message = 'Your password has been reset successfully. You can now log in.';
                    $message_type = 'success';

                    // Prevent the token from being reused.
                    $token = '';

                    // Generate a new CSRF token.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                } catch (Throwable $e) {
                    $conn->rollback();

                    if (
                        $e->getMessage() ===
                        'This password reset link is invalid or has expired.'
                    ) {
                        $message = $e->getMessage();
                    } else {
                        $message = 'Something went wrong. Please try again.';
                    }
                }
            }
        }
    }
}

// Shared page layout.
$pageTitle = 'Reset Password | CampusEats';
require_once '../includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-12 col-md-8 col-lg-5">

        <div class="ui-card">

            <div class="text-center mb-4">
                <h2 class="ui-card-title">Reset Your Password</h2>

                <p>
                    Create a new secure password for your CampusEats account.
                </p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert-custom alert-<?php echo e($message_type); ?>-custom mb-3" role="alert">
                    <?php echo e($message); ?>
                </div>
            <?php endif; ?>

            <?php if (
                $token !== '' &&
                $message_type !== 'success' &&
                preg_match('/^[a-f0-9]{64}$/', $token)
            ): ?>

                <form method="POST" action="reset_password.php">

                    <input type="hidden" name="token" value="<?php echo e($token); ?>">

                    <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                    <div class="form-group mb-3">
                        <label for="password" class="form-label">
                            New Password
                        </label>

                        <input type="password" id="password" name="password" class="form-control-custom" minlength="8"
                            placeholder="Enter your new password" autocomplete="new-password" required>
                    </div>

                    <div class="form-group mb-3">
                        <label for="confirm_password" class="form-label">
                            Confirm New Password
                        </label>

                        <input type="password" id="confirm_password" name="confirm_password" class="form-control-custom"
                            minlength="8" placeholder="Enter your password again" autocomplete="new-password" required>
                    </div>

                    <div class="mb-4">
                        <p class="mb-2"><strong>Password requirements:</strong></p>

                        <ul>
                            <li>At least 8 characters.</li>
                            <li>At least one uppercase letter.</li>
                            <li>At least one lowercase letter.</li>
                            <li>At least one number.</li>
                            <li>At least one special character.</li>
                        </ul>
                    </div>

                    <button type="submit" class="btn-custom btn-primary-custom w-100">
                        Reset Password
                    </button>

                </form>

            <?php endif; ?>

            <div class="text-center mt-4">
                <a href="login.php" class="auth-link">
                    Back to Login
                </a>
            </div>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>