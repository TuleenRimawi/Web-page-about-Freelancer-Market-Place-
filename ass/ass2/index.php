<?php
include 'header.php';
?>

<h2>Welcome to Palestine Travel Company</h2>

<p>Discover amazing tours across Palestine. From historical Jerusalem to the relaxing Dead Sea.</p>

<h3>Featured Trips</h3>

<?php
require_once 'db_config.php';
$pdo = $GLOBALS['pdo'];

try {
    $stmt = $pdo->query("SELECT * FROM trips LIMIT 3");
    $trips = $stmt->fetchAll();
    
    if ($trips) {
        foreach ($trips as $trip) {
            echo '<div>';
            echo '<h4><a href="trip-details.php?id=' . $trip['trip_id'] . '">' . htmlspecialchars($trip['trip_name']) . '</a></h4>';
            echo '<p>' . htmlspecialchars($trip['destination']) . ' - ' . $trip['duration_days'] . ' days - $' . $trip['price'] . '</p>';
            echo '</div><hr>';
        }
    }
} catch (PDOException $e) {
    echo '<p>Unable to load trips.</p>';
}
?>

<p><a href="tour-packages.php">View All Packages →</a></p>

<?php
include 'footer.php';
?>