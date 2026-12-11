// Unified Branch Operator navigation. It reuses the existing POS, inventory,
// delivery, and route pages instead of duplicating their workflows.
function renderSidebar() {
    document.body.classList.add('is-operator');
    const user = Auth.getUser();
    const navLinks = [
        { href: '/BOMS-EVAgas/public/operator/dashboard.html', label: 'Dashboard', icon: 'dashboard' },
        { href: '/BOMS-EVAgas/public/operator/pos.html', label: 'Point of Sale', icon: 'cart' },
        { href: '/BOMS-EVAgas/public/operator/sales.html', label: 'Sales History', icon: 'receipt' },
        { href: '/BOMS-EVAgas/public/operator/inventory.html', label: 'Inventory', icon: 'boxes' },
        { href: '/BOMS-EVAgas/public/operator/deliveries.html', label: 'Customer Orders', icon: 'truck' },
        { href: '/BOMS-EVAgas/public/operator/routes.html', label: 'Route Planning', icon: 'map' },
        { href: '/BOMS-EVAgas/public/operator/my-route.html', label: 'Start Delivery', icon: 'map' },
        { href: '/BOMS-EVAgas/public/operator/payroll.html', label: 'Payroll', icon: 'wallet' },
        { href: '/BOMS-EVAgas/public/operator/expenses.html', label: 'Expenses', icon: 'wallet' },
    ];
    const currentPath = window.location.pathname;
    const links = navLinks.map((link, index) => {
        const active = index === 0 ? currentPath.endsWith('/operator/dashboard.html') : currentPath === link.href;
        return `<li><a href="${link.href}" class="nav-link ${active ? 'active' : ''}"><span class="nav-icon">${BomsIcons.icon(link.icon)}</span><span class="nav-label">${link.label}</span></a></li>`;
    }).join('');
    const branchName = user.branch_id === 1 ? 'Branch A · Malilipot' : 'Branch B · San Jose';
    document.getElementById('sidebar').innerHTML = `<aside class="sidebar boms-role-sidebar operator-sidebar"><div class="sidebar-brand"><div class="brand-flame">${BomsIcons.icon('flame')}</div><div><div class="brand-name">BOMS</div><div class="brand-sub">EVA Gas Trading</div></div></div><div class="branch-badge"><span class="branch-dot"></span>${branchName}</div><nav class="sidebar-nav"><ul>${links}</ul></nav><div class="sidebar-footer"><div class="sidebar-user"><div class="user-avatar">${(user.name || 'O')[0].toUpperCase()}</div><div class="user-info"><div class="user-name">${user.name || 'Branch Operator'}</div><div class="user-role">Branch Operator</div></div></div><button class="btn-logout" onclick="Auth.logout()">Sign out</button></div></aside>`;
    BomsMobileNavigation.init();
}

(function attachOperatorStyles() {
    for (const href of ['/BOMS-EVAgas/assets/css/light-theme.css', '/BOMS-EVAgas/assets/css/responsive.css', '/BOMS-EVAgas/assets/css/components/role-sidebar.css', '/BOMS-EVAgas/assets/css/pages/operator-shell.css']) {
        if (!document.querySelector(`link[href="${href}"]`)) { const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = href; document.head.appendChild(link); }
    }
})();
