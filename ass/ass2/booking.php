<?php
require_once 'db_config.php';
include 'header.php';


if (!isset($_GET['id']) || empty($_GET['id'])) {
    
    die('<p>Error: No trip selected.</p>');
}

$trip_id = $_GET['id'];
$pdo = $GLOBALS['pdo'];

try {
    $stmt = $pdo->prepare("SELECT * FROM trips WHERE trip_id = ?");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        die('<p>Trip not found.</p>');
    }
} catch (PDOException $e) {
    die('<p>Database error: ' . htmlspecialchars($e->getMessage()) . '</p>');
}
?>

<h2>Book Trip: <?php echo htmlspecialchars($trip['trip_name']); ?></h2>

<div >
    <p><strong>Destination:</strong> <?php echo htmlspecialchars($trip['destination']); ?></p>
    <p><strong>Duration:</strong> <?php echo $trip['duration_days']; ?> days</p>
    <p><strong>Start Date:</strong> <?php echo $trip['start_date']; ?></p>
    <p><strong>End Date:</strong> <?php echo $trip['end_date']; ?></p>
    <p><strong>Price per person:</strong> $<?php echo $trip['price']; ?></p>
    <p><strong>Available Seats:</strong> <?php echo $trip['available_seats']; ?></p>
</div>

<form method="POST" action="process-booking.php">
    <input type="hidden" name="trip_id" value="<?php echo $trip['trip_id']; ?>">
    <input type="hidden" name="trip_name" value="<?php echo htmlspecialchars($trip['trip_name']); ?>">
    <input type="hidden" name="trip_price" value="<?php echo $trip['price']; ?>">
    
    <h3>Customer Information</h3>
    
    <div>
        <label for="customer_name">Full Name *</label><br>
        <input type="text" id="customer_name" name="customer_name" required>
    </div>
    
    <div>
        <label for="customer_email">Email *</label><br>
        <input type="email" id="customer_email" name="customer_email" required>
    </div>
    
    <div>
        <label for="customer_phone">Phone Number *</label><br>
        <input type="tel" id="customer_phone" name="customer_phone" required>
    </div>
    
    <h3>Booking Details</h3>
    
    <div>
        <label for="num_travelers">Number of Travelers *</label><br>
        <input type="number" id="num_travelers" name="num_travelers" min="1" max="<?php echo $trip['available_seats']; ?>" required>
        <small>(Max: <?php echo $trip['available_seats']; ?> seats available)</small>
    </div>
    
    <div>
        <label for="special_requests">Special Requests</label><br>
        <textarea id="special_requests" name="special_requests" rows="3"></textarea>
    </div>
    
    <h3>Payment Information</h3>
    
    <div>
        <label>Payment Method *</label><br>
        <input type="radio" id="visa" name="payment_method" value="Visa Card" required>
        <label for="visa">Visa Card</label><br>
        
        <input type="radio" id="mastercard" name="payment_method" value="Master Card">
        <label for="mastercard">Master Card</label>
    </div>
    
    <div>
        <label for="card_number">Card Number (16 digits) *</label><br>
        <input type="text" id="card_number" name="card_number" pattern="\d{16}" placeholder="1234567812345678" required>
    </div>
    
    <div>
        <label for="cardholder_name">Cardholder Name *</label><br>
        <input type="text" id="cardholder_name" name="cardholder_name" required>
    </div>
    
    <div>
        <label for="expiry_date">Expiry Date (MM/YYYY) *</label><br>
        <input type="text" id="expiry_date" name="expiry_date" placeholder="MM/YYYY" pattern="\d{2}/\d{4}" required>
    </div>
    
    <br>
    <input type="submit" value="Confirm Booking">
</form>

<?php include 'footer.php'; ?>