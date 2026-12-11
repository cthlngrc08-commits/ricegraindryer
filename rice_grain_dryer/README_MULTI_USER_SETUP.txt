RICE GRAIN DRYER - MULTI-USER PROJECT SETUP

1. Back up your existing rice_grain_dryer project folder first.
2. Keep the new database you created in phpMyAdmin. It must contain these tables:
   users, organizations, organization_members, devices, sensor_readings,
   device_status, device_commands.
3. Copy this project folder into C:\xampp\htdocs\rice_grain_dryer.
4. Check api/config/database.php. The default local XAMPP settings are:
   host=localhost, database=rice_grain_dryer, username=root, password blank.
   Change these if your MySQL account is different.
5. Start Apache and MySQL in XAMPP.
6. Open http://localhost/rice_grain_dryer/setup-admin.php.
   Create the first administrator using a strong password (10+ characters).
7. After the admin is created, DELETE or rename setup-admin.php.
8. Sign in at http://localhost/rice_grain_dryer/login.php.
9. Open Manage accounts & dryers. The admin can create farmer and cooperative
   admin accounts, and register a dryer under an organization. A cooperative
   admin can create operator accounts and register dryers for their own org.
10. When a dryer is registered, the page displays its device API key ONCE.
    Copy it into the ESP32 firmware's X_API_KEY header value. Do not share it.

ESP32 API AUTHENTICATION
- Every registered dryer has a unique random API key.
- The database stores only SHA-256(API key), not the raw key.
- ESP32 requests must send the key in the X-API-Key HTTP header.
- The server identifies the device from the key; do not send a device_id from
  the ESP32 and do not let clients choose another device's ID.
- Existing firmware still needs its old hardcoded shared key replaced with
  the new key displayed when that particular dryer is registered.

IMPORTANT LIMITATIONS / TESTING
- This is an updated PHP project for the new schema; it has been PHP syntax-
  checked, but it has NOT been connected to your local MySQL instance or tested
  with the physical ESP32 in this environment.
- The dashboard now selects a permitted dryer and scopes sensor readings and
  web commands by that device.
- The ESP32 firmware must use the new per-device API key. Confirm the JSON
  response handling for get-command.php matches your current firmware before
  using manual controls.
- Deploy only over HTTPS. Before public hosting, configure a non-root MySQL
  account with a strong password and rotate device keys if they were exposed.
- The old mixing-settings endpoints and settings page endpoint were removed.
  Mixer START/STOP status and commands remain supported.


ADMIN USER MANAGEMENT (added in this revision)
------------------------------------------------
After signing in as admin, open user-management.php or click "Manage users" in the dashboard. The page lists farmer, cooperative admin, and operator accounts and supports searching/filtering, editing full name/username/email, resetting passwords, and activating/deactivating accounts. Deactivation blocks login and disables organization memberships; it does not delete sensor readings or device records. Only the admin role can open this page.
