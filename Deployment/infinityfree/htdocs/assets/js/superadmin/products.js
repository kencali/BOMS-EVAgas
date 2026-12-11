Auth.guard(['super_admin']);

const pEsc = value => String(value ?? '').replace(/[&<>'"]/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#39;', '"':'&quot;' }[char]));
const pPeso = value => '₱' + Number(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
let products = [], branches = [];

const bName = id => (branches.find(branch => Number(branch.id) === Number(id)) || {}).branch_name || `Branch ${id}`;
const isAccessory = product => String(product.category || '').trim().toLowerCase() === 'accessories';
function pMessage(text, error = false) { const node = document.getElementById('productMessage'); node.textContent = text; node.style.color = error ? 'var(--red)' : 'var(--green)'; }

function syncPricingFields(form) {
  const accessory = String(form.elements.category.value || '').toLowerCase() === 'accessories';
  const exchange = form.elements.exchange_price;
  exchange.disabled = accessory;
  exchange.required = !accessory;
  if (accessory) exchange.value = '';
  const helper = exchange.closest('label')?.querySelector('small');
  if (helper) helper.textContent = accessory ? 'Accessories use the standard price only' : 'Default price for cylinder exchange';
}

function formPayload(form) {
  const data = Object.fromEntries(new FormData(form));
  data.branch_id = Number(data.branch_id);
  data.stock = Number(data.stock);
  data.with_tank_price = Number(data.with_tank_price);
  data.exchange_price = isAccessory(data) ? '' : Number(data.exchange_price);
  return data;
}

async function loadProducts() {
  const branch = document.getElementById('productFilter').value;
  try {
    const groups = branch === 'all'
      ? await Promise.all(branches.filter(item => item.status === 'Active').map(async item => ({ branch: item, products: (await Api.get(`products/index.php?branch_id=${item.id}&status=all`)).products || [] })))
      : [{ branch: branches.find(item => Number(item.id) === Number(branch)), products: (await Api.get(`products/index.php?branch_id=${branch}&status=all`)).products || [] }];
    products = groups.flatMap(group => group.products.map(product => ({ ...product, branch_name: group.branch?.branch_name || bName(product.branch_id) })));
    document.getElementById('productsBody').innerHTML = products.map(product => {
      const accessory = isAccessory(product);
      return `<tr><td>${pEsc(product.branch_name)}</td><td><strong>${pEsc(product.product_name)}</strong></td><td>${pEsc(product.category)}</td><td>${accessory ? '—' : pPeso(product.exchange_price)}</td><td>${pPeso(product.with_tank_price)}</td><td>${Number(product.stock)}</td><td>${pEsc(product.status)}</td><td class="table-actions"><button class="btn-secondary" data-edit="${product.id}">Edit</button>${product.status === 'Active' ? `<button class="btn-danger" data-deactivate="${product.id}">Deactivate</button>` : ''}</td></tr>`;
    }).join('') || '<tr><td colspan="8" class="empty-state">No products found.</td></tr>';
    pMessage('');
  } catch (error) { pMessage(error.message, true); }
}

function openProductEditor(id) {
  const product = products.find(row => Number(row.id) === Number(id));
  if (!product) return;
  const form = document.getElementById('productEditForm');
  ['id', 'branch_id', 'product_name', 'category', 'with_tank_price', 'exchange_price', 'stock', 'status'].forEach(name => { form.elements[name].value = product[name] ?? ''; });
  syncPricingFields(form);
  const modal = document.getElementById('productEditModal');
  modal.classList.add('open');
  modal.setAttribute('aria-hidden', 'false');
}
function closeProductEditor() { const modal = document.getElementById('productEditModal'); modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); }

document.addEventListener('DOMContentLoaded', async () => {
  renderSidebar();
  try {
    const data = await Api.get('superadmin/index.php?action=branches');
    branches = data.branches || [];
    const options = branches.filter(branch => branch.status === 'Active').map(branch => `<option value="${branch.id}">${pEsc(branch.branch_name)}</option>`).join('');
    document.getElementById('productBranch').innerHTML = options;
    document.getElementById('productFilter').insertAdjacentHTML('beforeend', options);
    await loadProducts();
  } catch (error) { pMessage(error.message, true); }

  const addForm = document.getElementById('productForm');
  addForm.addEventListener('change', event => { if (event.target.matches('.category-select')) syncPricingFields(addForm); });
  syncPricingFields(addForm);
  addForm.addEventListener('submit', async event => {
    event.preventDefault();
    try { await Api.post('products/index.php', formPayload(addForm)); addForm.reset(); syncPricingFields(addForm); pMessage('Product added.'); loadProducts(); }
    catch (error) { pMessage(error.message, true); }
  });

  const editForm = document.getElementById('productEditForm');
  editForm.addEventListener('change', event => { if (event.target.matches('.category-select')) syncPricingFields(editForm); });
  editForm.addEventListener('submit', async event => {
    event.preventDefault();
    try { const payload = formPayload(editForm); await Api.put(`products/index.php?id=${payload.id}`, payload); closeProductEditor(); pMessage('Product updated.'); loadProducts(); }
    catch (error) { pMessage(error.message, true); }
  });
  document.getElementById('reloadProducts').addEventListener('click', loadProducts);
  document.getElementById('productFilter').addEventListener('change', loadProducts);
  document.addEventListener('click', async event => {
    const edit = event.target.closest('[data-edit]'), deactivate = event.target.closest('[data-deactivate]');
    if (edit) return openProductEditor(edit.dataset.edit);
    if (!deactivate) return;
    const product = products.find(row => Number(row.id) === Number(deactivate.dataset.deactivate));
    if (!product || !confirm(`Deactivate ${product.product_name}? Existing sales remain unchanged.`)) return;
    try { await Api.delete(`products/index.php?id=${product.id}`, { branch_id: Number(product.branch_id) }); pMessage('Product deactivated.'); loadProducts(); }
    catch (error) { pMessage(error.message, true); }
  });
});
