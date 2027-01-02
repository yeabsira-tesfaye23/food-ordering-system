<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
$conn=$con;
requireLogin();

$message = '';
$message_type = 'danger';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get current user information.
$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT full_name, email, phone
     FROM users
     WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    exit("User account not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'Invalid request. Please refresh the page and try again.';
    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Validate required fields.
        if ($full_name === '' || $email === '') {
            $message = 'Full name and email are required.';

        } elseif (
            strlen($full_name) > 100 ||
            strlen($email) > 150 ||
            strlen($phone) > 20
        ) {
            $message = 'One or more fields exceed the allowed length.';

        } elseif (
            !preg_match(
                "/^[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u",
                $full_name
            )
        ) {
            $message = 'Please enter a valid name using letters, spaces, hyphens, or apostrophes.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';

        } elseif (
            $phone !== '' && !preg_match(
                '/^(?:0[79][0-9]{8}|\+251[79][0-9]{8})$/',
                $phone
            )
        ) {
            $message = 'Enter a valid Ethiopian mobile number, for example 0912345678 or +251912345678.';

        } else {

            // Check whether another user already uses this email.
            $stmt = $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE email = ? AND id != ?
                 LIMIT 1"
            );

            $stmt->bind_param("si", $email, $user_id);
            $stmt->execute();

            $duplicate = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if ($duplicate) {
                $message = 'This email address is already registered.';
            } else {

                try {
                    $stmt = $conn->prepare(
                        "UPDATE users
                         SET full_name = ?, email = ?, phone = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "sssi",
                        $full_name,
                        $email,
                        $phone,
                        $user_id
                    );

                    $stmt->execute();
                    $stmt->close();

                    // Update session information.
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;

                    // Update displayed information.
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;

                    $message = 'Profile updated successfully.';
                    $message_type = 'success';

                } catch (mysqli_sql_exception $e) {
                    $message = 'Unable to update your profile. Please try again.';
                }
            }
        }
    }
}

// Shared page layout.
$pageTitle = 'My Profile | CampusEats';
require_once '../includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-12 col-md-9 col-lg-7">

        <div class="ui-card">

            <div class="text-center mb-4">
                <h2 class="ui-card-title">My Profile</h2>

                <p>
                    View and update your personal account information.
                </p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert-custom alert-<?php echo e($message_type); ?>-custom mb-3" role="alert">
                    <?php echo e($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="profile.php">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                <div class="form-group mb-3">
                    <label for="full_name" class="form-label">
                        Full Name
                    </label>

                    <input type="text" id="full_name" name="full_name" class="form-control-custom" maxlength="100"
                        placeholder="Enter your full name" value="<?php echo e($user['full_name']); ?>"
                        autocomplete="name" required>
                </div>

                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <input type="email" id="email" name="email" class="form-control-custom" maxlength="150"
                        placeholder="Enter your email address" value="<?php echo e($user['email']); ?>"
                        autocomplete="email" required>
                </div>

                <div class="form-group mb-4">
                    <label for="phone" class="form-label">
                        Phone Number
                    </label>

                    <input type="tel" id="phone" name="phone" class="form-control-custom" maxlength="13"
                        placeholder="0912345678 or +251912345678" value="<?php echo e($user['phone'] ?? ''); ?>"
                        autocomplete="tel">

                    <small class="text-muted">
                        Enter a valid Ethiopian mobile number. This field is optional.
                    </small>
                </div>

                <button type="submit" class="btn-custom btn-primary-custom w-100">
                    Update Profile
                </button>

            </form>

            <div class="text-center mt-4">
                <a href="../index.php" class="auth-link">
                    Back to Home
                </a>
            </div>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>