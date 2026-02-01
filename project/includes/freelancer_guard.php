<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Freelancer') {
  http_response_code(403);
  die("Access denied.");
}
