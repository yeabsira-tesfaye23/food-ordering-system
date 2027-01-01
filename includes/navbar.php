
<?php

$loggedIn = isLoggedIn();
$role = currentUserRole();

$dashboardLinks = [
    'admin' => 'admin/dashboard.php',
    'customer' => 'customer/dashboard.php',
    'restaurant_owner' => 'restaurant/dashboard.php',
    'delivery_person' => 'delivery/dashboard.php'
];

$dashboardLink = $dashboardLinks[$role ?? ''] ?? null;
?>

<header class="site-header">

    <nav class="navbar navbar-expand-lg">

        <div class="container">

            <a class="navbar-brand" href="<?php echo e(url('index.php')); ?>">
                CampusEats<span class="brand-dot">.</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Open navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">

                <div class="main-navigation mx-auto">

                    <a href="<?php echo e(url('index.php')); ?>">
                        Home
                    </a>

                    <?php if ($loggedIn && $role === 'customer'): ?>

                        <a href="<?php echo e(url('customer/cart.php')); ?>">
                            My Cart
                        </a>

                        <a href="<?php echo e(url('customer/order_history.php')); ?>">
                            My Orders
                        </a>

                    <?php endif; ?>

                    <?php if ($loggedIn && $role === 'restaurant_owner'): ?>

                        <a href="<?php echo e(url('restaurant/manage_orders.php')); ?>">
                            Manage Orders
                        </a>

                        <a href="<?php echo e(url('restaurant/manage_food.php')); ?>">
                            Manage Food
                        </a>

                    <?php endif; ?>

                </div>

                <div class="header-actions ms-auto">

                    <?php if ($loggedIn && $dashboardLink): ?>

                        <a
                            class="btn-custom btn-secondary-custom"
                            href="<?php echo e(url($dashboardLink)); ?>"
                        >
                            Dashboard
                        </a>

                    <?php endif; ?>

                    <button
                        type="button"
                        class="theme-toggle"
                        id="theme-toggle"
                        aria-label="Switch theme"
                        title="Switch theme"
                    >

                        <svg
                            class="theme-icon theme-icon-moon"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path d="M20.9 13.1A9 9 0 0 1 10.9 3.1
                            9 9 0 1 0 20.9 13.1Z"/>
                        </svg>

                        <svg
                            class="theme-icon theme-icon-sun"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="4"/>
                            <path d="M12 2v2 M12 20v2 M4.93 4.93l1.42 1.42
                            M17.65 17.65l1.42 1.42 M2 12h2 M20 12h2
                            M4.93 19.07l1.42-1.42 M17.65 6.35l1.42-1.42"/>
                        </svg>

                    </button>

                </div>

            </div>

        </div>

    </nav>

</header>
