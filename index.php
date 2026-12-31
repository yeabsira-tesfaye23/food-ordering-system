
<?php

$pageTitle = 'CampusEats | Food Ordering System';

require_once __DIR__ . '/includes/header.php';

?>

<!-- Homepage Hero Section -->
<section class="section">

    <div class="row align-items-center g-5">

        <div class="col-lg-6">

            <p class="text-uppercase fw-semibold">
                FOOD MADE SIMPLE
            </p>

            <h1 class="display-4 fw-bold">
                Good food.<br>
                Right on campus.
            </h1>

            <p class="lead">
                Discover campus restaurants, explore delicious meals,
                and get your orders delivered conveniently.
            </p>

            <?php if (isLoggedIn()): ?>

                <?php
                $role = currentUserRole();

                if ($role === 'customer'):
                ?>
                    <a href="<?php echo e(url('customer/order_history.php')); ?>"
                       class="btn btn-primary">
                        Explore Your Orders
                    </a>

                <?php elseif ($role === 'admin'): ?>

                    <a href="<?php echo e(url('admin/manage_users.php')); ?>"
                       class="btn btn-primary">
                        Manage Users
                    </a>

                <?php elseif ($role === 'restaurant_owner'): ?>

                    <a href="<?php echo e(url('restaurant/manage_orders.php')); ?>"
                       class="btn btn-primary">
                        Manage Orders
                    </a>

                <?php elseif ($role === 'delivery_person'): ?>

                    <a href="<?php echo e(url('delivery/dashboard.php')); ?>"
                       class="btn btn-primary">
                        Delivery Dashboard
                    </a>

                <?php endif; ?>

                <p class="mt-3">
                    Welcome,
                    <?php echo e($_SESSION['full_name'] ?? 'User'); ?>!
                </p>

            <?php else: ?>

                <a href="<?php echo e(url('auth/login.php')); ?>"
                   class="btn btn-primary">
                    Login
                </a>

                <a href="<?php echo e(url('auth/register.php')); ?>"
                   class="btn btn-outline-primary ms-2">
                    Create an Account
                </a>

            <?php endif; ?>

        </div>

        <div class="col-lg-6">

            <img
                src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=1000"
                alt="Freshly prepared food"
                class="img-fluid rounded-4"
            >

        </div>

    </div>

</section>

<?php

require_once __DIR__ . '/includes/footer.php';

?>
