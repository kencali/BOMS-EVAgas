(() => {
    const base = (() => {
        const publicIndex = window.location.pathname.indexOf('/public/');
        return `${publicIndex > 0 ? window.location.pathname.slice(0, publicIndex) : ''}/api/customer/index.php`;
    })();
    const accountsBase = base.replace('/api/customer/index.php', '/api/customer/accounts.php');
    const malilipotCentro = [13.3199218, 123.7398304];
    let map, marker, branchMarker, selectedLocation = null, submitting = false, catalogProducts = [], customerBranches = [], locationLookupId = 0;
    const $ = id => document.getElementById(id);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[char]));
    const money = value => `₱${Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    function productImage(product) {
        const name = String(product.product_name || '').toLowerCase();
        if (name.includes('superkalan') || name.includes('2.7kg')) return '/BOMS-EVAgas/assets/images/super-kalan.png';
        if (name.includes('50kg')) return '/BOMS-EVAgas/assets/images/lpg-50kg.png';
        if (name.includes('regulator')) return '/BOMS-EVAgas/assets/images/lpg-regulator.png';
        return '/BOMS-EVAgas/assets/images/gas-cylinder.png';
    }
    function pricingMarkup(product) {
        if (product.exchange_price !== null && Number(product.exchange_price) > 0) {
        return `<dl class="product-prices"><div><dt>Exchange</dt><dd>${money(product.exchange_price)}</dd></div><div><dt>With tank</dt><dd>${money(product.with_tank_price)}</dd></div></dl>`;
        }
        return `<dl class="product-prices"><div><dt>Price</dt><dd>${money(product.with_tank_price)}</dd></div></dl>`;
    }
    function updatePriceOptions() {
        const product = catalogProducts.find(item => Number(item.id) === Number($('productId').value));
        const select = $('priceOption');
        const help = $('priceHelp');
        if (!product) {
            select.disabled = true;
            select.innerHTML = '<option value="">Choose a product first</option>';
            help.textContent = 'Select whether you are exchanging a tank or need one with tank, when available.';
            return;
        }
        if (product.exchange_price !== null && Number(product.exchange_price) > 0) {
            select.disabled = false;
            select.innerHTML = `<option value="exchange">Exchange · ${money(product.exchange_price)}</option><option value="with_tank">With tank · ${money(product.with_tank_price)}</option>`;
            select.value = 'exchange';
            help.textContent = 'Exchange is selected by default. Choose With tank only when you need a new LPG cylinder.';
        } else {
            select.disabled = false;
            select.innerHTML = `<option value="standard">Accessories · ${money(product.with_tank_price)}</option>`;
            help.textContent = 'Accessories use their standard price.';
        }
    }

    async function request(url = '', options = {}) {
        const response = await fetch(`${base}${url}`, { headers: { 'Content-Type': 'application/json' }, ...options });
        const data = await response.json().catch(() => ({ success: false, message: 'Unexpected server response.' }));
        if (!data.success) throw new Error(data.message || 'Request failed.');
        return data.data;
    }
    async function accountRequest(url = '', options = {}) {
        const token = localStorage.getItem('boms_customer_token');
        const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
        if (token) headers.Authorization = `Bearer ${token}`;
        const response = await fetch(`${accountsBase}${url}`, { ...options, headers });
        const data = await response.json().catch(() => ({ success: false, message: 'Unexpected server response.' }));
        if (!data.success) throw new Error(data.message || 'Account request failed.');
        return data.data;
    }
    function token() {
        if (crypto?.randomUUID) return crypto.randomUUID();
        return `${Date.now()}-${Math.random().toString(16).slice(2)}-0000-4000-8000-000000000000`.slice(0, 36);
    }
    const requestToken = token();
    function message(id, text = '', kind = '') { const el = $(id); el.textContent = text; el.className = `form-message ${kind}`; }
    function setSubmitting(active) {
        const button = $('submitRequest');
        submitting = active;
        button.disabled = active;
        button.querySelector('.button-label').textContent = active ? 'Sending request…' : 'Send delivery request';
    }
    function customerPinIcon() {
        return L.divIcon({
            className: 'boms-customer-pin',
            html: `<span>${BomsIcons.icon('flame')}</span>`,
            iconSize: [34, 34],
            iconAnchor: [17, 17],
            popupAnchor: [0, -18],
        });
    }
    function storePinIcon() {
        return L.divIcon({
            className: 'boms-store-pin',
            html: '<span aria-label="EVA Gas Trading store"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V8l3-4h10l3 4v13M9 21v-6h6v6M4 8h16M8 11h2M14 11h2"/></svg></span>',
            iconSize: [40, 48],
            iconAnchor: [20, 46],
            popupAnchor: [0, -42],
        });
    }
    function selectedBranch() {
        return customerBranches.find(branch => Number(branch.id) === Number($('customerBranch').value)) || null;
    }
    function branchPopup(branch) {
        const address = branch.address || branch.location_name || 'Branch address is available from EVA Gas Trading.';
        const phone = branch.phone && !/x/i.test(branch.phone) ? `<br><span>${esc(branch.phone)}</span>` : '';
        return `<strong>${esc(branch.location_name || branch.branch_name)}</strong><br><span>${esc(address)}</span><br><small>Service area: ${esc(branch.service_area)}</small>${phone}`;
    }
    function showBranchOnMap(branch, focus = false) {
        if (!map || !branch) return;
        const point = [Number(branch.latitude), Number(branch.longitude)];
        if (branchMarker) branchMarker.remove();
        branchMarker = L.marker(point, { icon: storePinIcon(), keyboard: true, title: `${branch.branch_name} store` })
            .addTo(map)
            .bindPopup(branchPopup(branch), { closeButton: true, maxWidth: 280 });
        map.setView(point, focus ? 15 : 13);
    }
    function clearDeliveryPin() {
        locationLookupId += 1;
        selectedLocation = null;
        if (marker) { marker.remove(); marker = null; }
        $('locationInfo').textContent = 'No pin selected yet.';
    }
    async function autofillAddressFromPin(latitude, longitude) {
        const addressField = $('customerAddress');
        const branch = selectedBranch();
        if (!branch || addressField.value.trim() !== '') return;
        const lookupId = ++locationLookupId;
        $('locationInfo').textContent = `Selected: ${Number(latitude).toFixed(6)}, ${Number(longitude).toFixed(6)}. Finding the nearest address…`;
        try {
            const data = await request(`?action=location_reverse&branch_id=${encodeURIComponent(branch.id)}&latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}`);
            const pinStillSelected = selectedLocation
                && Number(selectedLocation.latitude) === Number(latitude)
                && Number(selectedLocation.longitude) === Number(longitude);
            if (lookupId !== locationLookupId || !pinStillSelected || addressField.value.trim() !== '') return;
            addressField.value = data.address;
            addressField.dispatchEvent(new Event('input', { bubbles: true }));
            $('locationInfo').textContent = `Selected: ${Number(latitude).toFixed(6)}, ${Number(longitude).toFixed(6)}. Address filled from the map—add a house number or landmark if needed.`;
        } catch (_) {
            if (lookupId === locationLookupId && addressField.value.trim() === '') {
                $('locationInfo').textContent = `Selected: ${Number(latitude).toFixed(6)}, ${Number(longitude).toFixed(6)}. Add the address and a nearby landmark before sending.`;
            }
        }
    }
    function placeMarker(latitude, longitude, label = 'Selected delivery location') {
        selectedLocation = { latitude: Number(latitude), longitude: Number(longitude), label };
        if (!marker) {
            marker = L.marker([latitude, longitude], { draggable: true, icon: customerPinIcon(), zIndexOffset: 1000 }).addTo(map);
            marker.on('dragend', event => {
                const point = event.target.getLatLng();
                placeMarker(point.lat, point.lng, 'Adjusted map location');
            });
        } else marker.setLatLng([latitude, longitude]);
        map.setView([latitude, longitude], 16);
        autofillAddressFromPin(latitude, longitude);
    }
    function initMap() {
        map = L.map('customerMap').setView(malilipotCentro, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors' }).addTo(map);
        map.on('click', event => placeMarker(event.latlng.lat, event.latlng.lng, 'Map-selected location'));
    }
    async function loadBranches() {
        const select = $('customerBranch');
        try {
            const data = await request('?action=branches');
            customerBranches = data.branches || [];
            if (!customerBranches.length) throw new Error('No customer delivery branches are currently available.');
            select.innerHTML = customerBranches.map(branch => `<option value="${Number(branch.id)}">${esc(branch.branch_name)} · ${esc(branch.service_area)}</option>`).join('');
            select.value = String(data.default_branch_id);
            if (!selectedBranch()) select.value = String(customerBranches[0].id);
            showBranchOnMap(selectedBranch(), true);
            await loadProducts();
        } catch (error) {
            select.innerHTML = '<option value="">Branches are temporarily unavailable</option>';
            select.disabled = true;
            $('productId').innerHTML = '<option value="">Choose a branch first</option>';
            message('formMessage', error.message, 'error');
        }
    }
    async function changeBranch() {
        const branch = selectedBranch();
        if (!branch) return;
        clearDeliveryPin();
        $('locationSearch').value = '';
        $('locationResults').innerHTML = '';
        $('productId').value = '';
        updatePriceOptions();
        showBranchOnMap(branch, true);
        await loadProducts();
    }
    async function loadProducts() {
        const branch = selectedBranch();
        if (!branch) return;
        try {
            $('productId').disabled = true;
            const data = await request(`?action=products&branch_id=${encodeURIComponent(branch.id)}`);
            catalogProducts = data.products || [];
            $('productId').innerHTML = '<option value="">Choose an LPG product</option>' + catalogProducts.map(product => `<option value="${product.id}"${Number(product.orderable) ? '' : ' disabled'}>${esc(product.product_name)}${Number(product.orderable) ? '' : ' · Currently unavailable'}</option>`).join('');
            if (!catalogProducts.length) $('productId').innerHTML = '<option value="">No LPG products are listed right now</option>';
            $('productId').disabled = !catalogProducts.some(product => Number(product.orderable));
            updatePriceOptions();
            const showcase = $('productShowcase');
            if (showcase) {
                showcase.innerHTML = catalogProducts.length ? catalogProducts.map(product => `<article class="product-card${Number(product.orderable) ? '' : ' product-unavailable'}"><div class="product-card-image"><img class="product-card-image-file" src="${productImage(product)}" alt="${esc(product.product_name)}"></div><h3>${esc(product.product_name)}</h3><p>${esc(product.category || 'LPG product')}</p>${pricingMarkup(product)}<button class="product-request" type="button" data-product-id="${product.id}"${Number(product.orderable) ? '' : ' disabled'}>${Number(product.orderable) ? 'Request this product' : 'Currently unavailable'}</button></article>`).join('') : '<p>No LPG products are listed right now.</p>';
                if (typeof BomsIcons !== 'undefined') BomsIcons.replaceAll(showcase);
                showcase.querySelectorAll('[data-product-id]').forEach(button => button.addEventListener('click', () => {
                    $('productId').value = button.dataset.productId;
                    updatePriceOptions();
                    document.getElementById('request').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }));
            }
        } catch (error) { $('productId').disabled = true; $('productId').innerHTML = '<option value="">Products are temporarily unavailable</option>'; message('formMessage', error.message, 'error'); }
    }
    async function searchLocation() {
        const query = $('locationSearch').value.trim();
        if (query.length < 3) return message('formMessage', 'Enter at least three characters to search for a location.', 'error');
        const branch = selectedBranch();
        if (!branch) return message('formMessage', 'Choose a delivery branch before searching for a location.', 'error');
        $('locationResults').textContent = `Searching ${branch.service_area}…`;
        try {
            const data = await request(`?action=location_search&branch_id=${encodeURIComponent(branch.id)}&q=${encodeURIComponent(query)}`);
            $('locationResults').innerHTML = data.locations.length
                ? data.locations.map((place, index) => `<button type="button" class="location-result" data-location="${index}">${esc(place.label)}</button>`).join('')
                : `No matching ${esc(branch.service_area)} result found. Tap the map to place a pin.`;
            $('locationResults').querySelectorAll('[data-location]').forEach(button => button.addEventListener('click', () => {
                const place = data.locations[Number(button.dataset.location)]; placeMarker(place.latitude, place.longitude, place.label);
            }));
        } catch (error) { $('locationResults').textContent = ''; message('formMessage', error.message, 'error'); }
    }
    function useCurrentLocation() {
        if (!navigator.geolocation) return message('formMessage', 'Location is not supported by this browser. Search or tap the map instead.', 'error');
        message('formMessage', 'Requesting your device location…');
        navigator.geolocation.getCurrentPosition(
            position => { placeMarker(position.coords.latitude, position.coords.longitude, 'Device location'); message('formMessage'); },
            () => message('formMessage', 'Location permission was not granted. Search or tap the map to set your delivery pin.', 'error'),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
        );
    }
    async function submit(event) {
        event.preventDefault();
        if (submitting) return;
        if (!selectedLocation) return message('formMessage', 'Choose and review your delivery location on the map first.', 'error');
        const form = $('requestForm');
        if (!form.reportValidity()) return;
        setSubmitting(true); message('formMessage', 'Sending your delivery request…');
        try {
            const result = await request('', { method: 'POST', body: JSON.stringify({
                customer_name: $('customerName').value.trim(), customer_phone: $('customerPhone').value.trim(), customer_address: $('customerAddress').value.trim(),
                product_id: Number($('productId').value), price_option: $('priceOption').value, quantity: Number($('quantity').value), notes: $('notes').value.trim(),
                branch_id: Number($('customerBranch').value), latitude: selectedLocation.latitude, longitude: selectedLocation.longitude, request_token: requestToken,
                website: $('website').value,
            }) });
            const duplicate = result.duplicate ? 'This request was already received.' : 'Your delivery request was received.';
            $('confirmation').hidden = false;
            $('confirmation').innerHTML = `<h2>${duplicate}</h2><p>Reference: <strong>${esc(result.reference)}</strong></p><p>Your request is pending Admin review. It will not create a sale, deduct stock, assign a rider, or confirm the location automatically.</p>`;
            $('confirmation').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            form.reset(); $('customerBranch').value = String(customerBranches[0]?.id || ''); clearDeliveryPin(); updatePriceOptions(); $('locationResults').innerHTML = ''; message('formMessage', '', 'success');
            await changeBranch();
        } catch (error) { message('formMessage', error.message, 'error'); }
        finally { setSubmitting(false); }
    }
    async function checkStatus(event) {
        event.preventDefault(); message('statusMessage', 'Checking request…');
        try {
            const reference = $('statusReference').value.trim().toUpperCase();
            const phone = $('statusPhone').value.trim();
            const data = await request(`?action=status&reference=${encodeURIComponent(reference)}&phone=${encodeURIComponent(phone)}`);
            message('statusMessage', `${data.reference}: ${data.request_status}. ${data.product_name} × ${data.quantity}. Delivery status: ${data.delivery_status}.`, 'success');
        } catch (error) { message('statusMessage', error.message, 'error'); }
    }
    function accountMessage(text = '', kind = '') { message('accountMessage', text, kind); }
    function setAccountSession(data) {
        localStorage.setItem('boms_customer_token', data.token);
        localStorage.setItem('boms_customer_name', data.customer.full_name);
        localStorage.setItem('boms_customer_mobile', data.customer.mobile_number);
    }
    function clearAccountSession() {
        ['boms_customer_token', 'boms_customer_name', 'boms_customer_mobile'].forEach(key => localStorage.removeItem(key));
    }
    function renderAccountRequests(requests) {
        $('accountRequests').innerHTML = requests.length
            ? requests.map(item => `<article class="account-request"><strong>${esc(item.product_name)} × ${Number(item.quantity)}</strong><small>${esc(item.customer_reference)} · ${esc(item.request_status)} · ${esc(item.delivery_status)}</small></article>`).join('')
            : '<p class="account-request">No requests are associated with this mobile number yet.</p>';
    }
    async function showAccount() {
        const name = localStorage.getItem('boms_customer_name');
        const token = localStorage.getItem('boms_customer_token');
        $('accountGuest').hidden = Boolean(token); $('accountSignedIn').hidden = !token;
        const accountButton = $('accountButton');
        if (accountButton) accountButton.textContent = token ? 'My requests' : 'Sign in';
        if (!token) return;
        $('accountWelcome').textContent = `Signed in as ${name || 'Customer'}`;
        try { renderAccountRequests((await accountRequest('?action=requests')).requests || []); }
        catch (error) { clearAccountSession(); $('accountGuest').hidden = false; $('accountSignedIn').hidden = true; if (accountButton) accountButton.textContent = 'Sign in'; accountMessage(error.message, 'error'); }
    }
    function openAccountDialog() { $('accountDialog').showModal(); showAccount(); }
    function setupAccountTabs() {
        document.querySelectorAll('[data-account-tab]').forEach(button => button.addEventListener('click', () => {
            const register = button.dataset.accountTab === 'register';
            document.querySelectorAll('[data-account-tab]').forEach(tab => tab.classList.toggle('active', tab === button));
            $('customerLoginForm').hidden = register; $('customerRegisterForm').hidden = !register; accountMessage();
        }));
    }
    async function loginCustomer(event) {
        event.preventDefault(); accountMessage('Signing in…');
        try {
            const data = await accountRequest('?action=login', { method: 'POST', body: JSON.stringify({ mobile_number: $('accountLoginMobile').value, password: $('accountLoginPassword').value }) });
            setAccountSession(data); await showAccount(); accountMessage();
        } catch (error) { accountMessage(error.message, 'error'); }
    }
    async function registerCustomer(event) {
        event.preventDefault(); accountMessage('Creating account…');
        try {
            const data = await accountRequest('?action=register', { method: 'POST', body: JSON.stringify({ full_name: $('accountRegisterName').value.trim(), mobile_number: $('accountRegisterMobile').value, password: $('accountRegisterPassword').value }) });
            setAccountSession(data); $('customerName').value = data.customer.full_name; $('customerPhone').value = data.customer.mobile_number; await showAccount(); accountMessage();
        } catch (error) { accountMessage(error.message, 'error'); }
    }
    async function logoutCustomer() {
        try { await accountRequest('?action=logout', { method: 'POST', body: '{}' }); } catch (_) { /* local logout still protects this browser */ }
        clearAccountSession(); await showAccount(); accountMessage('You have been signed out.', 'success');
    }
    document.addEventListener('DOMContentLoaded', () => {
        initMap(); loadBranches();
        $('searchLocation').addEventListener('click', searchLocation);
        $('locationSearch').addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); searchLocation(); } });
        $('useLocation').addEventListener('click', useCurrentLocation);
        $('requestForm').addEventListener('submit', submit);
        $('productId').addEventListener('change', updatePriceOptions);
        $('customerBranch').addEventListener('change', changeBranch);
        $('statusForm').addEventListener('submit', checkStatus);
        const accountDialog = $('accountDialog');
        if (accountDialog) {
            $('accountButton')?.addEventListener('click', openAccountDialog);
            $('closeAccountDialog')?.addEventListener('click', () => accountDialog.close());
            $('customerLoginForm')?.addEventListener('submit', loginCustomer);
            $('customerRegisterForm')?.addEventListener('submit', registerCustomer);
            $('accountLogout')?.addEventListener('click', logoutCustomer);
            setupAccountTabs();
            showAccount();
        }
    });
})();
