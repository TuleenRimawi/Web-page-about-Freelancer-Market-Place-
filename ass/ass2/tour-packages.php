<?php
require_once 'db_config.php';
include 'header.php';
?>

<h2>Tour Packages</h2>

<?php
$pdo = $GLOBALS['pdo'];

try {
    $stmt = $pdo->query("SELECT * FROM trips ORDER BY start_date");
    $trips = $stmt->fetchAll();
    
    if ($trips) {
        echo '<table>';
        echo '<tr>';
        echo '<th>Trip Name</th>';
        echo '<th>Destination</th>';
        echo '<th>Duration</th>';
        echo '<th>Price</th>';
        echo '<th>Start Date</th>';
        echo '<th>Seats</th>';
        echo '</tr>';
        
        foreach ($trips as $trip) {
            echo '<tr>';
            echo '<td><a href="trip-details.php?id=' . $trip['trip_id'] . '">' . htmlspecialchars($trip['trip_name']) . '</a></td>';
            echo '<td>' . htmlspecialchars($trip['destination']) . '</td>';
            echo '<td>' . $trip['duration_days'] . ' days</td>';
            echo '<td>$' . $trip['price'] . '</td>';
            echo '<td>' . $trip['start_date'] . '</td>';
            echo '<td>' . $trip['available_seats'] . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
    } else {
        echo '<p>No trips available.</p>';
    }
} catch (PDOException $e) {
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>

<?php include 'footer.php'; ?>