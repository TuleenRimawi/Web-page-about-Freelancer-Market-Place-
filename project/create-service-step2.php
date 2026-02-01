<?php
if (session_status() === PHP_SESSION_NONE) session_start();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $err['__DBG_token'] = $_POST['step2_token'] ?? 'NO';
  $err['__DBG_ct'] = $_SERVER['CONTENT_TYPE'] ?? 'NONE';
  $err['__DBG_len'] = $_SERVER['CONTENT_LENGTH'] ?? 'NONE';

  $err['__DBG_upload_max_filesize'] = ini_get('upload_max_filesize');
  $err['__DBG_post_max_size'] = ini_get('post_max_size');

  $err['__DBG_img1'] = $_FILES['img1'] ?? 'IMG1_NOT_SET';
  $err['__DBG_img2'] = $_FILES['img2'] ?? 'IMG2_NOT_SET';
  $err['__DBG_img3'] = $_FILES['img3'] ?? 'IMG3_NOT_SET';

  // كمّلي كودك الطبيعي تحت (لا تعملي exit)
}
require_once "includes/freelancer_guard.php";

// لازم يكون ستيب1 محفوظ
if (!isset($_SESSION['create_service']['title'])) {
  header("Location: create-service-step1.php");
  exit;
}

$err = [];

// ✅ user_id عندك VARCHAR(10)
$userId = $_SESSION['user_id'] ?? '';
if ($userId === '') {
  header("Location: login.php");
  exit;
}

// Temp folder per user
$tmpDirAbs = __DIR__ . "/uploads/tmp_services/$userId";
$tmpDirRel = "uploads/tmp_services/$userId";

if (!is_dir($tmpDirAbs)) {
  mkdir($tmpDirAbs, 0777, true);
  @chmod($tmpDirAbs, 0777);
}

function ok_ext($name) {
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  return in_array($ext, ['jpg','jpeg','png'], true);
}

function img_dims_ok($absPath) {
  $info = @getimagesize($absPath);
  if ($info === false) return false;
  return ($info[0] >= 800 && $info[1] >= 600);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  

  // previous temp images
  $prevImgs = $_SESSION['create_service']['tmp_images'] ?? [];
  $allImgs  = $prevImgs;

  // selected main
  $mainIndex = $_POST['main_image'] ?? '1';
  if (!in_array($mainIndex, ['1','2','3'], true)) $mainIndex = '1';
  $mainIndex = (int)$mainIndex;

  // ✅ لو ما اختارت أي ملف جديد ولا في صور قديمة
  $noNewFiles =
    (empty($_FILES['img1']) || $_FILES['img1']['error'] === UPLOAD_ERR_NO_FILE) &&
    (empty($_FILES['img2']) || $_FILES['img2']['error'] === UPLOAD_ERR_NO_FILE) &&
    (empty($_FILES['img3']) || $_FILES['img3']['error'] === UPLOAD_ERR_NO_FILE);

  if ($noNewFiles && empty($prevImgs)) {
    $err['img1'] = "Service Image 1 is required";
    $err['imgs'] = "Minimum 1 image required";
  }

  // upload up to 3 images
  for ($i = 1; $i <= 3; $i++) {
    $f = $_FILES["img$i"] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) continue;

    if ($f['error'] !== UPLOAD_ERR_OK) { $err["img$i"] = "Upload failed (error code: {$f['error']})"; continue; }
    if ($f['size'] > 5 * 1024 * 1024) { $err["img$i"] = "Max file size is 5MB"; continue; }
    if (!ok_ext($f['name'])) { $err["img$i"] = "Only JPG, JPEG, PNG allowed"; continue; }

    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $destName = "tmp_" . time() . "_$i.$ext";
    $destAbs  = "$tmpDirAbs/$destName";
    $destRel  = "$tmpDirRel/$destName";

    if (!move_uploaded_file($f['tmp_name'], $destAbs)) {
      $err["img$i"] = "Could not save file (move_uploaded_file failed)";
        $err["debug"] = "tmp={$f['tmp_name']} dest=$destAbs";
      continue;
    }

    if (!img_dims_ok($destAbs)) {
      @unlink($destAbs);
      $err["img$i"] = "Min dimensions 800x600";
      continue;
    }

    // ✅ keep keys 1..3
    $allImgs[$i] = $destRel;
  }

  // if still no images at all
  if (empty($allImgs)) {
    $err['imgs'] = "Minimum 1 image required";
  }

  // enforce "image 1 required" when starting fresh (UI requirement)
  if (empty($prevImgs) && !isset($allImgs[1])) {
    $err['img1'] = "Service Image 1 is required";
  }

  // main image must exist
  if (!isset($allImgs[$mainIndex])) {
    $keys = array_keys($allImgs);
    $mainIndex = !empty($keys) ? (int)$keys[0] : 1;
  }

  if (empty($err)) {
    $_SESSION['create_service']['tmp_images'] = $allImgs;
    $_SESSION['create_service']['main_tmp_index'] = $mainIndex;

    header("Location: create-service-step3.php");
    exit;
  }
}

$tmpImgs = $_SESSION['create_service']['tmp_images'] ?? [];
$mainTmp = (int)($_SESSION['create_service']['main_tmp_index'] ?? 1);
?>



<?php include "includes/header.php"; ?>
<div class="page-grid">
  <aside class="navigation">
    <?php require_once "includes/nav.php"; ?>
  </aside>

  <main class="main">
    <div class="card form-container">

      <h2 class="heading-secondary">Step 2: Upload Images</h2>

      <div class="form-actions">
        <a class="btn btn-secondary" href="create-service-step1.php">Back</a>
        <a class="btn btn-secondary" href="create-service-cancel-confirm.php?back=create-service-step2.php">Cancel</a>
      </div>

      <?php if (!empty($err['imgs'])): ?>
        <div class="form-error"><?php echo htmlspecialchars($err['imgs']); ?></div>
      <?php endif; ?>

      <form method="post" action="create-service-step2.php" enctype="multipart/form-data" novalidate>


        <div class="form-group">
          <label class="form-label" for="img1">Service Image 1 (required)</label>
          <input class="form-input <?php echo !empty($err['img1']) ? 'input-error' : ''; ?>"
                 type="file" id="img1" name="img1" accept=".jpg,.jpeg,.png">
          <?php if (!empty($err['img1'])): ?>
            <div class="form-error"><?php echo htmlspecialchars($err['img1']); ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label class="form-label" for="img2">Service Image 2 (optional)</label>
          <input class="form-input <?php echo !empty($err['img2']) ? 'input-error' : ''; ?>"
                 type="file" id="img2" name="img2" accept=".jpg,.jpeg,.png">
          <?php if (!empty($err['img2'])): ?>
            <div class="form-error"><?php echo htmlspecialchars($err['img2']); ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label class="form-label" for="img3">Service Image 3 (optional)</label>
          <input class="form-input <?php echo !empty($err['img3']) ? 'input-error' : ''; ?>"
                 type="file" id="img3" name="img3" accept=".jpg,.jpeg,.png">
          <?php if (!empty($err['img3'])): ?>
            <div class="form-error"><?php echo htmlspecialchars($err['img3']); ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <div class="form-label">Select main image:</div>

          <label class="radio">
            <input type="radio" name="main_image" value="1"
              <?php echo ($mainTmp === 1 ? 'checked' : ''); ?>
              <?php echo (!isset($tmpImgs[1]) ? 'disabled' : ''); ?>

             >
            Image 1
          </label>

          <label class="radio">
            <input type="radio" name="main_image" value="2"
              <?php echo ($mainTmp === 2 ? 'checked' : ''); ?>
              <?php echo (!isset($tmpImgs[2]) ? 'disabled' : ''); ?>>
            Image 2
          </label>

          <label class="radio">
            <input type="radio" name="main_image" value="3"
              <?php echo ($mainTmp === 3 ? 'checked' : ''); ?>
              <?php echo (!isset($tmpImgs[3]) ? 'disabled' : ''); ?>>
            Image 3
          </label>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Continue</button>
        </div>

      </form>

      <hr>

      <h3 class="heading-tertiary">Temp images saved (Preview)</h3>

<?php if (empty($tmpImgs)): ?>
  <p class="muted">No images yet</p>
<?php else: ?>
  <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:12px;">
    <?php foreach ($tmpImgs as $k => $p): ?>
      <div style="width:200px; border:1px solid #ddd; border-radius:10px; padding:10px;">
        <div style="font-size:13px; margin-bottom:6px;">
          <strong>#<?php echo (int)$k; ?></strong>
          <?php if ((int)$k === (int)$mainTmp): ?>
            <span style="margin-left:8px; padding:2px 8px; border-radius:999px; background:#0d6efd; color:#fff; font-size:12px;">MAIN</span>
          <?php endif; ?>
        </div>

        <img
          src="<?php echo htmlspecialchars($p); ?>"
          alt="temp image <?php echo (int)$k; ?>"
          style="width:100%; height:130px; object-fit:cover; border-radius:8px; display:block;"
          onerror="this.style.display='none';"
        >

        <div style="font-size:12px; margin-top:6px; color:#666; word-break:break-all;">
          <?php echo htmlspecialchars($p); ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>


    </div>
  </main>
</div>

<?php include "includes/footer.php"; ?>
