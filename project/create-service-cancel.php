<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once "includes/freelancer_guard.php";

// user_id is VARCHAR(10) => keep it as string
$userId = $_SESSION['user_id'] ?? '';
$userIdSafe = preg_replace('/[^0-9A-Za-z]/', '', $userId);

// delete temp images stored in session
if (isset($_SESSION['create_service']['tmp_images']) && is_array($_SESSION['create_service']['tmp_images'])) {
  foreach ($_SESSION['create_service']['tmp_images'] as $p) {

    $p = ltrim((string)$p, '/\\');

    // allow only our tmp folder paths
    if (strpos($p, 'uploads/tmp_services/') !== 0) continue;

    $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $p);

    if (is_file($abs)) {
      @unlink($abs);
    }
  }
}

// try remove tmp folder if empty
$tmpDirAbs = __DIR__ . DIRECTORY_SEPARATOR . "uploads/tmp_services" . DIRECTORY_SEPARATOR . $userIdSafe;
if ($userIdSafe !== '' && is_dir($tmpDirAbs)) {
  $items = @scandir($tmpDirAbs);
  if (is_array($items) && count($items) <= 2) {
    @rmdir($tmpDirAbs);
  }
}

unset($_SESSION['create_service']);

$_SESSION['flash_info'] = "Service creation cancelled.";
header("Location: my-services.php");
exit;
