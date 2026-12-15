    <section>
      <h2>Available Properties</h2>
      <p class="intro">Search by name or area, choose your budget, then save a home or book a visit.</p>

      <form class="filters" method="get" action="index.php">
        <input type="hidden" name="page" value="properties">
        <input type="text" name="q" placeholder="Search by name or location" value="<?= htmlspecialchars($q) ?>">
        <select name="max_rent">
          <option value="0" <?php if ($maxRent == 0) echo "selected"; ?>>Any rent</option>
          <option value="40000" <?php if ($maxRent == 40000) echo "selected"; ?>>Up to 40000 Tk</option>
          <option value="60000" <?php if ($maxRent == 60000) echo "selected"; ?>>Up to 60000 Tk</option>
          <option value="90000" <?php if ($maxRent == 90000) echo "selected"; ?>>Up to 90000 Tk</option>
        </select>
        <input type="submit" value="Search" class="btn">
      </form>

      <p class="hint"><?= count($list) ?> property(s) found</p>

      <?php if (count($list) === 0): ?>
        <p class="hint">No property matches your search.</p>
      <?php endif; ?>

      <div class="property-list">
        <?php foreach ($list as $p): ?>
          <div class="card">
            <span class="pill"><?= htmlspecialchars($p["location"]) ?></span>
            <h3><?= htmlspecialchars($p["title"]) ?></h3>
            <p class="details"><?= $p["beds"] ?> bed(s) · <?= $p["baths"] ?> bath(s) · <?= $p["area"] ?> sq ft</p>
            <p class="rent"><?= $p["price"] ?> Tk <span class="per">/ month</span></p>

            <form class="inline-form" method="post" action="index.php">
              <input type="hidden" name="favorite_id" value="<?= $p["id"] ?>">
              <input type="hidden" name="back" value="properties">
              <?php if (isset($favoriteIds[$p["id"]])): ?>
                <button type="submit" class="fav-btn saved">♥ Saved</button>
              <?php else: ?>
                <button type="submit" class="fav-btn">♡ Favorite</button>
              <?php endif; ?>
            </form>
            <a href="index.php?page=book&property=<?= $p["id"] ?>" class="btn link-btn">Book Visit</a>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
