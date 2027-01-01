<?php

require_once '../includes/auth.php';
require_once '../config/db.php';

// Only administrators can access this page.
requireRole('admin');

$message = '';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve all users and their roles.
try {

    $sql = "SELECT
                users.id,
                users.full_name,
                users.email,
                users.phone,
                users.status,
                users.created_at,
                roles.role_name
            FROM users
            JOIN roles ON users.role_id = roles.id
            ORDER BY users.id DESC";

    $result = $conn->query($sql);

} catch (Throwable $e) {

    $result = false;
    $message = 'Unable to retrieve users. Please try again.';
}

// Shared page layout.
$pageTitle = 'Manage Users | CampusEats';
require_once '../includes/header.php';

?>

<div class="py-4">

    <div class="page-heading mb-4">
        <h1>Manage Users</h1>

        <p>
            Welcome, <?php echo e($_SESSION['full_name']); ?>.
            View and manage registered CampusEats users.
        </p>
    </div>

    <div class="ui-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <h2 class="ui-card-title mb-0">
                Registered Users
            </h2>

        </div>

        <?php if ($message !== ''): ?>

            <div class="alert-custom alert-danger-custom mb-3" role="alert">
                <?php echo e($message); ?>
            </div>

        <?php elseif ($result && $result->num_rows > 0): ?>

            <div class="table-wrapper">

                <table class="table-custom">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($user = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int) $user['id']; ?>
                                </td>

                                <td>
                                    <?php echo e($user['full_name']); ?>
                                </td>

                                <td>
                                    <?php echo e($user['email']); ?>
                                </td>

                                <td>
                                    <?php echo e($user['phone'] ?? ''); ?>
                                </td>

                                <td>
                                    <?php echo e($user['role_name']); ?>
                                </td>

                                <td>

                                    <?php if ($user['status'] === 'active'): ?>

                                        <span class="status-success">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="status-danger">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?php echo e($user['created_at'] ?? ''); ?>
                                </td>

                                <td>

                                    <div class="d-flex flex-wrap gap-2">

                                        <a href="edit_user.php?id=<?php echo (int) $user['id']; ?>"
                                            class="btn-custom btn-secondary-custom">
                                            Edit
                                        </a>

                                        <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>

                                            <form action="toggle_user_status.php" method="POST">

                                                <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?php echo e($_SESSION['csrf_token']); ?>">

                                                <button type="submit"
                                                    class="btn-custom <?php echo $user['status'] === 'active' ? 'btn-danger-custom' : 'btn-primary-custom'; ?>">
                                                    <?php
                                                    echo $user['status'] === 'active'
                                                        ? 'Deactivate'
                                                        : 'Activate';
                                                    ?>
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="status-neutral">
                                                Current Account
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php elseif ($result): ?>

            <p class="text-muted">
                No registered users found.
            </p>

        <?php else: ?>

            <div class="alert-custom alert-danger-custom" role="alert">
                Unable to retrieve users. Please try again.
            </div>

        <?php endif; ?>

        <div class="mt-4">
            <a href="../index.php" class="auth-link">
                Back to Home
            </a>
        </div>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>