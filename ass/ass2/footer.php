<?php
if (!isset($hide_booking_link) || $hide_booking_link === false) {
    if (isset($trip['trip_id'])) {
        echo '<p><a href="booking.php?id=' . htmlspecialchars($trip['trip_id']) . '" target="_blank">Book This Trip</a></p>';
    }
}
?>
<footer>
    <div>
        <p><strong>Store Address:</strong> Ramallah, Palestine</p>
        <p><strong>Customer Support:</strong></p>
        <ul>
            <li>Telephone: 022298765</li>
            <li>Email: info@palestinetravel.com</li>
        </ul>
    </div>
    
    <div>
        <p><strong>Quick Links:</strong></p>
        <ul>
            <li><a href="about.php">About Us</a></li>
            <li><a href="gellery.php">Gallery</a></li>
            <li><a href="faq.php">FAQ</a></li>
        </ul>
    </div>
    
    <p>&copy; <?php echo date('Y'); ?> Palestine Travel Company. All rights reserved.</p>
</footer>
</body>
</html>