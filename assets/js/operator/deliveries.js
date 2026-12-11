// ============================================================
// FILE: assets/js/operator/deliveries.js
//
// HTML IDs this file reads/writes:
//   deliveryTableBody, deliveryCount, viewingBadge,
//   deliveryModal, modalTitle, submitBtn,
//   fieldCustomerName, fieldCustomerPhone, fieldCustomerAddress,
//   fieldProductId, fieldQuantity, fieldAssignedTo,
//   fieldDeliveryStatus, fieldNotes, statusRow,
//   errCustomerName, errCustomerAddress, errProductId, errQuantity,
//   cancelModal, cancelDeliveryName, confirmCancelBtn,
//   countPending, countOnTheWay, countDelivered, countCancelled,
//   statusFilter, toast
//
// API calls:
//   GET  deliveries/index.php?branch_id=N
//   GET  deliveries/index.php?branch_id=N&status=X
//   GET  deliveries/index.php?deliverers=1&branch_id=N
//   GET  products/index.php?status=Active
//   POST deliveries/index.php
//   PUT  deliveries/index.php?id=N
//   DELETE deliveries/index.php?id=N
// ============================================================

Auth.guard(['branch_operator']);

// ── Module-level state ─────────────────────────────────────
const currentUser   = Auth.getUser();
let   viewBranch    = currentUser.branch_id;
let   editingId     = null;   // null = add mode, number = edit mode
let   allDeliveries = [];     // local cache of loaded deliveries
let   productList   = [];     // for the product dropdown
let   delivererList = [];     // active Branch Operators in the current branch
let   originalEditState = null;
let locationDelivery = null, locationMap = null, locationMarker = null, selectedLocation = null;
const serviceAreaName = currentUser.branch_id === 2 ? 'Malilipot and the Bacacay border area, Albay' : 'Malilipot, Albay';
const branchMapStart = currentUser.branch_id === 2 ? [13.295553506045929, 123.75652047048456] : [13.3199218, 123.7398304];

// ── Utility ────────────────────────────────────────────────
const peso = v =>
    '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function showToast(message, type = 'info') {
    const el = document.getElementById('toast');
    el.textContent = message;
    el.className   = `toast show ${type}`;
    setTimeout(() => el.classList.remove('show'), 4500);
}

// ── Status badge HTML ──────────────────────────────────────
const STATUS_CLASS = {
    'Pending'    : 'status-pending',
    'On the way' : 'status-otw',
    'Delivered'  : 'status-delivered',
    'Cancelled'  : 'status-cancelled',
};

function statusBadge(status) {
    const cls = STATUS_CLASS[status] ?? 'status-pending';
    return `<span class="status-badge ${cls}">${escHtml(status)}</span>`;
}

function requestBadge(delivery) {
    if (delivery.request_source !== 'Customer') return '';
    const state = delivery.request_status || 'Pending Review';
    const cls = state === 'Approved' ? 'status-delivered' : state === 'Rejected' ? 'status-cancelled' : 'status-pending';
    return `<div class="request-meta"><span class="status-badge ${cls}">${escHtml(state)}</span><small>${escHtml(delivery.customer_reference || 'Customer request')}</small></div>`;
}

// ── Load deliveries from API ───────────────────────────────
async function loadDeliveries() {
    document.getElementById('deliveryTableBody').innerHTML =
        `<tr><td colspan="7" class="table-empty">Loading...</td></tr>`;

    try {
        const statusVal = document.getElementById('statusFilter').value;
        const params    = new URLSearchParams({ branch_id: viewBranch });
        if (statusVal !== 'all') params.set('status', statusVal);

        const data = await Api.get(`deliveries/index.php?${params.toString()}`);

        allDeliveries = data.deliveries;

        // Update count badges
        document.getElementById('countPending').textContent    = data.counts['Pending']    ?? 0;
        document.getElementById('countOnTheWay').textContent   = data.counts['On the way'] ?? 0;
        document.getElementById('countDelivered').textContent  = data.counts['Delivered']  ?? 0;
        document.getElementById('countCancelled').textContent  = data.counts['Cancelled']  ?? 0;
        document.getElementById('deliveryCount').textContent   =
            `${allDeliveries.length} record${allDeliveries.length !== 1 ? 's' : ''}`;

        renderTable(allDeliveries);

    } catch (err) {
        showToast(err.message, 'error');
        document.getElementById('deliveryTableBody').innerHTML =
            `<tr><td colspan="7" class="table-empty" style="color:var(--red)">Failed to load deliveries.</td></tr>`;
    }
}

// ── Load products and same-branch operators for the order form ──
async function loadDropdownData() {
    try {
        const [prodData, assigneeData] = await Promise.all([
            Api.get('products/index.php?status=Active'),
            Api.get(`deliveries/index.php?deliverers=1&branch_id=${viewBranch}`),
        ]);
        productList = prodData.products;
        delivererList = assigneeData.deliverers;
    } catch (err) {
        showToast('Could not load dropdown data: ' + err.message, 'error');
    }
}

// ── Render table rows ──────────────────────────────────────
function renderTable(deliveries) {
    const tbody = document.getElementById('deliveryTableBody');

    if (!deliveries.length) {
        tbody.innerHTML =
            `<tr><td colspan="7" class="table-empty">No customer orders match this status.<br><small>Create an order or wait for a customer request to be submitted.</small></td></tr>`;
        return;
    }

    tbody.innerHTML = deliveries.map(d => {
        const assignedName = d.assigned_name
            ? escHtml(d.assigned_name)
            : `<span style="color:var(--mist);">Unassigned</span>`;

        const dateStr = new Date(d.created_at).toLocaleDateString('en-PH', {
            month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
        });

        const awaitingReview = d.request_source === 'Customer' && d.request_status === 'Pending Review';
        const canCancel   = !awaitingReview && d.delivery_status !== 'Delivered' && d.delivery_status !== 'Cancelled';
        const canStart = d.delivery_status === 'Pending'
            && !awaitingReview
            && d.request_status === 'Approved'
            && Number(d.location_confirmed) === 1;
        const canComplete = d.delivery_status === 'On the way';
        const canLocate = ['Pending','On the way'].includes(d.delivery_status) && !awaitingReview;
        const locationAction = canLocate
            ? `<button class="btn-action confirm-location" type="button" onclick="openLocationModal(${d.id})">Confirm Location</button>`
            : '';
        const canQuickStart = d.delivery_status === 'Pending'
            && !awaitingReview
            && d.request_status === 'Approved'
            && Number(d.location_confirmed) !== 1
            && locationCoordinates(d);
        const actions = [
            awaitingReview
                ? `<button class="btn-action approve" type="button" onclick="reviewCustomerRequest(${d.id}, 'approve')">Approve</button>
                   <button class="btn-action cancel" type="button" onclick="reviewCustomerRequest(${d.id}, 'reject')">Reject</button>`
                : '',
            `<button class="btn-action edit" type="button" onclick="openEditModal(${d.id})">View Details</button>`,
            locationAction,
            canQuickStart
                ? `<button class="btn-action quick-start" type="button" title="Confirm saved location and start delivery" aria-label="Confirm saved location and start delivery" onclick="quickStartDelivery(${d.id})">${BomsIcons.icon('play')}</button>`
                : '',
            canStart
                ? `<button class="btn-action deliver" type="button" onclick="startDelivery(${d.id})">Start Delivery</button>`
                : '',
            canComplete
                ? `<button class="btn-action deliver" type="button" onclick="completeDelivery(${d.id})">Mark Delivered</button>`
                : '',
            canCancel
                ? `<button class="btn-action cancel" type="button" onclick="confirmCancel(${d.id}, '${escHtml(d.customer_name)}')">Cancel Order</button>`
                : '',
        ].filter(Boolean).join('');

        return `
            <tr>
                <td class="col-id">#${d.id}</td>
                <td>
                    <div class="customer-name">${escHtml(d.customer_name)}</div>
                    <div class="customer-address">${escHtml(d.customer_address)}</div>
                    ${requestBadge(d)}
                </td>
                <td>${escHtml(d.product_name)} × ${d.quantity}</td>
                <td>${assignedName}</td>
                <td>${statusBadge(d.delivery_status)}</td>
                <td class="col-date">${dateStr}</td>
                <td class="col-actions">
                    <div class="delivery-actions">${actions}</div>
                </td>
            </tr>`;
    }).join('');
}

async function reviewCustomerRequest(id, decision) {
    const label = decision === 'approve' ? 'approve' : 'reject';
    if (!confirm(`Are you sure you want to ${label} this customer request?`)) return;
    try {
        await Api.put(`deliveries/index.php?id=${id}&action=request_review`, { decision });
        showToast(decision === 'approve' ? 'Customer request approved. Confirm its location before route planning.' : 'Customer request rejected and cancelled.', 'success');
        loadDeliveries();
    } catch (error) {
        showToast(error.message, 'error');
    }
}

function locationCoordinates(delivery) {
    // Once confirmed, the Admin-approved point is authoritative. Before that,
    // prefer the customer-submitted point and fall back to legacy coordinates.
    const isConfirmed = Number(delivery.location_confirmed) === 1;
    const latitude = Number(isConfirmed ? delivery.latitude : (delivery.submitted_latitude ?? delivery.latitude));
    const longitude = Number(isConfirmed ? delivery.longitude : (delivery.submitted_longitude ?? delivery.longitude));

    return Number.isFinite(latitude) && Number.isFinite(longitude)
        && latitude !== 0 && longitude !== 0
        ? { latitude, longitude }
        : null;
}

function adminLocationPin() {
    return L.divIcon({
        className: 'boms-admin-location-pin',
        html: `<span>${BomsIcons.icon('flame')}</span>`,
        iconSize: [34, 34],
        iconAnchor: [17, 34],
        popupAnchor: [0, -32],
    });
}

function openLocationModal(id) {
    locationDelivery = allDeliveries.find(delivery => Number(delivery.id) === Number(id));
    if (!locationDelivery) return;

    selectedLocation = locationCoordinates(locationDelivery);
    if (locationMarker) {
        locationMarker.remove();
        locationMarker = null;
    }

    document.getElementById('locationAddress').textContent = locationDelivery.customer_address;
    document.getElementById('locationSearch').value = locationDelivery.customer_address;
    document.getElementById('locationResults').innerHTML = '';
    document.getElementById('locationError').textContent = '';
    document.getElementById('locationCoordinates').textContent = selectedLocation
        ? 'Loading the saved location…'
        : 'No valid submitted location is available. Search, click the map, or drag a new marker to set one.';
    document.getElementById('locationModal').classList.add('open');

    requestAnimationFrame(initLocationMap);
}

function initLocationMap() {
    if (!locationMap) {
        locationMap = L.map('locationMap').setView(branchMapStart, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
        }).addTo(locationMap);
        locationMap.on('click', event => setLocation(event.latlng.lat, event.latlng.lng));
    }

    requestAnimationFrame(() => {
        locationMap.invalidateSize();
        if (selectedLocation) {
            setLocation(selectedLocation.latitude, selectedLocation.longitude);
        } else {
            locationMap.setView(branchMapStart, 13);
        }
    });
}

function setLocation(latitude, longitude) {
    const nextLatitude = Number(latitude);
    const nextLongitude = Number(longitude);
    if (!Number.isFinite(nextLatitude) || !Number.isFinite(nextLongitude)) {
        document.getElementById('locationError').textContent = 'The selected location is invalid. Please choose a point on the map.';
        return;
    }

    selectedLocation = { latitude: nextLatitude, longitude: nextLongitude };
    if (locationMarker) locationMarker.remove();
    locationMarker = L.marker([nextLatitude, nextLongitude], {
        draggable: true,
        icon: adminLocationPin(),
    }).addTo(locationMap);
    locationMarker.on('dragend', event => {
        const point = event.target.getLatLng();
        setLocation(point.lat, point.lng);
    });
    document.getElementById('locationCoordinates').textContent =
        `Selected: ${nextLatitude.toFixed(6)}, ${nextLongitude.toFixed(6)}. Confirmation validates ${serviceAreaName}.`;
    locationMap.setView([nextLatitude, nextLongitude], 16);
}
async function searchLocation(){const q=document.getElementById('locationSearch').value.trim();if(!q)return;try{const d=await Api.post('routes/index.php',{action:'search_location',query:q});document.getElementById('locationResults').innerHTML=d.locations.length?d.locations.map((p,i)=>`<button type="button" class="location-result" onclick="pickSearchLocation(${i})">${escHtml(p.label)}</button>`).join(''):`No result found in ${serviceAreaName}.`;window.locationSearchResults=d.locations;}catch(e){document.getElementById('locationError').textContent=e.message;}}
function pickSearchLocation(i){const p=window.locationSearchResults[i];setLocation(p.latitude,p.longitude);}
async function confirmLocation(){if(!selectedLocation)return document.getElementById('locationError').textContent='Select a marker on the map first.';try{await Api.post('routes/index.php',{action:'confirm_location',delivery_id:locationDelivery.id,...selectedLocation});showToast('Location confirmed. It is now eligible for route planning.','success');closeLocationModal();loadDeliveries();}catch(e){document.getElementById('locationError').textContent=e.message;}}
function closeLocationModal(){document.getElementById('locationModal').classList.remove('open');}

// ── Populate form dropdowns ────────────────────────────────
function populateDropdowns() {
    const productSel   = document.getElementById('fieldProductId');
    const assignedSel  = document.getElementById('fieldAssignedTo');

    productSel.innerHTML = `<option value="">-- Select Product --</option>` +
        productList.map(p => {
            const isAccessory = String(p.category || '').trim().toLowerCase() === 'accessories';
            const priceSummary = isAccessory
                ? `Accessories · ${peso(p.with_tank_price)}`
                : `Exchange ${peso(p.exchange_price)} · With tank ${peso(p.with_tank_price)}`;
            return `<option value="${p.id}">${escHtml(p.product_name)} — ${priceSummary} (${p.stock} in stock)</option>`;
        }
        ).join('');

    assignedSel.innerHTML = delivererList.map(operator =>
        `<option value="${operator.id}">${escHtml(operator.full_name)}</option>`
    ).join('');
    if (!assignedSel.options.length) {
        assignedSel.innerHTML = `<option value="${currentUser.user_id}">${escHtml(currentUser.name || 'Current operator')}</option>`;
    }
    assignedSel.value = String(currentUser.user_id);
    document.getElementById('operatorAssignment').textContent =
        `Defaults to ${currentUser.name || 'your operator account'}. You can assign another active operator in this branch.`;
    syncOrderPricing();
}

function syncOrderPricing(selectedOption = '') {
    const optionSelect = document.getElementById('fieldPriceOption');
    const note = document.getElementById('priceOptionNote');
    const product = productList.find(p => Number(p.id) === Number(document.getElementById('fieldProductId').value));
    if (!product) {
        optionSelect.innerHTML = '<option value="">Select a product first</option>';
        optionSelect.disabled = true;
        note.textContent = 'Cylinder orders default to exchange pricing. Select With tank only when a new cylinder is required.';
        return;
    }
    const isAccessory = String(product.category || '').trim().toLowerCase() === 'accessories';
    if (isAccessory) {
        optionSelect.innerHTML = `<option value="standard">Accessories · ${peso(product.with_tank_price)}</option>`;
        optionSelect.value = 'standard';
        optionSelect.disabled = true;
        note.textContent = 'Accessories use their standard price and do not require an LPG-cylinder price option.';
        return;
    }
    optionSelect.disabled = false;
    optionSelect.innerHTML = `<option value="exchange">Exchange · ${peso(product.exchange_price)}</option><option value="with_tank">With tank · ${peso(product.with_tank_price)}</option>`;
    optionSelect.value = selectedOption === 'with_tank' ? 'with_tank' : 'exchange';
    note.textContent = 'Exchange is selected by default. Choose With tank only when the customer needs a new LPG cylinder.';
}

function deliveryFormState() {
    return {
        customer_name: document.getElementById('fieldCustomerName').value.trim(),
        customer_phone: document.getElementById('fieldCustomerPhone').value.trim(),
        customer_address: document.getElementById('fieldCustomerAddress').value.trim(),
        product_id: parseInt(document.getElementById('fieldProductId').value, 10) || 0,
        quantity: parseInt(document.getElementById('fieldQuantity').value, 10) || 0,
        price_option: document.getElementById('fieldPriceOption').value,
        assigned_to: parseInt(document.getElementById('fieldAssignedTo').value, 10) || 0,
        notes: document.getElementById('fieldNotes').value.trim(),
    };
}

function updateSaveButtonState() {
    if (!editingId) return;
    const submitButton = document.getElementById('submitBtn');
    const hasChanges = JSON.stringify(deliveryFormState()) !== JSON.stringify(originalEditState);
    submitButton.disabled = !hasChanges;
    submitButton.classList.toggle('is-idle', !hasChanges);
}

// ── Open modal: ADD ────────────────────────────────────────
function openAddModal() {
    editingId = null;
    originalEditState = null;
    document.getElementById('modalTitle').textContent   = 'New Customer Order';
    const submitButton = document.getElementById('submitBtn');
    submitButton.textContent = 'Create Order';
    submitButton.disabled = false;
    submitButton.classList.remove('is-idle');
    document.getElementById('deliveryModal').querySelector('form').reset();
    clearFieldErrors();
    populateDropdowns();
    document.getElementById('deliveryModal').classList.add('open');
}

// ── Open modal: EDIT ───────────────────────────────────────
function openEditModal(id) {
    const delivery = allDeliveries.find(d => d.id === id);
    if (!delivery) return showToast('Delivery not found in cache.', 'error');

    editingId = id;
    document.getElementById('modalTitle').textContent   = `Customer Order #${id}`;
    const submitButton = document.getElementById('submitBtn');
    submitButton.textContent = 'Save Changes';
    clearFieldErrors();
    populateDropdowns();

    // Pre-fill fields — names match HTML IDs exactly
    document.getElementById('fieldCustomerName').value    = delivery.customer_name;
    document.getElementById('fieldCustomerPhone').value   = delivery.customer_phone;
    document.getElementById('fieldCustomerAddress').value = delivery.customer_address;
    document.getElementById('fieldProductId').value       = delivery.product_id;
    syncOrderPricing(delivery.requested_price_type || 'exchange');
    document.getElementById('fieldQuantity').value        = delivery.quantity;
    document.getElementById('fieldAssignedTo').value      = String(delivery.assigned_to || currentUser.user_id);
    document.getElementById('fieldNotes').value           = delivery.notes ?? '';

    originalEditState = deliveryFormState();
    updateSaveButtonState();

    document.getElementById('deliveryModal').classList.add('open');
}

// ── Modal: submit (handles add + edit) ────────────────────
async function handleSubmit() {
    clearFieldErrors();

    const formState = deliveryFormState();
    const body = formState;

    if (editingId && JSON.stringify(formState) === JSON.stringify(originalEditState)) {
        return;
    }

    // Client-side validation — mirrors server validation
    let valid = true;

    if (!body.customer_name) {
        setFieldError('fieldCustomerName', 'errCustomerName', 'Customer name is required.');
        valid = false;
    }
    if (!body.customer_address) {
        setFieldError('fieldCustomerAddress', 'errCustomerAddress', 'Address is required.');
        valid = false;
    }
    if (!body.product_id) {
        setFieldError('fieldProductId', 'errProductId', 'Please select a product.');
        valid = false;
    }
    if (body.quantity <= 0) {
        setFieldError('fieldQuantity', 'errQuantity', 'Quantity must be at least 1.');
        valid = false;
    }
    if (!valid) return;

    const btn = document.getElementById('submitBtn');
    btn.disabled    = true;
    btn.textContent = 'Saving...';

    try {
        if (editingId) {
            await Api.put(`deliveries/index.php?id=${editingId}`, body);
            showToast('Delivery updated.', 'success');
        } else {
            await Api.post('deliveries/index.php', body);
            showToast('Delivery created.', 'success');
        }
        closeModal();
        loadDeliveries();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled = false;
        btn.textContent = editingId ? 'Save Changes' : 'Create Order';
        updateSaveButtonState();
    }
}

// ── Cancel confirmation modal ──────────────────────────────
function confirmCancel(id, customerName) {
    document.getElementById('cancelDeliveryName').textContent = customerName;
    document.getElementById('cancelModal').dataset.id         = id;
    document.getElementById('cancelModal').classList.add('open');
}

async function executeCancel() {
    const id  = parseInt(document.getElementById('cancelModal').dataset.id);
    const btn = document.getElementById('confirmCancelBtn');
    btn.disabled    = true;
    btn.textContent = 'Cancelling...';

    try {
        await Api.delete(`deliveries/index.php?id=${id}`);
        showToast('Customer order cancelled.', 'success');
        closeCancelModal();
        loadDeliveries();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled    = false;
        btn.textContent = 'Yes, Cancel Order';
    }
}

// ── Start an approved, location-confirmed order ───────────
async function startDelivery(id) {
    if (!window.confirm('Start this delivery? Its status will change to On the way.')) return;
    try {
        await Api.put(
            `deliveries/index.php?id=${id}&action=status`,
            { delivery_status: 'On the way' }
        );
        showToast('Delivery started and marked On the way.', 'success');
        loadDeliveries();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// Fast path for a pending order with a saved customer pin: confirm the saved
// point and then start it only after the operator accepts the confirmation.
async function quickStartDelivery(id) {
    const delivery = allDeliveries.find(item => Number(item.id) === Number(id));
    const point = delivery && locationCoordinates(delivery);
    if (!delivery || !point) {
        return showToast('No saved location is available. Confirm the location on the map first.', 'error');
    }
    if (!window.confirm('Confirm the saved delivery location and start this delivery? The status will change to On the way.')) return;
    try {
        await Api.post('routes/index.php', { action: 'confirm_location', delivery_id: delivery.id, ...point });
        await Api.put(`deliveries/index.php?id=${delivery.id}&action=status`, { delivery_status: 'On the way' });
        showToast('Location confirmed and delivery started.', 'success');
        loadDeliveries();
    } catch (error) {
        showToast(error.message || 'The order could not be started.', 'error');
    }
}

// ── Complete delivery explicitly ────────────────────────────
async function completeDelivery(id) {
    if (!window.confirm('Mark this delivery as delivered? This will create its sale and deduct stock.')) {
        return;
    }

    try {
        const result = await Api.put(
            `deliveries/index.php?id=${id}&action=status`,
            { delivery_status: 'Delivered' }
        );
        showToast(`Delivery completed. Sale reference: ${result.reference_no}`, 'success');
        loadDeliveries();
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// ── Field error helpers ────────────────────────────────────
function setFieldError(inputId, errorId, message) {
    document.getElementById(inputId).classList.add('error');
    document.getElementById(errorId).textContent = message;
}

function clearFieldErrors() {
    ['fieldCustomerName', 'fieldCustomerAddress', 'fieldProductId', 'fieldQuantity']
        .forEach(id => document.getElementById(id).classList.remove('error'));
    ['errCustomerName', 'errCustomerAddress', 'errProductId', 'errQuantity']
        .forEach(id => { document.getElementById(id).textContent = ''; });
}

// ── Modal close helpers ────────────────────────────────────
function closeModal()        { document.getElementById('deliveryModal').classList.remove('open'); }
function closeCancelModal()  { document.getElementById('cancelModal').classList.remove('open'); }

// ── Close on backdrop click or Escape ─────────────────────
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-backdrop')) {
        closeModal();
        closeCancelModal();
    }
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeModal(); closeCancelModal(); }
});

// ── Init ───────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
    renderSidebar();
    await loadDropdownData();
    ['fieldCustomerName', 'fieldCustomerPhone', 'fieldCustomerAddress', 'fieldProductId', 'fieldQuantity', 'fieldPriceOption', 'fieldAssignedTo', 'fieldNotes']
        .forEach(id => document.getElementById(id).addEventListener('input', updateSaveButtonState));
    document.getElementById('fieldProductId').addEventListener('change', () => { syncOrderPricing(); updateSaveButtonState(); });
    document.getElementById('fieldPriceOption').addEventListener('change', updateSaveButtonState);
    loadDeliveries();
});
