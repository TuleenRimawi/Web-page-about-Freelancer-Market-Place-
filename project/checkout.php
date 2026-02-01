<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . "/includes/init.php";
require_once __DIR__ . "/includes/db.php";

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

$isLoggedIn = !empty($_SESSION['auth']);
$userRole   = $isLoggedIn ? ($_SESSION['user_role'] ?? '') : '';
$userId     = $isLoggedIn ? (string)($_SESSION['user_id'] ?? '') : '';

if (!$isLoggedIn || !in_array($userRole, ['Client','Freelancer'], true)) {
  $_SESSION['flash_error'] = "Please login first.";
  header("Location: login.php");
  exit;
}

/* ---------------------------
   Cart IDs from SESSION
--------------------------- */
$cartIds = $_SESSION['cart'] ?? [];
$cartIds = array_values(array_unique(array_filter(array_map('trim', array_map('strval', $cartIds)))));

if (!$cartIds) {
  $_SESSION['flash_error'] = "Your cart is empty.";
  header("Location: cart.php");
  exit;
}

/* ---------------------------
   Fetch cart services
--------------------------- */
$ph = implode(',', array_fill(0, count($cartIds), '?'));
$stmt = $pdo->prepare("
  SELECT service_id, freelancer_id, title, price, delivery_time, revisions_included, status
  FROM services
  WHERE service_id IN ($ph)
");
$stmt->execute($cartIds);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$items = array_values(array_filter($items, function($x) {
  return (($x['status'] ?? '') === 'Active');
}));

if (!$items) {
  $_SESSION['flash_error'] = "Services are not available.";
  header("Location: cart.php");
  exit;
}

/* freelancer cannot checkout with own service in cart */
if ($userRole === 'Freelancer') {
  foreach ($items as $it) {
    if ((string)$it['freelancer_id'] === $userId) {
      $_SESSION['flash_error'] = "You can't checkout with your own service in cart.";
      header("Location: cart.php");
      exit;
    }
  }
}

/* ---------------------------
   Helpers
--------------------------- */
function minDeadlineDate(int $deliveryDays): string {
  return date('Y-m-d', strtotime('today +' . $deliveryDays . ' days'));
}
function onlyAlphaSpaces(string $s): bool {
  return (bool)preg_match('/^[a-zA-Z ]+$/', $s);
}
function maskCard(string $digits): string {
  $last4 = substr($digits, -4);
  return "**** **** **** " . $last4;
}

/* ✅ FIX: mime safe (server has no mime_content_type) */
function get_mime_safe(string $path): string {
  if (function_exists('mime_content_type')) {
    $m = (string)@mime_content_type($path);
    return $m !== '' ? $m : 'application/octet-stream';
  }

  if (class_exists('finfo')) {
    $fi = @new finfo(FILEINFO_MIME_TYPE);
    if ($fi) {
      $m = (string)@$fi->file($path);
      return $m !== '' ? $m : 'application/octet-stream';
    }
  }

  return 'application/octet-stream';
}

/* Allowed files */
$allowedExt = ['pdf','doc','docx','txt','zip','jpg','jpeg','png'];
$allowedMime = [
  'application/pdf',
  'application/msword',
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  'text/plain',
  'application/zip',
  'application/x-zip-compressed',
  'image/jpeg',
  'image/png'
];
$maxFileSize = 10 * 1024 * 1024;

/* ---------------------------
   Step State (SESSION)
--------------------------- */
if (!isset($_SESSION['checkout_step'])) $_SESSION['checkout_step'] = 1;
$step = (int)($_SESSION['checkout_step'] ?? 1);
if ($step < 1 || $step > 3) $step = 1;

/* Session containers */
if (!isset($_SESSION['checkout_req'])) $_SESSION['checkout_req'] = ['requirements'=>[], 'instructions'=>[], 'deadline'=>[]];
if (!isset($_SESSION['checkout_files_tmp'])) $_SESSION['checkout_files_tmp'] = []; // per service -> list of tmp files
if (!isset($_SESSION['checkout_payment'])) $_SESSION['checkout_payment'] = []; // non-sensitive

/* errors */
$errs = [
  'requirements'=>[], 'instructions'=>[], 'deadline'=>[], 'files'=>[],
  'payment'=>[]
];

/* Handle POST actions */
$action = $_POST['action'] ?? '';

/* Pull current values from session to show */
$oldReq = $_SESSION['checkout_req'];
$pay    = $_SESSION['checkout_payment'];

if ($action === 'back_to_req') {
  $_SESSION['checkout_step'] = 1;
  header("Location: checkout.php");
  exit;
}
if ($action === 'back_to_payment') {
  $_SESSION['checkout_step'] = 2;
  header("Location: checkout.php");
  exit;
}

/* ---------------------------
   Step 1 -> Continue to Payment
--------------------------- */
if ($action === 'to_payment') {
  $reqMap = $_POST['requirements'] ?? [];
  $insMap = $_POST['instructions'] ?? [];
  $ddlMap = $_POST['deadline'] ?? [];

  $newReq = ['requirements'=>[], 'instructions'=>[], 'deadline'=>[]];

  foreach ($items as $it) {
    $sid = (string)$it['service_id'];

    $req = trim((string)($reqMap[$sid] ?? ''));
    $ins = trim((string)($insMap[$sid] ?? ''));
    $ddl = trim((string)($ddlMap[$sid] ?? ''));

    $newReq['requirements'][$sid] = $req;
    $newReq['instructions'][$sid] = $ins;
    $newReq['deadline'][$sid]     = $ddl;

    $len = function_exists('mb_strlen') ? mb_strlen($req) : strlen($req);

    if ($len < 50 || $len > 1000) {
      $errs['requirements'][$sid] = "Requirements must be 50–1000 characters.";
    }

    if ($ins !== '' && (function_exists('mb_strlen') ? mb_strlen($ins) : strlen($ins)) > 500) {
      $errs['instructions'][$sid] = "Special instructions must be up to 500 characters.";
    }

    if ($ddl !== '') {
      $min = minDeadlineDate((int)$it['delivery_time']);
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ddl) || $ddl < $min) {
        $errs['deadline'][$sid] = "Deadline must be a valid date and ≥ $min.";
      }
    }

    // files optional
    if (isset($_FILES['files']['name'][$sid]) && is_array($_FILES['files']['name'][$sid])) {
      $names = $_FILES['files']['name'][$sid];
      $tmp   = $_FILES['files']['tmp_name'][$sid];
      $sizes = $_FILES['files']['size'][$sid];
      $errsF = $_FILES['files']['error'][$sid];

      $count = 0;
      foreach ($names as $i => $nm) {
        $e = (int)($errsF[$i] ?? UPLOAD_ERR_NO_FILE);
        if ($nm === '' || $e === UPLOAD_ERR_NO_FILE) continue;
        $count++;
      }

      if ($count > 3) {
        $errs['files'][$sid] = "You can upload up to 3 files per service.";
      } else {

        if (!isset($_SESSION['checkout_files_tmp'][$sid]) || !is_array($_SESSION['checkout_files_tmp'][$sid])) {
          $_SESSION['checkout_files_tmp'][$sid] = [];
        }

        foreach ($names as $i => $origName) {
          $e = (int)($errsF[$i] ?? UPLOAD_ERR_NO_FILE);
          if ($origName === '' || $e === UPLOAD_ERR_NO_FILE) continue;

          if ($e !== UPLOAD_ERR_OK) { $errs['files'][$sid] = "File upload failed."; break; }
          if ((int)($sizes[$i] ?? 0) > $maxFileSize) { $errs['files'][$sid] = "Each file must be 10MB or less."; break; }

          $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
          if (!in_array($ext, $allowedExt, true)) { $errs['files'][$sid] = "Invalid file type."; break; }

          $tmpPath = (string)($tmp[$i] ?? '');
          if ($tmpPath === '' || !is_uploaded_file($tmpPath)) { $errs['files'][$sid] = "Invalid upload."; break; }

          // ✅ FIXED mime check (safe)
          $mime = get_mime_safe($tmpPath);
          if ($mime !== 'application/octet-stream' && !in_array($mime, $allowedMime, true)) {
            $errs['files'][$sid] = "Invalid file content type.";
            break;
          }

          $sess = session_id();
          $baseDir = __DIR__ . "/uploads/tmp/$sess/$sid/";
          if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }

          $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string)$origName));
          $newName  = time() . "_" . rand(1000, 9999) . "_" . $safeName;

          $destAbs = $baseDir . $newName;
          if (@move_uploaded_file($tmpPath, $destAbs)) {
            $_SESSION['checkout_files_tmp'][$sid][] = [
              'abs' => $destAbs,
              'orig'=> (string)$origName,
              'size'=> (int)($sizes[$i] ?? 0),
              'mime'=> $mime ?: 'application/octet-stream'
            ];
          } else {
            $errs['files'][$sid] = "Could not save file.";
            break;
          }
        }

        if (isset($_SESSION['checkout_files_tmp'][$sid]) && count($_SESSION['checkout_files_tmp'][$sid]) > 3) {
          $_SESSION['checkout_files_tmp'][$sid] = array_slice($_SESSION['checkout_files_tmp'][$sid], 0, 3);
          $errs['files'][$sid] = "Max 3 files per service.";
        }
      }
    }
  }

  $hasErr = false;
  foreach (['requirements','instructions','deadline','files'] as $k) {
    if (!empty($errs[$k])) { $hasErr = true; break; }
  }

  $_SESSION['checkout_req'] = $newReq;
  $oldReq = $newReq;

  if ($hasErr) {
    $_SESSION['flash_error'] = "Please fix the highlighted errors.";
    $_SESSION['checkout_step'] = 1;
    $step = 1;
  } else {
    $_SESSION['checkout_step'] = 2;
    $step = 2;
    $_SESSION['flash_success'] = "Step 1 saved. Continue to Payment.";
  }
}

/* ---------------------------
   Step 2 -> Continue to Review
--------------------------- */
if ($action === 'to_review') {
  $method = trim((string)($_POST['payment_method'] ?? ''));
  $allowedPay = ['Credit Card','PayPal','Bank Transfer'];

  $cardNumber = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
  $cardName   = trim((string)($_POST['cardholder_name'] ?? ''));
  $exp        = trim((string)($_POST['expiration'] ?? '')); // MM/YY
  $cvv        = preg_replace('/\D+/', '', (string)($_POST['cvv'] ?? ''));

  $addr1 = trim((string)($_POST['addr1'] ?? ''));
  $addr2 = trim((string)($_POST['addr2'] ?? ''));
  $city  = trim((string)($_POST['city'] ?? ''));
  $state = trim((string)($_POST['state'] ?? ''));
  $postal= trim((string)($_POST['postal'] ?? ''));
  $country=trim((string)($_POST['country'] ?? ''));

  if ($method === '' || !in_array($method, $allowedPay, true)) {
    $errs['payment']['payment_method'] = "Payment method is required.";
  }

  if ($addr1 === '') $errs['payment']['addr1'] = "Address Line 1 is required.";
  if ($city  === '') $errs['payment']['city']  = "City is required.";
  if ($state === '') $errs['payment']['state'] = "State/Province is required.";
  if ($postal=== '') $errs['payment']['postal']= "Postal Code is required.";
  if ($country==='') $errs['payment']['country']= "Country is required.";

  if ($method === 'Credit Card') {
    if (strlen($cardNumber) !== 16) $errs['payment']['card_number'] = "Card number must be 16 digits.";

    $nmLen = function_exists('mb_strlen') ? mb_strlen($cardName) : strlen($cardName);
    if ($cardName === '' || $nmLen < 2 || $nmLen > 100 || !onlyAlphaSpaces($cardName)) {
      $errs['payment']['cardholder_name'] = "Cardholder name must be 2–100 alphabetic chars.";
    }

    if (!preg_match('/^\d{2}\/\d{2}$/', $exp)) {
      $errs['payment']['expiration'] = "Expiration must be MM/YY.";
    } else {
      [$mm,$yy] = explode('/', $exp);
      $mm = (int)$mm; $yy = (int)$yy;
      if ($mm < 1 || $mm > 12) $errs['payment']['expiration'] = "Invalid month in expiration.";
      else {
        $fullYear = 2000 + $yy;
        $endTs = strtotime($fullYear . '-' . str_pad((string)$mm,2,'0',STR_PAD_LEFT) . '-01 +1 month -1 day');
        if ($endTs !== false && $endTs < strtotime('today')) {
          $errs['payment']['expiration'] = "Expiration must be a future date.";
        }
      }
    }

    if (strlen($cvv) !== 3) $errs['payment']['cvv'] = "CVV must be 3 digits.";
  }

  $hasPayErr = !empty($errs['payment']);

  if ($hasPayErr) {
    $_SESSION['flash_error'] = "Please fix the payment errors.";
    $_SESSION['checkout_step'] = 2;
    $step = 2;

    $_SESSION['checkout_payment'] = [
      'payment_method' => $method,
      'addr1' => $addr1,
      'addr2' => $addr2,
      'city'  => $city,
      'state' => $state,
      'postal'=> $postal,
      'country'=> $country
    ];
  } else {
    $store = [
      'payment_method' => $method,
      'billing' => [
        'addr1'=>$addr1,'addr2'=>$addr2,'city'=>$city,'state'=>$state,'postal'=>$postal,'country'=>$country
      ],
    ];

    if ($method === 'Credit Card') {
      $store['card'] = [
        'masked' => maskCard($cardNumber),
        'cardholder_name' => $cardName,
        'expiration' => $exp
      ];
    } else {
      $store['card'] = null;
    }

    $_SESSION['checkout_payment'] = $store;
    $_SESSION['checkout_step'] = 3;
    $step = 3;
    $_SESSION['flash_success'] = "Payment saved. Review your order.";
  }
}

/* ---------------------------
   Totals
--------------------------- */
$subtotal = 0.0;
foreach ($items as $it) $subtotal += (float)$it['price'];
$serviceFee = $subtotal * 0.05;
$grandTotal = $subtotal + $serviceFee;

$paySess = $_SESSION['checkout_payment'] ?? [];

/* ✅ output after logic */
$pageTitle = "Checkout";
include __DIR__ . "/includes/header.php";
?>

<div class="page-grid">
  <aside class="navigation">
    <?php include __DIR__ . "/includes/nav.php"; ?>
  </aside>

  <main class="main">
    <div class="container">
      <h1 class="page-title">Checkout</h1>

      <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="message message-success">
          <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="message message-error">
          <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
        </div>
      <?php endif; ?>

      <div class="message warning">
        <b>Step <?php echo $step; ?></b> of 3:
        <?php echo $step===1 ? 'Service Requirements' : ($step===2 ? 'Payment Information' : 'Review & Confirm'); ?>
      </div>

      <!-- ============ STEP 1 ============ -->
      <?php if ($step === 1): ?>
        <div class="card card-pad">
          <h2 class="heading-secondary">Step 1: Service Requirements</h2>
          <p class="muted">Fill requirements for each service. All services must be filled to continue.</p>

          <form class="form mt-16" action="checkout.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="to_payment">

            <?php foreach ($items as $it):
              $sid = (string)$it['service_id'];
              $reqVal = $oldReq['requirements'][$sid] ?? '';
              $insVal = $oldReq['instructions'][$sid] ?? '';
              $ddlVal = $oldReq['deadline'][$sid] ?? '';
              $minDdl = minDeadlineDate((int)$it['delivery_time']);
              $tmpFiles = $_SESSION['checkout_files_tmp'][$sid] ?? [];
            ?>
              <div class="card card-pad mt-16">
                <h3 class="heading-secondary"><?php echo htmlspecialchars($it['title']); ?></h3>

                <p class="muted">
                  <b>Service ID:</b> <?php echo htmlspecialchars($sid); ?> |
                  <b>Price:</b> $<?php echo number_format((float)$it['price'], 2); ?> |
                  <b>Delivery:</b> <?php echo (int)$it['delivery_time']; ?> days
                </p>

                <label class="form-label" for="req_<?php echo htmlspecialchars($sid); ?>">
                  Service Requirements <span class="req">*</span>
                </label>
                <textarea
                  class="form-input <?php echo !empty($errs['requirements'][$sid]) ? 'input-error' : ''; ?>"
                  id="req_<?php echo htmlspecialchars($sid); ?>"
                  name="requirements[<?php echo htmlspecialchars($sid); ?>]"
                  rows="4"
                  required
                  minlength="50"
                  maxlength="1000"
                ><?php echo htmlspecialchars($reqVal); ?></textarea>
                <?php if (!empty($errs['requirements'][$sid])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errs['requirements'][$sid]); ?></div>
                <?php else: ?>
                  <div class="muted">Required: 50–1000 characters.</div>
                <?php endif; ?>

                <label class="form-label mt-16" for="ins_<?php echo htmlspecialchars($sid); ?>">
                  Special Instructions (optional)
                </label>
                <textarea
                  class="form-input <?php echo !empty($errs['instructions'][$sid]) ? 'input-error' : ''; ?>"
                  id="ins_<?php echo htmlspecialchars($sid); ?>"
                  name="instructions[<?php echo htmlspecialchars($sid); ?>]"
                  rows="3"
                  maxlength="500"
                ><?php echo htmlspecialchars($insVal); ?></textarea>
                <?php if (!empty($errs['instructions'][$sid])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errs['instructions'][$sid]); ?></div>
                <?php else: ?>
                  <div class="muted">Optional: up to 500 characters.</div>
                <?php endif; ?>

                <label class="form-label mt-16" for="ddl_<?php echo htmlspecialchars($sid); ?>">
                  Preferred Deadline (optional)
                </label>
                <input
                  class="form-input <?php echo !empty($errs['deadline'][$sid]) ? 'input-error' : ''; ?>"
                  type="date"
                  id="ddl_<?php echo htmlspecialchars($sid); ?>"
                  name="deadline[<?php echo htmlspecialchars($sid); ?>]"
                  value="<?php echo htmlspecialchars($ddlVal); ?>"
                  min="<?php echo htmlspecialchars($minDdl); ?>"
                />
                <?php if (!empty($errs['deadline'][$sid])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errs['deadline'][$sid]); ?></div>
                <?php else: ?>
                  <div class="muted">Must be ≥ <?php echo htmlspecialchars($minDdl); ?>.</div>
                <?php endif; ?>

                <label class="form-label mt-16" for="files_<?php echo htmlspecialchars($sid); ?>">
                  Requirement Files (optional) — up to 3 files (10MB each)
                </label>
                <input
                  class="form-input <?php echo !empty($errs['files'][$sid]) ? 'input-error' : ''; ?>"
                  type="file"
                  id="files_<?php echo htmlspecialchars($sid); ?>"
                  name="files[<?php echo htmlspecialchars($sid); ?>][]"
                  multiple
                  accept=".pdf,.doc,.docx,.txt,.zip,.jpg,.jpeg,.png"
                />
                <?php if (!empty($errs['files'][$sid])): ?>
                  <div class="form-error"><?php echo htmlspecialchars($errs['files'][$sid]); ?></div>
                <?php endif; ?>

                <?php if (!empty($tmpFiles)): ?>
                  <div class="mt-16 muted"><b>Saved files:</b>
                    <ul>
                      <?php foreach ($tmpFiles as $f): ?>
                        <li><?php echo htmlspecialchars($f['orig']); ?> (<?php echo (int)$f['size']; ?> bytes)</li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                <?php else: ?>
                  <div class="muted mt-16">No files uploaded yet.</div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>

            <div class="form-actions mt-16">
              <a class="btn btn-secondary" href="cart.php">Edit Cart</a>
              <button type="submit" class="btn btn-primary">Continue to Payment</button>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- ============ STEP 2 ============ -->
      <?php if ($step === 2): ?>
        <?php
          $method = $_POST['payment_method'] ?? ($paySess['payment_method'] ?? 'Credit Card');

          if (isset($paySess['billing'])) {
            $addr1 = $paySess['billing']['addr1'] ?? '';
            $addr2 = $paySess['billing']['addr2'] ?? '';
            $city  = $paySess['billing']['city'] ?? '';
            $state = $paySess['billing']['state'] ?? '';
            $postal= $paySess['billing']['postal'] ?? '';
            $country= $paySess['billing']['country'] ?? '';
          } else {
            $addr1 = $_SESSION['checkout_payment']['addr1'] ?? '';
            $addr2 = $_SESSION['checkout_payment']['addr2'] ?? '';
            $city  = $_SESSION['checkout_payment']['city'] ?? '';
            $state = $_SESSION['checkout_payment']['state'] ?? '';
            $postal= $_SESSION['checkout_payment']['postal'] ?? '';
            $country= $_SESSION['checkout_payment']['country'] ?? '';
          }
        ?>

        <div class="card card-pad">
          <h2 class="heading-secondary">Step 2: Payment Information (Simulation)</h2>
          <p class="muted">No real payment processing. Card details are NOT stored.</p>

          <form class="form mt-16" action="checkout.php" method="post">
            <input type="hidden" name="action" value="to_review">

            <label class="form-label" for="payment_method">Payment Method <span class="req">*</span></label>
            <select class="form-select <?php echo !empty($errs['payment']['payment_method']) ? 'input-error' : ''; ?>"
                    id="payment_method" name="payment_method" required>
              <option value="Credit Card" <?php echo ($method==='Credit Card')?'selected':''; ?>>Credit Card</option>
              <option value="PayPal" <?php echo ($method==='PayPal')?'selected':''; ?>>PayPal</option>
              <option value="Bank Transfer" <?php echo ($method==='Bank Transfer')?'selected':''; ?>>Bank Transfer</option>
            </select>
            <?php if (!empty($errs['payment']['payment_method'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['payment_method']); ?></div>
            <?php endif; ?>

            <div class="mt-16">
              <label class="form-label" for="card_number">Card Number (16 digits)</label>
              <input class="form-input <?php echo !empty($errs['payment']['card_number']) ? 'input-error' : ''; ?>"
                     type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
              <?php if (!empty($errs['payment']['card_number'])): ?>
                <div class="form-error"><?php echo htmlspecialchars($errs['payment']['card_number']); ?></div>
              <?php endif; ?>

              <label class="form-label mt-16" for="cardholder_name">Cardholder Name</label>
              <input class="form-input <?php echo !empty($errs['payment']['cardholder_name']) ? 'input-error' : ''; ?>"
                     type="text" id="cardholder_name" name="cardholder_name" placeholder="John Doe" maxlength="100">
              <?php if (!empty($errs['payment']['cardholder_name'])): ?>
                <div class="form-error"><?php echo htmlspecialchars($errs['payment']['cardholder_name']); ?></div>
              <?php endif; ?>

              <div class="mt-16" style="display:flex; gap:12px;">
                <div style="flex:1;">
                  <label class="form-label" for="expiration">Expiration (MM/YY)</label>
                  <input class="form-input <?php echo !empty($errs['payment']['expiration']) ? 'input-error' : ''; ?>"
                         type="text" id="expiration" name="expiration" placeholder="08/29" maxlength="5">
                  <?php if (!empty($errs['payment']['expiration'])): ?>
                    <div class="form-error"><?php echo htmlspecialchars($errs['payment']['expiration']); ?></div>
                  <?php endif; ?>
                </div>

                <div style="flex:1;">
                  <label class="form-label" for="cvv">CVV (3 digits)</label>
                  <input class="form-input <?php echo !empty($errs['payment']['cvv']) ? 'input-error' : ''; ?>"
                         type="text" id="cvv" name="cvv" placeholder="123" maxlength="3">
                  <?php if (!empty($errs['payment']['cvv'])): ?>
                    <div class="form-error"><?php echo htmlspecialchars($errs['payment']['cvv']); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="muted mt-16">Card details are validated but not stored.</div>
            </div>

            <hr class="mt-16" style="border:none;border-top:1px solid #DEE2E6;">

            <h3 class="heading-tertiary mt-16">Billing Address</h3>

            <label class="form-label" for="addr1">Address Line 1 <span class="req">*</span></label>
            <input class="form-input <?php echo !empty($errs['payment']['addr1']) ? 'input-error' : ''; ?>"
                   type="text" id="addr1" name="addr1" value="<?php echo htmlspecialchars($addr1); ?>" required>
            <?php if (!empty($errs['payment']['addr1'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['addr1']); ?></div>
            <?php endif; ?>

            <label class="form-label mt-16" for="addr2">Address Line 2 (optional)</label>
            <input class="form-input" type="text" id="addr2" name="addr2" value="<?php echo htmlspecialchars($addr2); ?>">

            <label class="form-label mt-16" for="city">City <span class="req">*</span></label>
            <input class="form-input <?php echo !empty($errs['payment']['city']) ? 'input-error' : ''; ?>"
                   type="text" id="city" name="city" value="<?php echo htmlspecialchars($city); ?>" required>
            <?php if (!empty($errs['payment']['city'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['city']); ?></div>
            <?php endif; ?>

            <label class="form-label mt-16" for="state">State/Province <span class="req">*</span></label>
            <input class="form-input <?php echo !empty($errs['payment']['state']) ? 'input-error' : ''; ?>"
                   type="text" id="state" name="state" value="<?php echo htmlspecialchars($state); ?>" required>
            <?php if (!empty($errs['payment']['state'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['state']); ?></div>
            <?php endif; ?>

            <label class="form-label mt-16" for="postal">Postal Code <span class="req">*</span></label>
            <input class="form-input <?php echo !empty($errs['payment']['postal']) ? 'input-error' : ''; ?>"
                   type="text" id="postal" name="postal" value="<?php echo htmlspecialchars($postal); ?>" required>
            <?php if (!empty($errs['payment']['postal'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['postal']); ?></div>
            <?php endif; ?>

            <label class="form-label mt-16" for="country">Country <span class="req">*</span></label>
            <input class="form-input <?php echo !empty($errs['payment']['country']) ? 'input-error' : ''; ?>"
                   type="text" id="country" name="country" value="<?php echo htmlspecialchars($country); ?>" required>
            <?php if (!empty($errs['payment']['country'])): ?>
              <div class="form-error"><?php echo htmlspecialchars($errs['payment']['country']); ?></div>
            <?php endif; ?>

            <div class="form-actions mt-16">
              <button type="submit" name="action" value="back_to_req" class="btn btn-secondary">Edit Requirements</button>
              <button type="submit" class="btn btn-primary">Continue to Review</button>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- ============ STEP 3 ============ -->
      <?php if ($step === 3): ?>
        <?php
          $reqSess = $_SESSION['checkout_req'] ?? ['requirements'=>[], 'instructions'=>[], 'deadline'=>[]];
          $paySess = $_SESSION['checkout_payment'] ?? [];
        ?>
        <div class="card card-pad">
          <h2 class="heading-secondary">Step 3: Review and Confirmation</h2>

          <div class="message warning">
            You will place <b><?php echo count($items); ?></b> orders (one per service).
          </div>

          <div class="card card-pad mt-16">
            <h3 class="heading-tertiary">Payment Summary</h3>
            <p class="muted">
              <b>Method:</b> <?php echo htmlspecialchars($paySess['payment_method'] ?? ''); ?><br>
              <?php if (!empty($paySess['card']['masked'])): ?>
                <b>Card:</b> <?php echo htmlspecialchars($paySess['card']['masked']); ?> (<?php echo htmlspecialchars($paySess['card']['expiration']); ?>)<br>
                <b>Name:</b> <?php echo htmlspecialchars($paySess['card']['cardholder_name']); ?><br>
              <?php endif; ?>
              <b>Billing:</b>
              <?php
                $b = $paySess['billing'] ?? [];
                echo htmlspecialchars(($b['addr1'] ?? '') . ' ' . ($b['addr2'] ?? ''));
              ?>,
              <?php echo htmlspecialchars($b['city'] ?? ''); ?>,
              <?php echo htmlspecialchars($b['state'] ?? ''); ?>,
              <?php echo htmlspecialchars($b['postal'] ?? ''); ?>,
              <?php echo htmlspecialchars($b['country'] ?? ''); ?>
            </p>
          </div>

          <?php foreach ($items as $it):
            $sid = (string)$it['service_id'];
            $tmpFiles = $_SESSION['checkout_files_tmp'][$sid] ?? [];
          ?>
            <div class="card card-pad mt-16">
              <h3 class="heading-secondary"><?php echo htmlspecialchars($it['title']); ?></h3>
              <p class="muted">
                <b>Price:</b> $<?php echo number_format((float)$it['price'], 2); ?> |
                <b>Delivery:</b> <?php echo (int)$it['delivery_time']; ?> days
              </p>

              <p><b>Requirements:</b><br>
                <?php echo nl2br(htmlspecialchars($reqSess['requirements'][$sid] ?? '')); ?>
              </p>

              <p><b>Special Instructions:</b><br>
                <?php
                  $v = trim((string)($reqSess['instructions'][$sid] ?? ''));
                  echo $v !== '' ? nl2br(htmlspecialchars($v)) : '<span class="muted">None</span>';
                ?>
              </p>

              <p><b>Preferred Deadline:</b>
                <?php
                  $d = trim((string)($reqSess['deadline'][$sid] ?? ''));
                  echo $d !== '' ? htmlspecialchars($d) : '<span class="muted">Not set</span>';
                ?>
              </p>

              <p><b>Files:</b><br>
                <?php if (!empty($tmpFiles)): ?>
                  <ul>
                    <?php foreach ($tmpFiles as $f): ?>
                      <li><?php echo htmlspecialchars($f['orig']); ?> (<?php echo (int)$f['size']; ?> bytes)</li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <span class="muted">No files uploaded</span>
                <?php endif; ?>
              </p>
            </div>
          <?php endforeach; ?>

          <div class="card card-pad mt-16">
            <h3 class="heading-tertiary">Totals</h3>
            <div class="summary-row"><span>Subtotal</span><span>$<?php echo number_format($subtotal, 2); ?></span></div>
            <div class="summary-row"><span>Service fee (5%)</span><span>$<?php echo number_format($serviceFee, 2); ?></span></div>
            <div class="summary-row summary-total"><span>Grand total</span><span>$<?php echo number_format($grandTotal, 2); ?></span></div>
          </div>

          <form class="form mt-16" action="place_order.php" method="post">
            <label class="form-label">
              <input type="checkbox" name="agree_terms" value="1" required>
              I agree to <a href="terms_of_service.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a>
              <span class="req">*</span>
            </label>

            <div class="form-actions mt-16">
              <button type="submit" name="action" value="back_to_payment" class="btn btn-secondary" formaction="checkout.php">Edit Payment</button>
              <button type="submit" name="action" value="back_to_req" class="btn btn-secondary" formaction="checkout.php">Edit Requirements</button>
              <button type="submit" class="btn btn-success">Place Order</button>
            </div>
          </form>
        </div>
      <?php endif; ?>

    </div>
  </main>
</div>

<?php include __DIR__ . "/includes/footer.php"; ?>
