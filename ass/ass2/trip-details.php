<?php
require_once 'db_config.php';
include 'header.php'; 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('<p>Error: No trip ID specified.</p>');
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

<h2><?php echo htmlspecialchars($trip['trip_name']); ?></h2>

<div>
    <p><strong>Destination:</strong> <?php echo htmlspecialchars($trip['destination']); ?></p>
    <p><strong>Duration:</strong> <?php echo $trip['duration_days']; ?> days</p>
    <p><strong>Price per person:</strong> $<?php echo $trip['price']; ?></p>
    <p><strong>Start Date:</strong> <?php echo $trip['start_date']; ?></p>
    <p><strong>End Date:</strong> <?php echo $trip['end_date']; ?></p>
    <p><strong>Available Seats:</strong> <?php echo $trip['available_seats']; ?></p>
</div>

<hr>



<?php if (!empty($trip['image_url'])): ?>
<figure>
    <img src="<?php echo htmlspecialchars($trip['image_url']); ?>" 
         alt="<?php echo htmlspecialchars($trip['trip_name']); ?>" 
         width="400" height="250" >
    <figcaption>Trip Image</figcaption>
</figure>
<?php endif; ?>



<h3>Description</h3>
<p><?php echo nl2br(htmlspecialchars($trip['description'])); ?></p>

<details>
    <summary>Day-by-Day Itinerary</summary>
    <ul>
        <?php
        $itinerary_items = explode('|', $trip['itinerary']);
        foreach ($itinerary_items as $item) {
            if (!empty(trim($item))) {
                echo '<li>' . htmlspecialchars(trim($item)) . '</li>';
            }
        }
        ?>
    </ul>
</details>

<details>
    <summary>Included Services</summary>
    <ul>
        <?php
        $inclusions_items = explode('|', $trip['inclusions']);
        foreach ($inclusions_items as $item) {
            if (!empty(trim($item))) {
                echo '<li>' . htmlspecialchars(trim($item)) . '</li>';
            }
        }
        ?>
    </ul>
</details>

<details>
    <summary>Not Included</summary>
    <ul>
        <?php
        $exclusions_items = explode('|', $trip['exclusions']);
        foreach ($exclusions_items as $item) {
            if (!empty(trim($item))) {
                echo '<li>' . htmlspecialchars(trim($item)) . '</li>';
            }
        }
        ?>
    </ul>
</details>

<details>
    <summary>Requirements</summary>
    <ul>
        <?php
        $requirements_items = explode('|', $trip['requirements']);
        foreach ($requirements_items as $item) {
            if (!empty(trim($item))) {
                echo '<li>' . htmlspecialchars(trim($item)) . '</li>';
            }
        }
        ?>
    </ul>
</details>



<?php include 'footer.php'; ?>
