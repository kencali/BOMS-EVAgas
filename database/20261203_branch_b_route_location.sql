-- BOMS Branch B route start (San Jose service branch).
-- Safe to run after 20261106_vrp_single_rider.sql; it preserves any existing
-- Branch A location and updates Branch B only.
INSERT INTO branch_locations (branch_id, location_name, latitude, longitude)
VALUES (2, 'E.V.A. Gas Trading San Jose Branch', 13.2955535, 123.7565205)
ON DUPLICATE KEY UPDATE
    location_name = VALUES(location_name),
    latitude = VALUES(latitude),
    longitude = VALUES(longitude);
