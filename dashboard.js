// ============================================================
// js/dashboard.js — Owner Dashboard Logic
// ============================================================

let currentTab = 'overview';
let activeFilter = 'all';

// =================== TAB SWITCHING ===================
function switchTab(tab, btnElement) {
  document.querySelectorAll('[id^="tab-"]').forEach(el => el.style.display = 'none');
  document.getElementById('tab-' + tab).style.display = 'block';

  if (btnElement) {
    document.querySelectorAll('.eh-dash-nav-link').forEach(el => el.classList.remove('active'));
    btnElement.classList.add('active');
  } else {
    document.querySelectorAll('.eh-dash-nav-link').forEach(el => {
      if (el.dataset.tab === tab) el.classList.add('active');
      else el.classList.remove('active');
    });
  }

  currentTab = tab;
  if (tab === 'overview') loadOverview();
  else if (tab === 'properties') loadProperties();
  else if (tab === 'inquiries') loadInquiries();
}

// =================== LOAD DATA ===================
async function loadOverview() {
  const res = await apiGet('/api/properties.php?owner_id=' + OWNER_ID);
  if (res.success) {
    const props = res.data.slice(0, 5);
    const tbody = document.getElementById('overview-props-table');
    if (props.length === 0) {
      tbody.innerHTML = '<div class="text-center py-5 text-muted">No properties found. Add one!</div>';
      return;
    }
    let html = '<div class="table-responsive"><table class="table eh-table mb-0"><thead><tr><th>Property</th><th>Rent</th><th>Views</th><th>Status</th></tr></thead><tbody>';
    props.forEach(p => {
      html += `
        <tr>
          <td>
            <a href="property.php?id=${p.id}" class="fw-bold text-white text-decoration-none">${p.title}</a><br>
            <small class="text-muted">${p.locality}</small>
          </td>
          <td class="fw-bold" style="color:var(--eh-primary)">${formatINR(p.rent)}</td>
          <td>${p.views}</td>
          <td><span class="badge eh-status-${p.status.toLowerCase()}">${p.status}</span></td>
        </tr>`;
    });
    html += '</tbody></table></div>';
    tbody.innerHTML = html;
  }
}

async function loadProperties() {
  const res = await apiGet('/api/properties.php?owner_id=' + OWNER_ID);
  const tbody = document.getElementById('props-tbody');
  if (!res.success || !res.data) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Failed to load properties</td></tr>';
    return;
  }
  let props = res.data;
  if (activeFilter !== 'all') props = props.filter(p => p.status === activeFilter);

  if (props.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-5">No ${activeFilter!=='all'?activeFilter:''} properties found.</td></tr>`;
    return;
  }

  tbody.innerHTML = props.map(p => `
    <tr>
      <td>
        <div class="d-flex align-items-center gap-3">
          <div style="width:40px;height:40px;border-radius:8px;background:${p.gradient};display:flex;align-items:center;justify-content:center;font-size:20px">${p.icon}</div>
          <div>
            <a href="property.php?id=${p.id}" class="fw-bold text-white text-decoration-none">${p.title}</a>
            <div class="text-muted" style="font-size:11px">${p.locality}, ${p.city}</div>
          </div>
        </div>
      </td>
      <td class="text-muted">${p.type}</td>
      <td class="fw-bold" style="color:var(--eh-primary)">${formatINR(p.rent)}</td>
      <td>
        <select class="form-select form-select-sm" style="width:110px;font-size:12px;background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.1);color:#fff" onchange="updateStatus(${p.id}, this.value)">
          <option value="Active" ${p.status==='Active'?'selected':''}>Active</option>
          <option value="Inactive" ${p.status==='Inactive'?'selected':''}>Inactive</option>
          <option value="Rented" ${p.status==='Rented'?'selected':''}>Rented</option>
        </select>
      </td>
      <td><span class="badge" style="background:rgba(255,255,255,0.05);color:#a0a0b8;border:1px solid rgba(255,255,255,0.1)">👁 ${p.views}</span></td>
      <td>
        <button class="btn btn-sm btn-link text-info text-decoration-none p-1" onclick="editProperty(${p.id})"><i class="bi bi-pencil-square"></i></button>
        <button class="btn btn-sm btn-link text-danger text-decoration-none p-1" onclick="deleteProperty(${p.id}, '${p.title.replace(/'/g,"\\'")}')"><i class="bi bi-trash3"></i></button>
      </td>
    </tr>
  `).join('');
}

function filterProps(status, btn) {
  activeFilter = status;
  document.querySelectorAll('#tab-properties .eh-filter-chip').forEach(el => el.classList.remove('active'));
  btn.classList.add('active');
  loadProperties();
}

async function updateStatus(id, status) {
  const res = await apiPut('/api/properties.php', { id, status });
  if (res.success) showToast('Status updated to ' + status, 'success');
  else showToast('Failed to update status', 'error');
}

async function loadInquiries() {
  const res = await apiGet('/api/inquiries.php');
  const container = document.getElementById('inquiry-list');
  if (!res.success || !res.data) { container.innerHTML = '<div class="text-center text-muted">Failed to load inquiries</div>'; return; }
  
  if (res.data.length === 0) {
    container.innerHTML = '<div class="eh-empty"><span class="eh-empty-icon">💬</span><p class="text-muted">No inquiries yet.</p></div>';
    return;
  }

  container.innerHTML = res.data.map(i => `
    <div class="eh-inquiry-card mb-3">
      <div class="eh-inquiry-avatar">${i.user_name.charAt(0).toUpperCase()}</div>
      <div class="flex-1 min-width-0">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div>
            <div class="fw-bold text-white">${i.user_name}</div>
            <div class="small text-muted d-flex gap-3 flex-wrap mt-1">
              <span><i class="bi bi-envelope"></i> ${i.user_email || 'N/A'}</span>
              <span><i class="bi bi-telephone"></i> ${i.user_phone}</span>
            </div>
          </div>
          <select class="form-select form-select-sm border-secondary bg-transparent" style="width:110px;font-size:12px;color:#fff" onchange="updateInqStatus(${i.id}, this.value)">
            <option value="New" ${i.status==='New'?'selected':''}>New</option>
            <option value="Replied" ${i.status==='Replied'?'selected':''}>Replied</option>
            <option value="Closed" ${i.status==='Closed'?'selected':''}>Closed</option>
          </select>
        </div>
        <div class="p-3 rounded-3 small" style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.05);color:#d0d0e0">
          ${i.message}
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <a href="property.php?id=${i.property_id}" class="text-muted small text-decoration-none" style="font-size:11px"><i class="bi bi-link-45deg"></i> ${i.property_title}</a>
          <div class="text-muted" style="font-size:11px">${new Date(i.created_at).toLocaleDateString('en-IN', {day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'})}</div>
        </div>
      </div>
    </div>
  `).join('');
}

async function updateInqStatus(id, status) {
  const res = await apiPut('/api/inquiries.php', { id, status });
  if (res.success) showToast('Inquiry marked as ' + status, 'success');
}

// =================== FORM (ADD/EDIT) ===================
function updateFormLocalities() {
  const city = document.getElementById('f-city').value;
  const locs = CITY_LOCALITIES_DASH[city] || [];
  const sel = document.getElementById('f-locality');
  sel.innerHTML = '<option value="">Select Locality</option>' + locs.map(l => `<option value="${l}">${l}</option>`).join('');
}

function resetForm() {
  document.getElementById('property-form').reset();
  document.getElementById('f-id').value = '';
  document.getElementById('form-heading').textContent = 'Add New Property';
  document.getElementById('form-submit-btn').innerHTML = '✅ List Property';
  document.getElementById('form-alert').className = 'alert d-none';
  document.getElementById('f-city').value = '';
  updateFormLocalities();
}

document.getElementById('property-form').addEventListener('submit', async function(e) {
  e.preventDefault();
  const id = document.getElementById('f-id').value;
  const isEdit = !!id;
  const btn = document.getElementById('form-submit-btn');
  setLoading(btn, true, 'Saving…');
  const alertEl = document.getElementById('form-alert');
  alertEl.className = 'alert d-none';

  const data = {
    id: id,
    title: document.getElementById('f-title').value,
    type: document.getElementById('f-type').value,
    city: document.getElementById('f-city').value,
    locality: document.getElementById('f-locality').value,
    address: document.getElementById('f-address').value,
    rent: document.getElementById('f-rent').value,
    deposit: document.getElementById('f-deposit').value,
    area: document.getElementById('f-area').value,
    bhk: document.getElementById('f-bhk').value,
    floor_no: document.getElementById('f-floor').value,
    furnishing: document.getElementById('f-furnish').value,
    available_from: document.getElementById('f-available').value,
    description: document.getElementById('f-desc').value,
    amenities: {
      parking: document.getElementById('f-parking').checked,
      wifi: document.getElementById('f-wifi').checked,
      power_backup: document.getElementById('f-power_backup').checked,
      lift: document.getElementById('f-lift').checked,
      ac: document.getElementById('f-ac').checked,
      geyser: document.getElementById('f-geyser').checked
    },
    nearby: {
      metro: document.getElementById('f-metro').value,
      college: document.getElementById('f-college').value,
      market: document.getElementById('f-market').value,
      hospital: document.getElementById('f-hospital').value
    }
  };

  const res = isEdit ? await apiPut('/api/properties.php', data) : await apiPost('/api/properties.php', data);

  setLoading(btn, false);
  if (res.success) {
    showToast(res.message || 'Property saved!', 'success');
    resetForm();
    switchTab('properties', null);
  } else {
    alertEl.className = 'alert alert-danger';
    alertEl.textContent = res.error || 'Failed to save property';
  }
});

async function editProperty(id) {
  const res = await apiGet('/api/properties.php?id=' + id);
  if (!res.success) return showToast('Failed to load property', 'error');
  const p = res.data;

  document.getElementById('f-id').value = p.id;
  document.getElementById('f-title').value = p.title;
  document.getElementById('f-type').value = p.type;
  document.getElementById('f-city').value = p.city;
  updateFormLocalities();
  document.getElementById('f-locality').value = p.locality;
  document.getElementById('f-address').value = p.address;
  document.getElementById('f-rent').value = p.rent;
  document.getElementById('f-deposit').value = p.deposit;
  document.getElementById('f-area').value = p.area || '';
  document.getElementById('f-bhk').value = p.bhk || '';
  document.getElementById('f-floor').value = p.floor_no || '';
  document.getElementById('f-furnish').value = p.furnishing;
  document.getElementById('f-available').value = p.available_from;
  document.getElementById('f-desc').value = p.description;

  document.getElementById('f-parking').checked = !!p.parking;
  document.getElementById('f-wifi').checked = !!p.wifi;
  document.getElementById('f-power_backup').checked = !!p.power_backup;
  document.getElementById('f-lift').checked = !!p.lift;
  document.getElementById('f-ac').checked = !!p.ac;
  document.getElementById('f-geyser').checked = !!p.geyser;

  document.getElementById('f-metro').value = p.metro || '';
  document.getElementById('f-college').value = p.college || '';
  document.getElementById('f-market').value = p.market || '';
  document.getElementById('f-hospital').value = p.hospital || '';

  document.getElementById('form-heading').textContent = 'Edit Property';
  document.getElementById('form-submit-btn').innerHTML = '💾 Save Changes';
  
  switchTab('add', null);
}

// =================== DELETE ===================
let deleteId = null;
const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

function deleteProperty(id, title) {
  deleteId = id;
  document.getElementById('delete-prop-name').textContent = title;
  deleteModal.show();
}

document.getElementById('confirm-delete-btn').addEventListener('click', async () => {
  if (!deleteId) return;
  const res = await apiDelete('/api/properties.php?id=' + deleteId);
  deleteModal.hide();
  if (res.success) {
    showToast('Property deleted', 'success');
    loadProperties();
    loadOverview();
  } else {
    showToast(res.error || 'Delete failed', 'error');
  }
});

// =================== INIT ===================
document.addEventListener('DOMContentLoaded', () => {
  loadOverview();
});
