<?php
require_once "includes/init.php";
require_once "includes/db.php";

$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';
$userId     = $isLoggedIn ? ($_SESSION['user_id'] ?? '') : '';

if (!$isLoggedIn || !in_array($userRole, ['Client','Freelancer'], true)) {
  $_SESSION['flash_error'] = "Please login firstx first.";
  header("Location: login.php");
  exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

$serviceId = trim((string)($_POST['service_id'] ?? ''));
$redirect  = trim((string)($_POST['redirect'] ?? 'services.php'));
if ($redirect === '') $redirect = 'services.php';

if ($serviceId === '') {
  $_SESSION['flash_error'] = "Invalid service.";
  header("Location: $redirect");
  exit;
}

/* get service + owner + status */
$stmt = $pdo->prepare("
  SELECT service_id, freelancer_id, status
  FROM services
  WHERE service_id = :sid
  LIMIT 1
");
$stmt->execute([':sid' => $serviceId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
  $_SESSION['flash_error'] = "Service not found.";
  header("Location: $redirect");
  exit;
}

if (($row['status'] ?? '') !== 'Active') {
  $_SESSION['flash_error'] = "Service is inactive.";
  header("Location: $redirect");
  exit;
}

/* freelancer cannot add own service */
if ($userRole === 'Freelancer' && (string)$row['freelancer_id'] === (string)$userId) {
  $_SESSION['flash_error'] = "You can't add your own service to cart.";
  header("Location: $redirect");
  exit;
}

/* no duplicates */
if (in_array($serviceId, array_map(fn($x) => trim((string)$x), $_SESSION['cart']), true)) {
  $_SESSION['flash_error'] = "Service already in cart";
  header("Location: $redirect");
  exit;
}

/* add */
$_SESSION['cart'][] = $serviceId;

$_SESSION['flash_success'] = "Service added to cart successfully!";
header("Location: $redirect");
exit;
