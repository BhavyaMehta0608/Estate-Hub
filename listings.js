// ============================================================
// js/listings.js — Browse & Filter Page Logic
// ============================================================

let filters = { city:'', locality:'', type:'', bhk:'', budget:150000, furnishing:'', sub_type:'', q:'', sort:'default', amenities:[] };
let currentPage = 1;
let currentView = 'grid';

// =================== INIT FROM URL ===================
function initFromURL() {
  const p = new URLSearchParams(window.location.search);
  if (p.get('city'))     { filters.city = p.get('city'); syncChip('city-chips', filters.city); updateLocalities(filters.city); document.getElementById('quick-city').value = filters.city; }
  if (p.get('type'))     { filters.type = p.get('type'); syncChip('type-chips', filters.type); }
  if (p.get('locality')) { filters.locality = p.get('locality'); }
  if (p.get('q'))        { filters.q = p.get('q'); document.getElementById('quick-search').value = filters.q; }
  if (p.get('budget'))   { filters.budget = parseInt(p.get('budget')); updateBudgetUI(filters.budget); }
  if (p.get('furnishing')) { filters.furnishing = p.get('furnishing'); syncChip('furnish-chips', filters.furnishing); }
  updatePageHeading();
  fetchProperties();
}

// =================== FETCH FROM API ===================
async function fetchProperties() {
  showLoading(true);
  const params = new URLSearchParams();
  if (filters.city)      params.set('city', filters.city);
  if (filters.locality)  params.set('locality', filters.locality);
  if (filters.type)      params.set('type', filters.type);
  if (filters.bhk)       params.set('bhk', filters.bhk);
  if (filters.budget < 150000) params.set('budget', filters.budget);
  if (filters.furnishing) params.set('furnishing', filters.furnishing);
  if (filters.sub_type)  params.set('sub_type', filters.sub_type);
  if (filters.q)         params.set('q', filters.q);
  if (filters.sort)      params.set('sort', filters.sort);
  filters.amenities.forEach(a => params.set(a, '1'));
  params.set('page', currentPage);
  params.set('per_page', 9);

  const res = await apiGet('/api/properties.php?' + params.toString());
  showLoading(false);

  if (!res.success) { showEmpty(true); return; }
  const { data, meta } = res;
  if (!data || data.length === 0) { showEmpty(true); return; }
  showEmpty(false);
  renderResults(data, meta);
  renderPagination(meta);
  renderActiveBadges();
}

// =================== RENDER RESULTS ===================
function renderResults(props, meta) {
  document.getElementById('results-count').innerHTML =
    `Showing <strong style="color:#fff">${Math.min(meta.page * meta.per_page, meta.total)}</strong> of <strong style="color:#fff">${meta.total}</strong> properties`;

  const grid = document.getElementById('listings-grid');
  const list = document.getElementById('listings-list');
  grid.innerHTML = props.map(p => renderPropertyCard(p)).join('');
  list.innerHTML = props.map(p => renderPropertyListItem(p)).join('');
}

function renderPropertyListItem(p) {
  const amenityIcons = {parking:'🚗',wifi:'📶',power_backup:'⚡',lift:'🛗',ac:'❄️',geyser:'🚿'};
  return `
    <a href="/property.php?id=${p.id}" class="text-decoration-none" style="color:inherit">
      <div class="eh-glass-card p-3 d-flex gap-3 eh-property-card" style="flex-direction:row;height:auto;border-radius:14px">
        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
          style="width:100px;height:90px;background:${p.gradient};font-size:32px">${p.icon}</div>
        <div class="flex-1 min-width-0">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
              <div class="fw-bold text-white">${p.title}</div>
              <div class="text-muted small"><i class="bi bi-geo-alt-fill" style="color:var(--eh-primary)"></i> ${p.locality}, ${p.city}</div>
            </div>
            <div class="text-end">
              <div class="eh-card-rent" style="font-size:1.1rem">${formatINR(p.rent)}<span style="font-size:11px;color:var(--eh-text-muted)">/mo</span></div>
              <div class="text-muted" style="font-size:11px">Deposit: ${formatINR(p.deposit)}</div>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-2">
            ${p.bhk ? `<span class="eh-meta-pill">🛏️ ${p.bhk} BHK</span>` : ''}
            ${p.area ? `<span class="eh-meta-pill">📐 ${parseInt(p.area).toLocaleString('en-IN')} sq.ft</span>` : ''}
            <span class="eh-meta-pill">🪑 ${p.furnishing}</span>
            ${Object.entries(amenityIcons).filter(([k]) => p[k] == 1).slice(0,3).map(([k,v]) => `<span class="eh-meta-pill">${v}</span>`).join('')}
          </div>
        </div>
      </div>
    </a>
  `;
}

// =================== PAGINATION ===================
function renderPagination(meta) {
  const { pages, page } = meta;
  const container = document.getElementById('pagination-container');
  const ul = document.getElementById('pagination');
  if (pages <= 1) { container.classList.add('d-none'); return; }
  container.classList.remove('d-none');
  let html = '';
  if (page > 1) html += `<li class="page-item"><a class="page-link" onclick="goPage(${page-1})">‹</a></li>`;
  for (let i = 1; i <= pages; i++) {
    if (i === 1 || i === pages || Math.abs(i - page) <= 1) {
      html += `<li class="page-item ${i === page ? 'active' : ''}"><a class="page-link" onclick="goPage(${i})">${i}</a></li>`;
    } else if (Math.abs(i - page) === 2) {
      html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
    }
  }
  if (page < pages) html += `<li class="page-item"><a class="page-link" onclick="goPage(${page+1})">›</a></li>`;
  ul.innerHTML = html;
}

function goPage(n) { currentPage = n; fetchProperties(); window.scrollTo({top:0,behavior:'smooth'}); }

// =================== ACTIVE FILTER BADGES ===================
function renderActiveBadges() {
  const badges = [];
  if (filters.city) badges.push({ label: filters.city, clear: () => { filters.city=''; filters.locality=''; syncChip('city-chips',''); document.getElementById('quick-city').value=''; hideLocalities(); } });
  if (filters.locality) badges.push({ label: filters.locality, clear: () => { filters.locality=''; syncChip('locality-chips',''); } });
  if (filters.type) badges.push({ label: filters.type, clear: () => { filters.type=''; syncChip('type-chips',''); } });
  if (filters.bhk) badges.push({ label: filters.bhk + ' BHK', clear: () => { filters.bhk=''; syncChip('bhk-chips',''); } });
  if (filters.furnishing) badges.push({ label: filters.furnishing, clear: () => { filters.furnishing=''; syncChip('furnish-chips',''); } });
  if (filters.budget < 150000) badges.push({ label: 'Max ' + formatINR(filters.budget), clear: () => { filters.budget=150000; updateBudgetUI(150000); } });
  if (filters.q) badges.push({ label: '"' + filters.q + '"', clear: () => { filters.q=''; document.getElementById('quick-search').value=''; } });
  filters.amenities.forEach(a => {
    const labels = {parking:'Parking',wifi:'WiFi',power_backup:'Power Backup',lift:'Lift',ac:'AC',geyser:'Geyser'};
    badges.push({ label: labels[a], clear: () => { filters.amenities = filters.amenities.filter(x=>x!==a); document.querySelector(`[data-amenity="${a}"]`).checked=false; } });
  });

  const container = document.getElementById('active-filter-badges');
  if (!badges.length) { container.innerHTML = ''; return; }
  window.__badges = badges;
  container.innerHTML = badges.map((b, i) =>
    `<span class="badge rounded-pill d-flex align-items-center gap-1" style="background:var(--eh-primary-glow);border:1px solid var(--eh-primary-border);color:var(--eh-primary);font-size:12px;padding:5px 10px;cursor:default">
      ${b.label} <button onclick="clearBadge(${i})" style="background:none;border:none;color:var(--eh-primary);padding:0;cursor:pointer;line-height:1;margin-left:2px">✕</button>
    </span>`
  ).join('') + `<button onclick="clearFilters()" class="btn btn-sm btn-link text-muted text-decoration-none p-0" style="font-size:12px">Clear all</button>`;
}

function clearBadge(i) { window.__badges[i].clear(); currentPage=1; updatePageHeading(); fetchProperties(); }

// =================== CHIP HANDLERS ===================
function initChips(containerId, filterKey) {
  document.querySelectorAll(`#${containerId} .eh-filter-chip`).forEach(chip => {
    chip.addEventListener('click', () => {
      filters[filterKey] = chip.dataset.val;
      syncChip(containerId, filters[filterKey]);
      if (filterKey === 'city') {
        filters.locality = '';
        updateLocalities(filters.city);
        document.getElementById('quick-city').value = filters.city;
      }
      currentPage = 1;
      updatePageHeading();
      fetchProperties();
    });
  });
}

function syncChip(containerId, val) {
  document.querySelectorAll(`#${containerId} .eh-filter-chip`).forEach(chip => {
    chip.classList.toggle('active', chip.dataset.val === val);
  });
}

// =================== LOCALITIES ===================
function updateLocalities(city) {
  const section = document.getElementById('locality-section');
  const container = document.getElementById('locality-chips');
  const locs = CITY_LOCALITIES[city];
  if (!locs) { hideLocalities(); return; }
  section.style.display = '';
  container.innerHTML = `<span class="eh-filter-chip active" data-val="">All</span>` +
    locs.map(l => `<span class="eh-filter-chip" data-val="${l}">${l}</span>`).join('');
  container.querySelectorAll('.eh-filter-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      filters.locality = chip.dataset.val;
      syncChip('locality-chips', filters.locality);
      currentPage = 1; fetchProperties();
    });
  });
  if (filters.locality) syncChip('locality-chips', filters.locality);
}
function hideLocalities() {
  document.getElementById('locality-section').style.display = 'none';
  document.getElementById('locality-chips').innerHTML = '';
}

// =================== BUDGET RANGE ===================
document.getElementById('budget-range').addEventListener('input', function() {
  filters.budget = parseInt(this.value);
  updateBudgetUI(filters.budget);
  clearTimeout(this._timer);
  this._timer = setTimeout(() => { currentPage=1; fetchProperties(); }, 500);
});

function updateBudgetUI(val) {
  const pct = ((val - 5000) / (150000 - 5000)) * 100;
  document.getElementById('budget-range').style.setProperty('--val', pct + '%');
  document.getElementById('budget-display').textContent = val >= 150000 ? 'Any' : formatINR(val);
}

// =================== VIEW TOGGLE ===================
function setView(v) {
  currentView = v;
  const grid = document.getElementById('listings-grid');
  const list = document.getElementById('listings-list');
  if (v === 'grid') {
    grid.classList.remove('d-none'); grid.style.display = '';
    list.classList.add('d-none');
    document.getElementById('view-grid').style.cssText = 'background:rgba(255,107,53,0.15);color:var(--eh-primary);border:none';
    document.getElementById('view-list').style.cssText = 'background:transparent;color:#6b6b88;border:none';
  } else {
    grid.classList.add('d-none');
    list.classList.remove('d-none'); list.style.display = 'flex';
    document.getElementById('view-list').style.cssText = 'background:rgba(255,107,53,0.15);color:var(--eh-primary);border:none';
    document.getElementById('view-grid').style.cssText = 'background:transparent;color:#6b6b88;border:none';
  }
}

// =================== SORT ===================
document.getElementById('sort-select').addEventListener('change', function() {
  filters.sort = this.value; currentPage=1; fetchProperties();
});

// =================== QUICK SEARCH ===================
document.getElementById('quick-search').addEventListener('input', debounce(function() {
  filters.q = this.value; currentPage=1; fetchProperties();
}, 400));
document.getElementById('quick-city').addEventListener('change', function() {
  filters.city = this.value; syncChip('city-chips', filters.city); updateLocalities(filters.city);
  filters.locality = ''; currentPage=1; updatePageHeading(); fetchProperties();
});

// =================== CLEAR FILTERS ===================
function clearFilters() {
  filters = { city:'', locality:'', type:'', bhk:'', budget:150000, furnishing:'', sub_type:'', q:'', sort:'default', amenities:[] };
  ['city-chips','type-chips','bhk-chips','furnish-chips','pg-chips'].forEach(id => syncChip(id,''));
  document.getElementById('quick-search').value = '';
  document.getElementById('quick-city').value = '';
  document.querySelectorAll('[data-amenity]').forEach(el => el.checked = false);
  document.getElementById('sort-select').value = 'default';
  updateBudgetUI(150000);
  hideLocalities();
  currentPage = 1;
  updatePageHeading();
  fetchProperties();
}

// =================== HELPERS ===================
function showLoading(v) {
  document.getElementById('listings-loading').style.display = v ? 'block' : 'none';
  if (v) { document.getElementById('listings-grid').innerHTML = ''; document.getElementById('listings-list').innerHTML = ''; }
}
function showEmpty(v) {
  document.getElementById('listings-empty').classList.toggle('d-none', !v);
  if (v) { document.getElementById('results-count').textContent = 'No properties found'; document.getElementById('pagination-container').classList.add('d-none'); }
}
function updatePageHeading() {
  let h = 'All Properties';
  if (filters.city && filters.type) h = `${filters.type} in ${filters.city}`;
  else if (filters.city) h = `Properties in ${filters.city}`;
  else if (filters.type) h = `${filters.type} Listings`;
  document.getElementById('page-heading').textContent = h;
  document.title = h + ' — EstateHub';
}
function debounce(fn, delay) { let t; return function(...args){ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args),delay); }; }

// =================== INIT ===================
document.addEventListener('DOMContentLoaded', () => {
  initChips('city-chips', 'city');
  initChips('type-chips', 'type');
  initChips('bhk-chips', 'bhk');
  initChips('furnish-chips', 'furnishing');
  initChips('pg-chips', 'sub_type');
  initFromURL();
});
