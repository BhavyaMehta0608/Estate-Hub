<?php
// includes/header.php — Shared Bootstrap 5 navbar
if (session_status() === PHP_SESSION_NONE) session_start();
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    global $conn;
    if (!isset($conn)) { require_once __DIR__ . '/../config/db.php'; }
    $uid = (int)$_SESSION['user_id'];
    $r = mysqli_query($conn, "SELECT id, name, role FROM users WHERE id = $uid");
    $currentUser = $r ? mysqli_fetch_assoc($r) : null;
}
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en-IN" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — EstateHub' : 'EstateHub — Find Your Perfect Home in India' ?></title>
  <meta name="description" content="<?= isset($pageDesc) ? e($pageDesc) : 'EstateHub — Browse PGs, flats, apartments and villas in Delhi, Noida & Gurgaon. Zero brokerage. Built for Indian renters.' ?>">
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg eh-navbar sticky-top">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand" href="/">
      <div class="eh-logo-icon">🏠</div>
      <span class="eh-logo-text">Estate<span>Hub</span></span>
    </a>

    <!-- Toggler -->
    <button class="navbar-toggler border-secondary" type="button"
      data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Links -->
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>" href="/">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'listings' ? 'active' : '' ?>" href="/listings.php">Browse</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="/listings.php?type=PG">PG</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Cities</a>
          <ul class="dropdown-menu dropdown-menu-dark border-secondary">
            <li><a class="dropdown-item" href="/listings.php?city=Delhi">🕌 Delhi</a></li>
            <li><a class="dropdown-item" href="/listings.php?city=Noida">🏙️ Noida</a></li>
            <li><a class="dropdown-item" href="/listings.php?city=Gurgaon">🌆 Gurgaon</a></li>
          </ul>
        </li>
      </ul>

      <!-- Right Actions -->
      <div class="d-flex align-items-center gap-2">
        <?php if ($currentUser): ?>
          <span class="text-muted small d-none d-lg-inline">
            <i class="bi bi-person-circle me-1"></i><?= e($currentUser['name']) ?>
          </span>
          <?php if ($currentUser['role'] === 'owner'): ?>
            <a href="/dashboard.php" class="btn btn-sm eh-btn-outline">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
          <?php endif; ?>
          <a href="/logout.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
          </a>
        <?php else: ?>
          <a href="/login.php" class="btn btn-sm btn-outline-secondary">Login</a>
          <a href="/register.php" class="btn btn-sm eh-btn-primary">
            <i class="bi bi-person-plus me-1"></i>Register
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
