<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

requireRole('admin');

$message = '';
$message_type = 'danger';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate user ID.
$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$user_id || $user_id <= 0) {
    exit('Invalid user ID.');
}

// Retrieve user.
$stmt = $conn->prepare(
    "SELECT id, full_name, email, phone, role_id, status
     FROM users
     WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    exit('User not found.');
}

// Save original role and status before processing changes.
$original_role_id = (int) $user['role_id'];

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

        $role_id = filter_var(
            $_POST['role_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        // Preserve submitted values in the form.
        $user['full_name'] = $full_name;
        $user['email'] = $email;
        $user['phone'] = $phone;
        $user['role_id'] = $role_id ?: 0;
        $user['status'] = $status;

        // Validate fields.
        if ($full_name === '' || $email === '') {
            $message = 'Name and email are required.';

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

        } elseif (!$role_id || $role_id <= 0) {
            $message = 'Please select a valid role.';

        } elseif (!in_array($status, ['active', 'inactive'], true)) {
            $message = 'Please select a valid account status.';

        } else {

            // Verify that the selected role exists.
            $stmt = $conn->prepare(
                "SELECT id FROM roles WHERE id = ?"
            );

            $stmt->bind_param("i", $role_id);
            $stmt->execute();

            $role_exists = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$role_exists) {
                $message = 'The selected role does not exist.';

            } elseif (
                $user_id === (int) $_SESSION['user_id'] &&
                $role_id !== $original_role_id
            ) {
                $message = 'You cannot change your own administrator role.';

            } elseif (
                $user_id === (int) $_SESSION['user_id'] &&
                $status !== 'active'
            ) {
                $message = 'You cannot deactivate your own account.';

            } else {

                // Check for duplicate email.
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
                             SET full_name = ?,
                                 email = ?,
                                 phone = ?,
                                 role_id = ?,
                                 status = ?
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "sssisi",
                            $full_name,
                            $email,
                            $phone,
                            $role_id,
                            $status,
                            $user_id
                        );

                        $stmt->execute();
                        $stmt->close();

                        $message = 'User updated successfully.';
                        $message_type = 'success';

                    } catch (mysqli_sql_exception $e) {
                        $message = 'Unable to update the user. Please try again.';
                    }
                }
            }
        }
    }
}

// Retrieve available roles.
$roles_result = $conn->query(
    "SELECT id, role_name FROM roles ORDER BY id ASC"
);

// Shared page layout.
$pageTitle = 'Edit User | CampusEats';
require_once '../includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-12 col-md-9 col-lg-7">

        <div class="ui-card">

            <div class="text-center mb-4">
                <h2 class="ui-card-title">Edit User</h2>

                <p>
                    Update the user's personal information, role, and account status.
                </p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert-custom alert-<?php echo e($message_type); ?>-custom mb-3" role="alert">
                    <?php echo e($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit_user.php?id=<?php echo (int) $user_id; ?>">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['csrf_token']); ?>">

                <div class="form-group mb-3">
                    <label for="full_name" class="form-label">
                        Full Name
                    </label>

                    <input type="text" id="full_name" name="full_name" class="form-control-custom" maxlength="100"
                        placeholder="Enter full name" value="<?php echo e($user['full_name']); ?>" required>
                </div>

                <div class="form-group mb-3">
                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <input type="email" id="email" name="email" class="form-control-custom" maxlength="150"
                        placeholder="Enter email address" value="<?php echo e($user['email']); ?>" required>
                </div>

                <div class="form-group mb-3">
                    <label for="phone" class="form-label">
                        Phone Number
                    </label>

                    <input type="tel" id="phone" name="phone" class="form-control-custom" maxlength="13"
                        placeholder="0912345678 or +251912345678" value="<?php echo e($user['phone'] ?? ''); ?>">

                    <small class="text-muted">
                        Enter a valid Ethiopian mobile number.
                    </small>
                </div>

                <div class="form-group mb-3">
                    <label for="role_id" class="form-label">
                        User Role
                    </label>

                    <select name="role_id" id="role_id" class="form-control-custom" required>

                        <?php while ($role = $roles_result->fetch_assoc()): ?>

                            <option value="<?php echo (int) $role['id']; ?>" <?php echo (int) $user['role_id'] === (int) $role['id'] ? 'selected' : ''; ?>>
                                <?php echo e($role['role_name']); ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group mb-4">
                    <label for="status" class="form-label">
                        Account Status
                    </label>

                    <select name="status" id="status" class="form-control-custom" required>

                        <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>
                            Active
                        </option>

                        <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>
                            Inactive
                        </option>

                    </select>
                </div>

                <button type="submit" class="btn-custom btn-primary-custom w-100">
                    Update User
                </button>

            </form>

            <div class="text-center mt-4">
                <a href="manage_users.php" class="auth-link">
                    Back to Manage Users
                </a>
            </div>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>