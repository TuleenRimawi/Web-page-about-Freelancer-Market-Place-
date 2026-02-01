<?php
require_once __DIR__ . "/init.php";


/* user session */
$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';
$fullName   = $isLoggedIn ? ($_SESSION['user_name'] ?? 'User') : 'Guest';

/* profile photo */
$hdrPhoto = trim($_SESSION['profile_photo'] ?? '');
if ($hdrPhoto === '') $hdrPhoto = 'images/services/profile-placeholder.png';
if ($hdrPhoto !== '' && strpos($hdrPhoto, '/') === false) {
  $hdrPhoto = 'images/services/' . $hdrPhoto;
}

/* flash messages */
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

/* cart badge (clients only) */
$cartCount = ($isLoggedIn && in_array($userRole, ['Client','Freelancer'], true))
  ? count(array_filter($_SESSION['cart'] ?? [], fn($x) => trim((string)$x) !== ''))
  : 0;
?>
<link rel="stylesheet" href="css/style.css">




<header class="header">
    <?php if ($flashSuccess !== ''): ?>
  <div class="message success"><?= htmlspecialchars($flashSuccess) ?></div>
<?php endif; ?>

<?php if ($flashError !== ''): ?>
  <div class="message error"><?= htmlspecialchars($flashError) ?></div>
<?php endif; ?>

  <div class="header-inner container">
    <div class="header-left">
      <a class="brand" href="index.php">Freelance Marketplace</a>
    </div>

    <div class="header-center">
      <form class="search-form" action="services.php" method="get">
        <input class="search-input" type="text" name="q" placeholder="Search services..." />
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
      </form>
    </div>

    <div class="header-right">
      <?php if (!$isLoggedIn): ?>
        <a class="btn btn-secondary btn-sm" href="login.php">Login</a>
        <a class="btn btn-primary btn-sm" href="register.php">Sign Up</a>
      <?php else: ?>
        <a class="profile-card <?php echo ($userRole === 'Client') ? 'profile-card-client' : 'profile-card-freelancer'; ?>" href="profile.php">
          <img class="profile-card-photo"
     src="<?php echo htmlspecialchars($hdrPhoto); ?>"
     alt="User Photo"
     onerror="this.onerror=null;this.src='images/services/profile-placeholder.png';" />

          <div class="profile-card-name"><?php echo htmlspecialchars($fullName); ?></div>
        </a>

<?php if ($isLoggedIn && in_array($userRole, ['Client', 'Freelancer'], true)): ?>
  <a class="cart-link" href="cart.php" aria-label="Shopping Cart">
    <span class="cart-icon">🛒</span>
    <?php if ($cartCount > 0): ?>
      <span class="cart-badge"><?php echo (int)$cartCount; ?></span>
    <?php endif; ?>
  </a>
<?php endif; ?>


        <?php if ($userRole === 'Freelancer'): ?>
  <a class="btn btn-primary btn-sm" href="create-service-step1.php">Add Service</a>
<?php endif; ?>

        <a class="logout-link" href="logout.php">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</header>
