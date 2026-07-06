<?php
// listings.php — Browse & Filter Properties (AJAX-powered)
session_start();
require_once 'config/db.php';
$pageTitle = 'Browse Properties';
$pageDesc  = 'Search and filter rental properties in Delhi, Noida and Gurgaon. Filter by type, BHK, budget, furnishing, and amenities.';
include 'includes/header.php';

$CITY_LOCALITIES = [
  'Delhi'   => ['Mukherjee Nagar','GTB Nagar','Hudson Lane','Kamla Nagar','Rohini','Pitampura','Rajouri Garden','Laxmi Nagar','Dwarka','Janakpuri','Saket','Malviya Nagar'],
  'Noida'   => ['Sector 62','Sector 18','Sector 137'],
  'Gurgaon' => ['DLF Phase 1','DLF Phase 2','Cyber City','Golf Course Road'],
];
?>

<!-- PAGE HEADER -->
<div class="py-4" style="background:rgba(255,255,255,0.02);border-bottom:1px solid rgba(255,255,255,0.07)">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-2">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="/" style="color:var(--eh-primary)">Home</a></li>
        <li class="breadcrumb-item active text-muted">Browse Properties</li>
      </ol>
    </nav>
    <div class="row align-items-center">
      <div class="col-md-6">
        <h1 class="fw-bold mb-0" id="page-heading">Browse Properties</h1>
      </div>
      <div class="col-md-6 mt-3 mt-md-0">
        <div class="d-flex gap-2">
          <input class="form-control form-control-sm bg-transparent border-secondary text-white" id="quick-search" placeholder="Search by locality or keyword…" style="max-width:300px">
          <select class="form-select form-select-sm bg-transparent border-secondary text-white" id="quick-city" style="max-width:140px">
            <option value="">All Cities</option>
            <option value="Delhi">Delhi</option>
            <option value="Noida">Noida</option>
            <option value="Gurgaon">Gurgaon</option>
          </select>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MAIN LAYOUT -->
<div class="container py-5">
  <div class="row g-4">

    <!-- FILTER SIDEBAR -->
    <div class="col-lg-3">
      <div class="eh-filter-sidebar">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h6 class="mb-0 fw-bold">⚙️ Filters</h6>
          <button class="btn btn-sm btn-link text-muted text-decoration-none p-0" onclick="clearFilters()">Reset All</button>
        </div>

        <!-- City Chips -->
        <div class="mb-4">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">City</div>
          <div class="d-flex flex-wrap gap-1" id="city-chips">
            <span class="eh-filter-chip active" data-val="">All</span>
            <span class="eh-filter-chip" data-val="Delhi">Delhi</span>
            <span class="eh-filter-chip" data-val="Noida">Noida</span>
            <span class="eh-filter-chip" data-val="Gurgaon">Gurgaon</span>
          </div>
        </div>

        <!-- Locality (dynamic) -->
        <div class="mb-4" id="locality-section" style="display:none">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">Locality</div>
          <div class="d-flex flex-wrap gap-1" id="locality-chips"></div>
        </div>

        <!-- Property Type -->
        <div class="mb-4">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">Type</div>
          <div class="d-flex flex-wrap gap-1" id="type-chips">
            <span class="eh-filter-chip active" data-val="">All</span>
            <span class="eh-filter-chip" data-val="PG">PG</span>
            <span class="eh-filter-chip" data-val="Apartment">Apartment</span>
            <span class="eh-filter-chip" data-val="Studio Apartment">Studio</span>
            <span class="eh-filter-chip" data-val="Builder Floor">Builder Floor</span>
            <span class="eh-filter-chip" data-val="Villa">Villa</span>
            <span class="eh-filter-chip" data-val="Office">Office</span>
            <span class="eh-filter-chip" data-val="Co-living Space">Co-living</span>
          </div>
        </div>

        <!-- BHK -->
        <div class="mb-4">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">BHK</div>
          <div class="d-flex flex-wrap gap-1" id="bhk-chips">
            <span class="eh-filter-chip active" data-val="">Any</span>
            <span class="eh-filter-chip" data-val="1">1 BHK</span>
            <span class="eh-filter-chip" data-val="2">2 BHK</span>
            <span class="eh-filter-chip" data-val="3">3 BHK</span>
            <span class="eh-filter-chip" data-val="4">4 BHK</span>
          </div>
        </div>

        <!-- Budget -->
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="small fw-bold text-muted" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">Max Rent</div>
            <strong id="budget-display" style="color:var(--eh-primary);font-size:13px">Any</strong>
          </div>
          <input type="range" class="eh-range" id="budget-range" min="5000" max="150000" value="150000" step="1000" style="--val:100%">
          <div class="d-flex justify-content-between mt-1">
            <small class="text-muted">₹5,000</small>
            <small class="text-muted">₹1,50,000</small>
          </div>
        </div>

        <!-- Furnishing -->
        <div class="mb-4">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">Furnishing</div>
          <div class="d-flex flex-wrap gap-1" id="furnish-chips">
            <span class="eh-filter-chip active" data-val="">Any</span>
            <span class="eh-filter-chip" data-val="Fully Furnished">Fully</span>
            <span class="eh-filter-chip" data-val="Semi-Furnished">Semi</span>
            <span class="eh-filter-chip" data-val="Unfurnished">Unfurnished</span>
          </div>
        </div>

        <!-- Amenities -->
        <div class="mb-4">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">Amenities</div>
          <div class="d-flex flex-column gap-2">
            <?php foreach(['parking'=>'🚗 Parking','wifi'=>'📶 WiFi','power_backup'=>'⚡ Power Backup','lift'=>'🛗 Lift','ac'=>'❄️ AC','geyser'=>'🚿 Geyser'] as $key=>$label): ?>
            <label class="d-flex align-items-center gap-2 small text-muted" style="cursor:pointer">
              <input type="checkbox" class="form-check-input m-0" data-amenity="<?= $key ?>" onchange="fetchProperties()">
              <span><?= $label ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- PG Gender -->
        <div class="mb-2">
          <div class="small fw-bold text-muted mb-2" style="font-size:11px;letter-spacing:0.06em;text-transform:uppercase">PG For</div>
          <div class="d-flex flex-wrap gap-1" id="pg-chips">
            <span class="eh-filter-chip active" data-val="">Any</span>
            <span class="eh-filter-chip" data-val="PG for Girls">Girls</span>
            <span class="eh-filter-chip" data-val="PG for Boys">Boys</span>
          </div>
        </div>
      </div>
    </div>

    <!-- LISTINGS AREA -->
    <div class="col-lg-9">
      <!-- Active filter badges -->
      <div id="active-filter-badges" class="mb-3 d-flex flex-wrap gap-2"></div>

      <!-- Toolbar -->
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div id="results-count" class="text-muted small">Loading…</div>
        <div class="d-flex align-items-center gap-3">
          <div class="d-flex align-items-center gap-2">
            <small class="text-muted">Sort:</small>
            <select class="form-select form-select-sm border-secondary bg-transparent text-white" id="sort-select" style="width:auto" onchange="fetchProperties()">
              <option value="default">Recommended</option>
              <option value="price_asc">Price: Low to High</option>
              <option value="price_desc">Price: High to Low</option>
              <option value="rating">Highest Rated</option>
              <option value="newest">Newest First</option>
              <option value="views">Most Viewed</option>
            </select>
          </div>
          <div class="d-flex rounded-2 overflow-hidden border border-secondary">
            <button id="view-grid" class="btn btn-sm px-2 py-1 active" onclick="setView('grid')" style="background:rgba(255,107,53,0.15);color:var(--eh-primary);border:none" title="Grid"><i class="bi bi-grid-3x3-gap"></i></button>
            <button id="view-list" class="btn btn-sm px-2 py-1" onclick="setView('list')" style="background:transparent;color:#6b6b88;border:none" title="List"><i class="bi bi-list-ul"></i></button>
          </div>
        </div>
      </div>

      <!-- Results -->
      <div id="listings-grid" class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4"></div>
      <div id="listings-list" class="d-none flex-column gap-3"></div>

      <!-- Loading -->
      <div id="listings-loading" class="text-center py-5">
        <div class="spinner-border" style="color:var(--eh-primary)" role="status"></div>
        <div class="text-muted small mt-3">Finding properties…</div>
      </div>

      <!-- Empty State -->
      <div id="listings-empty" class="eh-empty d-none">
        <span class="eh-empty-icon">🏚️</span>
        <h5 class="text-white">No Properties Found</h5>
        <p class="text-muted">Try changing your filters or expanding your budget.</p>
        <button class="btn btn-primary" onclick="clearFilters()">Clear All Filters</button>
      </div>

      <!-- Pagination -->
      <nav id="pagination-container" class="mt-5 d-flex justify-content-center d-none">
        <ul class="pagination" id="pagination" style="--bs-pagination-bg:transparent;--bs-pagination-active-bg:var(--eh-primary);--bs-pagination-active-border-color:var(--eh-primary);--bs-pagination-border-color:rgba(255,255,255,0.15);--bs-pagination-color:#a0a0b8;--bs-pagination-hover-color:#fff;--bs-pagination-hover-bg:rgba(255,255,255,0.07)"></ul>
      </nav>
    </div>
  </div>
</div>

<script>
const CITY_LOCALITIES = <?= json_encode($CITY_LOCALITIES) ?>;
</script>
<script src="/js/listings.js"></script>
<?php include 'includes/footer.php'; ?>
