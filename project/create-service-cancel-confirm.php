<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once "includes/freelancer_guard.php";

$back = $_GET['back'] ?? 'create-service-step1.php';
$allowed = ['create-service-step1.php','create-service-step2.php','create-service-step3.php'];
if (!in_array($back, $allowed, true)) {
  $back = 'create-service-step1.php';
}
?>



<?php include "includes/header.php"; ?>

<div class="page-grid">
  <aside class="navigation">
    <?php include "includes/nav.php"; ?>
  </aside>

  <main class="main">
    <div class="card message warning">
      <h2 class="heading-secondary">Unsaved Changes</h2>
      <p>You have unsaved changes. Are you sure you want to cancel creating this service?</p>

      <div class="form-actions">
        <a class="btn btn-secondary" href="<?= htmlspecialchars($back) ?>">Keep Editing</a>
        <a class="btn btn-danger" href="create-service-cancel.php">Yes, Cancel</a>
      </div>
    </div>
  </main>

  <aside class="sidebar"></aside>
</div>

<?php include "includes/footer.php"; ?>
