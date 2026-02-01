<?php
require_once 'db_config.php';
include 'header.php';

echo "<h2>Processing Your Booking...</h2>";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('<p>Error: No form data submitted.</p>');
}

$trip_id = $_POST['trip_id'] ?? '';
$trip_name = $_POST['trip_name'] ?? '';
$trip_price = $_POST['trip_price'] ?? '';

$customer_name = $_POST['customer_name'] ?? '';
$customer_email = $_POST['customer_email'] ?? '';
$customer_phone = $_POST['customer_phone'] ?? '';
$num_travelers = $_POST['num_travelers'] ?? '';
$special_requests = $_POST['special_requests'] ?? '';
$payment_method = $_POST['payment_method'] ?? '';
$card_number = $_POST['card_number'] ?? '';
$cardholder_name = $_POST['cardholder_name'] ?? '';
$expiry_date = $_POST['expiry_date'] ?? '';

if (empty($trip_id) || empty($customer_name) || empty($num_travelers)) {
    die('<p>Error: Missing required information.</p>');
}

$pdo = $GLOBALS['pdo'];

try {
    $stmt = $pdo->prepare("SELECT available_seats, price FROM trips WHERE trip_id = ?");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        die('<p>Error: Trip not found.</p>');
    }
    
    if ($num_travelers > $trip['available_seats']) {
        die('<p>Error: Not enough seats available. Only ' . $trip['available_seats'] . ' seats left.</p>');
    }
    
    $total_amount = $trip['price'] * $num_travelers;
    $last_four_digits = substr($card_number, -4);
    
    $stmt = $pdo->prepare("
        INSERT INTO bookings 
        (trip_id, customer_name, customer_email, customer_phone, num_travelers, 
         total_amount, payment_method, card_number, special_requests)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $trip_id,
        $customer_name,
        $customer_email,
        $customer_phone,
        $num_travelers,
        $total_amount,
        $payment_method,
        $last_four_digits,
        $special_requests
    ]);
    
    $new_seats = $trip['available_seats'] - $num_travelers;
    $stmt = $pdo->prepare("UPDATE trips SET available_seats = ? WHERE trip_id = ?");
    $stmt->execute([$new_seats, $trip_id]);
    
    $booking_id = $pdo->lastInsertId();
    
    echo "<div>";
    echo "<h3>Booking Confirmed!</h3>";
    echo "<p><strong>Booking ID:</strong> $booking_id</p>";
    echo "<p><strong>Customer:</strong> $customer_name</p>";
    echo "<p><strong>Trip:</strong> $trip_name</p>";
    echo "<p><strong>Number of Travelers:</strong> $num_travelers</p>";
    echo "<p><strong>Total Amount:</strong> $$total_amount</p>";
    echo "<p><strong>Payment Method:</strong> $payment_method</p>";
    echo "<p><strong>Last 4 digits of card:</strong> $last_four_digits</p>";
    echo "</div>";
    
    echo "<p><a href='tour-packages.php'>View More Trips</a></p>";
    
} catch (PDOException $e) {
    echo "<p>Booking failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><a href='booking.php?id=$trip_id'>Go back to booking form</a></p>";
}

include 'footer.php';
?>