# Git-alpha execution log

## PR0 baseline

- Date: 2026-12-29
- Branch: `pr0-test-harness`
- WordPress URL: `http://localhost:8080`
- Theme: `Git-alpha`
- PHP: `8.2` in Docker (`wordpress:php8.2-apache`)
- MySQL: `8.0` in Docker
- Home HTTP status: `200`
- Login HTTP status: `200`
- PHP Fatal errors after smoke: `0`
- PHP Warning baseline from smoke (home and login): `223`
- PHP Warning count during full live-lane crawl: `5729`
- Home p95 response time: `78.55 ms`
- SQL query count baseline for one home request: `34`
- Local validation note: the local Docker daemon pulled `wordpress:php8.2-apache` and `wordpress:cli-php8.2` from the configured mirror. The `mysql:8.0` tag was satisfied by a locally built MySQL 8.0.46 image because the registry mirror stalled on large layers; `tests/docker-compose.yml` still references the standard `mysql:8.0` image.

## PR0 verification evidence

- `bash tests/setup-wp.sh` exited 0 and printed `setup: ready on http://localhost:8080`.
- `bash tests/smoke.sh` exited 0 and printed `smoke: ok (warnings=223)`.
- `bash tests/smoke.sh --lint` exited 0 with `No syntax errors detected` for all theme PHP files.
- `/tmp/wordpress-mail.log` captured `{"to":"test@example.com","subject":"Test","message":"Body","headers":""}`.
- `/tmp/wordpress-baseline.json` contains `home_http`, `login_http`, `fatal`, `warning`, `home_p95_ms`, and `sql_queries_home`.

## PR0 live lanes

All ten live lanes passed under `python3 /tmp/opencode/pr0_lanes.py`:

- Lane 1: home HTTP 200 and admin login, `/tmp/swarm-pr0/worker-1/pr0-regression-home.png`.
- Lane 2: home theme content and sidebar widget rendered, `/tmp/swarm-pr0/worker-2/pr0-front-page.png`.
- Lane 3: admin dashboard rendered, `/tmp/swarm-pr0/worker-3/pr0-admin-login.png`.
- Lane 4: subscriber profile returned HTTP 200, `/tmp/swarm-pr0/worker-4/pr0-subscriber-login.png`.
- Lane 5: seeded single post and comment form rendered, `/tmp/swarm-pr0/worker-5/pr0-single-post.png`.
- Lane 6: theme options page rendered tabs, `/tmp/swarm-pr0/worker-6/pr0-options-page.png`.
- Lane 7: WP-CLI created and listed `PR0 CLI 测试文章`, `/tmp/swarm-pr0/worker-7/pr0-wpcli-post.png`.
- Lane 8: search results page rendered for `alpha`, `/tmp/swarm-pr0/worker-8/pr0-search.png`.
- Lane 9: mobile viewport scroll width equals viewport width (`375`), `/tmp/swarm-pr0/worker-9/pr0-mobile-home.png`.
- Lane 10: zero PHP fatal errors and warning counts recorded, `/tmp/swarm-pr0/worker-10/pr0-debug-log.png`.

## PR1 verification

- Date: 2026-12-30
- Branch: `pr1-theme-options`
- Files changed: `admin/theme-options.php`, `tests/test-theme-options.php`, `docs/execution-plan.md`
- PHP lint: passed for all theme PHP files
- Unit: `tests/test-theme-options.php` passed with `test-theme-options: ok`
- Live lanes: all 10 passed
  - Lane 1 head admin save: `pr1-regression-save.png`; trunk admin save: `pr1-regression-save-trunk.png`
  - Lane 2 fresh defaults and home HTTP 200: `pr1-defaults.png`
  - Lane 3 subscriber POST returned HTTP 403: `pr1-subscriber-denied.png`
  - Lane 4 admin POST without nonce returned HTTP 403: `pr1-nonce-missing.png`
  - Lane 5 text, number, textarea, radio, checkbox, password values persisted: `pr1-types-saved.png`
  - Lane 6 unknown `injected_key` absent from saved option: `pr1-unknown-key.png`
  - Lane 7 reset deleted option and showed reset notice: `pr1-reset.png`
  - Lane 8 SMTP test redirected with `test=true`: `pr1-smtp-test.png`
  - Lane 9 search filter matched one option row: `pr1-search-filter.png`
  - Lane 10 `debug.log` had zero `Undefined array key` lines and zero fatal errors: `pr1-debug-log.png`
- Performance interleaved runs (two runs each, trunk first then head):
  - Trunk option page p95 average: `67.32 ms`
  - Head option page p95 average: `63.62 ms`
  - Trunk home page p95 average: `58.47 ms`
  - Head home page p95 average: `47.41 ms`
  - Trunk save request p95 average: `45.01 ms`
  - Head save request p95 average: `38.48 ms`
  - Trunk save query median: `34`
  - Head save query median: `33`
  - All PR1 performance rules passed.
- Live artifacts: `/tmp/swarm-pr1/worker-1` through `worker-10`
- Review artifacts:
  - `/tmp/pr1-review/pr1-defaults.png`
  - `/tmp/pr1-review/pr1-subscriber-denied.png`
  - `/tmp/pr1-review/pr1-review.mp4` (34.84 seconds)

## PR2 verification

- Date: 2027-01-01
- Branch: `pr2-payments`
- Files changed: `functions.php`, `modules/push.php`, `modules/lib/class-points-shortcodes.php`, `modules/lib/Payjs.php`, `assets/js/pay.js`, `include/shortcode.php`, `pages/chongzhi.php`, `tests/setup-wp.sh`, `tests/seed-payments.php`, `tests/test-payments.php`
- PHP lint: `bash tests/smoke.sh --lint` exited 0; `tests/seed-payments.php` and `tests/test-payments.php` also passed `php -l`.
- Smoke: `bash tests/smoke.sh` printed `smoke: ok (warnings=0)`.
- Unit: `tests/test-payments.php` printed `test-payments: ok` (covers schema, order ids, price metadata, duplicate block rejection, option merge, way whitelist, nonce/anonymous denial, pending/expired rejection, token lifecycle/reissue, cleanup task, legacy races, callback validation/rollback/idempotency/late payment, Payjs signatures, password cookies, forged `pass_ok` rejection, zero empty `pay_log` count, and non-negative balances).
- Live lanes: all 10 passed under `python3 /tmp/opencode/pr2_lanes.py`, with lane 1 regression run separately against trunk and head via `python3 /tmp/opencode/pr2_lane1_regression.py`.
  - Lane 1: trunk purchase balance 90 and head purchase balance 90, both displayed `PR2 points content`; combined screenshot `/tmp/swarm-pr2/worker-1/pr2-regression-paid-post.png`.
  - Lane 2: anonymous `getcontent` returned HTTP 400 body `0`, no content; `/tmp/swarm-pr2/worker-2/pr2-anon-getcontent.png`.
  - Lane 3: anonymous `addcode` returned HTTP 403 and `pay_log` unchanged; `/tmp/swarm-pr2/worker-3/pr2-anon-addcode.png`.
  - Lane 4: insufficient-points notice shown, balance stayed `0`; `/tmp/swarm-pr2/worker-4/pr2-insufficient-points.png`.
  - Lane 5: purchase displayed content, balance `100 -> 90`, reload showed content through the accepted points record; `/tmp/swarm-pr2/worker-5/pr2-purchase-success.png`.
  - Lane 6: forged `userid`/`point`/`money`/`order_token` ignored, balance `100 -> 90`, admin balance `0`; `/tmp/swarm-pr2/worker-6/pr2-forged-purchase.png`.
  - Lane 7: two concurrent purchases plus repeat produced balance `90`, one purchase row, repeat returned content; `/tmp/swarm-pr2/worker-7/pr2-concurrent-buy.png`.
  - Lane 8: `return_code=0` and amount-mismatch callbacks returned `failed`, order stayed pending, points stayed 100; `/tmp/swarm-pr2/worker-8/pr2-push-failed.png`.
  - Lane 9: duplicate callback returned `success` both times with one points row, paid order reissued token, legacy code validated; `/tmp/swarm-pr2/worker-9/pr2-push-duplicate.png`.
  - Lane 10: forged `pass_ok=10086`, wrong password rejected (403), right password unlocked and reload stayed unlocked, duplicate `[secret]` left `pass_content` as `KEEP ORIGINAL` with warning and no hash; `/tmp/swarm-pr2/worker-10/pr2-pass-view.png`.
- Performance (interleaved trunk `/tmp/pr2-trunk-theme` on `127.0.0.1:18081` vs head on `:8080`; 20 sequential and 10 concurrent signed callbacks each; final run in `/tmp/swarm-pr2/perf.json`):
  - Head combined p95 `79.41 ms` (sequential p95 `33.59 ms`, concurrent p95 `123.80 ms`); trunk combined p95 `121.73 ms` (sequential p95 `39.97 ms`, concurrent p95 `131.85 ms`); head/trunk p95 ratio `0.652` (an earlier interleaved run was `1.15`), both under the `1.5` rule.
  - Head callbacks: one paid order transition and one points row per successful order (31 orders paid, 31 points rows across 30 unique callbacks plus duplicate probe).
  - Duplicate probe: head kept one points row and one paid transition; trunk baseline produced two points rows for the duplicate.
- Review artifacts:
  - `/tmp/pr2-review/pr2-purchase-success.png`
  - `/tmp/pr2-review/pr2-concurrent-buy.png`
  - `/tmp/pr2-review/pr2-review.mp4` (32.5 seconds, 1280x720, purchase + forged request + duplicate callback flows)
- Final local fixture state reset with `bash tests/setup-wp.sh`: payuser balance `100`, one seeded signed callback stub order, 3 PR2 fixture posts.

## PR3 verification

- Date: 2027-01-01
- Branch: `pr3-weauth`
- Files changed: `include/server.php`, `functions.php`, `pages/weauth.php`, `include/avatar.php`, `admin/options-config.php`, `tests/setup-wp.sh`, `docs/weauth-protocol-findings.md`, `tests/fixtures/weauth-callback.json`, `tests/seed-weauth.php`, `tests/test-weauth.php`
- Real protocol capture: captured server URL verification GET and two real WeChat text-message callbacks through a temporary HTTPS tunnel with the configured Token. Observed query keys, `openid` query field matching XML `FromUserName`, plaintext XML fields, callback user agent, and replay handling recorded in `docs/weauth-protocol-findings.md` and the redacted fixture. Temporary capture logging was removed before commit.
- PHP lint: `bash tests/smoke.sh --lint` exited 0; `tests/seed-weauth.php`, `tests/test-weauth.php`, `tests/seed-payments.php`, and `tests/test-payments.php` passed `php -l`.
- Smoke: `bash tests/smoke.sh` printed `smoke: ok (warnings=0)`.
- Unit: `tests/test-weauth.php` printed `test-weauth: ok`; `tests/test-payments.php` printed `test-payments: ok`.
- Live lanes under `python3 /tmp/opencode/pr3_lanes.py`: all 10 passed.
  - Lane 1: trunk page rendered legacy entry at HTTP 200 and head rendered static QR plus 8-character code; combined screenshot `/tmp/swarm-pr3/worker-1/pr3-regression-login.png`.
  - Lane 2: code shape valid and pre-callback poll returned `0` only; `/tmp/swarm-pr3/worker-2/pr3-token-poll.png`.
  - Lane 3: unknown signature returned 403, tampered XML caused no state change, poll stayed `0`, no user created; `/tmp/swarm-pr3/worker-3/pr3-forged-callback.png`.
  - Lane 4: valid signed callback created one user with generated username, default avatar, and logged-in browser session; `/tmp/swarm-pr3/worker-4/pr3-first-login.png`.
  - Lane 5: second valid callback for same openid reused the same user with openid user count 1; `/tmp/swarm-pr3/worker-5/pr3-second-login.png`.
  - Lane 6: first login ticket succeeded, reused ticket returned 403 with no auth cookie, wrong session cookie returned 403; `/tmp/swarm-pr3/worker-6/pr3-reused-ticket.png`.
  - Lane 7: logged-in bind request sent mail and link while `user_email` stayed unchanged; `/tmp/swarm-pr3/worker-7/pr3-bind-request.png`.
  - Lane 8: valid email link updated `user_email`, set `git_email_verified=1`, and deleted pending token; `/tmp/swarm-pr3/worker-8/pr3-email-verified.png`.
  - Lane 9: reused link and expired token both failed while verified email stayed intact; `/tmp/swarm-pr3/worker-9/pr3-email-reuse.png`.
  - Lane 10: WeAuth flows produced zero fatal errors, zero `Undefined array key` lines, and zero PHP Warning lines in `debug.log`; `/tmp/swarm-pr3/worker-10/pr3-debug-log.png`.
- Performance under `python3 /tmp/opencode/pr3_perf.py`:
  - Head page render p95 `105.26 ms`, trunk `69.24 ms`, delta `36.02 ms` (rule `<= 200 ms`).
  - Head signed callback p95 `246.93 ms`, all 10 verified sessions, one openid user, duplicate signed callback left session verified with one user and consumed code.
  - Head email bind p95 `51.95 ms` (rule `<= 2000 ms`), all 10 responses succeeded and all 10 messages were captured.
  - Mail capture baseline `590.77 ms`.
- Review artifacts:
  - `/tmp/pr3-review/pr3-first-login.png`
  - `/tmp/pr3-review/pr3-email-verified.png`
  - `/tmp/pr3-review/pr3-review.mp4` (37.0 seconds, 1280x720)
- Final local fixture state reset with `bash tests/setup-wp.sh`: PR3 fixtures seeded, temporary tunnel stopped, test users cleaned.

## PR4 verification

- Date: 2027-01-01
- Branch: `pr4-hardening`
- Files changed: `include/user.php`, `include/email.php`, `include/server.php`, `modules/excerpt.php`, `functions.php`, `modules/lib/class-points.php`, `modules/lib/class-points-admin.php`, `modules/lib/class-points-shortcodes.php`, `modules/lib/Payjs.php`, `include/seo.php`, `single.php`, `pages/sitemap.php`, `comments.php`, `admin/theme-widgets.php`, `admin/theme-metabox.php`, `admin/options-config.php`, `tests/setup-wp.sh`, `tests/seed-hardening.php`, `tests/test-hardening.php`, `docs/execution-plan.md`
- Scope expansion: `modules/excerpt.php` was added after the live lane exposed an `Undefined array key 0` category warning when rendering a post without categories; the category guards use `!empty($category) && isset($category[0]) && !is_wp_error($category)`.
- PHP lint: `bash tests/smoke.sh --lint` exited 0; all edited theme PHP files and tests passed `php -l`; live lane 9 linted 71 theme PHP files with 0 errors.
- Smoke: `bash tests/smoke.sh` printed `smoke: ok (warnings=0)`.
- Unit: `tests/test-hardening.php` printed `test-hardening: ok`; `tests/test-weauth.php` printed `test-weauth: ok`; `tests/test-payments.php` printed `test-payments: ok`.
- Unit coverage: captcha GET rendering with enabled flag, signed hidden challenge validation, concurrent challenges, one-time consumption, forged fields, failed answer rate limit, registration `WP_Error`, POST login rejection; IP limit against REMOTE_ADDR with spoofed X-Forwarded-For, atomic reservation and failure release; redirect four branches, unrelated redirect preservation, invalid custom URL fallback, one-time state cleanup; `git_page_id` missing/injected slug and fallback URL; prepared points queries, order whitelist and injection strings; widget title and single category escaping; custom registration password login compatibility; comment mail column migration and prepared flag update; Payjs non-https `InvalidArgumentException` and loopback self-signed TLS rejection; PR3/PR2 regression scripts.
- Live lanes under `python3 /tmp/opencode/pr4_lanes.py`: all 10 passed.
  - Lane 1: trunk and head registration plus login reached dashboard with captcha and IP limit disabled; `pr4-regression-login.png`.
  - Lane 2: forged hidden captcha POST returned 403 with no auth cookie; `pr4-captcha-forged.png`.
  - Lane 3: server-issued captcha login reached dashboard; `pr4-captcha-valid.png`.
  - Lane 4: first registration created user, second with different X-Forwarded-For and same REMOTE_ADDR returned IP limit error and created no user; `pr4-ip-limit.png`. Note: the local Apache `remoteip` module was temporarily disabled for this lane because the image trusts X-Forwarded-For from internal proxies, then restored.
  - Lane 5: welcome mail captured, contained no submitted password; `pr4-register-mail.png`.
  - Lane 6: failed login notification captured, contained no password; `pr4-failed-login-mail.png`.
  - Lane 7: posts with and without categories rendered without fatal errors after the excerpt guard; `pr4-breadcrumb.png`.
  - Lane 8: sitemap page and comments template returned HTTP 200 with content; `pr4-sitemap-comments.png`.
  - Lane 9: 71 theme PHP files linted with 0 parse errors; `pr4-php-lint.png`.
  - Lane 10: home, single, search, and admin options pages returned HTTP 200 with 0 PHP Warning and 0 PHP Fatal lines in `debug.log`; `pr4-debug-log.png`.
- Performance under `python3 /tmp/opencode/pr4_perf.py`:
  - Five-page crawl, 20 requests per version interleaved, MySQL general log query counts.
  - Trunk p95 `62.91 ms`, head p95 `57.14 ms`, ratio `0.908` (`<= 1.2`).
  - Trunk average queries `36.2`, head `36.4`, average delta `0.2` (`<= 1.0`); per-page medians equal on all five pages.
  - First run found `+2` head queries from `git_comment_mail_notify_upgrade()` running `SHOW COLUMNS` and a non-autoloaded version option every request; fixed by returning on the version option and storing it autoloaded.
- Review artifacts:
  - `/tmp/pr4-review/pr4-captcha-valid.png`
  - `/tmp/pr4-review/pr4-ip-limit.png`
  - `/tmp/pr4-review/pr4-review.mp4` (36.5 seconds, 1280x720)
