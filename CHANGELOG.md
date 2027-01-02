# Changelog

## 12.4.1 - 2027-01-02

### Bug fixes

- Avoid rendering an empty homepage slider wrapper when no slides are configured, removing the blank area above homepage posts.
- Escape slider URLs, image sources, and titles before output.

## 12.4.0 - 2027-01-02

### Security and reliability

- Hardened theme option saving, paid content hooks, payment callbacks, WeAuth official-account login, account inputs, PHP 8 paths, SQL queries, and output escaping.
- Added signed server-side captcha challenges, atomic IP registration limits, and password privacy fixes.
- Moved Weibo sync, Baidu submit and record checks, ServerChan notifications, Bing login background refresh, external shortcode metadata, and theme update checks to atomic WP-Cron async jobs with bounded retries.

### Performance and assets

- Batched admin user-list points and comment counts, versioned widget cache keys, and made attachment defaults a one-time upgrade.
- Replaced external front-end CDN assets with local vendored files, upgraded jQuery to 3.7.1, replaced GPL qrious with MIT qrcode-generator plus a local QRious compatibility layer, and localized deterministic avatars.
- Replaced legacy remote-fetch timthumb with a local-only WordPress image editor endpoint and added third-party license manifests.

### Deployment

- Documented the WP-Cron requirement and Docker Compose sidecar, including separate MySQL Compose project networking options and verified CN Docker Hub mirrors.
- Added sanitized production Compose and environment examples.
