    <section>
      <h2>My Favorites</h2>
      <p class="intro">Homes you saved. Book a visit or remove them from your list.</p>

      <?php if (count($favoriteIds) === 0): ?>
        <div class="empty-box">No favorites yet. Click ♡ Favorite on a property to save it here.</div>
      <?php endif; ?>

      <?php foreach ($all as $p): ?>
        <?php if (isset($favoriteIds[$p["id"]])): ?>
          <div class="fav-item">
            <div>
              <h4><?= htmlspecialchars($p["title"]) ?></h4>
              <p><?= htmlspecialchars($p["location"]) ?> · <?= $p["beds"] ?> bed(s) · <?= $p["price"] ?> Tk / month</p>
            </div>
            <div class="fav-actions">
              <a href="index.php?page=book&property=<?= $p["id"] ?>" class="btn link-btn">Book Visit</a>
              <form class="inline-form" method="post" action="index.php">
                <input type="hidden" name="favorite_id" value="<?= $p["id"] ?>">
                <input type="hidden" name="back" value="favorites">
                <button type="submit" class="remove-btn">Remove</button>
              </form>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>
