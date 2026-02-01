<?php
$isLoggedIn =
    !empty($_SESSION['auth'])
    || !empty($_SESSION['user'])
    || !empty($_SESSION['user_id']);

$userRole =
    ($_SESSION['user_role'] ?? null)
    ?? ($_SESSION['user']['role'] ?? null)
    ?? ($_SESSION['auth']['role'] ?? '');

$roleNorm = strtolower(trim((string)$userRole));

$current = basename($_SERVER['PHP_SELF']);

function navActive($file, $current) {
    return ($file === $current) ? 'nav-link-active' : '';
}
?>

<nav>
    <div class="nav-item">
        <a class="nav-link <?php echo navActive('index.php', $current); ?>" href="index.php">
            Home
        </a>
    </div>

    <div class="nav-item">
        <a class="nav-link <?php echo navActive('services.php', $current); ?>" href="services.php">
            Browse Services
        </a>
    </div>

    <?php if (!$isLoggedIn): ?>

        <div class="nav-item">
            <a class="nav-link <?php echo navActive('login.php', $current); ?>" href="login.php">
                Login
            </a>
        </div>

        <div class="nav-item">
            <a class="nav-link <?php echo navActive('register.php', $current); ?>" href="register.php">
                Sign Up
            </a>
        </div>

    <?php else: ?>

        <?php if ($roleNorm === 'freelancer'): ?>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('my-services.php', $current); ?>" href="my-services.php">
                    My Services
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('order.php', $current); ?>" href="order.php">
                    My Orders
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('profile.php', $current); ?>" href="profile.php">
                    My Profile
                </a>
            </div>
            
              <div class="nav-item">
                <a class="nav-link <?php echo navActive('cart.php', $current); ?>" href="cart.php">
                    Shopping Cart
                </a>
            </div>

        <?php else: ?>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('cart.php', $current); ?>" href="cart.php">
                    Shopping Cart
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('order.php', $current); ?>" href="order.php">
                    My Orders
                </a>
            </div>

            <div class="nav-item">
                <a class="nav-link <?php echo navActive('profile.php', $current); ?>" href="profile.php">
                    My Profile
                </a>
            </div>

        <?php endif; ?>

        <div class="nav-item">
            <a class="nav-link" href="logout.php">
                Logout
            </a>
        </div>

    <?php endif; ?>
</nav>
