# Town Gaz LPG Theme Update

## 1. Bugs identified

- **Customer map/header stacking:** Leaflet uses high pane and control z-index values. The customer header needed its own higher stacking context to stay above the map while it is sticky.
- **Route map marker consistency:** Admin and Rider route markers used the brand accent in separate CSS/JavaScript locations. This could leave map route accents out of sync after a brand change.
- **Legacy orange primary accents:** Page CSS was written before the shared light theme and contains local orange fallbacks. Because the shared light stylesheet loads after those page styles, centralized variables and late overrides can replace the visual primary color without changing page behavior.

## 2. Root causes

- The customer header previously had a lower stacking order than Leaflet controls/panes in some scroll contexts.
- Primary branding was distributed through legacy page styles, dynamic sidebar styles, map renderers, and charts rather than only through a single token layer.
- The original favicon and flame mark represented the prior EVA orange branding.

## 3. Files modified

- `assets/css/light-theme.css` — Town Gaz design tokens, teal primary states, white surfaces, focus states, buttons, navigation, and shared page overrides.
- `assets/css/components/role-sidebar.css` — Teal role-sidebar branding, active navigation, and footer surface.
- `assets/css/pages/customer-portal.css` — Customer header, landing, form, card, and map theme; header/map stacking order remains explicit.
- `assets/css/pages/routes.css` — Teal route controls and pin accents.
- `assets/css/responsive.css` — Teal mobile header.
- `assets/images/boms-favicon.svg` — Teal favicon using the supplied flame mark.
- `assets/js/components/icons.js` — Reusable supplied flame SVG using the correct 60×60 viewBox.
- `assets/js/components/sidebar.js`, `sidebar_employee.js`, `sidebar_deliverer.js`, and `mobile-navigation.js` — Town Gaz LPG brand copy and teal dynamic sidebar accents.
- `assets/js/admin/dashboard.js`, `assets/js/admin/reports.js` — Teal chart primary series.
- `assets/js/admin/routes.js` and `assets/js/components/rider-route-map.js` — Route polylines read the shared teal token.
- `public/index.html` and `public/customer/index.html` — Town Gaz LPG branding copy and accessible labels.

## 4. Theme changes implemented

- Primary token: `#005B5B`.
- Supporting tokens: `--primary-hover: #004747`, `--primary-light: #e4f3f1`, and `--primary-surface: #f2f9f8`.
- Primary actions, navigation highlights, focus rings, route polylines, route pins, chart primary series, customer map pin, mobile header, and sidebars use the Town Gaz teal family.
- Business-status colors remain distinct: green success/delivered, red error/destructive, amber warning/pending, blue informational/on-the-way, and purple employee/payroll.
- The supplied filled flame replaces the former Lucide-outline flame in the shared icon helper and favicon.

## 5. Testing performed

### Automated/static checks completed

- JavaScript syntax checks for modified project JavaScript files.
- `git diff --check`.
- Static inspection confirmed the Customer header has `z-index: 1200` and an isolated stacking context while `#customerMap` is held at local `z-index: 0`.
- Static inspection confirmed Admin and Rider route renderers obtain the route color from `--flame`, and marker CSS uses the same token.

### Not performed in this environment

- Full interactive browser checks across all role accounts, real maps, and API-backed form submission were not run in this pass.
- No database, PHP API, permissions, route calculation, delivery, POS, or authentication behavior was changed.

## 6. Remaining issues

- A few legacy page-specific styles still contain orange fallback literals in source files, but pages load `light-theme.css` after them and the active visual primary color is overridden centrally. A later non-functional CSS cleanup can remove these dormant literals.
- The existing `gas-cylinder.png` remains as product imagery; it was not recolored because it is an actual product/brand asset rather than a UI accent.

## 7. Deployment instructions

1. Upload the changed `assets/` and `public/` files with the existing BOMS deployment structure.
2. Clear browser cache or use a cache-busting deployment step so the new CSS, JavaScript, and favicon are fetched.
3. Verify one page for each role plus login and customer portal after upload.
4. Confirm the host still permits Leaflet, OpenStreetMap tile, Nominatim, and OSRM requests; these external map services were not changed by the theme update.
