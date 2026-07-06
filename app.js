// ============================================================
// EstateHub — Shared Frontend Utilities (app.js)
// ============================================================

// ===================== INDIAN NUMBER FORMAT =====================
function formatINR(amount) {
  if (!amount && amount !== 0) return '₹0';
  const num = Math.round(Math.abs(amount));
  const str = num.toString();
  if (str.length <= 3) return '₹' + str;
  const lastThree = str.slice(-3);
  const remaining = str.slice(0, -3);
  const formatted = remaining.replace(/\B(?=(\d{2})+(?!\d))/g, ',');
  return '₹' + formatted + ',' + lastThree;
}

function formatINRCompact(amount) {
  if (amount >= 10000000) return '₹' + (amount / 10000000).toFixed(1) + ' Cr';
  if (amount >= 100000) return '₹' + (amount / 100000).toFixed(1) + ' L';
  if (amount >= 1000) return '₹' + (amount / 1000).toFixed(0) + 'K';
  return '₹' + amount;
}

// ===================== FETCH WRAPPERS =====================
async function apiGet(url) {
  try {
    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
    return await res.json();
  } catch (e) { return { success: false, error: e.message }; }
}

async function apiPost(url, data) {
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    });
    return await res.json();
  } catch (e) { return { success: false, error: e.message }; }
}

async function apiPut(url, data) {
  try {
    const res = await fetch(url, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    });
    return await res.json();
  } catch (e) { return { success: false, error: e.message }; }
}

async function apiDelete(url) {
  try {
    const res = await fetch(url, {
      method: 'DELETE',
      headers: { 'Accept': 'application/json' }
    });
    return await res.json();
  } catch (e) { return { success: false, error: e.message }; }
}

// ===================== TOAST NOTIFICATIONS =====================
function showToast(message, type = 'success') {
  let container = document.querySelector('.eh-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'eh-toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const colors = { success: '#06D6A0', error: '#FF4757', info: '#4FC3F7', warning: '#FFB703' };

  const toast = document.createElement('div');
  toast.style.cssText = `
    display:flex;align-items:center;gap:10px;
    padding:12px 16px;
    background:#1a1a2e;border:1px solid rgba(255,255,255,0.1);
    border-left:3px solid ${colors[type]};
    border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,0.5);
    font-size:14px;color:#d0d0e0;
    animation:fadeInRight 0.3s ease;min-width:280px;max-width:360px;
  `;
  toast.innerHTML = `<span style="font-size:18px">${icons[type]}</span><span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.3s'; setTimeout(() => toast.remove(), 300); }, 3500);
}

// ===================== AMENITY ICONS =====================
const AMENITY_ICONS = {
  parking: { icon: '🚗', label: 'Parking' },
  wifi: { icon: '📶', label: 'WiFi' },
  power_backup: { icon: '⚡', label: 'Power Backup' },
  lift: { icon: '🛗', label: 'Lift' },
  ac: { icon: '❄️', label: 'AC' },
  geyser: { icon: '🚿', label: 'Geyser' }
};

function renderAmenityDots(amenities) {
  return Object.entries(AMENITY_ICONS).map(([key, { icon, label }]) => {
    const has = amenities[key] == 1 || amenities[key] === true || amenities[key] === '1';
    return `<div class="eh-amenity-dot ${has ? 'has' : ''}" title="${label}">${icon}</div>`;
  }).join('');
}

// ===================== STAR RATING =====================
function renderStars(rating) {
  const r = parseFloat(rating);
  return `
    <span style="color:#FFB703;font-size:13px">★</span>
    <span style="font-weight:600;color:#fff;font-size:13px">${r.toFixed(1)}</span>
  `;
}

// ===================== PROPERTY CARD RENDERER =====================
function renderPropertyCard(p) {
  const bhk = p.bhk ? `<span class="eh-meta-pill">🛏️ ${p.bhk} BHK</span>` : '';
  const area = p.area ? `<span class="eh-meta-pill">📐 ${parseInt(p.area).toLocaleString('en-IN')} sq.ft</span>` : '';
  const floor = p.floor_no ? `<span class="eh-meta-pill">🏢 Fl ${p.floor_no}</span>` : '';
  const featured = parseInt(p.featured) === 1 ? '<div class="eh-featured-badge">Featured</div>' : '';

  return `
    <div class="col">
      <a href="/property.php?id=${p.id}" class="eh-property-card d-block text-decoration-none">
        <div class="eh-card-image" style="background:${p.gradient}">
          <div class="eh-card-image-inner">${p.icon}</div>
          <div class="position-absolute top-0 start-0 m-2 d-flex gap-1">
            <span class="badge" style="background:rgba(0,0,0,0.65);font-size:10px">${p.type}</span>
          </div>
          ${featured}
          <button class="eh-wishlist-btn" onclick="toggleWishlist(event,${p.id})" title="Save">🤍</button>
        </div>
        <div class="eh-card-body">
          <div>
            <div class="eh-card-title">${p.title}</div>
            <div class="eh-card-location mt-1">
              <i class="bi bi-geo-alt-fill" style="color:var(--eh-primary)"></i>
              ${p.locality}, ${p.city}
            </div>
          </div>
          <div class="eh-card-meta">
            ${bhk}${area}${floor}
            <span class="eh-meta-pill">🪑 ${p.furnishing}</span>
          </div>
          <div class="d-flex gap-1 flex-wrap">
            ${renderAmenityDots(p)}
          </div>
          <div class="eh-card-footer">
            <div>
              <div class="eh-card-rent">${formatINR(p.rent)}<span style="font-size:12px;font-weight:400;color:var(--eh-text-muted)">/mo</span></div>
              <div class="eh-card-deposit">Deposit: ${formatINR(p.deposit)}</div>
            </div>
            <div class="d-flex align-items-center gap-1">${renderStars(p.rating)}<small style="color:var(--eh-text-muted)">(${p.reviews_count || p.inquiries_count || 0})</small></div>
          </div>
        </div>
      </a>
    </div>
  `;
}

// ===================== WISHLIST (localStorage) =====================
let wishlist = new Set(JSON.parse(localStorage.getItem('eh_wishlist') || '[]'));

function toggleWishlist(event, id) {
  event.preventDefault();
  event.stopPropagation();
  if (wishlist.has(id)) {
    wishlist.delete(id);
    showToast('Removed from wishlist', 'info');
  } else {
    wishlist.add(id);
    showToast('Saved to wishlist ❤️', 'success');
  }
  localStorage.setItem('eh_wishlist', JSON.stringify([...wishlist]));
  const btn = event.currentTarget;
  btn.textContent = wishlist.has(id) ? '❤️' : '🤍';
}

// ===================== COUNTER ANIMATION =====================
function animateCounter(el, target, duration = 1400) {
  const start = performance.now();
  const update = (now) => {
    const elapsed = now - start;
    const progress = Math.min(elapsed / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(target * eased).toLocaleString('en-IN');
    if (progress < 1) requestAnimationFrame(update);
  };
  requestAnimationFrame(update);
}

function initCounters() {
  const els = document.querySelectorAll('[data-count]');
  if (!els.length) return;
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { animateCounter(e.target, parseInt(e.target.dataset.count)); obs.unobserve(e.target); } });
  }, { threshold: 0.5 });
  els.forEach(el => obs.observe(el));
}

// ===================== SCROLL ANIMATIONS =====================
function initScrollAnimations() {
  const els = document.querySelectorAll('.animate-on-scroll');
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('animate-fade-up'); obs.unobserve(e.target); } });
  }, { threshold: 0.1 });
  els.forEach(el => obs.observe(el));
}

// ===================== FORM HELPERS =====================
function setLoading(btn, loading, text = '') {
  if (loading) {
    btn.dataset.origText = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (text || 'Loading…');
    btn.disabled = true;
  } else {
    btn.innerHTML = btn.dataset.origText || text;
    btn.disabled = false;
  }
}

// ===================== INIT =====================
document.addEventListener('DOMContentLoaded', () => {
  initCounters();
  initScrollAnimations();
});
