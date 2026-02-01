<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once "includes/freelancer_guard.php";
require_once "includes/service_meta.php";
require_once "includes/db.php";

if (!isset($_SESSION['create_service'])) $_SESSION['create_service'] = [];

$err = [];

$userId = $_SESSION['user_id'] ?? ''; // VARCHAR(10)

$title = $_SESSION['create_service']['title'] ?? '';
$category = $_SESSION['create_service']['category'] ?? '';
$subcategory = $_SESSION['create_service']['subcategory'] ?? '';
$description = $_SESSION['create_service']['description'] ?? '';
$delivery_days = $_SESSION['create_service']['delivery_days'] ?? '';
$revisions = $_SESSION['create_service']['revisions'] ?? '';
$price = $_SESSION['create_service']['price'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $title = trim($_POST['title'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $subcategory = trim($_POST['subcategory'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $delivery_days = trim($_POST['delivery_days'] ?? '');
  $revisions = trim($_POST['revisions'] ?? '');
  $price = trim($_POST['price'] ?? '');

  // Title
  if ($title === '') $err['title'] = "Service title is required";
  else if (mb_strlen($title) < 10 || mb_strlen($title) > 100) $err['title'] = "Title must be 10-100 characters";

  // Category
  if ($category === '') $err['category'] = "Category is required";
  else if (!is_valid_category($category, $CATS)) $err['category'] = "Must be valid category from predefined list";

  // Subcategory
  if ($subcategory === '') $err['subcategory'] = "Subcategory is required";
  else if (!is_valid_subcategory($category, $subcategory, $CATS)) $err['subcategory'] = "Must be valid subcategory for selected category";

  // Description
  if ($description === '') $err['description'] = "Description is required";
  else if (mb_strlen($description) < 100 || mb_strlen($description) > 2000) $err['description'] = "Description must be 100-2000 characters";

  // Delivery
  if ($delivery_days === '') $err['delivery_days'] = "Delivery time is required";
  else if (!ctype_digit($delivery_days) || (int)$delivery_days < 1 || (int)$delivery_days > 90)
    $err['delivery_days'] = "Delivery time must be 1-90 days";

  // Revisions
  if ($revisions === '') $err['revisions'] = "Number of revisions is required";
  else if (!ctype_digit($revisions) || (int)$revisions < 0 || (int)$revisions > 999)
    $err['revisions'] = "Revisions must be 0-999";

  // Price
  if ($price === '') $err['price'] = "Price is required";
  else if (!is_numeric($price) || (float)$price < 5 || (float)$price > 10000)
    $err['price'] = "Price must be between $5 and $10,000";

  /* ✅ DB rules (required by Use Case) */
  if (empty($err)) {

    // 1) Max 50 active services per freelancer
    $st = $pdo->prepare("
      SELECT COUNT(*) AS c
      FROM services
      WHERE freelancer_id = :fid AND status = 'Active'
    ");
    $st->execute([':fid' => $userId]);
    $activeCount = (int)($st->fetchColumn() ?? 0);

    if ($activeCount >= 50) {
      $err['title'] = "You reached the maximum limit of 50 active services.";
    }
  }

  if (empty($err)) {

    // 2) Title unique per freelancer (case-insensitive)
    $st = $pdo->prepare("
      SELECT COUNT(*) 
      FROM services
      WHERE freelancer_id = :fid
        AND LOWER(title) = LOWER(:t)
    ");
    $st->execute([
      ':fid' => $userId,
      ':t'   => $title
    ]);
    $exists = (int)($st->fetchColumn() ?? 0);

    if ($exists > 0) {
      $err['title'] = "You already have a service with the same title.";
    }
  }

  if (empty($err)) {
    $_SESSION['create_service']['title'] = $title;
    $_SESSION['create_service']['category'] = $category;
    $_SESSION['create_service']['subcategory'] = $subcategory;
    $_SESSION['create_service']['description'] = $description;
    $_SESSION['create_service']['delivery_days'] = (int)$delivery_days;
    $_SESSION['create_service']['revisions'] = (int)$revisions;
    $_SESSION['create_service']['price'] = (float)$price;

    header("Location: create-service-step2.php");
    exit;
  }
}
?>

<?php include "includes/header.php"; ?>
<div class="page-grid">
  <aside class="navigation">
    <?php require_once "includes/nav.php"; ?>
  </aside>

<main class="main">
  <div class="card form-container">

    <h2 class="heading-secondary">Step 1: Basic Information</h2>

    <div class="form-actions">
      <a class="btn btn-secondary" href="create-service-cancel-confirm.php?back=create-service-step1.php">Cancel</a>
    </div>

    <form method="post" novalidate>

      <div class="form-group">
        <label class="form-label" for="title">Service Title <span class="req">*</span></label>
        <input
          class="form-input <?php echo !empty($err['title']) ? 'input-error' : ''; ?>"
          type="text"
          id="title"
          name="title"
          value="<?php echo htmlspecialchars($title); ?>"
        />
        <?php if (!empty($err['title'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['title']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="category">Category <span class="req">*</span></label>
        <select
          class="form-select <?php echo !empty($err['category']) ? 'input-error' : ''; ?>"
          id="category"
          name="category"
        >
          <option value="">-- Select --</option>
          <?php foreach ($CATS as $cat => $subs): ?>
            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($category === $cat ? 'selected' : ''); ?>>
              <?php echo htmlspecialchars($cat); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($err['category'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['category']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="subcategory">Subcategory <span class="req">*</span></label>
        <select
          class="form-select <?php echo !empty($err['subcategory']) ? 'input-error' : ''; ?>"
          id="subcategory"
          name="subcategory"
        >
          <option value="">-- Select --</option>
          <?php foreach ($CATS as $cat => $subs): ?>
            <optgroup label="<?php echo htmlspecialchars($cat); ?>">
              <?php foreach ($subs as $sub): ?>
                <option value="<?php echo htmlspecialchars($sub); ?>" <?php echo ($subcategory === $sub ? 'selected' : ''); ?>>
                  <?php echo htmlspecialchars($sub); ?>
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($err['subcategory'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['subcategory']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="description">Description <span class="req">*</span></label>
        <textarea
          class="form-input <?php echo !empty($err['description']) ? 'input-error' : ''; ?>"
          id="description"
          name="description"
          rows="6"
        ><?php echo htmlspecialchars($description); ?></textarea>
        <?php if (!empty($err['description'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['description']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="delivery_days">Delivery Time (days) <span class="req">*</span></label>
        <input
          class="form-input <?php echo !empty($err['delivery_days']) ? 'input-error' : ''; ?>"
          type="number"
          id="delivery_days"
          name="delivery_days"
          value="<?php echo htmlspecialchars($delivery_days); ?>"
        />
        <?php if (!empty($err['delivery_days'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['delivery_days']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="revisions">Revisions Included <span class="req">*</span></label>
        <input
          class="form-input <?php echo !empty($err['revisions']) ? 'input-error' : ''; ?>"
          type="number"
          id="revisions"
          name="revisions"
          value="<?php echo htmlspecialchars($revisions); ?>"
        />
        <?php if (!empty($err['revisions'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['revisions']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label" for="price">Price (USD) <span class="req">*</span></label>
        <input
          class="form-input <?php echo !empty($err['price']) ? 'input-error' : ''; ?>"
          type="number"
          step="0.01"
          id="price"
          name="price"
          value="<?php echo htmlspecialchars($price); ?>"
        />
        <?php if (!empty($err['price'])): ?>
          <div class="form-error"><?php echo htmlspecialchars($err['price']); ?></div>
        <?php endif; ?>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Continue</button>
      </div>

    </form>

  </div>
</main>

<?php include "includes/footer.php"; ?>
