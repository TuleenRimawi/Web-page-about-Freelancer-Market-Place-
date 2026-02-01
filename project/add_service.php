<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// لازم يكون db.php جوّا project/includes/
require __DIR__ . '/includes/db.php'; // defines $pdo

// auth
$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';

if (!$isLoggedIn || $userRole !== 'Freelancer') {
  header("Location: login.php");
  exit;
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
  header("Location: login.php");
  exit;
}

// messages
$err = '';
$ok  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $price = trim($_POST['price'] ?? '');

  if ($title === '' || $desc === '' || $price === '') {
    $err = "Please fill all required fields.";
  } elseif (!is_numeric($price) || (float)$price <= 0) {
    $err = "Invalid price.";
  } else {
    try {
      // ✅ عدّلي أسماء الأعمدة إذا كانت مختلفة عندك
      // services(title, description, price, freelancer_id)
      $sql = "INSERT INTO services (title, description, price, freelancer_id)
              VALUES (:t, :d, :p, :fid)";
      $stmt = $pdo->prepare($sql);
      $stmt->execute([
        ':t'   => $title,
        ':d'   => $desc,
        ':p'   => (float)$price,
        ':fid' => (int)$userId
      ]);

      $ok = "Service added successfully!";
      // تفريغ الفورم بعد الإضافة
      $title = $desc = $price = '';
    } catch (PDOException $e) {
      $err = "DB Error: " . $e->getMessage();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Service</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container mt-16">
  <h2>Add New Service</h2>

  <?php if ($err): ?>
    <div class="alert alert-danger" style="margin:12px 0;">
      <?php echo htmlspecialchars($err); ?>
    </div>
  <?php endif; ?>

  <?php if ($ok): ?>
    <div class="alert alert-success" style="margin:12px 0;">
      <?php echo htmlspecialchars($ok); ?>
    </div>
  <?php endif; ?>

  <form method="post" action="add_service.php" class="card" style="padding:16px; margin-top:12px;">
    <div style="margin-top:12px;">
      <label for="title">Title <span class="req">*</span></label><br>
      <input
        id="title"
        type="text"
        name="title"
        required
        maxlength="100"
        value="<?php echo htmlspecialchars($title ?? ''); ?>"
        style="width:100%; padding:10px;"
      >
    </div>

    <div style="margin-top:12px;">
      <label for="description">Description <span class="req">*</span></label><br>
      <textarea
        id="description"
        name="description"
        required
        maxlength="1000"
        rows="5"
        style="width:100%; padding:10px;"
      ><?php echo htmlspecialchars($desc ?? ''); ?></textarea>
    </div>

    <div style="margin-top:12px;">
      <label for="price">Price (USD) <span class="req">*</span></label><br>
      <input
        id="price"
        type="number"
        name="price"
        step="0.01"
        min="1"
        required
        value="<?php echo htmlspecialchars($price ?? ''); ?>"
        style="width:220px; padding:10px;"
      >
    </div>

    <div style="margin-top:16px; display:flex; gap:10px; align-items:center;">
      <button type="submit" class="btn btn-primary">Add Service</button>
      <a class="btn btn-secondary" href="services.php">Back</a>
    </div>
  </form>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
