<?php
// register.php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: /'); exit; }
require_once 'config/db.php';
$pageTitle = 'Create Account — EstateHub';
$defaultRole = $_GET['role'] ?? 'tenant';
include 'includes/header.php';
?>

<div class="d-flex align-items-center justify-content-center" style="min-height:calc(100vh - 68px);background:var(--eh-bg-base);padding:2rem">
  <div class="eh-auth-card eh-form" style="max-width:520px">
    <div class="text-center mb-4">
      <div class="eh-logo-icon mx-auto mb-3" style="width:52px;height:52px;font-size:22px">🏠</div>
      <h2 class="fw-bold">Create your account</h2>
      <p class="text-muted small">Join EstateHub — India's zero-brokerage rental platform</p>
    </div>

    <!-- Role Toggle -->
    <div class="d-flex rounded-3 mb-4 p-1" style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08)">
      <button type="button" id="role-tenant" onclick="setRole('tenant')"
        class="flex-1 btn btn-sm rounded-2 fw-bold text-center w-50 <?= $defaultRole !== 'owner' ? 'btn-primary' : 'btn-link text-muted text-decoration-none' ?>">
        🏠 I'm Looking to Rent
      </button>
      <button type="button" id="role-owner" onclick="setRole('owner')"
        class="flex-1 btn btn-sm rounded-2 fw-bold text-center w-50 <?= $defaultRole === 'owner' ? 'btn-primary' : 'btn-link text-muted text-decoration-none' ?>">
        🔑 I Own a Property
      </button>
    </div>

    <div id="register-alert" class="alert d-none mb-3" role="alert"></div>

    <form id="register-form" novalidate>
      <input type="hidden" id="role" value="<?= $defaultRole ?>">

      <div class="row g-3 mb-3">
        <div class="col-12">
          <label for="name">Full Name</label>
          <input type="text" class="form-control" id="name" placeholder="Rajesh Kumar" required>
        </div>
        <div class="col-12">
          <label for="email">Email Address</label>
          <input type="email" class="form-control" id="email" placeholder="you@example.com" required>
        </div>
        <div class="col-12">
          <label for="phone">Mobile Number</label>
          <input type="tel" class="form-control" id="phone" placeholder="+91 98765 43210">
        </div>
        <div class="col-12">
          <label for="password">Password</label>
          <div class="position-relative">
            <input type="password" class="form-control" id="password" placeholder="Minimum 6 characters" required>
            <button type="button" class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-2 text-muted border-0 bg-transparent" onclick="togglePass()">👁</button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" id="register-btn">
        Create Account
      </button>
    </form>

    <hr class="border-secondary my-3">
    <p class="text-center text-muted small mb-0">
      Already have an account? <a href="login.php" style="color:var(--eh-primary)">Sign in</a>
    </p>
  </div>
</div>

<script>
let currentRole = '<?= $defaultRole ?>';

function setRole(role) {
  currentRole = role;
  document.getElementById('role').value = role;
  document.getElementById('role-tenant').className = 'flex-1 btn btn-sm rounded-2 fw-bold text-center w-50 ' + (role === 'tenant' ? 'btn-primary' : 'btn-link text-muted text-decoration-none');
  document.getElementById('role-owner').className = 'flex-1 btn btn-sm rounded-2 fw-bold text-center w-50 ' + (role === 'owner' ? 'btn-primary' : 'btn-link text-muted text-decoration-none');
}

document.getElementById('register-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('register-btn');
  setLoading(btn, true, 'Creating account…');
  const alertEl = document.getElementById('register-alert');
  alertEl.className = 'alert d-none';

  const res = await apiPost('/api/auth.php', {
    action: 'register',
    name: document.getElementById('name').value,
    email: document.getElementById('email').value,
    phone: document.getElementById('phone').value,
    password: document.getElementById('password').value,
    role: document.getElementById('role').value
  });

  setLoading(btn, false);
  if (res.success) {
    showToast('Account created! Welcome to EstateHub 🎉', 'success');
    setTimeout(() => { window.location.href = res.role === 'owner' ? '/dashboard.php' : '/'; }, 800);
  } else {
    alertEl.className = 'alert alert-danger';
    alertEl.textContent = res.error || 'Registration failed. Please try again.';
  }
});

function togglePass() {
  const el = document.getElementById('password');
  el.type = el.type === 'password' ? 'text' : 'password';
}
</script>

<?php include 'includes/footer.php'; ?>
