// Dedicated Super Admin navigation. It intentionally uses the /superadmin
// workspace so the owner does not enter legacy Admin routes after login.
function renderSidebar() {
    const user = Auth.getUser();
    const links = [
        ['/BOMS-EVAgas/public/superadmin/dashboard.html', 'Dashboard', 'dashboard'],
        ['/BOMS-EVAgas/public/superadmin/branches.html', 'Branches', 'map'],
        ['/BOMS-EVAgas/public/superadmin/products.html', 'Products & Pricing', 'package'],
        ['/BOMS-EVAgas/public/superadmin/inventory.html', 'Consolidated Inventory', 'boxes'],
        ['/BOMS-EVAgas/public/superadmin/transfers.html', 'Stock Transfers', 'truck'],
        ['/BOMS-EVAgas/public/superadmin/deliveries.html', 'Orders & Deliveries', 'truck'],
        ['/BOMS-EVAgas/public/superadmin/payroll.html', 'Payroll & Expenses', 'wallet'],
        ['/BOMS-EVAgas/public/superadmin/reports.html', 'Reports', 'chart'],
        ['/BOMS-EVAgas/public/superadmin/users.html', 'Users & Access', 'shield'],
        ['/BOMS-EVAgas/public/superadmin/activity.html', 'Activity Log', 'receipt']
    ];
    const path = window.location.pathname;
    const nav = links.map(([href, label, icon]) => `<li><a class="nav-link ${path === href ? 'active' : ''}" href="${href}"><span class="nav-icon">${BomsIcons.icon(icon)}</span><span class="nav-label">${label}</span></a></li>`).join('');
    document.getElementById('sidebar').innerHTML = `<aside class="sidebar boms-role-sidebar superadmin-sidebar"><div class="sidebar-brand"><div class="brand-flame">${BomsIcons.icon('flame')}</div><div><div class="brand-name">BOMS</div><div class="brand-sub">EVA Gas Trading</div></div></div><div class="branch-badge"><span class="branch-dot"></span>All branches</div><nav class="sidebar-nav"><ul>${nav}</ul></nav><div class="sidebar-footer"><div class="sidebar-user"><div class="user-avatar">${(user.name || 'S')[0].toUpperCase()}</div><div class="user-info"><div class="user-name">${user.name || 'Super Admin'}</div><div class="user-role">Business Owner</div></div></div><button class="btn-logout" type="button" onclick="Auth.logout()">Sign out</button></div></aside>`;
    BomsMobileNavigation.init();
}
(function attachSuperAdminStyles() {
    ['/BOMS-EVAgas/assets/css/light-theme.css','/BOMS-EVAgas/assets/css/responsive.css','/BOMS-EVAgas/assets/css/components/role-sidebar.css','/BOMS-EVAgas/assets/css/pages/superadmin.css'].forEach(href => { if (!document.querySelector(`link[href="${href}"]`)) { const link=document.createElement('link');link.rel='stylesheet';link.href=href;document.head.appendChild(link); } });
})();
