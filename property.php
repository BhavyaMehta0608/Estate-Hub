<?php
// property.php — Property Detail Page
session_start();
require_once 'config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /listings.php'); exit; }

// Fetch full property
$stmt = mysqli_prepare($conn,
    "SELECT p.*, u.name AS owner_name, u.phone AS owner_phone,
            a.parking, a.wifi, a.power_backup, a.lift, a.ac, a.geyser,
            n.metro, n.college, n.market, n.hospital
     FROM properties p
     JOIN users u ON p.owner_id = u.id
     LEFT JOIN amenities a ON a.property_id = p.id
     LEFT JOIN nearby n ON n.property_id = p.id
     WHERE p.id = ? AND p.status != 'Inactive'"
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$p) { header('Location: /listings.php?error=not_found'); exit; }

// Increment views
mysqli_query($conn, "UPDATE properties SET views = views + 1 WHERE id = $id");

// Fetch similar properties
$similarRes = mysqli_query($conn,
    "SELECT p.* FROM properties p
     WHERE p.id != $id AND p.status = 'Active'
     AND (p.city = '" . mysqli_real_escape_string($conn, $p['city']) . "' OR p.type = '" . mysqli_real_escape_string($conn, $p['type']) . "')
     ORDER BY p.rating DESC LIMIT 3"
);
$similar = [];
while ($row = mysqli_fetch_assoc($similarRes)) $similar[] = $row;

$pageTitle = e($p['title']) . ' in ' . e($p['locality']);
$pageDesc  = 'Rent this ' . e($p['type']) . ' in ' . e($p['locality']) . ', ' . e($p['city']) . ' for ' . formatINR($p['rent']) . ' per month. Zero brokerage.';
include 'includes/header.php';

$amenityList = [
    'parking'      => ['🚗', 'Parking'],
    'wifi'         => ['📶', 'WiFi'],
    'power_backup' => ['⚡', 'Power Backup'],
    'lift'         => ['🛗', 'Lift'],
    'ac'           => ['❄️', 'Air Conditioning'],
    'geyser'       => ['🚿', 'Geyser'],
];
?>

<div class="container py-5">

  <!-- BREADCRUMB -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="/" style="color:var(--eh-primary)">Home</a></li>
      <li class="breadcrumb-item"><a href="/listings.php?city=<?= urlencode($p['city']) ?>" style="color:var(--eh-primary)"><?= e($p['city']) ?></a></li>
      <li class="breadcrumb-item active text-muted"><?= e($p['title']) ?></li>
    </ol>
  </nav>

  <!-- PROPERTY GALLERY (gradient hero) -->
  <div class="rounded-4 d-flex align-items-center justify-content-center mb-5 position-relative overflow-hidden"
    style="height:340px;background:<?= e($p['gradient']) ?>">
    <span style="font-size:100px;filter:drop-shadow(0 8px 32px rgba(0,0,0,0.5));"><?= e($p['icon']) ?></span>
    <div class="position-absolute bottom-0 start-0 p-4 d-flex gap-2 flex-wrap" style="z-index:2">
      <span class="badge" style="background:rgba(0,0,0,0.7);font-size:12px"><?= e($p['type']) ?></span>
      <?php if ($p['sub_type']): ?><span class="badge" style="background:rgba(0,0,0,0.7);font-size:12px"><?= e($p['sub_type']) ?></span><?php endif; ?>
      <?php if ($p['featured']): ?><span class="badge" style="background:rgba(255,183,3,0.9);color:#000;font-size:12px">⭐ Featured</span><?php endif; ?>
      <span class="badge" style="background:rgba(0,0,0,0.7);font-size:12px">👁 <?= number_format($p['views']) ?> views</span>
    </div>
    <div class="position-absolute top-0 end-0 p-3 d-flex gap-2" style="z-index:2">
      <button class="btn btn-sm eh-btn-outline" onclick="shareProperty()"><i class="bi bi-share"></i> Share</button>
      <button class="btn btn-sm eh-btn-outline" id="wish-btn" onclick="toggleWishlistPage(<?= $p['id'] ?>)">🤍 Save</button>
    </div>
  </div>

  <div class="row g-5">
    <!-- LEFT: Details -->
    <div class="col-lg-8">
      <!-- Title -->
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
          <h1 class="fw-bold mb-1" style="font-size:1.8rem"><?= e($p['title']) ?></h1>
          <div class="text-muted d-flex align-items-center gap-2">
            <i class="bi bi-geo-alt-fill" style="color:var(--eh-primary)"></i>
            <?= e($p['address']) ?>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 p-3 rounded-3" style="background:rgba(255,183,3,0.1);border:1px solid rgba(255,183,3,0.25)">
          <span style="font-size:1.5rem;color:#FFB703">★</span>
          <div>
            <div class="fw-bold text-white" style="font-size:1.25rem;line-height:1"><?= number_format($p['rating'],1) ?></div>
            <div class="text-muted" style="font-size:11px"><?= $p['inquiries_count'] ?> inquiries</div>
          </div>
        </div>
      </div>

      <!-- Tags -->
      <?php if (!empty($p['sub_type'])): ?>
      <div class="mb-4">
        <span class="badge rounded-pill" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);color:var(--eh-primary);padding:5px 12px"><?= e($p['sub_type']) ?></span>
      </div>
      <?php endif; ?>

      <!-- SPECS GRID -->
      <div class="row g-3 mb-5">
        <?php
        $specs = [];
        if ($p['bhk'])          $specs[] = ['🛏️', 'BHK', $p['bhk'] . ' BHK'];
        if ($p['area'])         $specs[] = ['📐', 'Area', number_format($p['area']) . ' sq.ft'];
        if ($p['floor_no'])     $specs[] = ['🏢', 'Floor', $p['floor_no'] . ' / ' . ($p['total_floors'] ?: '—')];
        $specs[] = ['🪑', 'Furnishing', $p['furnishing']];
        $specs[] = ['📅', 'Available From', date('d M Y', strtotime($p['available_from']))];
        $specs[] = ['🏷️', 'Type', $p['type']];
        foreach ($specs as [$icon, $label, $val]):
        ?>
        <div class="col-6 col-md-4">
          <div class="p-3 rounded-3 h-100" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07)">
            <div class="d-flex align-items-center gap-2 mb-1">
              <span><?= $icon ?></span>
              <span class="text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:0.06em;font-weight:600"><?= $label ?></span>
            </div>
            <div class="fw-bold text-white"><?= e($val) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <hr class="border-secondary mb-5">

      <!-- DESCRIPTION -->
      <div class="mb-5">
        <h3 class="fw-bold mb-3">About This Property</h3>
        <p class="text-muted lh-lg" style="font-size:1rem"><?= nl2br(e($p['description'])) ?></p>
      </div>

      <!-- AMENITIES -->
      <div class="mb-5">
        <h3 class="fw-bold mb-4">Amenities</h3>
        <div class="row g-3">
          <?php foreach ($amenityList as $key => [$icon, $label]):
            $has = !empty($p[$key]);
          ?>
          <div class="col-6 col-md-4">
            <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:<?= $has ? 'rgba(6,214,160,0.06)' : 'rgba(255,255,255,0.03)' ?>;border:1px solid <?= $has ? 'rgba(6,214,160,0.2)' : 'rgba(255,255,255,0.07)' ?>">
              <span style="font-size:1.25rem;opacity:<?= $has ? '1' : '0.4' ?>"><?= $icon ?></span>
              <div>
                <div class="fw-bold" style="color:<?= $has ? '#fff' : '#6b6b88' ?>;font-size:0.875rem"><?= $label ?></div>
                <div style="font-size:10px;font-weight:700;color:<?= $has ? '#06D6A0' : '#6b6b88' ?>"><?= $has ? '✓ Available' : '✗ Not Available' ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- NEARBY LANDMARKS -->
      <div class="mb-5">
        <h3 class="fw-bold mb-4">Nearby Landmarks</h3>
        <div class="row g-3">
          <?php $nearbyConfig = [
            ['metro','🚇','Metro Station','rgba(79,195,247,0.1)','rgba(79,195,247,0.25)'],
            ['college','🎓','College / University','rgba(156,111,255,0.1)','rgba(156,111,255,0.25)'],
            ['market','🛒','Market','rgba(255,183,3,0.1)','rgba(255,183,3,0.25)'],
            ['hospital','🏥','Hospital','rgba(255,71,87,0.1)','rgba(255,71,87,0.25)'],
          ];
          foreach ($nearbyConfig as [$key, $icon, $label, $bg, $border]):
            if (!$p[$key]) continue;
          ?>
          <div class="col-md-6">
            <div class="eh-nearby-item" style="border:1px solid <?= $border ?>;background:<?= $bg ?>">
              <div class="eh-nearby-icon" style="background:<?= $bg ?>;border:1px solid <?= $border ?>"><?= $icon ?></div>
              <div>
                <div class="text-muted" style="font-size:11px;text-transform:uppercase;font-weight:600;letter-spacing:0.06em"><?= $label ?></div>
                <div class="fw-bold text-white"><?= e($p[$key]) ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- INQUIRY FORM -->
      <div class="eh-glass-card p-4">
        <h4 class="fw-bold mb-4">📨 Send an Inquiry</h4>
        <div id="inquiry-alert" class="alert d-none mb-3" role="alert"></div>
        <form id="inquiry-form" class="eh-form" novalidate>
          <input type="hidden" id="inq-pid" value="<?= $p['id'] ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label>Your Name *</label>
              <input type="text" class="form-control" id="inq-name" placeholder="Aarav Sharma" required>
            </div>
            <div class="col-md-6">
              <label>Phone Number *</label>
              <input type="tel" class="form-control" id="inq-phone" placeholder="+91 98765 43210" required>
            </div>
            <div class="col-12">
              <label>Email Address</label>
              <input type="email" class="form-control" id="inq-email" placeholder="you@example.com">
            </div>
            <div class="col-12">
              <label>Message *</label>
              <textarea class="form-control" id="inq-message" rows="3" placeholder="Hi, I'm interested in this property. Is it still available? Can I schedule a visit?" required></textarea>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary fw-bold" id="inq-btn">
                <i class="bi bi-send me-2"></i>Send Inquiry
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- RIGHT: Contact Card -->
    <div class="col-lg-4">
      <div class="eh-contact-card">
        <!-- Rent -->
        <div class="p-4 rounded-3 mb-4" style="background:linear-gradient(135deg,rgba(255,107,53,0.1),rgba(255,107,53,0.05));border:1px solid var(--eh-primary-border)">
          <div style="font-family:'Outfit',sans-serif;font-size:2rem;font-weight:800;color:var(--eh-primary)"><?= formatINR($p['rent']) ?></div>
          <div class="text-muted small">per month</div>
          <div class="mt-2 small text-muted">🔒 Security Deposit: <strong class="text-white"><?= formatINR($p['deposit']) ?></strong></div>
        </div>

        <!-- Owner -->
        <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07)">
          <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--eh-primary),#FFB703);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:18px;flex-shrink:0">
            <?= strtoupper(substr($p['owner_name'], 0, 1)) ?>
          </div>
          <div>
            <div class="fw-bold text-white"><?= e($p['owner_name']) ?></div>
            <div class="text-muted small">Property Owner</div>
          </div>
          <span class="badge ms-auto" style="background:rgba(6,214,160,0.15);color:#06D6A0;border:1px solid rgba(6,214,160,0.25)">● Online</span>
        </div>

        <!-- CTAs -->
        <div class="d-flex flex-column gap-2 mb-4">
          <a href="tel:<?= e($p['owner_phone']) ?>" class="btn btn-primary py-2 fw-bold">
            <i class="bi bi-telephone-fill me-2"></i>Call Owner
          </a>
          <button class="btn eh-btn-outline w-100 justify-content-center" onclick="document.getElementById('inquiry-form').scrollIntoView({behavior:'smooth'})">
            <i class="bi bi-chat-dots me-2"></i>Send Message
          </button>
        </div>

        <!-- Quick Details -->
        <div class="d-flex flex-column gap-2 small mb-4">
          <div class="d-flex justify-content-between">
            <span class="text-muted">Monthly Rent</span>
            <strong style="color:var(--eh-primary)"><?= formatINR($p['rent']) ?></strong>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Security Deposit</span>
            <strong class="text-white"><?= formatINR($p['deposit']) ?></strong>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Available From</span>
            <strong class="text-white"><?= date('d M Y', strtotime($p['available_from'])) ?></strong>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Furnishing</span>
            <strong class="text-white"><?= e($p['furnishing']) ?></strong>
          </div>
          <?php if ($p['bhk']): ?>
          <div class="d-flex justify-content-between">
            <span class="text-muted">BHK</span>
            <strong class="text-white"><?= $p['bhk'] ?> BHK</strong>
          </div>
          <?php endif; ?>
          <?php if ($p['area']): ?>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Super Area</span>
            <strong class="text-white"><?= number_format($p['area']) ?> sq.ft</strong>
          </div>
          <?php endif; ?>
        </div>

        <!-- Zero Brokerage Badge -->
        <div class="p-3 rounded-3 text-center mb-4" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border)">
          <div style="font-size:11px;font-weight:700;color:var(--eh-primary)">🎉 ZERO BROKERAGE</div>
          <div class="text-muted" style="font-size:11px;margin-top:3px">Connect directly with owner. No commission.</div>
        </div>

        <!-- Safety Tips -->
        <div class="p-3 rounded-3" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07)">
          <div class="fw-bold small text-white mb-2">🛡️ Safety Tips</div>
          <ul class="text-muted mb-0 d-flex flex-column gap-1" style="font-size:11px;padding-left:16px">
            <li>Always visit the property before paying</li>
            <li>Never pay without a written agreement</li>
            <li>Verify owner's ID and documents</li>
            <li>Get rent agreement registered</li>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <!-- SIMILAR PROPERTIES -->
  <?php if (!empty($similar)): ?>
  <div class="mt-5 pt-4 border-top border-secondary">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-bold mb-0">Similar Properties</h3>
      <a href="/listings.php?city=<?= urlencode($p['city']) ?>" class="eh-btn-outline btn-sm">View More →</a>
    </div>
    <div class="row row-cols-1 row-cols-md-3 g-4">
      <?php foreach ($similar as $sp): ?>
      <div class="col">
        <a href="/property.php?id=<?= $sp['id'] ?>" class="eh-property-card d-block text-decoration-none" style="color:inherit">
          <div class="eh-card-image" style="background:<?= e($sp['gradient']) ?>">
            <div class="eh-card-image-inner"><?= e($sp['icon']) ?></div>
          </div>
          <div class="eh-card-body">
            <div class="eh-card-title"><?= e($sp['title']) ?></div>
            <div class="eh-card-location mt-1">
              <i class="bi bi-geo-alt-fill" style="color:var(--eh-primary)"></i>
              <?= e($sp['locality']) ?>, <?= e($sp['city']) ?>
            </div>
            <div class="eh-card-footer mt-3">
              <div class="eh-card-rent"><?= formatINR($sp['rent']) ?><span style="font-size:11px;font-weight:400;color:var(--eh-text-muted)">/mo</span></div>
              <span class="text-muted small"><?= e($sp['type']) ?></span>
            </div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
// Inquiry form
document.getElementById('inquiry-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('inq-btn');
  setLoading(btn, true, 'Sending…');
  const alertEl = document.getElementById('inquiry-alert');
  alertEl.className = 'alert d-none';

  const res = await apiPost('/api/inquiries.php', {
    property_id: parseInt(document.getElementById('inq-pid').value),
    name: document.getElementById('inq-name').value,
    email: document.getElementById('inq-email').value,
    phone: document.getElementById('inq-phone').value,
    message: document.getElementById('inq-message').value
  });

  setLoading(btn, false);
  if (res.success) {
    alertEl.className = 'alert alert-success';
    alertEl.textContent = res.message;
    document.getElementById('inquiry-form').reset();
    showToast('Inquiry sent! 🎉', 'success');
  } else {
    alertEl.className = 'alert alert-danger';
    alertEl.textContent = res.error || 'Failed to send inquiry';
  }
});

function shareProperty() {
  if (navigator.share) {
    navigator.share({ title: document.title, url: window.location.href });
  } else {
    navigator.clipboard.writeText(window.location.href).then(() => showToast('Link copied!', 'success'));
  }
}

function toggleWishlistPage(id) {
  const btn = document.getElementById('wish-btn');
  if (wishlist.has(id)) { wishlist.delete(id); btn.textContent = '🤍 Save'; showToast('Removed from wishlist','info'); }
  else { wishlist.add(id); btn.textContent = '❤️ Saved'; showToast('Saved to wishlist ❤️','success'); }
  localStorage.setItem('eh_wishlist', JSON.stringify([...wishlist]));
}
</script>

<?php include 'includes/footer.php'; ?>
