<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once "includes/freelancer_guard.php";
require_once "includes/db.php";

if (!isset($_SESSION['create_service']['title'])) {
  header("Location: create-service-step1.php");
  exit;
}
if (empty($_SESSION['create_service']['tmp_images'])) {
  header("Location: create-service-step2.php");
  exit;
}

$data = $_SESSION['create_service'];

/* ✅ user_id عندك VARCHAR(10) */
$userId = $_SESSION['user_id'] ?? '';
if ($userId === '') {
  header("Location: login.php");
  exit;
}

$err = [];

function gen_service_id_10() {
  return (string)random_int(1000000000, 9999999999);
}

function service_id_exists($pdo, $sid) {
  $st = $pdo->prepare("SELECT 1 FROM services WHERE service_id = :sid LIMIT 1");
  $st->execute([':sid' => $sid]);
  return (bool)$st->fetchColumn();
}

/* ✅ DB rule: title unique per freelancer */
function title_exists_for_freelancer($pdo, $fid, $title) {
  $st = $pdo->prepare("
    SELECT 1 FROM services
    WHERE freelancer_id = :fid AND title = :t
    LIMIT 1
  ");
  $st->execute([':fid' => $fid, ':t' => $title]);
  return (bool)$st->fetchColumn();
}

/* ✅ DB rule: max 50 active services per freelancer */
function active_count_for_freelancer($pdo, $fid) {
  $st = $pdo->prepare("
    SELECT COUNT(*) FROM services
    WHERE freelancer_id = :fid AND status = 'Active'
  ");
  $st->execute([':fid' => $fid]);
  return (int)$st->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // DB rules checks
  $title = $data['title'] ?? '';
  if (title_exists_for_freelancer($pdo, $userId, $title)) {
    $err['db'] = "You already have a service with the same title. Please go back and change the title.";
  }

  if (empty($err) && active_count_for_freelancer($pdo, $userId) >= 50) {
    $err['db'] = "Maximum 50 active services allowed. Please deactivate an existing service first.";
  }

  // Generate unique 10-digit Service ID
  if (empty($err)) {
    $serviceId = gen_service_id_10();
    $tries = 0;
    while (service_id_exists($pdo, $serviceId) && $tries < 20) {
      $serviceId = gen_service_id_10();
      $tries++;
    }
    if (service_id_exists($pdo, $serviceId)) {
      $err['db'] = "Could not generate a unique Service ID. Please retry.";
    }
  }

  // Move images into permanent folder (and ensure image_1 is MAIN)
  if (empty($err)) {

    $finalDirRel = "uploads/services/$serviceId";
    $finalDirAbs = __DIR__ . "/$finalDirRel";
    if (!is_dir($finalDirAbs)) mkdir($finalDirAbs, 0777, true);
    @chmod($finalDirAbs, 0777);


    $tmpImgs = $data['tmp_images'] ?? [];               // keys 1..3
    $mainIdx = (int)($data['main_tmp_index'] ?? 1);

    // build ordered list: MAIN first, then others
    $order = [];
    if (isset($tmpImgs[$mainIdx])) $order[] = $mainIdx;
    foreach ([1,2,3] as $i) {
      if ($i === $mainIdx) continue;
      if (isset($tmpImgs[$i])) $order[] = $i;
    }

    $finalPaths = []; // will become [image_01, image_02, image_03]
    $idx = 1;

    foreach ($order as $k) {
      $tmpRel = $tmpImgs[$k];
      $tmpAbs = __DIR__ . "/$tmpRel";
      if (!file_exists($tmpAbs)) continue;

      $ext = strtolower(pathinfo($tmpAbs, PATHINFO_EXTENSION));
      $finalName = sprintf("image_%02d.%s", $idx, $ext);
      $finalAbs  = "$finalDirAbs/$finalName";
      $finalRel  = "$finalDirRel/$finalName";

      if (!copy($tmpAbs, $finalAbs)) {
  $err['move'] = "Failed to move images. Please retry.";
  break;
}
@unlink($tmpAbs);


      $finalPaths[$idx] = $finalRel;
      $idx++;
      if ($idx > 3) break;
    }

    if (empty($err) && empty($finalPaths[1])) {
      $err['move'] = "No images were saved. Please go back and upload again.";
    }
  }

  // Insert into DB
  if (empty($err)) {
    try {
      $pdo->beginTransaction();

      $stmt = $pdo->prepare("
        INSERT INTO services (
          service_id, freelancer_id, title, category, subcategory, description,
          price, delivery_time, revisions_included,
          image_1, image_2, image_3,
          status, featured_status
        ) VALUES (
          :sid, :fid, :title, :cat, :sub, :descr,
          :price, :delivery, :rev,
          :img1, :img2, :img3,
          'Active', 'No'
        )
      ");

      $stmt->execute([
        ':sid'      => $serviceId,
        ':fid'      => $userId,
        ':title'    => $data['title'],
        ':cat'      => $data['category'],
        ':sub'      => $data['subcategory'],
        ':descr'    => $data['description'],
        ':price'    => $data['price'],
        ':delivery' => $data['delivery_days'],
        ':rev'      => $data['revisions'],
        ':img1'     => $finalPaths[1],
        ':img2'     => $finalPaths[2] ?? null,
        ':img3'     => $finalPaths[3] ?? null,
      ]);

      $pdo->commit();

      // clear session + success
      unset($_SESSION['create_service']);

      $_SESSION['flash_success'] = "Service created successfully! Service ID: $serviceId";
      header("Location: my-services.php");
      exit;

    } catch (Exception $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $err['db'] = "Database error. Please retry.";
    }
  }
}

$mainTmp = (int)($data['main_tmp_index'] ?? 1);
?>

<?php include "includes/header.php"; ?>
<div class="page-grid">
  <aside class="navigation">
    <?php require_once "includes/nav.php"; ?>
  </aside>

<main class="main">
  <div class="card">

    <h2 class="heading-secondary">Step 3: Review &amp; Confirm</h2>

    <div class="form-actions">
      <a class="btn btn-secondary" href="create-service-step2.php">Back</a>
      <a class="btn btn-secondary" href="create-service-cancel-confirm.php?back=create-service-step3.php">Cancel</a>
    </div>

    <?php if (!empty($err['move'])): ?>
      <div class="form-error"><?php echo htmlspecialchars($err['move']); ?></div>
    <?php endif; ?>

    <?php if (!empty($err['db'])): ?>
      <div class="form-error"><?php echo htmlspecialchars($err['db']); ?></div>
    <?php endif; ?>

    <h3 class="heading-tertiary">Basic Info</h3>
    <ul class="list">
      <li><strong>Title:</strong> <?php echo htmlspecialchars($data['title'] ?? ''); ?></li>
      <li><strong>Category:</strong> <?php echo htmlspecialchars($data['category'] ?? ''); ?></li>
      <li><strong>Subcategory:</strong> <?php echo htmlspecialchars($data['subcategory'] ?? ''); ?></li>
      <li><strong>Delivery:</strong> <?php echo (int)($data['delivery_days'] ?? 0); ?> days</li>
      <li><strong>Revisions:</strong> <?php echo (int)($data['revisions'] ?? 0); ?></li>
      <li><strong>Price:</strong> $<?php echo htmlspecialchars((string)($data['price'] ?? '')); ?></li>
    </ul>

    <h3 class="heading-tertiary">Description</h3>
    <p><?php echo nl2br(htmlspecialchars($data['description'] ?? '')); ?></p>

    <h3 class="heading-tertiary">Images (temp preview)</h3>

<?php if (empty($data['tmp_images'])): ?>
  <p class="muted">No images found.</p>
<?php else: ?>
  <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:12px;">
    <?php foreach (($data['tmp_images'] ?? []) as $k => $p): ?>
      <div style="width:220px; border:1px solid #ddd; border-radius:10px; padding:10px;">
        <div style="font-size:13px; margin-bottom:6px;">
          <strong>#<?php echo (int)$k; ?></strong>
          <?php if ((int)$k === (int)$mainTmp): ?>
            <span style="margin-left:8px; padding:2px 8px; border-radius:999px; background:#0d6efd; color:#fff; font-size:12px;">MAIN</span>
          <?php endif; ?>
        </div>

        <img
          src="<?php echo htmlspecialchars($p); ?>"
          alt="temp image <?php echo (int)$k; ?>"
          style="width:100%; height:140px; object-fit:cover; border-radius:8px; display:block;"
          onerror="this.style.display='none';"
        >

        <div style="font-size:12px; margin-top:6px; color:#666; word-break:break-all;">
          <?php echo htmlspecialchars($p); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>


    <form method="post" class="form-actions">
      <button type="submit" class="btn btn-primary">Publish Service</button>
    </form>

  </div>
</main>

<?php include "includes/footer.php"; ?>
