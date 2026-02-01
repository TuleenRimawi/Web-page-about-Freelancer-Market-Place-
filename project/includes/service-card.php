<div class="service-card <?= $service['is_featured'] ? 'service-card-featured' : '' ?>">
  
  <?php if ($service['is_featured']): ?>
    <span class="badge badge-featured">Featured</span>
  <?php endif; ?>

  <a href="service-details.php?id=<?= $service['id'] ?>">
    <img src="uploads/<?= $service['image'] ?>" alt="Service Image">
  </a>

  <div class="service-card-body">
    <a href="service-details.php?id=<?= $service['id'] ?>" class="service-card-title">
      <?= htmlspecialchars($service['title']) ?>
    </a>

    <div class="service-card-freelancer">
      <img src="uploads/<?= $service['profile_photo'] ?>" class="freelancer-photo">
      <span><?= htmlspecialchars($service['full_name']) ?></span>
    </div>

    <div class="service-card-category">
      <?= htmlspecialchars($service['category_name']) ?>
    </div>

    <div class="service-card-price">
      Starting at $<?= $service['price'] ?>
    </div>
  </div>
</div>
