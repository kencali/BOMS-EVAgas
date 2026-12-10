Auth.guard(['super_admin']);
const pEsc = v => String(v ?? '').replace(/[&<>'"]/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#39;', '"':'&quot;' }[c]));
const pPeso = v => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
let products = [], branches = [];
function pMessage(text, error = false) { const node = document.getElementById('productMessage'); node.textContent = text; node.style.color = error ? 'var(--red)' : 'var(--green)'; }
const bName = id => (branches.find(b => Number(b.id) === Number(id)) || {}).branch_name || `Branch ${id}`;
async function loadProducts() {
  const branch = document.getElementById('productFilter').value;
  try {
    const groups = branch === 'all'
      ? await Promise.all(branches.filter(b => b.status === 'Active').map(async b => ({ branch: b, products: (await Api.get(`products/index.php?branch_id=${b.id}&status=all`)).products || [] })))
      : [{ branch: branches.find(b => Number(b.id) === Number(branch)), products: (await Api.get(`products/index.php?branch_id=${branch}&status=all`)).products || [] }];
    products = groups.flatMap(group => group.products.map(product => ({ ...product, branch_name: group.branch?.branch_name || bName(product.branch_id) })));
    document.getElementById('productsBody').innerHTML = products.map(p => `<tr><td>${pEsc(p.branch_name)}</td><td>${pEsc(p.product_name)}</td><td>${pEsc(p.category)}</td><td>${pPeso(p.price)}</td><td>${Number(p.stock)}</td><td>${pEsc(p.status)}</td><td class="table-actions"><button class="btn-secondary" data-edit="${p.id}">Edit</button>${p.status === 'Active' ? `<button class="btn-danger" data-deactivate="${p.id}">Deactivate</button>` : ''}</td></tr>`).join('') || '<tr><td colspan="7" class="empty-state">No products found.</td></tr>';
    pMessage('');
  } catch (error) { pMessage(error.message, true); }
}
document.addEventListener('DOMContentLoaded', async () => {
  renderSidebar();
  try { const data = await Api.get('superadmin/index.php?action=branches'); branches = data.branches || []; const options = branches.filter(b => b.status === 'Active').map(b => `<option value="${b.id}">${pEsc(b.branch_name)}</option>`).join(''); document.getElementById('productBranch').innerHTML = options; document.getElementById('productFilter').insertAdjacentHTML('beforeend', options); await loadProducts(); } catch (error) { pMessage(error.message, true); }
  document.getElementById('productForm').addEventListener('submit', async event => { event.preventDefault(); const form = Object.fromEntries(new FormData(event.currentTarget)); form.branch_id = Number(form.branch_id); form.price = Number(form.price); form.stock = Number(form.stock); try { await Api.post('products/index.php', form); event.currentTarget.reset(); pMessage('Product added.'); loadProducts(); } catch (error) { pMessage(error.message, true); } });
  document.getElementById('reloadProducts').addEventListener('click', loadProducts); document.getElementById('productFilter').addEventListener('change', loadProducts);
  document.addEventListener('click', async event => { const edit = event.target.closest('[data-edit]'), deactivate = event.target.closest('[data-deactivate]'); try { if (edit) { const product = products.find(row => Number(row.id) === Number(edit.dataset.edit)); const price = prompt('Current price:', product.price); if (price === null) return; const stock = prompt('Current stock:', product.stock); if (stock === null) return; await Api.put(`products/index.php?id=${product.id}`, { branch_id: Number(product.branch_id), product_name: product.product_name, category: product.category, price: Number(price), stock: Number(stock), status: product.status }); pMessage('Product updated.'); loadProducts(); } if (deactivate) { const product = products.find(row => Number(row.id) === Number(deactivate.dataset.deactivate)); if (!confirm(`Deactivate ${product.product_name}? Existing sales are preserved.`)) return; await Api.delete(`products/index.php?id=${product.id}`, { branch_id: Number(product.branch_id) }); pMessage('Product deactivated.'); loadProducts(); } } catch (error) { pMessage(error.message, true); } });
});
