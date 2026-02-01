<?php
require_once __DIR__ . "/includes/init.php";
require_once __DIR__ . "/includes/db.php";

/* =====================
   Auth check
===================== */
$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';

if (!$isLoggedIn || !in_array($userRole, array('Client', 'Freelancer'), true)) {
  $_SESSION['flash_error'] = "Please login to view cart";
  header("Location: login.php");
  exit;
}

/* =====================
   Init cart safely
===================== */
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = array();
}

/* =====================
   Remove item
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {
  $rid = trim((string)$_POST['remove_id']);

  $_SESSION['cart'] = array_values(
    array_filter($_SESSION['cart'], function ($x) use ($rid) {
      return trim((string)$x) !== $rid;
    })
  );

  $_SESSION['flash_success'] = "Service removed from cart.";
  header("Location: cart.php");
  exit;
}

/* =====================
   Clear cart
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_cart'])) {
  $_SESSION['cart'] = array();
  $_SESSION['flash_success'] = "Cart cleared.";
  header("Location: cart.php");
  exit;
}

/* =====================
   Prepare IDs
===================== */
$cart = $_SESSION['cart'];

$mapped = array_map(function ($x) {
  return trim((string)$x);
}, $cart);

$filtered = array_filter($mapped, function ($x) {
  return $x !== '';
});

$ids = array_values(array_unique($filtered));

$services = array();
$subTotal = 0.0;

/* =====================
   Fetch services
===================== */
if (!empty($ids)) {
  $placeholders = implode(',', array_fill(0, count($ids), '?'));

  $stmt = $pdo->prepare("
    SELECT
      s.service_id,
      s.title,
      s.price,
      s.category,
      s.subcategory,
      s.image_1,
      s.delivery_time,
      s.revisions_included,
      u.user_id AS freelancer_id,
      CONCAT(u.first_name,' ',u.last_name) AS freelancer_name
    FROM services s
    JOIN users u ON u.user_id = s.freelancer_id
    WHERE s.service_id IN ($placeholders)
      AND s.status = 'Active'
  ");

  $stmt->execute($ids);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $map = array();
  foreach ($rows as $r) {
    $map[(string)$r['service_id']] = $r;
  }

  foreach ($ids as $sid) {
    if (!isset($map[$sid])) continue;

    $r = $map[$sid];
    $img = trim(isset($r['image_1']) ? $r['image_1'] : '');

    if ($img === '') {
      $img = 'images/services/service-placeholder.png';
    } else {
      if (strpos($img, '/') === false) {
        $img = 'images/services/' . $img;
      }
    }

    $r['image'] = $img;
    $services[] = $r;
    $subTotal += (float)$r['price'];
  }
}

require_once __DIR__ . "/includes/header.php";
?>

<div class="page-grid">
  <aside class="navigation">
    <?php require_once __DIR__ . "/includes/nav.php"; ?>
  </aside>

  <main class="main">
    <h1 class="heading-primary">Shopping Cart</h1>

    <?php if (!empty($_SESSION['flash_success'])): ?>
      <div class="message message-success">
        <?= htmlspecialchars($_SESSION['flash_success']) ?>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <div class="message message-error">
        <?= htmlspecialchars($_SESSION['flash_error']) ?>
      </div>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (empty($services)): ?>
      <div class="card mt-16 text-center">
        <p class="muted">Your cart is empty.</p>
        <a class="btn btn-primary" href="services.php">Browse Services</a>
      </div>
    <?php else: ?>

      <div class="card mt-16">

        <!-- wrapper for sticky table header scrolling -->
        <div class="cart-table-wrapper">
          <table class="services-table cart-table">
            <thead>
              <tr>
                <th>Image</th>
                <th>Service</th>
                <th>Freelancer</th>
                <th>Delivery</th>
                <th>Revisions</th>
                <th>Price</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>
              <?php foreach ($services as $s): ?>
                <tr>
                  <td>
                      <a href="service-details.php?id=<?= urlencode($s['service_id']) ?>">
                        <img class="cart-thumb"
                            src="<?= htmlspecialchars($s['image']) ?>"
                            alt="<?= htmlspecialchars($s['title']) ?>">
                      </a>
                    </td>


                  <td>
                    <a href="service-details.php?id=<?= urlencode($s['service_id']) ?>">
                      <?= htmlspecialchars($s['title']) ?>
                    </a>

                    <div class="text-muted" style="font-size:13px;">
                      <?= htmlspecialchars($s['category']) ?>
                      <?php if (!empty($s['subcategory'])): ?>
                        • <?= htmlspecialchars($s['subcategory']) ?>
                      <?php endif; ?>
                    </div>
                  </td>

                  <td>
                    <a href="freelancer-services.php?id=<?= urlencode($s['freelancer_id']) ?>">
                      <?= htmlspecialchars($s['freelancer_name']) ?>
                    </a>
                  </td>


                  <td>
                    <?= (int)$s['delivery_time'] ?> days
                  </td>

                  <td>
                    <?= ((int)$s['revisions_included'] === -1) ? 'Unlimited' : (int)$s['revisions_included']; ?>
                  </td>

                  <td style="font-weight:700;color:#28A745;">
                    $<?= number_format((float)$s['price'], 2) ?>
                  </td>

                  <td>
                    <form method="post" class="inline-form">
                      <input type="hidden" name="remove_id" value="<?= htmlspecialchars($s['service_id']) ?>">
                      <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <!-- /cart-table-wrapper -->

        <div class="mt-16"
             style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">

          <div>
            <div class="muted">Subtotal</div>
            <div style="font-size:26px;font-weight:800;">
              $<?= number_format($subTotal, 2) ?>
            </div>
          </div>

          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <form method="post">
              <button class="btn btn-outline-danger" name="clear_cart" value="1" type="submit">
                Clear Cart
              </button>
            </form>

            <form action="checkout.php" method="get">
              <button class="btn btn-success" type="submit">
                Proceed to Checkout
              </button>
            </form>
          </div>

        </div>
      </div>

    <?php endif; ?>
  </main>
</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
