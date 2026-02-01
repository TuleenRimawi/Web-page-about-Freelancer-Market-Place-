<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Us - Freelance Marketplace</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <?php include "includes/header.php"; ?>

    <div class="page-container">
        <?php include "includes/nav.php"; ?>

        <main class="main">
            <h1>Contact Us</h1>
            <div class="contact-content">
                <h3>Contact Information</h3>
                <p>Email: <a href="mailto:info@gmail.com">info@gmail.com</a></p>
                <p>Phone: +970 596284316</p>

                <h3>Contact Form</h3>
                <form action="submit_contact.php" method="post">
                    <label for="name">Your Name:</label>
                    <input type="text" id="name" name="name" required>

                    <label for="email">Your Email:</label>
                    <input type="email" id="email" name="email" required>

                    <label for="message">Your Message:</label>
                    <textarea id="message" name="message" rows="4" required></textarea>

                    <button type="submit" class="btn btn-primary">Submit</button>
                    
                </form>
            </div>
        </main>
    </div>

    <?php include "includes/footer.php"; ?>

</body>
</html>
