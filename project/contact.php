<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$pageTitle = "Contact Us";
include "includes/header.php";
?>

<div class="page-grid">
  <aside class="navigation">
    <?php require_once __DIR__ . "/includes/nav.php"; ?>
  </aside>
  <main class="main">
    <div class="container">
      <h1 class="page-title">Contact Us</h1>

      <div class="card card-pad">
        <div class="contact-content">
          <h3>Contact Information</h3>
          <p>Email: <a href="mailto:info@gmail.com">info@gmail.com</a></p>
          <p>Phone: +970 596284316</p>

          <h3 class="mt-16">Contact Form</h3>
          <form class="form" action="submit_contact.php" method="post">
            <label for="name">Your Name:</label>
            <input class="input" type="text" id="name" name="name" required>

            <label for="email">Your Email:</label>
            <input class="input" type="email" id="email" name="email" required>

            <label for="message">Your Message:</label>
            <textarea class="input" id="message" name="message" rows="4" required></textarea>

            <button type="submit" class="btn btn-primary mt-16">Submit</button>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<?php include "includes/footer.php"; ?>
