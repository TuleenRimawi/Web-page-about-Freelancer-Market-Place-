<?php
require_once __DIR__ . "/includes/init.php";
require_once __DIR__ . "/includes/db.php";

$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';
$userId     = $isLoggedIn ? (string)($_SESSION['user_id'] ?? '') : '';

if (!$isLoggedIn || $userRole !== 'Client') {
  header("Location: login.php");
  exit;
}

$orderId = trim((string)($_GET['id'] ?? ''));
if ($orderId === '') {
  $_SESSION['flash_error'] = "Order not found.";
  header("Location: order.php");
  exit;
}

/* تأكيد إن الأوردَر إلك وحالته Delivered */
$st = $pdo->prepare("SELECT order_id, status, client_id FROM orders WHERE order_id=:oid LIMIT 1");
$st->execute([':oid' => $orderId]);
$o = $st->fetch(PDO::FETCH_ASSOC);

if (!$o || (string)$o['client_id'] !== $userId || (string)$o['status'] !== 'Delivered') {
  $_SESSION['flash_error'] = "Access denied or invalid status.";
  header("Location: order-details.php?id=" . urlencode($orderId));
  exit;
}

$pageTitle = "Confirm Completion";
include __DIR__ . "/includes/header.php";
?>

<div class="page-grid">
  <aside class="navigation">
    <?php include __DIR__ . "/includes/nav.php"; ?>
  </aside>

  <main class="main">
    <div class="container">
      <h1 class="heading-primary">Confirm Completion</h1>

      <div class="card mt-16">
        <p><strong>Are you sure you want to mark this order as completed?</strong></p>
        <p>This action cannot be undone.</p>

        <form method="post" action="order-actions.php" style="display:flex; gap:10px; align-items:center;">
          <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderId); ?>">
          <input type="hidden" name="action" value="complete_confirmed">
          <button type="submit" class="btn btn-success">Yes, Mark as Completed</button>

          <a class="btn btn-secondary" href="order-details.php?id=<?php echo urlencode($orderId); ?>">
            Cancel
          </a>
        </form>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . "/includes/footer.php"; ?>
