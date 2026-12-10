# Customer Portal Security Report

Date: 2026-11-17

## A. Existing security assessment

Before this update, the public customer API already had several sound controls:

- `api/customer/index.php` accepts delivery submissions without a JWT by design, but uses prepared statements for product lookup, request-reference checks, status lookup, and delivery insertion.
- Customer requests require server-side validation of name, Philippine mobile number, address, product, quantity, request token, and coordinates.
- Coordinates are checked server-side against the Malilipot, Albay service area through `api/helpers/location.php`; browser map coordinates are not trusted by themselves.
- `customer_request_token` is unique and the API checks it inside a transaction, preventing one browser request token from producing multiple delivery requests.
- New requests only create a `Pending Review` delivery. They do not create a sale, deduct stock, assign a rider, or complete a delivery.
- A database-backed per-IP submission limit existed at five requests per hour, with a hashed IP key rather than raw IP storage.
- Status lookup requires both a correctly formed request reference and matching contact-number digits, returns only limited request status fields, and uses a prepared statement.
- Shared API response handling uses JSON, `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff`, and configured CORS origins. Production configuration disables public PHP error display.
- The portal uses `textContent` for status messages and escapes product/location data before inserting it into dynamic HTML.
- The customer workflow has no authenticated browser session or cookie. Therefore a conventional CSRF token does not protect a credential-bearing action here; the endpoint remains public by design.

## B. Identified weaknesses before this update

| Risk | Finding | Affected area | Potential impact | Resolution |
| --- | --- | --- | --- | --- |
| Medium | Public status lookup and location search had no dedicated rate limit. | `api/customer/index.php` | Repeated automated lookups could consume third-party geocoder quota or attempt request-reference/phone guessing. | Implemented scoped database-backed limits. |
| Medium | The public POST endpoint accepted any body content type and did not enforce an application payload limit. | `api/customer/index.php` | Malformed or unexpectedly large request bodies could consume PHP/database resources. | Implemented JSON content-type and 8 KiB request-size checks. |
| Low | No lightweight human/bot signal was present in the form. | Customer form/API | Simple bots could submit valid-looking payloads until the rate limit stopped them. | Implemented an inaccessible honeypot validated server-side. |
| Low | The original page opened immediately on a long form. | `public/customer/index.html` | Customers had little explanation of request review, pinning, or status lookup. | Reworked into an introductory landing flow and grouped form. |

## C. Implemented improvements

### Customer experience

- Added a customer landing section with EVA Gas branding, plain-language request steps, service cards, action links, and a footer.
- Reorganized the request into contact, order, delivery, and map-location groups with short helper text, clear required indicators, and mobile-safe layouts.
- Added visible request-submission feedback and disables the submit button while a request is being sent.
- Preserved the existing duplicate-token response and customer confirmation state.

### Public endpoint protection

- `api/helpers/customer_requests.php` now has `customerPublicRateLimit()`, which keeps separate hashed-IP limits for delivery requests, location searches, and status lookups in the existing `customer_request_throttle` table.
- Delivery submission remains limited to five per hour per connection. Location search and request-status lookup are each limited to twenty per fifteen minutes per connection.
- `api/customer/index.php` now requires `Content-Type: application/json` and rejects bodies absent or over 8 KiB before processing delivery input.
- The form has a visually and accessibility-hidden `website` honeypot field. A non-empty honeypot is rejected server-side.
- Rate-limit responses use HTTP 429. Existing validation, prepared queries, transactional duplicate checking, stock recheck, and service-area verification remain unchanged.

## D. Remaining risks and limitations

- Per-IP limits are appropriate for a small shared-hosting capstone demo, but NAT/shared mobile networks may share a quota and attackers can rotate IP addresses. A managed CAPTCHA should be considered only if real abuse occurs.
- Public Nominatim, OpenStreetMap tiles, and OSRM are external services with their own availability and rate limits. They are not controlled by BOMS or InfinityFree.
- The status check intentionally uses a request reference plus mobile number rather than a customer account. It exposes only limited order status, but it is not equivalent to an authenticated customer portal.
- No file upload feature exists in this portal; no upload validation was required.
- HTTPS, hosting file permissions, deployed `.htaccess`, CORS environment values, and PHP error logging must be verified after upload to InfinityFree.
- The system stores JWTs for staff interfaces in browser local storage. This customer-facing work does not alter the staff authentication design.

## E. Testing results

| Test | Result | Notes |
| --- | --- | --- |
| PHP syntax: customer endpoint and helper | Passed | `php -l` passed for both changed PHP files. |
| JavaScript syntax: customer portal and icon registry | Passed | `node --check` passed for both changed JavaScript files. |
| Invalid JSON/content type | Code-reviewed | Rejects unsupported content type with 415 and invalid/oversized bodies before input processing. |
| Honeypot submission | Code-reviewed | Non-empty `website` field is rejected on the server. |
| Excessive repeated delivery, status, and location requests | Code-reviewed | Scoped database limits throw a 429 response after their configured maximum. |
| Duplicate request token | Preserved | Existing transaction plus unique request token returns the original reference instead of inserting again. |
| SQL injection input | Code-reviewed | Customer data paths use prepared statements; product, status, duplicate, and insert queries remain parameterized. |
| XSS input | Code-reviewed | Customer portal dynamic content uses escaping or `textContent`; server results are not inserted as raw unsanitized markup. |
| CSRF validation | Not applicable by design | This public JSON endpoint uses no authenticated cookies or browser session. |
| Customer page, CSS, JS, and Admin dashboard static load | Passed | Local Apache returned HTTP 200 for all four resources. |
| Normal submission, map search, and status lookup | Requires local database/HTTP test | The local MySQL service was unavailable during this work. Do not mark as passed until it is started and the CUST-001 migration is available. |

## InfinityFree deployment notes

1. Upload the updated `api/`, `assets/`, and `public/customer/` files from the project or regenerate the separate demo ZIP before FTP upload.
2. Keep `.env` private, use an HTTPS origin in `BOMS_CORS_ALLOWED_ORIGINS`, and confirm the package `.htaccess` protection is active.
3. Verify PHP PDO MySQL, cURL, HTTPS, database access, and the CUST-001 migration in the hosting account.
4. Run one normal customer request, one duplicate browser retry, and one status lookup after deployment. Do not use real customer information in the capstone demo.
