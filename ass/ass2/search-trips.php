<?php
require_once 'db_config.php';
include 'header.php';
?>

<h2>Search Trips</h2>

<form method="GET" action="">
    <div>
        <label>Destination:</label>
        <input type="text" name="destination" placeholder="e.g., Jerusalem">
    </div>
    
    <div>
        <label>Min Price:</label>
        <input type="number" name="min_price" placeholder="0">
    </div>
    
    <div>
        <label>Max Price:</label>
        <input type="number" name="max_price" placeholder="2000">
    </div>
    
    <div>
        <label>Duration (min days):</label>
        <input type="number" name="min_duration" placeholder="0">
    </div>
    
    <input type="submit" value="Search">
</form>

<hr>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET)) {
    $pdo = $GLOBALS['pdo'];
    
    $sql = "SELECT * FROM trips WHERE 1=1";
    $params = [];
    
    if (!empty($_GET['destination'])) {
        $sql .= " AND destination LIKE ?";
        $params[] = '%' . $_GET['destination'] . '%';
    }
    
    if (!empty($_GET['min_price'])) {
        $sql .= " AND price >= ?";
        $params[] = $_GET['min_price'];
    }
    
    if (!empty($_GET['max_price'])) {
        $sql .= " AND price <= ?";
        $params[] = $_GET['max_price'];
    }
    
    if (!empty($_GET['min_duration'])) {
        $sql .= " AND duration_days >= ?";
        $params[] = $_GET['min_duration'];
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $trips = $stmt->fetchAll();
        
        echo "<h3>Search Results (" . count($trips) . " trips found)</h3>";
        
        if ($trips) {
            echo '<table>';
            echo '<tr>';
            echo '<th>Trip Name</th>';
            echo '<th>Destination</th>';
            echo '<th>Duration</th>';
            echo '<th>Price</th>';
            echo '<th>Start Date</th>';
            echo '</tr>';
            
            foreach ($trips as $trip) {
                echo '<tr>';
                echo '<td><a href="trip-details.php?id=' . $trip['trip_id'] . '" target="_blank">' . htmlspecialchars($trip['trip_name']) . '</a></td>';
                echo '<td>' . htmlspecialchars($trip['destination']) . '</td>';
                echo '<td>' . $trip['duration_days'] . ' days</td>';
                echo '<td>$' . $trip['price'] . '</td>';
                echo '<td>' . $trip['start_date'] . '</td>';
                echo '</tr>';
            }
            
            echo '</table>';
        } else {
            echo '<p>No trips match your search criteria.</p>';
        }
        
    } catch (PDOException $e) {
        echo '<p>Search error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
}
?>

<?php include 'footer.php'; ?>