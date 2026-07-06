<?php
// login.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: /'); exit; }
require_once 'config/db.php';
$pageTitle = 'Login to EstateHub';
include 'includes/header.php';
$next = htmlspecialchars($_GET['next'] ?? '/');
?>

<div class="d-flex align-items-center justify-content-center min-vh-100" style="background:var(--eh-bg-base);padding:2rem">
  <div class="eh-auth-card eh-form">
    <!-- Logo -->
    <div class="text-center mb-4">
      <div class="eh-logo-icon mx-auto mb-3" style="width:52px;height:52px;font-size:22px">🏠</div>
      <h2 class="fw-bold">Welcome back</h2>
      <p class="text-muted small">Sign in to your EstateHub account</p>
    </div>

    <!-- Alert -->
    <div id="login-alert" class="alert d-none mb-3" role="alert"></div>

    <form id="login-form" novalidate>
      <div class="mb-3">
        <label for="email">Email Address</label>
        <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
      </div>
      <div class="mb-4">
        <label for="password">Password</label>
        <div class="position-relative">
          <input type="password" class="form-control" id="password" placeholder="••••••••" required>
          <button type="button" class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-2 text-muted border-0 bg-transparent" onclick="togglePass('password')">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" id="login-btn">
        Sign In
      </button>
    </form>

    <hr class="border-secondary my-4">
    <p class="text-center text-muted small mb-3">
      Don't have an account? <a href="register.php" style="color:var(--eh-primary)">Register here</a>
    </p>

    <!-- Demo Credentials -->
    <div class="p-3 rounded-3 text-center" style="background:rgba(255,107,53,0.08);border:1px dashed rgba(255,107,53,0.3)">
      <div class="small fw-bold" style="color:var(--eh-primary)">🔑 Demo Credentials</div>
      <div class="text-muted" style="font-size:12px;margin-top:4px">
        <strong style="color:#fff">owner@estatehub.in</strong> / demo123 (Owner)<br>
        <strong style="color:#fff">tenant@estatehub.in</strong> / demo123 (Tenant)
      </div>
      <button class="btn btn-sm mt-2" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);color:var(--eh-primary);font-size:12px" onclick="fillDemo('owner')">Use Owner Demo</button>
      <button class="btn btn-sm mt-2 ms-1" style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.12);color:#a0a0b8;font-size:12px" onclick="fillDemo('tenant')">Use Tenant Demo</button>
    </div>
  </div>
</div>

<script>
document.getElementById('login-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('login-btn');
  setLoading(btn, true, 'Signing in…');
  const alert = document.getElementById('login-alert');
  alert.className = 'alert d-none';

  const res = await apiPost('/api/auth.php', {
    action: 'login',
    email: document.getElementById('email').value,
    password: document.getElementById('password').value
  });

  setLoading(btn, false);
  if (res.success) {
    showToast('Welcome back! 🎉', 'success');
    setTimeout(() => { window.location.href = res.user?.role === 'owner' ? '/dashboard.php' : '<?= $next ?>'; }, 800);
  } else {
    alert.className = 'alert alert-danger';
    alert.textContent = res.error || 'Login failed. Please try again.';
  }
});

function fillDemo(role) {
  const emails = { owner: 'owner@estatehub.in', tenant: 'tenant@estatehub.in' };
  document.getElementById('email').value = emails[role];
  document.getElementById('password').value = 'demo123';
}

function togglePass(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}
</script>

<?php include 'includes/footer.php'; ?>
