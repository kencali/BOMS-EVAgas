(() => {
  const base = (() => { const marker = window.location.pathname.indexOf('/public/'); return `${marker > 0 ? window.location.pathname.slice(0, marker) : ''}/api/customer/accounts.php`; })();
  const $ = id => document.getElementById(id);
  const show = (text = '', type = '') => { const node = $('authMessage'); node.textContent = text; node.className = `auth-message ${type}`; };
  async function request(action, body) { const response = await fetch(`${base}?action=${action}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }); const data = await response.json().catch(() => ({ success: false, message: 'Unexpected server response.' })); if (!data.success) throw new Error(data.message || 'Request failed.'); return data.data; }
  function save(data) { localStorage.setItem('boms_customer_token', data.token); localStorage.setItem('boms_customer_name', data.customer.full_name); localStorage.setItem('boms_customer_mobile', data.customer.mobile_number); }
  function togglePassword(button) { const input = $(button.dataset.password); const visible = input.type === 'text'; input.type = visible ? 'password' : 'text'; button.textContent = visible ? 'Show' : 'Hide'; }
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password]').forEach(button => button.addEventListener('click', () => togglePassword(button)));
    const form = $('customerAuthForm'); if (!form) return;
    form.addEventListener('submit', async event => { event.preventDefault(); const register = form.dataset.mode === 'register'; const button = $('authSubmit'); button.disabled = true; show(register ? 'Creating account…' : 'Signing in…'); try { const payload = register ? { full_name: $('fullName').value.trim(), mobile_number: $('mobileNumber').value.trim(), password: $('password').value, accept_terms: $('acceptTerms').checked } : { mobile_number: $('mobileNumber').value.trim(), password: $('password').value }; const data = await request(register ? 'register' : 'login', payload); save(data); window.location.href = '/BOMS-EVAgas/public/customer/index.html#request'; } catch (error) { show(error.message, 'error'); button.disabled = false; } });
  });
})();
