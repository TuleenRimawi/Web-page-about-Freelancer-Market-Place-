<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$id = trim($_POST['service_id'] ?? '');
if ($id !== '' && !empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = array_values(array_filter(
    $_SESSION['cart'],
    fn($x) => (string)$x !== (string)$id
  ));
}

header("Location: cart.php");
exit;
