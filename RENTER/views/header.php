<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Renter Dashboard</title>
  <link rel="stylesheet" href="renter.css">
</head>
<body>

  <header class="header">
    <div class="inner">
      <p class="tag">RENTER PANEL</p>
      <h1>Welcome back, <?= htmlspecialchars($renter) ?></h1>
      <p>Browse homes, save the ones you like and book a visit with the owner.</p>
    </div>
  </header>

  <nav class="topnav">
    <div class="inner">
      <a href="index.php?page=properties" class="tab <?php if ($page === "properties") echo "active"; ?>">Properties</a>
      <a href="index.php?page=favorites" class="tab <?php if ($page === "favorites") echo "active"; ?>">My Favorites</a>
      <a href="index.php?page=book" class="tab <?php if ($page === "book") echo "active"; ?>">Book Appointment</a>
      <a href="index.php?page=appointments" class="tab <?php if ($page === "appointments") echo "active"; ?>">My Appointments</a>
      <a href="logout.php" class="logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <div class="stats">
      <a href="index.php?page=favorites" class="stat-box purple">
        <p class="stat-label">Favorites</p>
        <span><?= $stats["favorites"] ?></span>
        <p class="stat-text">Homes you have saved</p>
      </a>
      <a href="index.php?page=appointments" class="stat-box blue">
        <p class="stat-label">Appointments</p>
        <span><?= $stats["appointments"] ?></span>
        <p class="stat-text">All your visit requests</p>
      </a>
      <a href="index.php?page=appointments&status=Pending" class="stat-box orange">
        <p class="stat-label">Pending</p>
        <span><?= $stats["pending"] ?></span>
        <p class="stat-text">Waiting for the owner</p>
      </a>
    </div>

    <?php if ($message !== ""): ?>
      <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
