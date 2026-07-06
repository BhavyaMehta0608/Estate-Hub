<?php
// ============================================================
// index.php — EstateHub Home Page
// ============================================================
session_start();
require_once 'config/db.php';

$pageTitle = 'Find Your Perfect Home in Delhi, Noida & Gurgaon';
$pageDesc  = 'EstateHub — Browse PGs, flats, apartments and villas in Delhi, Noida & Gurgaon. Zero brokerage. Built for Indian renters and working professionals.';

// Fetch featured properties (6)
$featuredRes = mysqli_query($conn,
    "SELECT p.*, a.parking, a.wifi, a.power_backup, a.lift, a.ac, a.geyser
     FROM properties p
     LEFT JOIN amenities a ON a.property_id = p.id
     WHERE p.status = 'Active' AND p.featured = 1
     ORDER BY p.rating DESC
     LIMIT 6"
);
$featuredProps = [];
while ($row = mysqli_fetch_assoc($featuredRes)) $featuredProps[] = $row;

// Stats for hero section
$totalProps = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties WHERE status='Active'"))['c'];
$totalCities = 3;

// City property counts
$cityCounts = [];
$cityRes = mysqli_query($conn, "SELECT city, COUNT(*) AS c FROM properties WHERE status='Active' GROUP BY city");
while ($row = mysqli_fetch_assoc($cityRes)) $cityCounts[$row['city']] = $row['c'];

include 'includes/header.php';
?>

<!-- HERO SECTION -->
<section class="eh-hero">
  <div class="eh-hero-grid"></div>
  <div class="container position-relative py-5">
    <div class="row align-items-center">
      <div class="col-lg-8">
        <!-- Eyebrow -->
        <div class="eh-hero-eyebrow">
          🇮🇳 &nbsp;India's Zero Brokerage Platform
        </div>
        <!-- Headline -->
        <h1 class="eh-hero-title mb-4">
          Find Your Next<br>
          <span class="text-gradient">Perfect Home</span><br>
          in Delhi & NCR
        </h1>
        <p class="text-muted mb-5 fs-5 pe-lg-5">
          Browse PGs, apartments, builder floors and villas across Delhi, Noida and Gurgaon. 
          Connect directly with owners — no brokerage, no commission.
        </p>

        <!-- SEARCH BAR -->
        <div class="eh-search-bar mb-4">
          <div class="eh-search-field">
            <label>SEARCH</label>
            <input type="text" id="search-query" placeholder="Locality, society, or keyword…">
          </div>
          <div class="eh-search-divider"></div>
          <div class="eh-search-field">
            <label>CITY</label>
            <select id="search-city">
              <option value="">All Cities</option>
              <option value="Delhi">Delhi</option>
              <option value="Noida">Noida</option>
              <option value="Gurgaon">Gurgaon</option>
            </select>
          </div>
          <div class="eh-search-divider"></div>
          <div class="eh-search-field">
            <label>TYPE</label>
            <select id="search-type">
              <option value="">All Types</option>
              <option value="PG">PG</option>
              <option value="Apartment">Apartment</option>
              <option value="Studio Apartment">Studio</option>
              <option value="Builder Floor">Builder Floor</option>
              <option value="Villa">Villa</option>
              <option value="Office">Office</option>
              <option value="Co-living Space">Co-living</option>
            </select>
          </div>
          <button class="eh-search-btn" id="hero-search-btn" onclick="doHeroSearch()">
            🔍 Search
          </button>
        </div>

        <!-- Quick Tags -->
        <div class="d-flex flex-wrap gap-2">
          <span style="font-size:12px;color:var(--eh-text-muted)">Popular:</span>
          <a href="listings.php?type=PG&city=Delhi" class="badge rounded-pill" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);color:var(--eh-primary);font-size:12px;padding:5px 12px;text-decoration:none">PG Delhi</a>
          <a href="listings.php?locality=Mukherjee+Nagar" class="badge rounded-pill" style="background:rgba(255,255,255,0.07);color:#a0a0b8;font-size:12px;padding:5px 12px;text-decoration:none">Mukherjee Nagar</a>
          <a href="listings.php?city=Noida&type=Apartment" class="badge rounded-pill" style="background:rgba(255,255,255,0.07);color:#a0a0b8;font-size:12px;padding:5px 12px;text-decoration:none">Noida Flats</a>
          <a href="listings.php?city=Gurgaon" class="badge rounded-pill" style="background:rgba(255,255,255,0.07);color:#a0a0b8;font-size:12px;padding:5px 12px;text-decoration:none">Gurgaon</a>
          <a href="listings.php?furnishing=Fully+Furnished" class="badge rounded-pill" style="background:rgba(255,255,255,0.07);color:#a0a0b8;font-size:12px;padding:5px 12px;text-decoration:none">Fully Furnished</a>
        </div>
      </div>

      <!-- Stats Card -->
      <div class="col-lg-4 d-none d-lg-block">
        <div class="eh-glass-card p-4 ms-auto" style="max-width:280px">
          <div class="text-muted small mb-3 fw-bold" style="letter-spacing:0.08em;font-size:11px">LIVE PLATFORM STATS</div>
          <div class="d-flex flex-column gap-3">
            <div class="d-flex align-items-center gap-3">
              <div style="width:42px;height:42px;border-radius:10px;background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);display:flex;align-items:center;justify-content:center;font-size:18px">🏠</div>
              <div>
                <div class="fw-bold text-white fs-5" data-count="<?= $totalProps ?>"><?= $totalProps ?></div>
                <div class="text-muted" style="font-size:12px">Active Listings</div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-3">
              <div style="width:42px;height:42px;border-radius:10px;background:rgba(6,214,160,0.12);border:1px solid rgba(6,214,160,0.25);display:flex;align-items:center;justify-content:center;font-size:18px">🏙️</div>
              <div>
                <div class="fw-bold text-white fs-5" data-count="<?= $totalCities ?>"><?= $totalCities ?></div>
                <div class="text-muted" style="font-size:12px">Cities Covered</div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-3">
              <div style="width:42px;height:42px;border-radius:10px;background:rgba(255,183,3,0.12);border:1px solid rgba(255,183,3,0.25);display:flex;align-items:center;justify-content:center;font-size:18px">💰</div>
              <div>
                <div class="fw-bold text-white" style="font-size:1rem">Zero Brokerage</div>
                <div class="text-muted" style="font-size:12px">Direct owner contact</div>
              </div>
            </div>
            <div style="padding:12px;background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);border-radius:10px;text-align:center">
              <div style="font-size:11px;font-weight:700;color:var(--eh-primary)">🎉 SAVE UP TO ₹50,000</div>
              <div style="font-size:11px;color:rgba(255,255,255,0.5);margin-top:2px">On brokerage fees this year</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CITY CARDS -->
<section class="py-5">
  <div class="container">
    <div class="eh-section-label">Browse By City</div>
    <div class="d-flex justify-content-between align-items-end mb-4">
      <h2 class="mb-0 fw-bold">Top Rental Cities</h2>
      <a href="listings.php" class="eh-btn-outline btn-sm">View All →</a>
    </div>
    <div class="row g-3">
      <?php
      $cities = [
        ['Delhi', '🕌', 'linear-gradient(135deg,#1a1a3e,#0d4a6b,#1a3a5c)', $cityCounts['Delhi'] ?? 0],
        ['Noida', '🏙️', 'linear-gradient(135deg,#0d3b1a,#1b5e20,#2e7d32)', $cityCounts['Noida'] ?? 0],
        ['Gurgaon','🌆', 'linear-gradient(135deg,#1a0a2e,#311b92,#4527a0)', $cityCounts['Gurgaon'] ?? 0],
      ];
      foreach ($cities as [$city, $emoji, $grad, $cnt]):
      ?>
      <div class="col-md-4">
        <a href="listings.php?city=<?= urlencode($city) ?>" class="eh-city-card d-block" style="background:<?= $grad ?>">
          <div class="eh-city-card-overlay"></div>
          <div class="position-absolute top-0 start-0 p-3" style="font-size:2.5rem;opacity:0.3"><?= $emoji ?></div>
          <div class="eh-city-card-content">
            <div class="eh-city-name"><?= $city ?></div>
            <div class="eh-city-count"><?= $cnt ?> Properties Available</div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FEATURED PROPERTIES -->
<section class="py-5">
  <div class="container">
    <div class="eh-section-label">Hand-Picked For You</div>
    <div class="d-flex justify-content-between align-items-end mb-4">
      <h2 class="mb-0 fw-bold">Featured Properties</h2>
      <a href="listings.php" class="eh-btn-outline btn-sm">Browse All →</a>
    </div>
    <?php if (!empty($featuredProps)): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="featured-grid">
      <?php foreach ($featuredProps as $p): ?>
      <div class="col">
        <a href="property.php?id=<?= $p['id'] ?>" class="eh-property-card d-block text-decoration-none" style="color:inherit">
          <div class="eh-card-image" style="background:<?= e($p['gradient']) ?>">
            <div class="eh-card-image-inner"><?= e($p['icon']) ?></div>
            <div class="position-absolute top-0 start-0 m-2">
              <span class="badge" style="background:rgba(0,0,0,0.65);font-size:10px"><?= e($p['type']) ?></span>
            </div>
            <div class="eh-featured-badge">Featured</div>
            <button class="eh-wishlist-btn" onclick="toggleWishlist(event,<?= $p['id'] ?>)" title="Save">🤍</button>
          </div>
          <div class="eh-card-body">
            <div>
              <div class="eh-card-title"><?= e($p['title']) ?></div>
              <div class="eh-card-location mt-1">
                <i class="bi bi-geo-alt-fill" style="color:var(--eh-primary)"></i>
                <?= e($p['locality']) ?>, <?= e($p['city']) ?>
              </div>
            </div>
            <div class="eh-card-meta">
              <?php if ($p['bhk']): ?><span class="eh-meta-pill">🛏️ <?= $p['bhk'] ?> BHK</span><?php endif; ?>
              <?php if ($p['area']): ?><span class="eh-meta-pill">📐 <?= number_format($p['area']) ?> sq.ft</span><?php endif; ?>
              <span class="eh-meta-pill">🪑 <?= e($p['furnishing']) ?></span>
            </div>
            <div class="d-flex gap-1 flex-wrap">
              <?php foreach(['parking','wifi','power_backup','lift','ac','geyser'] as $am):
                $icons2 = ['parking'=>'🚗','wifi'=>'📶','power_backup'=>'⚡','lift'=>'🛗','ac'=>'❄️','geyser'=>'🚿'];
                $has = !empty($p[$am]);
              ?>
              <div class="eh-amenity-dot <?= $has ? 'has' : '' ?>" title="<?= ucfirst(str_replace('_',' ',$am)) ?>"><?= $icons2[$am] ?></div>
              <?php endforeach; ?>
            </div>
            <div class="eh-card-footer">
              <div>
                <div class="eh-card-rent"><?= formatINR($p['rent']) ?><span style="font-size:12px;font-weight:400;color:var(--eh-text-muted)">/mo</span></div>
                <div class="eh-card-deposit">Deposit: <?= formatINR($p['deposit']) ?></div>
              </div>
              <div class="d-flex align-items-center gap-1">
                <span style="color:#FFB703">★</span>
                <strong style="color:#fff;font-size:13px"><?= number_format($p['rating'],1) ?></strong>
              </div>
            </div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="eh-empty"><span class="eh-empty-icon">🏚️</span><p class="text-muted">No featured properties yet. <a href="setup.php">Run setup</a> to seed data.</p></div>
    <?php endif; ?>
  </div>
</section>

<!-- WHY ESTATEHUB -->
<section class="py-5" style="background:rgba(255,255,255,0.02)">
  <div class="container">
    <div class="eh-section-label">Why Choose Us</div>
    <h2 class="fw-bold mb-5">The Smarter Way to Rent in India</h2>
    <div class="row g-4">
      <?php $features = [
        ['🚫','Zero Brokerage','Connect directly with property owners. No middlemen. No hidden fees. Save up to ₹50,000 per rental.'],
        ['🛡️','Verified Listings','Every property is reviewed before going live. No duplicates, no ghost listings, no fraud.'],
        ['📍','Hyper-Local Data','We know every lane of Mukherjee Nagar, every sector of Noida. Filter by exact locality.'],
        ['⚡','Instant Contact','One click to call or message the owner. No need to create accounts just to browse.'],
        ['📱','Mobile Friendly','Designed for India\'s mobile-first users. Browse properties on any device, anytime.'],
        ['🔄','Real-time Updates','Properties are updated instantly. If it\'s listed, it\'s available. Period.'],
      ];
      foreach ($features as [$icon, $title, $desc]): ?>
      <div class="col-md-6 col-lg-4">
        <div class="d-flex gap-3 p-4 eh-glass-card h-100">
          <div style="font-size:1.75rem;flex-shrink:0"><?= $icon ?></div>
          <div>
            <h6 class="fw-bold mb-2"><?= $title ?></h6>
            <p class="text-muted small mb-0"><?= $desc ?></p>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA SECTION -->
<section class="py-5">
  <div class="container">
    <div class="text-center p-5 eh-glass-card" style="background:linear-gradient(135deg,rgba(255,107,53,0.08),rgba(156,111,255,0.08));border-color:rgba(255,107,53,0.2)">
      <h2 class="fw-bold mb-3">List Your Property for Free 🏠</h2>
      <p class="text-muted mb-4">Join thousands of property owners reaching verified tenants directly.<br>No commission, no brokerage — just genuine leads.</p>
      <div class="d-flex gap-3 justify-content-center flex-wrap">
        <a href="register.php?role=owner" class="eh-btn-primary">
          <i class="bi bi-plus-circle"></i> List Your Property
        </a>
        <a href="listings.php" class="eh-btn-outline">Browse Listings</a>
      </div>
    </div>
  </div>
</section>

<script>
function doHeroSearch() {
  const q = document.getElementById('search-query').value;
  const city = document.getElementById('search-city').value;
  const type = document.getElementById('search-type').value;
  const params = new URLSearchParams();
  if (q) params.set('q', q);
  if (city) params.set('city', city);
  if (type) params.set('type', type);
  window.location.href = '/listings.php?' + params.toString();
}
document.getElementById('search-query').addEventListener('keydown', e => {
  if (e.key === 'Enter') doHeroSearch();
});
</script>

<?php include 'includes/footer.php'; ?>
