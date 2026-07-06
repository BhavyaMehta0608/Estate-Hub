<?php
// dashboard.php — Owner Dashboard
session_start();
require_once 'config/db.php';
$user = requireOwner(); // Redirects if not logged in or not owner

$owner_id = $user['id'];

// Stats
$totalProps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties WHERE owner_id=$owner_id"))['c'];
$activeProps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties WHERE owner_id=$owner_id AND status='Active'"))['c'];
$rentedProps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties WHERE owner_id=$owner_id AND status='Rented'"))['c'];
$totalInquiries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(inquiries_count),0) AS c FROM properties WHERE owner_id=$owner_id"))['c'];
$totalRevenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(rent),0) AS r FROM properties WHERE owner_id=$owner_id AND status IN('Active','Rented')"))['r'];

$pageTitle = 'Owner Dashboard';
include 'includes/header.php';

$CITY_LOCALITIES = [
  'Delhi'   => ['Mukherjee Nagar','GTB Nagar','Hudson Lane','Kamla Nagar','Rohini','Pitampura','Rajouri Garden','Laxmi Nagar','Dwarka','Janakpuri','Saket','Malviya Nagar'],
  'Noida'   => ['Sector 62','Sector 18','Sector 137'],
  'Gurgaon' => ['DLF Phase 1','DLF Phase 2','Cyber City','Golf Course Road'],
];
?>

<div class="d-flex" style="min-height:calc(100vh - 68px)">

  <!-- SIDEBAR -->
  <nav class="eh-dash-sidebar d-none d-lg-flex flex-column" style="width:240px;flex-shrink:0">
    <!-- User info -->
    <div class="mb-4 p-2">
      <div style="width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,var(--eh-primary),#9C6FFF);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:20px;margin-bottom:10px">
        <?= strtoupper(substr($user['name'],0,1)) ?>
      </div>
      <div class="fw-bold text-white"><?= e($user['name']) ?></div>
      <div class="text-muted small">Property Owner</div>
      <span class="badge mt-1" style="background:rgba(6,214,160,0.15);color:#06D6A0;border:1px solid rgba(6,214,160,0.25);font-size:11px">● Verified</span>
    </div>

    <!-- Nav -->
    <div class="d-flex flex-column gap-1">
      <button class="eh-dash-nav-link active" data-tab="overview" onclick="switchTab('overview',this)"><span>📊</span> Overview</button>
      <button class="eh-dash-nav-link" data-tab="properties" onclick="switchTab('properties',this)"><span>🏠</span> My Properties <span class="badge ms-auto" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);color:var(--eh-primary)"><?= $totalProps ?></span></button>
      <button class="eh-dash-nav-link" data-tab="inquiries" onclick="switchTab('inquiries',this)"><span>💬</span> Inquiries</button>
      <button class="eh-dash-nav-link" data-tab="add" onclick="switchTab('add',this)"><span>➕</span> Add Property</button>
    </div>

    <div class="mt-auto pt-4 border-top border-secondary d-flex flex-column gap-1">
      <a href="/listings.php" class="eh-dash-nav-link"><span>🔍</span> Browse Listings</a>
      <a href="/" class="eh-dash-nav-link"><span>🏠</span> Back to Home</a>
      <a href="/logout.php" class="eh-dash-nav-link"><span>🚪</span> Logout</a>
    </div>
  </nav>

  <!-- MAIN -->
  <main class="flex-1 p-4" style="min-width:0">

    <!-- =============== OVERVIEW TAB =============== -->
    <div id="tab-overview">
      <div class="mb-5">
        <h1 class="fw-bold">Welcome back, <?= e(explode(' ',$user['name'])[0]) ?> 👋</h1>
        <p class="text-muted">Here's what's happening with your properties today.</p>
      </div>

      <!-- STAT CARDS -->
      <div class="row g-4 mb-5">
        <?php $stats = [
          ['icon'=>'🏠','label'=>'Total Properties','value'=>$totalProps,'bg'=>'rgba(255,107,53,0.12)','border'=>'rgba(255,107,53,0.25)','trend'=>'Your portfolio'],
          ['icon'=>'✅','label'=>'Active Listings','value'=>$activeProps,'bg'=>'rgba(6,214,160,0.12)','border'=>'rgba(6,214,160,0.25)','trend'=>$rentedProps.' rented'],
          ['icon'=>'💬','label'=>'Total Inquiries','value'=>$totalInquiries,'bg'=>'rgba(156,111,255,0.12)','border'=>'rgba(156,111,255,0.25)','trend'=>'All time'],
          ['icon'=>'₹','label'=>'Monthly Revenue','value'=>formatINR((int)$totalRevenue),'bg'=>'rgba(255,183,3,0.12)','border'=>'rgba(255,183,3,0.25)','trend'=>'Active + Rented','isText'=>true],
        ];
        foreach ($stats as $s): ?>
        <div class="col-6 col-xl-3">
          <div class="eh-stat-card">
            <div class="eh-stat-icon" style="background:<?= $s['bg'] ?>;border:1px solid <?= $s['border'] ?>"><?= $s['icon'] ?></div>
            <div>
              <div class="eh-stat-value"><?= $s['value'] ?></div>
              <div class="text-muted small"><?= $s['label'] ?></div>
              <div class="mt-1" style="font-size:11px;color:#06D6A0">↑ <?= $s['trend'] ?></div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- RECENT PROPERTIES (quick table) -->
      <div class="eh-glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h5 class="fw-bold mb-0">My Properties</h5>
          <button class="btn btn-sm btn-primary" onclick="switchTab('add',null)">+ Add New</button>
        </div>
        <div id="overview-props-table">
          <div class="text-center py-4"><div class="spinner-border spinner-border-sm" style="color:var(--eh-primary)"></div></div>
        </div>
      </div>
    </div>

    <!-- =============== PROPERTIES TAB =============== -->
    <div id="tab-properties" style="display:none">
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
          <h2 class="fw-bold mb-1">My Properties</h2>
          <div class="d-flex gap-2 mt-2">
            <button class="btn btn-sm eh-filter-chip active" id="pf-all" onclick="filterProps('all',this)">All</button>
            <button class="btn btn-sm eh-filter-chip" id="pf-active" onclick="filterProps('Active',this)">Active</button>
            <button class="btn btn-sm eh-filter-chip" id="pf-inactive" onclick="filterProps('Inactive',this)">Inactive</button>
            <button class="btn btn-sm eh-filter-chip" id="pf-rented" onclick="filterProps('Rented',this)">Rented</button>
          </div>
        </div>
        <button class="btn btn-primary" onclick="switchTab('add',null)">+ Add Property</button>
      </div>
      <div class="table-responsive rounded-3 overflow-hidden" style="border:1px solid rgba(255,255,255,0.07)">
        <table class="table eh-table table-hover mb-0">
          <thead><tr><th>Property</th><th>Type</th><th>Rent</th><th>Status</th><th>Views</th><th>Actions</th></tr></thead>
          <tbody id="props-tbody"><tr><td colspan="6" class="text-center py-4"><div class="spinner-border spinner-border-sm" style="color:var(--eh-primary)"></div></td></tr></tbody>
        </table>
      </div>
    </div>

    <!-- =============== INQUIRIES TAB =============== -->
    <div id="tab-inquiries" style="display:none">
      <div class="mb-4">
        <h2 class="fw-bold">Inquiries</h2>
        <p class="text-muted">People interested in your properties</p>
      </div>
      <div id="inquiry-list">
        <div class="text-center py-5"><div class="spinner-border" style="color:var(--eh-primary)"></div></div>
      </div>
    </div>

    <!-- =============== ADD PROPERTY TAB =============== -->
    <div id="tab-add" style="display:none">
      <div class="mb-4">
        <h2 class="fw-bold mb-1" id="form-heading">Add New Property</h2>
        <p class="text-muted">Fill in the details to list your property on EstateHub</p>
      </div>
      <div class="eh-glass-card p-4" style="max-width:820px">
        <form id="property-form" class="eh-form" novalidate>
          <input type="hidden" id="f-id" value="">

          <div class="row g-4 mb-4">
            <div class="col-md-6">
              <label>Property Title *</label>
              <input type="text" class="form-control" id="f-title" placeholder="e.g. 2 BHK Apartment in Society" required>
            </div>
            <div class="col-md-6">
              <label>Property Type *</label>
              <select class="form-select" id="f-type" required>
                <option value="">Select Type</option>
                <option>Apartment</option><option>Builder Floor</option><option>PG</option>
                <option>Independent House</option><option>Studio Apartment</option>
                <option>Villa</option><option>Office</option><option>Co-living Space</option>
              </select>
            </div>
          </div>

          <div class="row g-4 mb-4">
            <div class="col-md-6">
              <label>City *</label>
              <select class="form-select" id="f-city" required onchange="updateFormLocalities()">
                <option value="">Select City</option>
                <option>Delhi</option><option>Noida</option><option>Gurgaon</option>
              </select>
            </div>
            <div class="col-md-6">
              <label>Locality *</label>
              <select class="form-select" id="f-locality" required>
                <option value="">Select Locality</option>
              </select>
            </div>
          </div>

          <div class="mb-4">
            <label>Full Address *</label>
            <input type="text" class="form-control" id="f-address" placeholder="House/Flat No., Street, Landmark" required>
          </div>

          <div class="row g-4 mb-4">
            <div class="col-md-4">
              <label>Monthly Rent (₹) *</label>
              <input type="number" class="form-control" id="f-rent" placeholder="22000" min="1000" required>
            </div>
            <div class="col-md-4">
              <label>Security Deposit (₹) *</label>
              <input type="number" class="form-control" id="f-deposit" placeholder="44000" min="0" required>
            </div>
            <div class="col-md-4">
              <label>Area (sq.ft)</label>
              <input type="number" class="form-control" id="f-area" placeholder="850">
            </div>
          </div>

          <div class="row g-4 mb-4">
            <div class="col-md-3">
              <label>BHK</label>
              <select class="form-select" id="f-bhk">
                <option value="">N/A</option>
                <option value="1">1 BHK</option><option value="2">2 BHK</option>
                <option value="3">3 BHK</option><option value="4">4 BHK</option>
              </select>
            </div>
            <div class="col-md-3">
              <label>Floor</label>
              <input type="number" class="form-control" id="f-floor" placeholder="3">
            </div>
            <div class="col-md-3">
              <label>Furnishing *</label>
              <select class="form-select" id="f-furnish" required>
                <option value="">Select</option>
                <option>Fully Furnished</option><option>Semi-Furnished</option><option>Unfurnished</option>
              </select>
            </div>
            <div class="col-md-3">
              <label>Available From *</label>
              <input type="date" class="form-control" id="f-available" required>
            </div>
          </div>

          <!-- Amenities -->
          <div class="mb-4">
            <label class="d-block mb-2">Amenities</label>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach(['parking'=>'🚗 Parking','wifi'=>'📶 WiFi','power_backup'=>'⚡ Power Backup','lift'=>'🛗 Lift','ac'=>'❄️ AC','geyser'=>'🚿 Geyser'] as $key=>$lbl): ?>
              <label class="d-flex align-items-center gap-2 small" style="cursor:pointer">
                <input type="checkbox" class="form-check-input m-0" id="f-<?= $key ?>">
                <span><?= $lbl ?></span>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Nearby -->
          <div class="row g-4 mb-4">
            <div class="col-md-6">
              <label>🚇 Nearest Metro Station</label>
              <input type="text" class="form-control" id="f-metro" placeholder="Station Name — 500 m">
            </div>
            <div class="col-md-6">
              <label>🎓 Nearby College</label>
              <input type="text" class="form-control" id="f-college" placeholder="College Name — 1.2 km">
            </div>
            <div class="col-md-6">
              <label>🛒 Nearby Market</label>
              <input type="text" class="form-control" id="f-market" placeholder="Market Name — 300 m">
            </div>
            <div class="col-md-6">
              <label>🏥 Nearby Hospital</label>
              <input type="text" class="form-control" id="f-hospital" placeholder="Hospital Name — 2 km">
            </div>
          </div>

          <div class="mb-5">
            <label>Description *</label>
            <textarea class="form-control" id="f-desc" rows="4" placeholder="Describe your property — highlights, society features, locality, special amenities…" required></textarea>
          </div>

          <div id="form-alert" class="alert d-none mb-3" role="alert"></div>
          <div class="d-flex gap-3">
            <button type="submit" class="btn btn-primary fw-bold" id="form-submit-btn">✅ List Property</button>
            <button type="button" class="btn btn-outline-secondary" onclick="resetForm(); switchTab('properties',null)">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>

<!-- DELETE MODAL -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background:var(--eh-bg-card);border:1px solid rgba(255,255,255,0.1)">
      <div class="modal-header border-secondary">
        <h5 class="modal-title">🗑️ Delete Property?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-muted">
        Are you sure you want to delete <strong id="delete-prop-name" class="text-white"></strong>?
        This action <strong class="text-danger">cannot be undone</strong>.
      </div>
      <div class="modal-footer border-secondary">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirm-delete-btn">Yes, Delete</button>
      </div>
    </div>
  </div>
</div>

<script>
const CITY_LOCALITIES_DASH = <?= json_encode($CITY_LOCALITIES) ?>;
const OWNER_ID = <?= $owner_id ?>;
</script>
<script src="/js/dashboard.js"></script>
<?php include 'includes/footer.php'; ?>
