<?php
/* =========================================================
   FILE 3: edit-service.php  (Use Case 5 - Edit Service)
   - Freelancer only + owner only
   - Pre-filled form
   - Editable: title, category, subcategory, description, price, delivery_time, revisions_included
   - Status radio: "Service Status" (Active/Inactive) current pre-selected
   - Featured checkbox (only if status Active)
   - Max 3 featured per freelancer
   - If status Inactive => featured_status must become No
   - Images: image_1 required always; replace optional; delete old file on replace
   - Validation:
     title 10-100
     description 100-2000
     delivery_time 1-90 (int)
     revisions_included 0-999 (int)
     price 5-10000 (numeric)
     image: JPG/JPEG/PNG max 5MB
========================================================= */

if (session_status() === PHP_SESSION_NONE) session_start();

require_once "includes/freelancer_guard.php";
require_once "includes/db.php";
require_once "includes/service_meta.php"; // must provide $CATS + validators

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'Freelancer') {
  header("Location: login.php");
  exit;
}

$userId = (int)$_SESSION['user_id'];
$serviceId = trim($_GET['id'] ?? '');

if ($serviceId === '') {
  header("Location: my-services.php");
  exit;
}

// fetch service + ownership
$svcStmt = $pdo->prepare("
  SELECT *
  FROM services
  WHERE service_id = :sid AND freelancer_id = :fid
  LIMIT 1
");
$svcStmt->execute([':sid' => $serviceId, ':fid' => $userId]);
$svc = $svcStmt->fetch();

if (!$svc) {
  $_SESSION['flash_error'] = "Service not found.";
  header("Location: my-services.php");
  exit;
}

$err = [];
$success = "";

// helpers
function ok_ext($name) {
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  return in_array($ext, ['jpg','jpeg','png'], true);
}
function save_upload_replace($fileKey, $oldPathAbs, $destDirAbs, $destRelPrefix, &$err, $errKey) {
  if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) return null;

  $f = $_FILES[$fileKey];

  if ($f['error'] !== UPLOAD_ERR_OK) { $err[$errKey] = "Upload failed"; return null; }
  if ($f['size'] > 5 * 1024 * 1024) { $err[$errKey] = "Max file size is 5MB"; return null; }
  if (!ok_ext($f['name'])) { $err[$errKey] = "Only JPG, JPEG, PNG allowed"; return null; }

  $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  $newName = $destRelPrefix . "_" . time() . "_" . random_int(1000,9999) . "." . $ext;

  $newAbs = rtrim($destDirAbs, "/\\") . "/" . $newName;
  $newRel = "uploads/services/" . basename($destDirAbs) . "/" . $newName;

  if (!move_uploaded_file($f['tmp_name'], $newAbs)) {
    $err[$errKey] = "Could not save file";
    return null;
  }

  // delete old file if exists and different
  if ($oldPathAbs && file_exists($oldPathAbs)) {
    @unlink($oldPathAbs);
  }

  return $newRel;
}

// define service folder by service_id (must already exist if created before)
$svcDirRel = "uploads/services/$serviceId";
$svcDirAbs = __DIR__ . "/$svcDirRel";
if (!is_dir($svcDirAbs)) mkdir($svcDirAbs, 0777, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $title = trim($_POST['title'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $subcategory = trim($_POST['subcategory'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $delivery_time = trim($_POST['delivery_time'] ?? '');
  $revisions_included = trim($_POST['revisions_included'] ?? '');
  $price = trim($_POST['price'] ?? '');
  $status = trim($_POST['status'] ?? '');
  $featuredWanted = isset($_POST['featured_status']) ? 'Yes' : 'No';

  // validate title
  if ($title === '') $err['title'] = "Service title is required";
  else if (mb_strlen($title) < 10 || mb_strlen($title) > 100) $err['title'] = "Title must be 10-100 characters";

  // validate category/subcategory via predefined list
  if ($category === '') $err['category'] = "Category is required";
  else if (!is_valid_category($category, $CATS)) $err['category'] = "Must be valid category from predefined list";

  if ($subcategory === '') $err['subcategory'] = "Subcategory is required";
  else if (!is_valid_subcategory($category, $subcategory, $CATS)) $err['subcategory'] = "Must be valid subcategory for selected category";

  // description
  if ($description === '') $err['description'] = "Description is required";
  else if (mb_strlen($description) < 100 || mb_strlen($description) > 2000) $err['description'] = "Description must be 100-2000 characters";

  // delivery_time
  if ($delivery_time === '') $err['delivery_time'] = "Delivery time is required";
  else if (!ctype_digit($delivery_time) || (int)$delivery_time < 1 || (int)$delivery_time > 90)
    $err['delivery_time'] = "Delivery time must be 1-90 days";

  // revisions_included
  if ($revisions_included === '') $err['revisions_included'] = "Number of revisions is required";
  else if (!ctype_digit($revisions_included) || (int)$revisions_included < 0 || (int)$revisions_included > 999)
    $err['revisions_included'] = "Revisions must be 0-999";

  // price
  if ($price === '') $err['price'] = "Price is required";
  else if (!is_numeric($price) || (float)$price < 5 || (float)$price > 10000)
    $err['price'] = "Price must be between $5 and $10,000";

  // status
  if (!in_array($status, ['Active','Inactive'], true)) $err['status'] = "Invalid status";

  // rules:
  // if Inactive => featured must be No
  if ($status === 'Inactive') $featuredWanted = 'No';

  // only Active can be featured + max 3
  if ($featuredWanted === 'Yes' && $status !== 'Active') {
    $featuredWanted = 'No';
  }

  if ($featuredWanted === 'Yes') {
    // check featured count excluding this service (so updating same featured service is ok)
    $cntStmt = $pdo->prepare("
      SELECT COUNT(*) AS c
      FROM services
      WHERE freelancer_id = :fid AND featured_status = 'Yes' AND status = 'Active' AND service_id <> :sid
    ");
    $cntStmt->execute([':fid'=>$userId, ':sid'=>$serviceId]);
    $cRow = $cntStmt->fetch();
    $count = (int)($cRow['c'] ?? 0);

    if ($count >= 3) {
      $err['featured_status'] = "Maximum of 3 featured services allowed";
    }
  }

  // current image paths (relative stored in DB)
  $old1Rel = $svc['image_1'] ?? '';
  $old2Rel = $svc['image_2'] ?? '';
  $old3Rel = $svc['image_3'] ?? '';

  $old1Abs = $old1Rel ? (__DIR__ . "/" . $old1Rel) : "";
  $old2Abs = $old2Rel ? (__DIR__ . "/" . $old2Rel) : "";
  $old3Abs = $old3Rel ? (__DIR__ . "/" . $old3Rel) : "";

  // uploads (replace only if uploaded)
  $new1Rel = save_upload_replace("image_1", $old1Abs, $svcDirAbs, "image_1", $err, "image_1");
  $new2Rel = save_upload_replace("image_2", $old2Abs, $svcDirAbs, "image_2", $err, "image_2");
  $new3Rel = save_upload_replace("image_3", $old3Abs, $svcDirAbs, "image_3", $err, "image_3");

  $final1 = $new1Rel !== null ? $new1Rel : $old1Rel;
  $final2 = $new2Rel !== null ? $new2Rel : $old2Rel;
  $final3 = $new3Rel !== null ? $new3Rel : $old3Rel;

  // at least one image must remain
  if (trim($final1) === '' && trim($final2) === '' && trim($final3) === '') {
    $err['images'] = "Minimum 1 image required";
  }

  // image_1 required (your UI says required)
  if (trim($final1) === '') {
    $err['image_1'] = $err['image_1'] ?? "Service Image 1 is required";
  }

  if (empty($err)) {
    $up = $pdo->prepare("
      UPDATE services
      SET title = :t,
          category = :c,
          subcategory = :sc,
          description = :d,
          price = :p,
          delivery_time = :dt,
          revisions_included = :r,
          image_1 = :i1,
          image_2 = :i2,
          image_3 = :i3,
          status = :st,
          featured_status = :fs
      WHERE service_id = :sid AND freelancer_id = :fid
    ");
    $up->execute([
      ':t' => $title,
      ':c' => $category,
      ':sc' => $subcategory,
      ':d' => $description,
      ':p' => (float)$price,
      ':dt' => (int)$delivery_time,
      ':r' => (int)$revisions_included,
      ':i1' => $final1,
      ':i2' => $final2,
      ':i3' => $final3,
      ':st' => $status,
      ':fs' => $featuredWanted,
      ':sid' => $serviceId,
      ':fid' => $userId
    ]);

    $_SESSION['flash_success'] = "Service updated successfully";
    header("Location: my-services.php");
    exit;
  }

  // preserve posted values for re-render
  $svc['title'] = $title;
  $svc['category'] = $category;
  $svc['subcategory'] = $subcategory;
  $svc['description'] = $description;
  $svc['price'] = $price;
  $svc['delivery_time'] = $delivery_time;
  $svc['revisions_included'] = $revisions_included;
  $svc['status'] = $status;
  $svc['featured_status'] = $featuredWanted;
  $svc['image_1'] = $final1;
  $svc['image_2'] = $final2;
  $svc['image_3'] = $final3;
}

?>
<?php include "includes/header.php"; ?>
<div class="page-grid">
  <aside class="navigation">
    <?php require_once "includes/nav.php"; ?>
  </aside>

<main class="main">
  <h1 class="heading-primary">Edit Service</h1>

  <?php if (!empty($err['images'])): ?>
    <div class="message message-error"><?= htmlspecialchars($err['images']) ?></div>
  <?php endif; ?>

  <form class="form-container card" method="post" enctype="multipart/form-data">
    <div class="form-section">
      <h2 class="heading-secondary">Service Details</h2>

      <div class="form-group">
        <label class="form-label" for="title">Service Title <span class="req">*</span></label>
        <input class="form-input <?= !empty($err['title'])?'input-error':'' ?>" type="text" id="title" name="title" value="<?= htmlspecialchars($svc['title'] ?? '') ?>">
        <div class="form-error"><?= htmlspecialchars($err['title'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="category">Category <span class="req">*</span></label>
        <select class="form-select <?= !empty($err['category'])?'input-error':'' ?>" id="category" name="category">
          <option value="">-- Select --</option>
          <?php foreach ($CATS as $cat => $subs): ?>
            <option value="<?= htmlspecialchars($cat) ?>" <?= (($svc['category'] ?? '')===$cat?'selected':'') ?>>
              <?= htmlspecialchars($cat) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-error"><?= htmlspecialchars($err['category'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="subcategory">Subcategory <span class="req">*</span></label>
        <select class="form-select <?= !empty($err['subcategory'])?'input-error':'' ?>" id="subcategory" name="subcategory">
          <option value="">-- Select --</option>
          <?php foreach ($CATS as $cat => $subs): ?>
            <optgroup label="<?= htmlspecialchars($cat) ?>">
              <?php foreach ($subs as $sub): ?>
                <option value="<?= htmlspecialchars($sub) ?>" <?= (($svc['subcategory'] ?? '')===$sub?'selected':'') ?>>
                  <?= htmlspecialchars($sub) ?>
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
        <div class="form-error"><?= htmlspecialchars($err['subcategory'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Description <span class="req">*</span></label>
        <textarea class="form-input <?= !empty($err['description'])?'input-error':'' ?>" id="description" name="description" rows="6"><?= htmlspecialchars($svc['description'] ?? '') ?></textarea>
        <div class="form-error"><?= htmlspecialchars($err['description'] ?? '') ?></div>
      </div>
    </div>

    <div class="form-section">
      <h2 class="heading-secondary">Pricing & Delivery</h2>

      <div class="form-group">
        <label class="form-label" for="delivery_time">Delivery Time (days) <span class="req">*</span></label>
        <input class="form-input <?= !empty($err['delivery_time'])?'input-error':'' ?>" type="number" id="delivery_time" name="delivery_time" value="<?= htmlspecialchars((string)($svc['delivery_time'] ?? '')) ?>">
        <div class="form-error"><?= htmlspecialchars($err['delivery_time'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="revisions_included">Revisions Included <span class="req">*</span></label>
        <input class="form-input <?= !empty($err['revisions_included'])?'input-error':'' ?>" type="number" id="revisions_included" name="revisions_included" value="<?= htmlspecialchars((string)($svc['revisions_included'] ?? '')) ?>">
        <div class="form-error"><?= htmlspecialchars($err['revisions_included'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="price">Price (USD) <span class="req">*</span></label>
        <input class="form-input <?= !empty($err['price'])?'input-error':'' ?>" type="number" step="0.01" id="price" name="price" value="<?= htmlspecialchars((string)($svc['price'] ?? '')) ?>">
        <div class="form-error"><?= htmlspecialchars($err['price'] ?? '') ?></div>
      </div>
    </div>

    <div class="form-section">
      <h2 class="heading-secondary">Images</h2>

      <div class="form-group">
        <label class="form-label" for="image_1">Service Image 1 <span class="req">*</span></label>
        <input class="form-input <?= !empty($err['image_1'])?'input-error':'' ?>" type="file" id="image_1" name="image_1" accept=".jpg,.jpeg,.png">
        <div class="form-error"><?= htmlspecialchars($err['image_1'] ?? '') ?></div>
        <?php if (!empty($svc['image_1'])): ?>
          <div class="text-muted" style="margin-top:6px;">Current: <?= htmlspecialchars($svc['image_1']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="image_2">Service Image 2 <span class="text-muted">(optional)</span></label>
        <input class="form-input <?= !empty($err['image_2'])?'input-error':'' ?>" type="file" id="image_2" name="image_2" accept=".jpg,.jpeg,.png">
        <div class="form-error"><?= htmlspecialchars($err['image_2'] ?? '') ?></div>
        <?php if (!empty($svc['image_2'])): ?>
          <div class="text-muted" style="margin-top:6px;">Current: <?= htmlspecialchars($svc['image_2']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="image_3">Service Image 3 <span class="text-muted">(optional)</span></label>
        <input class="form-input <?= !empty($err['image_3'])?'input-error':'' ?>" type="file" id="image_3" name="image_3" accept=".jpg,.jpeg,.png">
        <div class="form-error"><?= htmlspecialchars($err['image_3'] ?? '') ?></div>
        <?php if (!empty($svc['image_3'])): ?>
          <div class="text-muted" style="margin-top:6px;">Current: <?= htmlspecialchars($svc['image_3']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-section">
      <h2 class="heading-secondary">Status & Featured</h2>

      <div class="form-group">
        <label class="form-label">Service Status <span class="req">*</span></label>

        <label style="margin-right:14px;">
          <input type="radio" name="status" value="Active" <?= (($svc['status'] ?? '')==='Active'?'checked':'') ?>>
          Active
        </label>

        <label>
          <input type="radio" name="status" value="Inactive" <?= (($svc['status'] ?? '')==='Inactive'?'checked':'') ?>>
          Inactive
        </label>

        <div class="form-error"><?= htmlspecialchars($err['status'] ?? '') ?></div>
      </div>

      <div class="form-group">
        <label class="form-label" for="featured_status">
          <input type="checkbox" id="featured_status" name="featured_status"
            <?= (($svc['featured_status'] ?? '')==='Yes' && ($svc['status'] ?? '')==='Active')?'checked':'' ?>
            <?= (($svc['status'] ?? '')==='Inactive')?'disabled':'' ?>
          >
          Featured
        </label>
        <div class="form-error"><?= htmlspecialchars($err['featured_status'] ?? '') ?></div>
        <?php if (($svc['status'] ?? '')==='Inactive'): ?>
          <div class="text-muted">Only Active services can be featured.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-actions">
      <a class="btn btn-secondary" href="my-services.php">Cancel</a>
      <button class="btn btn-primary" type="submit">Update Service</button>
    </div>
  </form>
</main>

<?php include "includes/footer.php"; ?>
