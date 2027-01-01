# Git-alpha 安全与性能整改执行方案

本方案基于当前 `Git-alpha` 基线的静态代码分析。改动面向站点管理员、普通用户和后续维护者。程序强制执行两条规则：每个 PR 都同时通过单元、真实界面和性能验证，任何涉及交互的 PR 都要由操作者查看截图和视频后才能合并。PR 顺序为 PR0、PR1、PR2、PR3、PR4、PR5。执行前先由操作者确认本地 Docker 测试环境方案。

## How to read this

One box is one unit of work. Every box names the evidence that checks it. A nested box is a sub-step of the box above it. Check a box only when its evidence exists, a file, a log line, a screenshot, a test run, or a SHA. The body is a how-to. The appendices explain and record.

The program runs `~/.config/opencode/skills/poteto-mode/playbooks/autopilot-stack.md`. The operator merges each PR after its review gate. All PRs wait for the operator's explicit go before execution starts.

Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

## Program checklist

### Arm the program

- [ ] State the protocol and this plan to the operator, then stop. Start execution only on the operator's explicit go.
- [ ] Read these from the repository at program start. Re-read them at every tick.
  - [ ] `git show origin/main:style.css`
  - [ ] `git show origin/main:docs/execution-plan.md`
  - [ ] `git show origin/main:admin/theme-options.php`
- [ ] Confirm local `main` matches `origin/main` before starting PR0. Push the plan commit if `git show origin/main:docs/execution-plan.md` fails.
- [ ] Confirm `gh auth status` succeeds before relying on automated PR creation. If authentication is missing, record the manual GitHub PR fallback in `docs/execution-log.md`.
- [ ] Use a bounded local poll for owner progress. Record each audit result in `docs/execution-log.md`.
- [ ] Post a one-line status line to the operator only when a PR opens, a head changes, a verdict lands, a merge lands, a blocker appears or clears, or the operator must decide.
- [ ] Keep a tick budget of 30 minutes. Stop an owner that has produced no side effect in two ticks, record the stuck reason, and dispatch a replacement.
- [ ] On the operator's hold or stand-down, send every owner a zero-writes order immediately.

### Spawn owners

- [ ] Spawn one owner per PR with the full lifecycle from `~/.config/opencode/skills/poteto-mode/playbooks/autopilot-stack.md`.
- [ ] Follow this dependency graph. Start base-dependent work after its parent merges, and start a stacked child after its parent reaches code-ready.
  - [ ] PR0 is first. PR0 branches from `main`.
  - [ ] PR1 branches from `main` after PR0 merges.
  - [ ] PR2 branches from `main` after PR1 merges.
  - [ ] PR3 branches from `main` after PR2 merges.
  - [ ] PR4 branches from `main` after PR3 merges.
  - [ ] PR5 branches from `main` after PR4 merges.
- [ ] Hold the file boundaries. PR0 touches only `tests/docker-compose.yml`, `tests/setup-wp.sh`, `tests/seed.php`, `tests/smoke.sh`, `tests/mu-plugins/**`, `.github/workflows/**`, and `docs/execution-log.md`.
- [ ] Hold the file boundaries. PR1 touches only `admin/theme-options.php` and `tests/test-theme-options.php`.
- [ ] Hold the file boundaries. PR2 touches only `functions.php`, `modules/push.php`, `modules/lib/class-points-shortcodes.php`, `modules/lib/Payjs.php`, `assets/js/pay.js`, `include/shortcode.php`, `pages/chongzhi.php`, `tests/setup-wp.sh`, `tests/seed-payments.php`, and `tests/test-payments.php`.
- [ ] Hold the file boundaries. PR3 touches only `include/server.php`, `functions.php`, `pages/weauth.php`, `include/avatar.php`, `admin/options-config.php`, `tests/setup-wp.sh`, `docs/weauth-protocol-findings.md`, `tests/fixtures/weauth-callback.json`, `tests/seed-weauth.php`, and `tests/test-weauth.php`.
- [ ] Hold the file boundaries. PR4 touches only `include/user.php`, `include/email.php`, `include/server.php`, `modules/excerpt.php`, `functions.php`, `modules/lib/class-points.php`, `modules/lib/class-points-admin.php`, `modules/lib/class-points-shortcodes.php`, `modules/lib/Payjs.php`, `include/seo.php`, `single.php`, `pages/sitemap.php`, `comments.php`, `admin/theme-widgets.php`, `admin/theme-metabox.php`, `admin/options-config.php`, `tests/setup-wp.sh`, `tests/seed-hardening.php`, and `tests/test-hardening.php`.
- [ ] Hold the file boundaries. PR5 touches only `include/server.php`, `functions.php`, `include/optimization.php`, `include/user.php`, `include/avatar.php`, `include/seo.php`, `modules/updates.php`, `header.php`, `footer.php`, `single.php`, `pages/weauth.php`, `pages/chongzhi.php`, `pages/topics.php`, `include/shortcode.php`, `assets/vendor/**`, `tests/mu-plugins/test-capture.php`, `tests/setup-wp.sh`, `tests/seed-performance.php`, and `tests/test-performance.php`.
- [ ] Hold the review gate. PR1, PR2, PR3, and PR4 change an interaction. They wait for the operator's review in chat with screenshots and a video before merge.
- [ ] Hold the review gate. PR0 and PR5 change no interaction and have no review gate.

### PR mechanics, for every PR

- [ ] Resolve the forge once. Default to `gh`; if `command -v origin` succeeds and Origin can resolve the repository, use `origin pr` for every PR operation. If neither CLI exists, push the branch and have the operator open the PR on GitHub, recording that fallback. Never require `gt`.
- [ ] Open the PR ready, never draft, per `~/.config/opencode/skills/poteto-mode/playbooks/opening-a-pr.md`. Use the run's built-in PR tool when it has one, else `gh pr create --base <base-branch>`. When no PR CLI exists, hand the operator the branch name and GitHub compare link.
- [ ] Run the repo's lint and typecheck once before the PR-facing push. Push with hooks on.
- [ ] Run `/deslop` before each commit and `/no-comments` before review.
- [ ] Triage every Bugbot and security-reviewer comment per `~/.config/opencode/skills/poteto-mode/references/bugbot-triage.md`.
- [ ] Rebase onto current trunk before the code-ready report and babysit. Keep that merge base in fix rounds. Rebase again only at merge prep, on a `git merge-tree` conflict with trunk, or on a CI failure that comes from a change on trunk.

### Verdict and merge, for every PR

- [ ] At the code-ready head SHA and at each later push that changes the patch, run the swarm per `~/.config/opencode/skills/swarm/SKILL.md`. One gates lane. The ten live lanes from the PR's **Verify, live** block. The perf lane from its **Verify, perf** block. Two or more audit lanes, each with its own focus, that read the diff and the receipts and distrust the PR body. The root audits the receipts in the merge-ready report before the verdict.
- [ ] Clean only when every lane is `PASS`. Findings go back to the owner, including a defect that a lane filed as a note. A new head gets a fresh swarm and a fresh verdict.
- [ ] PR0 and PR1 merge to `main` by the operator's squash merge after their gates, with no review gate on PR0. PR2 through PR5 form one stack whose base is `main`. The operator lands the stack bottom-up from PR2 to PR5 into `main`.

### Boot recipe, for every live lane

Each live lane runs on its own local Docker worktree at the PR head. Drive through `control-ui` for browser surfaces and `curl` or `wp-cli` for JSON endpoints.

- [ ] `git fetch origin <head-branch> && git checkout <head SHA>`.
- [ ] Copy the theme into the running WordPress container or mount the worktree at `/var/www/html/wp-content/themes/Git-alpha`.
- [ ] Give each lane a unique `COMPOSE_PROJECT_NAME` and host HTTP port, for example through `WORKER_PORT`, when lanes run in parallel. Never share container names or port `8080` across concurrent lanes.
- [ ] Run `./tests/setup-wp.sh` and wait for `smoke: ready` in `/tmp/wordpress-setup.log`.
- [ ] Deliver input only through `control-ui`, `curl`, or `wp-cli`. Read `debug.log` and the MySQL query log as read-only diagnostics.
- [ ] Save every screenshot to `/tmp/swarm-<pr-id>/worker-<n>/<slug>.png` and return the paths with the report.

## 建立 WordPress 验证环境 (PR0)

**Depends on.** None.

**Files.**

- [ ] Create `tests/docker-compose.yml`.
- [ ] Create `tests/setup-wp.sh`.
- [ ] Create `tests/seed.php`.
- [ ] Create `tests/smoke.sh`.
- [ ] Create `tests/mu-plugins/test-capture.php`.
- [ ] Create `.github/workflows/php-lint.yml`.
- [ ] Create `docs/execution-log.md`.

**Build.**

- [ ] Define a PHP 8.2 Apache WordPress service, a MySQL 8 service, and a WP-CLI service in `tests/docker-compose.yml`, with health checks for the database and web service.
- [ ] Make `tests/setup-wp.sh` idempotently install WordPress, activate `Git-alpha`, enable `WP_DEBUG_LOG`, and seed one administrator, one subscriber, three posts with categories, one page, one comment, and one sidebar text widget through `tests/seed.php`.
- [ ] Install `tests/mu-plugins/test-capture.php` to capture `wp_mail` output in `/tmp/wordpress-mail.log` and allow per-test stubs through the `pre_http_request` filter.
- [ ] Make `tests/smoke.sh` clear `debug.log` at the start, assert HTTP 200 for the home page and login page, a non-empty front page body, no `PHP Fatal error` in `debug.log`, and record the baseline `PHP Warning` count in `/tmp/wordpress-baseline.json`. Support `--lint` to run the container PHP lint command.
- [ ] Copy the baseline p95 response time, SQL query count, and warning count into `docs/execution-log.md`.
- [ ] Add a PHP lint job that runs `find . -name '*.php' -not -path './tests/*' -print0 | xargs -0 -n1 php -l` inside the PHP container.

**You see.**

- [ ] `./tests/setup-wp.sh` exits 0 and writes `smoke: ready` to `/tmp/wordpress-setup.log`.
- [ ] `bash tests/smoke.sh` prints `smoke: ok` and exits 0 while `/tmp/wordpress-baseline.json` contains the warning count.
- [ ] `/tmp/wordpress-mail.log` exists and captures a test `wp_mail` message.
- [ ] The PHP lint job prints `No syntax errors detected` for every theme PHP file.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Run `bash tests/smoke.sh` and assert exit 0. Run `bash tests/smoke.sh --lint` and assert zero `Parse error` lines. Assert `/tmp/wordpress-baseline.json` exists and contains a numeric warning count.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk. Run the home page and admin login scenario at trunk and head. Save `pr0-regression-home.png`. Pass when both return HTTP 200 and the admin dashboard renders.
- [ ] Lane 2. Front page renders with theme assets and no PHP fatal notice. Save `pr0-front-page.png`. Pass when the page title and sidebar widget regions are present.
- [ ] Lane 3. Admin login succeeds with the seeded administrator. Save `pr0-admin-login.png`. Pass when the dashboard heading is visible.
- [ ] Lane 4. Subscriber login succeeds and sees the subscriber dashboard. Save `pr0-subscriber-login.png`. Pass when the profile page loads with HTTP 200.
- [ ] Lane 5. Seeded post page renders comments and author information. Save `pr0-single-post.png`. Pass when the post title and comment form are visible.
- [ ] Lane 6. Theme options page opens and lists all tabs. Save `pr0-options-page.png`. Pass when `Git 主题选项` and the first option panel are visible.
- [ ] Lane 7. `wp-cli` can create and list a post. Save `pr0-wpcli-post.png`. Pass when the new post appears in `wp post list`.
- [ ] Lane 8. Search page renders for a seeded keyword. Save `pr0-search.png`. Pass when the result count is greater than zero.
- [ ] Lane 9. Mobile viewport renders the home page without horizontal overflow. Save `pr0-mobile-home.png`. Pass when the body scroll width is not greater than the viewport width.
- [ ] Lane 10. Debug log stays free of PHP fatal errors during the scenarios above. Save `pr0-debug-log.png`. Pass when `debug.log` has zero `PHP Fatal error` lines and the smoke and live warning counts are recorded in `docs/execution-log.md`.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Home page p95 response time in milliseconds and debug log warning count.
- [ ] Probe. Run `for i in $(seq 1 20); do curl -s -o /dev/null -w '%{time_total}\n' http://localhost:8080/; done` at trunk and head, interleaved, and count `PHP Warning` lines in `debug.log`.
- [ ] Baseline. Record trunk p95 response time and warning count in `/tmp/wordpress-baseline.json` before changing anything.
- [ ] Rule. Fail when head p95 is greater than 1.2 times trunk p95 or the warning count exceeds the baseline recorded in `/tmp/wordpress-baseline.json`.

**Review gate.** None. PR0 changes no user interaction.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto current trunk after the verdict, patch-id unchanged.
- [ ] Operator squash-merges PR0 into `main`.

## 锁定主题选项保存并修复默认值根因 (PR1)

**Depends on.** PR0.

**Files.**

- [ ] Edit `admin/theme-options.php`.
- [ ] Create `tests/test-theme-options.php`.

**Build.**

- [ ] Remove `$option = array();` from `git_update_options()` in `admin/theme-options.php` and initialize every non-title option with its configured `std` value or an empty string, preserving array defaults for future `checkboxs` options. Declare `$default_options`, `$theme_options`, and `$current_options` as global at file load so WP-CLI `eval-file` tests and normal web requests share the same option data.
- [ ] Add a `git_sanitize_theme_option_value($option, $value)` helper that accepts only known option IDs and supports the actual types `text`, `number`, `textarea`, `radio`, `checkbox`, and `password`, while keeping future `checkboxs` array support. `radio` values must be keys in the option's `options` map, `checkbox` stores explicit `1` or `0` so unchecking clears an old value, and `title` entries are skipped.
- [ ] Preserve intentional HTML and script code in the admin-only `textarea` options such as `git_track`, `git_headcode`, `git_footcode`, and `git_footercode` with `wp_unslash` without a kses filter that strips scripts. Preserve `password` values exactly, and never persist unknown `$_POST` keys.
- [ ] Add `wp_nonce_field('git_theme_options_save', 'git_theme_options_nonce')` to the update, test, and reset forms.
- [ ] Add the `panel` hidden field to the test and reset forms, or read a safe fallback `0`, so those forms never access an undefined `$_POST['panel']`.
- [ ] Verify `current_user_can('manage_options')` and `check_admin_referer('git_theme_options_save', 'git_theme_options_nonce')` before reading or writing options for any update, reset, or test action. Only accept `update`, `reset`, and `test` as action values.
- [ ] For `update`, save only the sanitized known option map with `update_option('git_options_setup', $sanitized)`. For `reset`, delete the option and rebuild defaults. For `test`, call the existing SMTP test without saving or deleting options. Redirect each action with `wp_safe_redirect(admin_url('admin.php?...'))` using an `absint()` panel value and `exit`.
- [ ] Make `git_get_option()` look up stored value, configured default, then an empty string; apply `stripslashes()` only to strings and return arrays intact without undefined array key notices. Guard corrupted non-array `get_option()` values.
- [ ] Guard every `$_GET['update']`, `$_GET['reset']`, `$_GET['test']`, and `$_GET['panel']` read and every optional key such as `$option['before']`, `$option['desc']`, `$option['title']`, `$option['name']`, `$option['options']`, and `$option['std']` in `admin/theme-options.php` so the options page emits no undefined-key notices.

**You see.**

- [ ] A fresh site with no `git_options_setup` option renders defaults for every configured field.
- [ ] A subscriber POST to `admin.php?page=git-theme-options` receives a `wp_die` permission error and changes no option.
- [ ] A missing or invalid nonce is rejected before any write.
- [ ] An administrator save persists only known option keys and shows the saved notice.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Add `tests/test-theme-options.php` and run `wp --allow-root --path=/var/www/html eval-file /var/www/html/wp-content/themes/Git-alpha/tests/test-theme-options.php`. Assert default lookup, unknown key fallback, array sanitization, radio whitelist rejection, checkbox normalization including clearing a previously checked value, password preservation, and that a forged key is absent after save. Restore or delete the original `git_options_setup` value before the script exits so later live lanes start from a clean baseline.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk. Run an administrator option save at trunk and head. Save `pr1-regression-save.png`. Pass when both show `设置已保存。` and the saved field keeps its value.
- [ ] Lane 2. Fresh install default values appear without saving and the home page renders with the defaults. Save `pr1-defaults.png`. Pass when the first text option shows its configured default and the home page returns HTTP 200.
- [ ] Lane 3. Subscriber submits a direct POST to the options page with a valid-looking form body. Save `pr1-subscriber-denied.png`. Pass when the response is HTTP 403 or a permission error page and the stored option is unchanged.
- [ ] Lane 4. Administrator submits the form without the nonce field. Save `pr1-nonce-missing.png`. Pass when the response is `-1` or 403 and no option changes.
- [ ] Lane 5. Administrator saves every configured option type, text, number, textarea, radio, checkbox, and password. Save `pr1-types-saved.png`. Pass when every field reloads with the submitted value and password values are preserved.
- [ ] Lane 6. Administrator submits an unknown `injected_key` field alongside valid fields. Save `pr1-unknown-key.png`. Pass when the saved option array lacks `injected_key`.
- [ ] Lane 7. Administrator clicks reset. Save `pr1-reset.png`. Pass when values return to defaults and the reset notice appears.
- [ ] Lane 8. Administrator clicks SMTP test with a nonce. Save `pr1-smtp-test.png`. Pass when the page redirects with `test=true` and produces no fatal error.
- [ ] Lane 9. Search filter hides and shows option rows after a save. Save `pr1-search-filter.png`. Pass when filtering by a field label leaves the matching row visible.
- [ ] Lane 10. Debug log stays free of undefined key warnings during the option flows. Save `pr1-debug-log.png`. Pass when `debug.log` has zero `Undefined array key` lines.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Option page p95 response time, home page p95 response time, and SQL query count for each save request.
- [ ] Probe. Run the option save request ten times and the home page twenty times at trunk and head, interleaved, and read the query count from the debug log or Query Monitor.
- [ ] Baseline. Record trunk p95 response times and query count first.
- [ ] Rule. Fail when head option page or home page p95 is greater than 1.2 times trunk p95, or head query count exceeds trunk by more than two queries.

**Review gate.** The operator reviews before merge.

- [ ] Copy lane 2 and lane 3 screenshots into `/tmp/pr1-review/` and name them `pr1-defaults.png` and `pr1-subscriber-denied.png`.
- [ ] Record a 30 to 60 second video of the administrator save and subscriber denial flows. Save it as `/tmp/pr1-review/pr1-review.mp4`.
- [ ] Post the screenshots and video in chat. Stop at merge-ready and wait for the operator's click.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto current trunk after the verdict, patch-id unchanged.
- [ ] Operator squash-merges PR1 into `main`.

## 加固付费内容与支付回调 (PR2)

**Depends on.** PR0 and PR1.

**Files.**

- [ ] Edit `functions.php`.
- [ ] Edit `modules/push.php`.
- [ ] Edit `modules/lib/class-points-shortcodes.php`.
- [ ] Edit `modules/lib/Payjs.php`.
- [ ] Edit `assets/js/pay.js`.
- [ ] Edit `include/shortcode.php`.
- [ ] Edit `pages/chongzhi.php`.
- [ ] Edit `tests/setup-wp.sh`.
- [ ] Create `tests/seed-payments.php`.
- [ ] Create `tests/test-payments.php`.

**Build.**

- [ ] Add a `git_pay_orders` database table with a unique high-entropy `order_id`, order type (`paid_content`, `recharge`, or `legacy`), nullable post id, nullable user id, amount in integer cents, status (`pending`, `paid`, `failed`), access token hash, nullable `token_expires_at`, nullable `legacy_code_hash`, `expires_at`, and timestamps. Create and migrate it in a versioned `after_setup_theme` upgrade routine guarded by `git_pay_orders_db_version`, add indexes for post id, user id, order type, status, and a UNIQUE index on `(post_id, legacy_code_hash)`, and show an admin notice if creation fails.
- [ ] Define order expiry as 30 minutes from creation in `expires_at`, and token expiry as a short named TTL in `token_expires_at`. `checkpayjs` rejects expired `pending` orders. `addcode` and token reissue endpoints accept any paid order bound to the post even when the previous token has expired, issue a fresh token, and replace the previous token hash; `getcontent` is the endpoint that rejects an expired or consumed token. Add a scheduled cleanup task that marks stale `pending` orders as `failed` and records the cleaned count. If a valid signed payment callback arrives for an expired or failed-but-unpaid order with matching amount, `push.php` must still transition it to `paid` and record the late payment instead of dropping the user's money.
- [ ] Add server-side price metadata for the paid shortcodes. Persist `[pax money="..."]` as an integer cent price in a fixed post meta key and `[pay point="..."]` as a positive integer points price in a fixed post meta key on post save, with a backfill for legacy posts when the shortcode is rendered. Never read a price or point cost from `$_POST`.
- [ ] Enforce at most one `[pax]` block and one `[pay]` block per post because the existing content meta is post-scoped. If a post contains multiple blocks of the same type, skip the price meta write, show an admin warning, and reject payment for that post in `payjs_view` and `pay_buy` until the ambiguity is fixed.
- [ ] Enforce at most one `[secret]` block per post for the post-scoped `pass_content` meta. If a post contains multiple `[secret]` blocks, skip writing `pass_content`, show an admin warning, and make `pass_view` reject unlocking until the ambiguity is fixed. Do not let a later block overwrite an earlier block's content.
- [ ] Replace `git_order_id()` with a high-entropy order id generator and add helpers for order creation, order lookup by order id, order status transition, and one-time access token issuance and verification. Use a fixed format such as `G` plus 24 lowercase hex characters (25 characters, 96 bits), verify it fits Payjs `out_trade_no` length and character constraints, and retry on a database unique-key collision. Remove any dependency on the old `E20` prefix. Treat the high-entropy `order_id` as the persistent client capability stored in `localStorage`; a paid `order_id` plus matching post id may request a fresh short-lived token for `getcontent`, and issuing a new token replaces the stored hash so the previous token stops working.
- [ ] Define one AJAX response contract for the revised payment endpoints (`wp_send_json_success()` / `wp_send_json_error()` or an explicitly documented JSON shape with `ok`, `code`, `message`, optional `token`, and optional `content`) and use it consistently in `assets/js/pay.js`, `include/shortcode.php`, and `pages/chongzhi.php`. Do not mix bare `1`, `0`, and raw content responses across endpoints.
- [ ] Add a legacy compatibility path for existing `pay_log` purchases. `check_code` validates a legacy code against the stored `pay_log` value, hashes the normalized code with `hash_hmac('sha256', $code, wp_salt('auth'))`, finds or atomically creates one `order_type=legacy` row keyed by `(post_id, legacy_code_hash)`, replaces that row's access token hash, and returns the one-time access token. Handle the unique-key race with `INSERT ... ON DUPLICATE KEY UPDATE` or duplicate-key retry plus lookup so concurrent validation of the same code creates exactly one row. Different legacy codes keep independent rows and do not invalidate each other. `getcontent` requires that token instead of merely accepting a post id.
- [ ] Make `payjs_view` require a nonce, validate the post id exists and has a server-side paid-content price, reject missing or non-positive prices, whitelist the `way` parameter (`alipay` or empty/WeChat only), and create a `pending` `git_pay_orders` row with `order_type=paid_content`, the post id, the server price in cents, a high-entropy order id, and `expires_at` 30 minutes from now. If the Payjs API call fails or returns no QR/cashier URL, mark that order `failed` and return a JSON error instead of leaving a usable pending order.
- [ ] Replace the `checkpayjs` transient lookup with a `git_pay_orders` lookup that verifies the order id belongs to the requested post, has `order_type=paid_content`, is not past `expires_at` while still pending, and has `paid` status. Require a nonce and rate-limit failed attempts.
- [ ] Replace `addcode` with a server endpoint that accepts a paid `order_id` and a nonce, verifies the order is paid and belongs to the post, and returns a fresh server-generated one-time access token with a new `token_expires_at`, even when the previous token has expired. It must not write client-provided codes to `pay_log`, must reject pending, unknown, or mismatched orders, must rate-limit failed attempts by order id, post id, and IP without leaking whether the order exists, and must replace the stored token hash so the previous token becomes invalid.
- [ ] Make `getcontent` return paid content only when the request presents a valid, unexpired, unconsumed one-time token bound to that order and post. Do not allow post-id-only access. For a logged-in points purchase, let `pay_buy` return the content directly; do not add a second points-authorization branch to `getcontent`. Remove the `nopriv` exposure where a logged-in purchase endpoint is expected.
- [ ] Make `check_code` validate legacy `pay_log` codes, rate-limit failed attempts by IP and post id, and return a one-time token on success rather than a bare `1`. Update `assets/js/pay.js` to pass the returned token to `getcontent` and stop storing client-chosen email codes as payment truth.
- [ ] Make `pay_buy` require a logged-in current user and a nonce, read the server-side points price from post meta, reject non-positive or missing prices, return existing purchased content without charging again when a matching accepted purchase already exists for that user and post, and perform the new deduction in a transaction with row locking or an equivalent atomic conditional insert. Never use `$_POST['userid']` or `$_POST['point']`.
- [ ] Update the `[pay]` shortcode in `modules/lib/class-points-shortcodes.php` to stop sending client-side `point` and `userid` values, use the server-side points price metadata, and provide the nonce through localized script data or a safely encoded inline script. Keep the paid-content meta update but ensure it is not writable by anonymous request data. Guard the existing query result before accessing `->description` and use the shared payment response contract for `pay_buy`.
- [ ] Harden `modules/lib/Payjs.php` callback verification. Reject a missing or non-string `sign` before array access, compare signatures with `hash_equals()`, and keep the notify payload validation in `modules/push.php` after signature verification.
- [ ] Define the per-post password metadata field for `pass_view`, store a hashed password, allow setting it from a `[secret pass="..."]` shortcode attribute or explicit post meta, and provide an explicit fallback for legacy posts using the global `git_mp_code`. Update `include/shortcode.php` to send a nonce with `pass_view`, URL-encode the password parameter, use `hash_equals()` or `wp_check_password()` for comparison, and rate-limit failures.
- [ ] Fix the `e_secret()` cookie bypass in `include/shortcode.php` where `if ($_COOKIE['pass_ok'] = '10086')` uses assignment instead of comparison. Never trust a client-set `pass_ok` cookie. On successful `pass_view`, issue a server-signed `HttpOnly` cookie named `git_pass_<post_id_hash>`, containing URL-safe base64-encoded `post_id|expiry` and an `hash_hmac('sha256', 'post_id|expiry', wp_salt('auth'))` signature, with a documented 7-day expiry, path `COOKIEPATH`, Secure when SSL, and SameSite Lax. Verify the signature with `hash_equals()`, post binding, and expiry in `e_secret()` before rendering unlocked content; a failed, expired, or forged cookie must show the password prompt. Keep the inline JS nonce and encoded requests aligned with `pass_view`.
- [ ] Fix `pay_nologin()` paid-count display in `include/shortcode.php` so an empty `pay_log` does not produce a count of one. Count only non-empty legacy records or paid rows from `git_pay_orders`.
- [ ] Change `modules/push.php` to guard `$data`, exit immediately when `return_code` is not 1, look up `out_trade_no` in `git_pay_orders`, verify order type, amount in cents, status, and post or user binding, and perform the `pending -> paid` conditional update plus the recharge points insert inside one database transaction. Commit only after both succeed; roll back on points insert failure so a retry can complete it. Accept a valid signed payment for an expired or failed-but-unpaid order with matching amount and record it as a late paid order instead of dropping the money. Send notification mail only after commit, and have duplicate callbacks return success without inserting points or sending mail again.
- [ ] Change `pay_chongzhi` to require login and a nonce, validate an amount from the current user session between `1` and `10000` yuan, normalize to at most two decimal places and integer cents, reject non-numeric or out-of-range values, whitelist `way`, ignore client-supplied user ids, create a `git_pay_orders` recharge row with `expires_at` 30 minutes from now before calling Payjs, and keep amount units consistent between the order row and Payjs callback. If Payjs fails to create the order, mark the row `failed` and return the shared JSON error contract.
- [ ] Update `payrest` to confirm recharge completion from `git_pay_orders` paid status or the points ledger consistently with the new callback flow.
- [ ] Update `assets/js/pay.js`, `include/shortcode.php`, and `pages/chongzhi.php` to receive nonces through `wp_localize_script` or a dedicated localized script handle, pass order ids and one-time tokens through the revised endpoints, and remove client-side email-code payment truth. Preserve backward compatibility for existing `localStorage` values. Values matching the new `G` order-id format use token reissue, while older `payjs_view_id:<id>` values still validate through `check_code` as legacy codes and are upgraded without forcing a repurchase. In `pages/chongzhi.php`, send an empty/omitted `way` when Alipay is not selected instead of `undefined`.
- [ ] Update `tests/seed-payments.php` to create a `[pay point="10"]` logged-in paid post with server price metadata, a `[pax money="5"]` anonymous paid post with server price metadata, a `[secret pass="postpass"]` password-protected post with hashed per-post password metadata, a user with points, a legacy `pay_log` purchase record, Payjs test options, and a local signed Payjs callback stub. Merge only the Payjs test keys into an existing `git_options_setup` array and preserve all other theme options. Make the seed script idempotent with its own option or upsert checks so repeated `tests/setup-wp.sh` runs do not duplicate fixtures or overwrite existing test orders. Update `tests/setup-wp.sh` to run `tests/seed-payments.php` after the base seed so PR2 live lanes start with complete fixtures.

**You see.**

- [ ] An anonymous request to `getcontent` returns 403 or 0 and never returns paid content without a valid order-bound token.
- [ ] An anonymous request to `addcode` returns 403 or rejects an unpaid order and writes no post meta.
- [ ] `payjs_view` ignores a lower client-supplied `money` value and creates a pending order with the server-side price.
- [ ] An unpaid or mismatched order is rejected by `checkpayjs` and token issuance.
- [ ] A duplicate Payjs callback returns a success response and creates no second points row or second order transition.
- [ ] A user with sufficient points can buy content once; a second sequential or concurrent request does not deduct again and cannot make the balance negative. A paid content order can reissue a fresh token from its stored high-entropy order id after the prior token expired or was consumed.
- [ ] A wrong per-post password or forged cookie fails; the correct password sets a server-signed unlock cookie so a reload reveals only that post without another prompt.
- [ ] A previously purchased post with a legacy `pay_log` code receives a one-time token from `check_code` and unlocks through `getcontent`.
- [ ] The `git_pay_orders` table exists after the first request following deployment without manual SQL execution.
- [ ] A wrong per-post password fails even when a client-set `pass_ok=10086` cookie is present, and the correct per-post password or legacy global code reveals only that post.
- [ ] A Payjs callback with a missing or invalid signature is rejected before order or points changes.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Add `tests/test-payments.php` and run `wp --allow-root --path=/var/www/html eval-file /var/www/html/wp-content/themes/Git-alpha/tests/test-payments.php`. Assert table creation, order id format and uniqueness, server-side price enforcement, duplicate paid-shortcode rejection, duplicate secret-shortcode rejection, option merge preservation, way whitelist rejection, anonymous denial, nonce denial, pending-order rejection, expired-order rejection, token-expiry rejection, token reissue after old token expiry, stale pending cleanup, late paid callback acceptance, one-time token consumption, token issuance rate limiting, independent legacy `pay_log` tokens through distinct `legacy` order rows, concurrent validation of one legacy code creating exactly one row, exact post-bound points lookup, duplicate purchase no-op, duplicate order idempotency, callback transaction rollback and retry, missing and invalid Payjs signature rejection, merchant callback amount mismatch rejection, URL-safe signed per-post password cookie verification, and point balance not going negative. Clean up test orders and points or use dedicated test fixtures so PR2 live lanes keep their seeded state.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk. Populate the database with the PR2 head fixture seed once, then serve trunk theme code and head theme code for the existing paid shortcode purchase flow. Save `pr2-regression-paid-post.png`. Pass when both show the paid content after purchase.
- [ ] Lane 2. Anonymous calls `getcontent` for a paid post. Save `pr2-anon-getcontent.png`. Pass when the response is empty and HTTP status is 403 or the body is `0`.
- [ ] Lane 3. Anonymous calls `addcode` for a paid post. Save `pr2-anon-addcode.png`. Pass when the response is HTTP 403 and `pay_log` is unchanged.
- [ ] Lane 4. Logged-in user with insufficient points clicks buy. Save `pr2-insufficient-points.png`. Pass when the notice says points are insufficient and the balance is unchanged.
- [ ] Lane 5. Logged-in user purchases a `[pay]` post with enough points. Save `pr2-purchase-success.png`. Pass when the content displays, the balance decreases by the server-side price, and a later reload still shows the content through the accepted points record for that post without a new charge.
- [ ] Lane 6. Logged-in user sends a forged `userid`, `point`, `money`, and order token in the AJAX body. Save `pr2-forged-purchase.png`. Pass when the current user is charged at the server-side price and the forged values are ignored.
- [ ] Lane 7. Two concurrent buy requests from the same user, followed by a sequential repeat. Save `pr2-concurrent-buy.png`. Pass when only one deduction succeeds, the repeat returns content without charging, and the balance is not negative.
- [ ] Lane 8. Payjs callback with `return_code` equal to 0 and a callback with a mismatched amount. Save `pr2-push-failed.png`. Pass when no points are added, order status stays pending, and the rejected callback is logged.
- [ ] Lane 9. Same successful Payjs callback is sent twice, then the paid `[pax]` order reissues a token after its prior token was consumed, and an old `localStorage` legacy code still validates through `check_code`. Save `pr2-push-duplicate.png`. Pass when exactly one points row exists, the order has one paid transition, the duplicate callback exits without a write, the paid order id issues a fresh token for that same post, and the legacy code upgrades without repurchase.
- [ ] Lane 10. Password-protected shortcode page requires its own password, ignores a client-set `pass_ok=10086` cookie, accepts the legacy fallback only as explicitly configured, and rejects a post with duplicate `[secret]` blocks with an admin warning. Save `pr2-pass-view.png`. Pass when a wrong password or forged cookie fails, the correct per-post password reveals only that post, a reload keeps that post unlocked through the server-signed cookie, and duplicate blocks do not overwrite `pass_content`.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Checkout AJAX p95 response time and SQL writes per callback across the orders and points tables.
- [ ] Probe. Run twenty sequential and ten concurrent callback requests at trunk and head, interleaved, and count rows inserted into `git_pay_orders` and the points table.
- [ ] Baseline. Record trunk p95 response time and writes per successful callback first.
- [ ] Rule. Fail when head p95 is greater than 1.5 times trunk p95 or duplicate callbacks create more than one order transition or more than one points row.

**Review gate.** The operator reviews before merge.

- [ ] Copy lane 5 and lane 7 screenshots into `/tmp/pr2-review/` and name them `pr2-purchase-success.png` and `pr2-concurrent-buy.png`.
- [ ] Record a 30 to 60 second video of the purchase, forged request, and duplicate callback flows. Save it as `/tmp/pr2-review/pr2-review.mp4`.
- [ ] Post the screenshots and video in chat. Stop at merge-ready and wait for the operator's click.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto its base branch after the verdict, patch-id unchanged.
- [ ] Owner stacks PR2 on `main`, with PR3 through PR5 stacked above it and landed bottom-up into `main`.

## 重做微信登录为公众号消息验证码登录 (PR3)

**Depends on.** `main` after PR2 merges.

**Files.**

- [ ] Edit `include/server.php`.
- [ ] Edit `modules/excerpt.php`.
- [ ] Edit `functions.php`.
- [ ] Edit `pages/weauth.php`.
- [ ] Edit `include/avatar.php`.
- [ ] Edit `admin/options-config.php`.
- [ ] Edit `tests/setup-wp.sh`.
- [ ] Create `docs/weauth-protocol-findings.md`.
- [ ] Create `tests/fixtures/weauth-callback.json`.
- [ ] Create `tests/seed-weauth.php`.
- [ ] Create `tests/test-weauth.php`.

**Build.**

- [ ] Before changing login behavior, confirm a WeChat test account or personal subscription account is available with a server Token that the operator can configure, plus a public HTTPS callback URL through an operator-approved tunnel. The personal subscription account lacks the parameterized QR permission, so the supported flow is the message-code login flow. If the operator has not scheduled the scan, stop PR3 and record the blocker in `docs/weauth-protocol-findings.md`. Install `cloudflared` into `/home/opencode/.local/bin` if missing, start the local Docker stack, expose port `8080`, update the test site `home` and `siteurl` to the tunnel URL, and restore both after capture. Use an operator-approved fallback HTTPS tunnel when quick tunnel provisioning is rate-limited. The live `www.mychangee.com` certificate is not a substitute for the local PR3 logging build.
- [ ] Add staging-only logging in the WeChat callback handler and login-session creation path that records the request method, query keys, post keys, referer, user agent, remote address, XML field names, and signature verification result without cookies, secrets, or real openid values. Run the real WeChat server URL verification GET and two real text-message callbacks through a test account, replay a valid signed callback, change the signature, change XML fields, send a stale timestamp, and repeat a message with the same `MsgId`. Record the observed protocol, source addresses, signature status, plaintext mode behavior, and replay result in `docs/weauth-protocol-findings.md`, save a redacted fixture to `tests/fixtures/weauth-callback.json`, and remove the temporary logging before commit.
- [ ] Replace the WeAuth provider path in `include/server.php` with a self-hosted WeChat official-account callback for personal subscription accounts and test accounts. Remove the `wa.isdot.net` QR fetch, the 3-character `sk` token, the GET `user` and `sk` callback branch, and the old transient key scheme. Do not call external WeChat APIs for the login flow; passive XML replies and message events are sufficient.
- [ ] Register the callback URL at `/weauth-callback/` and process it before template rendering. Verify the WeChat `signature`, `timestamp`, and `nonce` with the configured server Token using sorted SHA1 and `hash_equals()`, reject missing or invalid values, reject timestamp skew over 300 seconds, rate-limit invalid callbacks by IP, and answer the GET verification request with the raw `echostr` only after signature verification succeeds. Deduplicate `MsgId` values with a transient replay cache.
- [ ] Parse callback POST XML with `LIBXML_NONET`, reject malformed or missing XML, require `MsgType` equal to `text`, require a non-empty `FromUserName` openid, normalize the `Content` login code, and ignore other events or messages without changing state. On a valid code match, bind the openid to the pending login session, mark that session verified, consume the code, and reply with a passive success XML response within the WeChat five-second limit.
- [ ] Add a theme option `git_weauth_mp_token` of type `password` in `admin/options-config.php` for the official-account server Token and reuse the existing `git_mp_qr` option for the static official-account QR image. Show an admin notice when WeAuth is enabled but the QR image or Token is missing. Do not store AppID or AppSecret in the theme because the login flow does not call WeChat APIs.
- [ ] Replace the login page state with a server-created login session. Generate a 32-hex browser ticket stored in an HttpOnly SameSite Lax cookie, store its hash in a transient with a 300-second TTL, and generate an 8-character uppercase alphanumeric one-time code with at least 40 bits of entropy mapped to the session hash. On page load or explicit refresh, replace the old session and code, rate-limit session creation by IP, and render the static `git_mp_qr` image with the current code. Never read a code or user id from request data as login truth.
- [ ] Change `weauth_check` to require the session cookie and request nonce, return only status `0` or `1`, and never echo the login ticket, code, openid, or user id. Change `weauth_oauth_login` to require the one-time browser ticket cookie plus request nonce, validate the verified pending session, consume the session once, and set the WordPress auth cookie only after that check. Do not accept an `email` parameter in `weauth_oauth_login`.
- [ ] Replace the WeAuth account lookup and creation logic. Fix the `meta_key` query spacing, look up users by exact `wx_openid` meta, create a unique username from a hash of the openid, check `wp_insert_user()` for errors before writing user meta, and store the message sender openid. Because official-account message events do not provide nickname or avatar, use a generated display name and default avatar instead of trying to save WeChat nickname or avatar values.
- [ ] Remove the old avatar mutation from the WeChat login path. Normalize `simple_local_avatar` to always store an array with a `full` key, and update `include/avatar.php` to handle both legacy string values and the normalized array. Apply the PR3-owned PHP 8 fixes in `include/avatar.php` and `include/server.php`, covering the `get_avatar` parameter order, `baidu_record($post_id = null)` signature, and the `is_array($result)` guard before `array_key_exists`.
- [ ] Add `weauth_bind_email_request` as a logged-in AJAX endpoint that requires a nonce, validates and sanitizes the submitted email, rejects an email already owned by another account, applies per-user and per-IP rate limits, stores a hashed random 32-byte token with a 30-minute expiry, and sends a verification link to the submitted address without changing `user_email`.
- [ ] Add `weauth_bind_email_confirm` as an explicit confirmation handler on the WeAuth page. It validates the user id, hashed token, and expiry with `hash_equals()`, rechecks email ownership, updates `user_email` with `wp_update_user()`, sets `git_email_verified` to `1`, and deletes the pending token after one successful use. Accept confirmation from the email link in any browser session, redirect to the WeAuth page with a stable result state, and leave the old email and token unchanged for expired, invalid, or reused links.
- [ ] Move the optional email binding prompt after WordPress login completes. Use `git_email_verified` as the prompt source of truth, remove the client-readable `bind` cookie as login state, keep the `以后再说` path working without blocking login, and show pending, sent, verified, and error states in `pages/weauth.php`.
- [ ] Update `pages/weauth.php` to display the static official-account QR image and generated login code, poll `weauth_check` with the session cookie and nonce, call `weauth_oauth_login` with the nonce after the poll reports ready, and remove all token echoing and `console.log` token output. Send binding requests through the new nonce-protected endpoint and render verification-pending, sent, and error states.
- [ ] Update `tests/seed-weauth.php` to create the `weauth` page with `_wp_page_template` set to `pages/weauth.php`, enable `git_weauth_oauth`, disable forced login, set `git_weauth_mp_token` to a deterministic test Token, configure a deterministic static QR fixture in `git_mp_qr`, load deterministic callback values from `tests/fixtures/weauth-callback.json`, and preserve existing theme options. Make the seed idempotent and avoid duplicating fixtures or overwriting existing users or orders.
- [ ] Update `tests/setup-wp.sh` to run `tests/seed-weauth.php` after the base seed and payment seed. Keep the existing setup log contract.
- [ ] Remove the old `bind_email_check`, old `weauth_qr_gen`, old `get_weauth_qr`, and old WeAuth page JS paths that depend on the dead third-party service. Keep the `git_weauth_oauth` login button and forced-login redirect behavior working with the new page.

**You see.**

- [ ] `docs/weauth-protocol-findings.md` contains the observed official-account callback method, parameters, source addresses, signature status, plaintext mode behavior, and replay result from the public HTTPS test site or tunnel, with no real openid or secrets.
- [ ] A generated login session uses a 32-hex browser ticket and an 8-character uppercase alphanumeric login code, both stored hashed with a 300-second TTL.
- [ ] A forged signature, missing signature, stale timestamp, malformed XML, blank openid, wrong code, or replayed `MsgId` fails without creating or modifying a user and without setting an auth cookie.
- [ ] A valid text-message callback for a new openid creates one WordPress user with `wx_openid`, a generated username, and a default avatar. A second login with the same openid reuses the same account.
- [ ] A reused login ticket, wrong session cookie, or forged nonce fails to set an auth cookie.
- [ ] Requesting email binding sends a verification mail while the stored `user_email` remains unchanged until the link is clicked.
- [ ] Clicking a valid verification link updates `user_email`, sets `git_email_verified` to `1`, and removes the pending token. An expired, invalid, or reused link leaves both unchanged and keeps the verified email.
- [ ] The old third-party WeAuth callback no longer authenticates from GET `user` and `sk` values, and no client-set `bind` cookie controls the binding prompt.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Add `tests/test-weauth.php` and run `wp eval-file tests/test-weauth.php`. Assert ticket and code shape and entropy, transient hash key consistency, GET and POST signature verification, missing and invalid signature rejection, stale timestamp rejection, malformed XML rejection, blank openid rejection, the signed callback fixture in `tests/fixtures/weauth-callback.json`, `MsgId` replay rejection, one-time code consumption, openid lookup reuse, one-time ticket deletion and wrong-session rejection, pending email token expiry, valid confirmation, duplicate email rejection, reused confirmation rejection, binding request rate limits, old WeAuth GET-callback rejection, and seed option merge preservation. Clean up test users, user meta, and transients so PR3 live lanes keep their seeded state.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk. Open the WeAuth page at trunk and head. Save `pr3-regression-login.png`. Pass when both pages return HTTP 200 without a fatal error, trunk still renders the legacy login entry, and head renders the static official-account QR image and a generated login code.
- [ ] Lane 2. Request a new login session at head and poll `weauth_check` before any callback. Save `pr3-token-poll.png`. Pass when the displayed code is 8 uppercase alphanumeric characters and the poll body is `0` or `1` only.
- [ ] Lane 3. Submit forged callbacks with an unknown signature and with tampered XML against a pending session. Save `pr3-forged-callback.png`. Pass when no user is created or modified, no auth cookie is set, and the pending session stays pending.
- [ ] Lane 4. Complete a valid signed text-message callback for a new openid using the current code, poll until ready, and finish `weauth_oauth_login`. Save `pr3-first-login.png`. Pass when one new user is created with `wx_openid`, the generated username, and the default avatar, and the browser is logged in.
- [ ] Lane 5. Complete a second valid signed callback for the same openid using a new login session. Save `pr3-second-login.png`. Pass when the user list shows one user for that openid and the second login reuses the same account.
- [ ] Lane 6. Call `weauth_oauth_login` again with a reused browser ticket and with a mismatched session cookie. Save `pr3-reused-ticket.png`. Pass when neither call returns an auth cookie or changes the logged-in user.
- [ ] Lane 7. A logged-in user requests email binding with a new address. Save `pr3-bind-request.png`. Pass when the mail log contains a verification link to that address and `user_email` is still unchanged.
- [ ] Lane 8. Click the valid verification link from the mail log. Save `pr3-email-verified.png`. Pass when `user_email` matches the new address, `git_email_verified` is `1`, and the pending token is gone.
- [ ] Lane 9. Reuse the verification link and try an expired token. Save `pr3-email-reuse.png`. Pass when both attempts fail and `user_email` keeps its verified value.
- [ ] Lane 10. Run the callback, poll, binding, and confirmation flows and inspect `debug.log`. Save `pr3-debug-log.png`. Pass when `debug.log` has zero `Undefined array key` lines from WeAuth paths and zero fatal errors.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Login page render p95 response time, signed callback response p95, and email bind request p95.
- [ ] Probe. Run ten login page renders at trunk and head interleaved, ten signed text-message callbacks at head, and ten email bind requests at head, with the test mail capture enabled and no external WeChat API calls.
- [ ] Baseline. Record trunk login page render p95 first and record the local mail capture baseline.
- [ ] Rule. Fail when head login page render p95 exceeds trunk p95 by more than 200 milliseconds, callback completion exceeds five seconds, or email bind request p95 exceeds two seconds. Fail when duplicate callbacks consume a code or create more than one login session result.

**Review gate.** The operator reviews before merge.

- [ ] Copy lane 4 and lane 8 screenshots into `/tmp/pr3-review/` and name them `pr3-first-login.png` and `pr3-email-verified.png`.
- [ ] Record a 30 to 60 second video of the QR login, reused ticket, email bind request, and email confirmation flows. Save it as `/tmp/pr3-review/pr3-review.mp4`.
- [ ] Post the screenshots and video in chat. Stop at merge-ready and wait for the operator's click.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto `main` after the verdict, patch-id unchanged.
- [ ] Owner opens PR3 against `main`.

## 修复账号输入边界、PHP 8 警告与 SQL 拼接 (PR4)

**Depends on.** `main` after PR3 merges.

**Files.**

- [ ] Edit `include/user.php`.
- [ ] Edit `include/email.php`.
- [ ] Edit `include/server.php`.
- [ ] Edit `functions.php`.
- [ ] Edit `modules/lib/class-points.php`.
- [ ] Edit `modules/lib/class-points-admin.php`.
- [ ] Edit `modules/lib/class-points-shortcodes.php`.
- [ ] Edit `modules/lib/Payjs.php`.
- [ ] Edit `include/seo.php`.
- [ ] Edit `single.php`.
- [ ] Edit `pages/sitemap.php`.
- [ ] Edit `comments.php`.
- [ ] Edit `admin/theme-widgets.php`.
- [ ] Edit `admin/theme-metabox.php`.
- [ ] Edit `admin/options-config.php`.
- [ ] Edit `tests/setup-wp.sh`.
- [ ] Create `tests/seed-hardening.php`.
- [ ] Create `tests/test-hardening.php`.

**Build.**

- [ ] Replace the hidden-field login captcha with a server-side transient answer keyed by a signed hidden challenge token. On GET `login_form` and `register_form`, generate a random 16-byte `challenge_id`, store the question, answer, form type, and expiry in a 10-minute transient keyed by the hashed challenge id, and render hidden `challenge_id` plus `challenge_sig` fields where `challenge_sig` is `hash_hmac('sha256', challenge_id . '|' . form_type, wp_salt('auth'))`. Verify the hidden signature and transient only on POST requests in `login_form_login` and `register_post` before `wp_signon` or registration proceeds, consume the challenge once on failure or success, and reject forged `num1`, `num2`, or `sum` fields without trusting any client-supplied operand. For login rejection use a safe `wp_die()` only on POST after the safe lookup, and for registration rejection add a `WP_Error` to the `$errors` object through the three-argument `register_post` hook instead of calling `wp_die()` so the form can display the error. Keep multiple open login or register tabs usable because each form carries its own challenge token instead of overwriting a single browser cookie. Rate-limit failed captcha validations by IP with the low-level `git_pay_rate_is_limited()` and `git_pay_rate_hit()` helpers, never `git_pay_rate_guard()` because it emits a JSON response unsuitable for normal login and registration pages. The GET login and registration pages must render normally when captcha is enabled, unlike the legacy `login_form_login` hook that currently runs on GET.
- [ ] Replace the `X-Forwarded-For` and `ips.txt` registration limit with `$_SERVER['REMOTE_ADDR']` and a per-IP counter stored in the database. Use a single atomic conditional SQL reservation keyed by a hash of the real remote address inside `registration_errors` so concurrent requests cannot both pass the limit, release or roll back the reservation when registration fails, and expose a small reset helper used by live-lane fixtures.
- [ ] Remove plaintext passwords from `git_register_mail` and `git_login_failed_notify`, and guard every direct `$_POST`, `$_REQUEST`, and server-array read in `include/user.php` and `include/email.php`, including registration extras, reset-password message, media-library query guards, login-failed notifications, and comment newsletter fields. Preserve `git_register_extra_fields()` setting the submitted password when the custom registration password fields are present, while guarding missing fields, and verify registration with that password still allows login. Replace missing values with safe defaults so normal login and registration flows do not emit warnings.
- [ ] Move the `comment_mail_notify` column check and `ALTER TABLE` out of `comment_mail_notify()` into a versioned `after_setup_theme` upgrade routine guarded by an option version. Keep the routine active for existing sites even when the mail notification option is off, use `$wpdb->prepare()` for the per-comment flag update, and guard missing parent comments before reading `comment_mail_notify`.
- [ ] Enable SSL peer and host verification, a bounded connect timeout, and the existing total timeout in the `curl_post()` helper. Add an error fallback in `custom_login_head()` in `include/server.php` so a failed Bing response uses the existing cache or a static fallback image instead of emitting warnings on the login page. Keep the PR4 change limited to response guarding and leave the background migration to PR5.
- [ ] Repair `git_registration_redirect` for WordPress 7.2 instead of relying on the unreachable success-path `registration_redirect` filter. Use `register_post` to mark a pending registration request, `user_register` to capture the new user id, and a `wp_redirect` filter that only intercepts the `wp-login.php?checkemail=registered` redirect during that request. Resolve all branches without undefined `$user_id`, including home, `get_author_posts_url($user_id)` for the author branch, `admin_url('profile.php')` for the profile branch, and `git_redirect_customurl` validated with `wp_validate_redirect(git_get_option('git_register_redirect_url'), home_url('/'))`. Clear the pending request state after one redirect, keep unrelated redirect locations unchanged, and remove the old `add_filter('registration_redirect', ...)` hook. Limit this feature to the standard WordPress `register_new_user()` path and document that third-party registration plugins are out of scope.
- [ ] Use `hash_equals()` for `git_login_protection()` after a safe query-key lookup. Reject a missing or wrong key with `wp_die()` instead of returning early or bypassing the gate. Keep the protection inactive when `git_admin` is not enabled and avoid direct undefined `$_GET` reads.
- [ ] Port the actual PHP 8 fixes present in the `Git-alpha-tmp/Git-alpha-12.4.1` snapshot for PR4-owned files, covering the `functions.php` breadcrumb category guards and taxonomy meta array guards, the `single.php` category guard, the `include/seo.php` excerpt scope and `$case` initialization, the `pages/sitemap.php` `wp_page_menu()` argument removal, the `comments.php` `$comment_i` initialization, and the `admin/theme-widgets.php` title fallback and output initialization. Treat the external snapshot path as a local reference only and port the guards directly so tests do not depend on it. Files where the snapshot matches current code, including `include/user.php`, `include/email.php`, `modules/lib/class-points.php`, `modules/lib/class-points-admin.php`, and `admin/theme-metabox.php`, still receive manual guards. Keep `git_register_extra_fields` compatible with the temporary remove and re-add in PR3's `git_weauth_ensure_user()`.
- [ ] Remove `error_reporting(E_ALL ^ E_NOTICE)` from `admin/theme-metabox.php`, initialize or guard undefined metabox values, and initialize widget defaults in `admin/theme-widgets.php`. Do not rely on `admin/theme-widgets.php` retaining an `error_reporting` line because the current file no longer has one; guard the actual `$title` fallback and `$output = $before_widget` initialization instead. Load the admin options and widget screens after removing the suppression and add guards for any additional warnings exposed in PR4-owned files. If warnings originate outside the PR4 boundary, record the scope expansion instead of reintroducing error suppression.
- [ ] Add live-lane fixture setup in `tests/seed-hardening.php` to enable the welcome email and login failure notification options, configure deterministic captcha and IP-limit toggles, preserve existing theme options, and provide reset helpers for the IP counter and captcha state. Update `tests/setup-wp.sh` to run `tests/seed-hardening.php` after the existing seeds. Lane 1 must run with captcha and IP limit disabled so trunk can render and submit its legacy login and registration pages; lanes 2 through 6 enable those options through the fixture helpers before their flows, and the lane script resets all toggles and counters after lane 6 and at the end of the run. Make the seed idempotent.
- [ ] Convert direct SQL interpolation in the points classes, points admin search, points shortcode, `git_page_id`, and `git_check` to `$wpdb->prepare()`, cast numeric ids and limits, and whitelist order and orderby fields. Add a `meta_key` constraint for `_wp_page_template` in `git_page_id` and return `0` when no row exists. Audit `git_page_id()` callers inside the PR4 file boundary and replace `get_permalink(0)` or missing-page usage with a home fallback or skip link. Record callers outside the boundary, including `header.php`, `pages/topics.php`, and `include/shortcode.php`, as follow-up work rather than expanding PR4 silently. Remove the unused `git_check()` helper if no callers remain after PR2, or convert it to a prepared `$wpdb->get_col()` call with an explicit return contract. Update the points admin order search away from the removed `E20` prefix when matching order ids.
- [ ] Escape dynamic values at output boundaries in `functions.php`, `single.php`, `pages/sitemap.php`, `comments.php`, and theme widget markup with `esc_html`, `esc_attr`, and `esc_url` while keeping intentional HTML option outputs unchanged. Update the IP registration option description in `admin/options-config.php` because the limit no longer writes `ips.txt`.
- [ ] Remove `CURLOPT_PROTOCOLS` from `modules/lib/Payjs.php`, validate that the configured API URL scheme is `https` because `CURLOPT_PROTOCOLS_STR` is unavailable in PHP 8.2 in this container, and reject a non-https or invalid API URL with an `InvalidArgumentException` before opening the curl handle. Enable SSL peer and host verification with host verification level 2, set a bounded timeout, and keep the signed request payload intact. Have `git_payjs_instance()` catch `InvalidArgumentException` and return a `WP_Error`; have `git_payjs_call()`, `payjs_view()`, and `pay_chongzhi()` reject a `WP_Error` and convert it to the shared JSON error contract instead of fataling the request. Ensure the Payjs request path is testable against a loopback self-signed HTTPS stub that the unit test starts locally.

**You see.**

- [ ] A forged captcha hidden field cannot log in; only the server-issued answer passes, and the answer transient is consumed once.
- [ ] Re-registering from a different `X-Forwarded-For` header still counts against the real remote address, and the IP counter can be reset only by the explicit fixture helper.
- [ ] Registration and failed-login emails contain no plaintext password and no undefined local form fields.
- [ ] The comment mail notification column is installed by the versioned upgrade routine, and comment posting no longer runs schema checks.
- [ ] Every edited PHP file reports `No syntax errors detected` under PHP 8.2 lint.
- [ ] The seeded smoke pages and admin options page produce zero PHP warnings and zero fatal errors in `debug.log`.
- [ ] The Payjs request rejects an untrusted self-signed HTTPS stub and keeps a bounded timeout.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Add `tests/test-hardening.php` and run `wp eval-file tests/test-hardening.php`. Assert GET login and registration pages render with captcha enabled without `wp_die`, signed hidden challenge token and transient validation, multiple concurrent form challenges, failed captcha rate limiting using the low-level helpers, registration captcha errors returning a form `WP_Error` instead of `wp_die`, server captcha answer acceptance, rejection, one-time consumption, and forged hidden-field rejection, IP limit counting against the real remote address with a spoofed `X-Forwarded-For` header and reset after the fixture helper, `git_page_id` returning `0` for missing and injected slugs and PR4-boundary callers handling the missing-page case, `$wpdb->prepare()`-based query handling rejecting an injection string through the converted point and page lookups, quote-containing dynamic values escaped in the edited widget and single output paths, all four registration redirect branches with unrelated redirects unchanged and post-redirect cleanup, custom registration password login compatibility, comment mail notification migration and prepared update behavior, and the Payjs request rejecting a locally started self-signed HTTPS stub, rejecting a non-https API URL with `InvalidArgumentException`, and keeping a bounded timeout. Clean up test users, options, counters, and the temporary stub process so PR4 live lanes keep their seeded state. Also run `tests/test-weauth.php` and `tests/test-payments.php` as regressions to confirm registration-hook compatibility and payment behavior.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk with captcha and IP limit disabled. Run registration and login at trunk and head with valid credentials. Save `pr4-regression-login.png`. Pass when both reach the dashboard. Clear `debug.log` after the trunk run.
- [ ] Lane 2. Enable captcha through the fixture helper, then submit a login with a forged hidden captcha answer. Save `pr4-captcha-forged.png`. Pass when login is rejected.
- [ ] Lane 3. Submit a login with the server-issued captcha answer. Save `pr4-captcha-valid.png`. Pass when login succeeds.
- [ ] Lane 4. Enable the IP registration limit through the fixture helper and reset its counter, then register from two requests with different `X-Forwarded-For` headers and the same remote address. Save `pr4-ip-limit.png`. Pass when the second registration is blocked.
- [ ] Lane 5. With captcha disabled after the earlier captcha lanes and welcome email enabled, complete registration and inspect the mail log. Save `pr4-register-mail.png`. Pass when the mail body contains no submitted password.
- [ ] Lane 6. Fail login with notifications enabled and inspect the mail log. Save `pr4-failed-login-mail.png`. Pass when the mail contains no password.
- [ ] Lane 7. Visit a post with categories and a post without categories. Save `pr4-breadcrumb.png`. Pass when both render without fatal errors.
- [ ] Lane 8. Open the sitemap page and the comments template. Save `pr4-sitemap-comments.png`. Pass when both return HTTP 200 and show content.
- [ ] Lane 9. Run PHP 8.2 lint over all theme PHP files. Save `pr4-php-lint.png`. Pass when every file reports `No syntax errors detected`.
- [ ] Lane 10. Visit the home, single, search, and admin options pages and inspect `debug.log`. Save `pr4-debug-log.png`. Pass when there are zero `PHP Warning` and `PHP Fatal error` lines.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Page render p95 response time and SQL query count per request.
- [ ] Probe. Run the five-page smoke crawl at trunk and head interleaved, and read SQL query counts from the MySQL general log or a temporary `SAVEQUERIES` harness rather than expecting query counts in `debug.log`. Clear the IP fixture counter before each measured flow.
- [ ] Baseline. Record trunk p95 and median query count first.
- [ ] Rule. Fail when head p95 exceeds 1.2 times trunk p95 or average query count exceeds trunk by more than one query.

**Review gate.** The operator reviews before merge.

- [ ] Copy lane 3 and lane 4 screenshots into `/tmp/pr4-review/` and name them `pr4-captcha-valid.png` and `pr4-ip-limit.png`.
- [ ] Record a 30 to 60 second video of the captcha, IP limit, and email privacy flows. Save it as `/tmp/pr4-review/pr4-review.mp4`.
- [ ] Post the screenshots and video in chat. Stop at merge-ready and wait for the operator's click.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto `main` after the verdict, patch-id unchanged.
- [ ] Owner opens PR4 against `main`.

## 将阻塞外部请求改为后台任务并修复热点查询和前端资源 (PR5)

**Depends on.** `main` after PR4 merges.

**Files.**

- [ ] Edit `include/server.php`.
- [ ] Edit `functions.php`.
- [ ] Edit `include/optimization.php`.
- [ ] Edit `include/user.php`.
- [ ] Edit `include/avatar.php`.
- [ ] Edit `include/seo.php`.
- [ ] Edit `modules/updates.php`.
- [ ] Edit `header.php`.
- [ ] Edit `footer.php`.
- [ ] Edit `single.php`.
- [ ] Edit `pages/weauth.php`.
- [ ] Edit `pages/chongzhi.php`.
- [ ] Edit `pages/topics.php`.
- [ ] Edit `include/shortcode.php`.
- [ ] Edit `tests/mu-plugins/test-capture.php`.
- [ ] Edit `tests/setup-wp.sh`.
- [ ] Create `assets/vendor/**`.
- [ ] Create `tests/seed-performance.php`.
- [ ] Create `tests/test-performance.php`.

**Build.**

- [ ] Add a helper that schedules single events with `wp_schedule_single_event` and dispatches asynchronous callbacks for Weibo sync, Baidu submit, Baidu record checks, and ServerChan pushes with five second HTTP timeouts and retry metadata. Use the WordPress HTTP API for these callbacks so `pre_http_request` test stubs intercept them, schedule unique event keys with an initial timestamp of `time()` so `wp cron event run --due-now` can claim the first attempt immediately, and never execute the callback synchronously during publish or comment requests. Use future timestamps only for retry attempts, and make the scheduling helper itself perform no outbound HTTP. Deduplicate pending events with a deterministic `<job>:<object_id>` event key and one post or comment meta record containing `event_key`, `status`, `attempts`, `last_error`, and `next_retry`. Before scheduling, skip when `wp_next_scheduled()` or a pending meta lock exists. Claim the pending lock atomically with `add_post_meta($id, $key, $value, true)` or an equivalent unique insert, never with a read-then-write check that two concurrent requests can both pass. Clear the lock on success or after the final retry, and schedule retries with the same meta key. Retry a failed job at most three times with a 60-second initial backoff capped at 15 minutes, clear retry metadata on success, and keep each retry event keyed so a repeated hook cannot duplicate work. Do not call `spawn_cron()` manually, and record the container's WP-Cron mode in verification so both automatic loopback and `DISABLE_WP_CRON` behavior are understood.
- [ ] Remove synchronous remote calls from `single.php`, `post_to_sina_weibo`, `Git_Baidu_Submit`, and `sc_send`; keep the WeChat official-account message flow free of external API calls and read only cached post meta during page rendering. Schedule the async work from the existing publish and comment hooks and read only cached Baidu record meta in `single.php` so page rendering never waits on an external host. Make `baidu_record()` itself read only the cached `baidu_record` meta and schedule `baidu_check()` through the async helper when the cache is missing, so neither the helper nor the template performs HTTP.
- [ ] Make the `git_external_posts` shortcode in `include/shortcode.php` read cached link metadata keyed by URL and schedule the remote title and description fetch through the async helper with the five-second timeout; never call `curl_post()` or `get_meta_tags()` on that URL during content rendering. Use a URL-hash transient key with a bounded TTL storing `title`, `description`, and `fetched_at`, render cached or neutral fallback metadata with the existing markup and escaped values, schedule one deduped fetch per URL, and let a stale cache entry remain readable if the fetch fails. Use one parsing helper for the async worker so title and description extraction match the previous `curl_post()` plus `get_meta_tags()` behavior as closely as possible.
- [ ] Limit `modules/updates.php` to a five second timeout and run its check only on cron or a rate-limited admin request, not on every transient write. Remove the automatic `pre_set_site_transient_update_themes` filter registration, replace the check with a scheduled event or rate-limited `admin_init` path, keep `injectUpdate` reading the cached option, preserve the checker option key `external_theme_updates-Git-alpha`, and record the last check time in a dedicated option such as `git_theme_update_last_check` so admin screens never block on a remote update request. Provide a deterministic forced-check trigger for Lane 4, such as a documented admin query protected by `manage_options` and a nonce, or an option flag consumed only by a rate-limited admin request, and expose a matching fixture toggle from `tests/seed-performance.php`. Ensure the `ThemeUpdateChecker` metadata URL configured in `functions.php` resolves through the shared HTTP stub during lanes, and make the forced check either schedule its request or finish under the five-second timeout without blocking the screen longer than that. The forced check must write an observable last-check timestamp or result option so lanes can prove the check ran, and the themes screen must not perform a direct remote request.
- [ ] Move the Bing login background fetch in `custom_login_head()` out of the login request into a cached background task with a bounded timeout and fallback image. The login head only reads the cached `Bing_img` value or the static fallback and schedules the background event when the cache is empty; the background worker uses the WordPress HTTP API with a five second timeout and updates the cache only on a valid response. Use one dedupe key so concurrent login views do not queue duplicate Bing fetches, preserve any existing cached or fallback value when the response is invalid, and have `tests/seed-performance.php` pre-populate `Bing_img` for lanes that are not testing the background refresh while the shared stub covers the Bing URL. Unit tests must cover cache miss scheduling one event, cache hit scheduling none, and invalid responses leaving the cached value unchanged.
- [ ] Batch user points and comment counts in the admin users list into grouped queries or a cached option keyed by user id. Capture the current user-list page ids from the `$wp_list_table->items` array of the active `WP_Users_List_Table` during column rendering, with a fallback to the prepared list-table query args, preserving WordPress search and pagination. Do not run a second `WP_User_Query` that can diverge from the displayed page, and prefetch one grouped map so both `points` and `comments` columns read it instead of issuing per-user queries. Both columns must issue no per-user SQL and default to zero for users without rows. Compute accepted points with one grouped query matching `Points::get_user_total_points()` status semantics and approved comment counts with one grouped query matching the existing `get_comments()` status semantics; verify displayed values equal per-user queries for the seeded page. Prefer the per-request map without a persistent cache; if a cache is added, include explicit invalidation on user and comment changes so PR5 does not need to edit points classes outside its boundary.
- [ ] Key the comment author count transient by a normalized lowercase commenter email hash instead of the shared `author_count` key, and replace the interpolated email in the count SQL with `$wpdb->prepare()` while preserving the existing VIP threshold output.
- [ ] Move the three `update_option` calls in `git_attachment_display_settings` off `after_setup_theme` into a versioned one-time upgrade routine guarded by an option version, so existing sites apply it once without writing on every request.
- [ ] Fix the `wp_compress_html` loop bound, initialize the output buffer, and make the feature opt-in with a size guard. Skip admin, AJAX, REST, and feed requests, process only buffers above a 4096-byte minimum size, and keep the inline compression marker behavior unchanged.
- [ ] Quote tag names before all regex passes in `tag_link`, keep the `$case` fix from PR4 intact, and limit the filter to front-end content by skipping admin, AJAX, REST, and feed contexts while preserving the existing content HTML.
- [ ] Add a cache version to the widget cache key in `include/optimization.php` and bump it on `save_post`, `comment_post`, and `wp_set_comment_status`, using one version option or transient so every widget cache key changes together on content changes.
- [ ] Add live-lane fixture setup in `tests/seed-performance.php` to create twenty users including two author accounts with published posts and comments, enable the sidebar widget cache with a cached sidebar widget that does not set the `wc_cache` exclusion and enable the external sync options plus `git_compress` and `git_autolink_b` with seeded tags so the compression and autolink paths run in the live compare, and write deterministic delayed local HTTP stub definitions to the shared mail volume path `/var/www/mail/wordpress-http-stubs.json` covering Weibo, Baidu submit, Baidu record, ServerChan, the theme update metadata URL, and the Bing background image URL, with activation and restore helpers so lanes enable delayed responses only for their own flow and restore the base stubs afterward. The base stub file carries an `active` flag that is false by default, and `tests/mu-plugins/test-capture.php` ignores shared stubs unless that flag is true. Update `tests/mu-plugins/test-capture.php` to prefer that shared file when present while keeping its existing path fallback and delayed response support, update `tests/setup-wp.sh` to run `tests/seed-performance.php` after the existing seeds, and keep `tests/test-performance.php` limited to unit assertions so the seed is idempotent and does not overwrite existing test data. Use a dedicated option and slug prefix for seeded users, posts, widgets, and options so reruns update instead of duplicating them. Assert in unit tests that both containers can read and write the shared stub path, that restore helpers remove delayed stubs, and that the old `/tmp/wordpress-http-stubs.json` fallback still works.
- [ ] Audit the PR5-boundary `git_page_id()` callers in `header.php`, `include/shortcode.php`, and `pages/topics.php` and replace direct `get_permalink(git_page_id(...))` usage with `git_page_url()` fallbacks that preserve existing links when pages exist and avoid empty links when pages are missing.
- [ ] Self-host the front-end scripts and styles currently loaded from `cdn.bootcss.com` and jsDelivr under `assets/vendor/`, remove or remap the default `git_jqcdn_upai` remote jQuery branch in `functions.php` to the local copy, replace the dynamically appended jsDelivr share script in `footer.php` with a local versioned copy, register assets through `wp_enqueue_scripts`, and version them with `filemtime()` or the theme version. Cover every current external front-end reference, including `header.php` html5shiv, `single.php`, `pages/chongzhi.php`, `include/shortcode.php`, `footer.php` snowfall and share script, and `functions.php` jQuery CDN fallback, and keep local copies in `assets/vendor/**` without runtime network fallbacks. Record each vendored asset source URL, upstream version, license, SHA-256 checksum, and retrieval date in `assets/vendor/MANIFEST.md` so maintainers can audit provenance. If an upstream host is unavailable, use a licensed copy from an existing repository or package registry rather than replacing files with fabricated content.
- [ ] Replace the random avatar jsDelivr URL in `include/avatar.php` with a checked-in local avatar set under `assets/vendor/avatars/` selected deterministically from a hash of the commenter identity or user id, preserving the existing `<img class="avatar rand_avatar photo">` markup, exact DOM attributes, and filter signature so avatar layout and spacing do not shift. Keep the `git_avatar_qn` Gravatar mirror as a documented avatar-service exception in the external request report.
- [ ] Remove unused `get_Yunluo_Notice` if no template or hook references it remains after the async migration. Confirm the reference search is empty in PR5-owned files and record the removal in the verification notes.

**You see.**

- [ ] Publishing a post returns without waiting for Weibo or Baidu external responses.
- [ ] Comment submission returns without waiting for ServerChan.
- [ ] The admin updates check no longer blocks for 50 seconds.
- [ ] The admin users list produces a constant number of SQL queries regardless of user count.
- [ ] Front-end pages load no script or style from `cdn.bootcss.com` or third-party jsDelivr paths.
- [ ] Widget cache entries refresh after publishing a post or adding a comment.

**Verify, unit.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Add `tests/test-performance.php` and run `wp eval-file tests/test-performance.php`. Assert scheduled events are created with deduplication keys and retry metadata, the author count cache key differs per email and the prepared SQL returns the same count, the widget cache version changes after `save_post` and comment status changes, the batch points and comment queries return the same values as per-user queries for seeded users, the shortcode renders cached metadata without HTTP and schedules one fetch, Bing cache miss schedules one event and invalid responses preserve cached values, the updates forced check records a timestamp and hits the stub, `wp_compress_html` handles empty and single-part buffers with the size guard, `tag_link` quotes regex metacharacters, and the capture stub reader honors both shared and fallback paths. Also run `tests/test-hardening.php`, `tests/test-weauth.php`, and `tests/test-payments.php` as regressions.

**Verify, live.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked. Ten lanes on `inherit-parent` at the PR head, per the boot recipe.

- [ ] Lane 1. Regression lane against trunk. Publish a post and view it at trunk and head. Save `pr5-regression-publish.png`. Pass when both publish and render the post.
- [ ] Lane 2. Set an external endpoint to sleep ten seconds, publish a post containing an external shortcode, and record the container's WP-Cron mode. Save `pr5-async-publish.png`. Pass when the publish response returns within three seconds, the rendered post returns within three seconds without blocking on the shortcode URL, and the scheduled events complete after `wp cron event run --due-now`.
- [ ] Lane 3. Set the ServerChan endpoint to sleep ten seconds and submit a comment. Save `pr5-async-comment.png`. Pass when the comment response returns within three seconds and the scheduled event completes after `wp cron event run --due-now`.
- [ ] Lane 4. Open the admin themes screen with the updates check forced. Save `pr5-updates-screen.png`. Pass when the screen loads within eight seconds, the last-check option changes, and the stub log shows one metadata request.
- [ ] Lane 5. Open the admin users list with twenty seeded users. Save `pr5-users-list.png`. Pass when the list renders, the query log shows a constant number of queries, and displayed points and approved comment counts match per-user fixtures.
- [ ] Lane 6. Open two single posts from different authors and inspect author VIP labels. Save `pr5-author-cache.png`. Pass when each label reflects that author's own comment count.
- [ ] Lane 7. Open the home page and single post with `git_compress` and `git_autolink_b` enabled, compare screenshots with trunk, and inspect network requests. Save `pr5-assets-network.png`. Pass when no theme script or style request targets `cdn.bootcss.com`, jsDelivr, or another third-party host, layout, typography, and spacing match trunk with no new visual diff, and avatar-service requests are recorded separately. Treat a local avatar image identity difference as an expected asset-origin change rather than a layout diff, but any other visual difference makes PR5 review-gated.
- [ ] Lane 8. Publish a post, add a comment, and inspect a cached sidebar widget and widget cache version option. Save `pr5-widget-refresh.png`. Pass when the widget output includes the new post after the next render and the cache version changes after both the publish and the comment.
- [ ] Lane 9. Open the options page after the deploy upgrade routine runs and confirm the image defaults are set. Save `pr5-image-defaults.png`. Pass when the three image options keep their expected values, the attachment upgrade version option is set, and a second request does not re-run the option writes.
- [ ] Lane 10. Walk the home, single, search, widget, and one login page flow with `Bing_img` cleared once, and inspect `debug.log`. Save `pr5-debug-log.png`. Pass when there are zero `PHP Warning` lines, zero undefined variable lines, and the login page returns within three seconds with the background event scheduled.

**Verify, perf.** Tests alone are not sufficient verification. A PR is verified only when its unit, live, and perf boxes are all checked.

- [ ] Metric. Single post TTFB, comment POST response time, admin users list query count, and front-end external theme script and style request count (requests to `cdn.bootcss.com`, jsDelivr, or any other third-party host for theme-owned JS or CSS; Gravatar or configured avatar-service images are recorded separately).
- [ ] Probe. Run twenty requests for each surface at trunk and head, interleaved, with external endpoints delayed ten seconds, and record p95 and query counts.
- [ ] Baseline. Record trunk p95 values and query counts first.
- [ ] Rule. Fail when head single post TTFB exceeds 1.2 times trunk, publish or comment response exceeds three seconds, users list query count is not constant, or external theme script and style request count is greater than zero.

**Review gate.** None. PR5 changes no intended visual interaction. It changes timing and asset origins only. Any visual diff found in lane 7 makes PR5 review-gated before merge.

**Merge.**

- [ ] Root clean verdict at the exact head SHA.
- [ ] Bugbot triage done.
- [ ] Rebased onto `main` after the verdict, patch-id unchanged.
- [ ] Owner opens PR5 against `main`.

## Close the program

- [ ] Every box above is checked with its evidence and the operator records the merged PR SHAs in `docs/execution-log.md`.
- [ ] Reply to the operator with the final verification summary, the remaining risks, and the follow-up refactor candidates.

## Appendix A. Prototype evidence

- [ ] None yet. The Docker WordPress harness in PR0 is the first prototype and will record the baseline p95 values, debug log state, and screenshots under `/tmp/`.
- [ ] Operator decisions recorded on 2026-12-28. PR2 may add the `git_pay_orders` table. The current database has no duplicate `wx_openid` users. Email binding stays optional and changes `user_email` only after email verification. The WeAuth callback protocol is owned by the PR3 owner and recorded in `docs/weauth-protocol-findings.md` after a real WeChat scan.
- [ ] The plan assumes the existing theme is compatible with PHP 8.2 once PR1, PR3, and PR4 port the selected fixes. Validate this in the PR4 lint lane before merging.
- [ ] PR3 is blocked until the operator provides a public HTTPS test site or approved tunnel and a real WeChat test account for the callback protocol capture. If the captured callback is unsigned and has no server-side verification path, PR3 stops for a provider decision.
- [ ] Operator answers recorded on 2026-12-28. Local `main` pushes to origin are allowed. `gh` 2.45.0 is installed at `/home/opencode/.local/bin/gh` and authenticated as `mychangee` with admin permission on `mychangee/Git-alpha-plus`. Email verification tests use `/tmp/wordpress-mail.log` capture, not live SMTP. The public HTTPS candidate `https://www.mychangee.com` returned HTTP 200 with WordPress 8.2.23, an active `Git-alpha` theme, `/wp-login.php` 200, `/wp-json/` 200, and `/weauth` 301 to `/weauth/`; its TLS certificate expires on 2026-12-31. Treat it as a live site and prefer a staging clone or subdomain for PR3 diagnostics.
- [ ] Operator allowed installing `cloudflared` and using a temporary tunnel, and can provide a WeChat test account later, but deferred the PR3 real scan until the operator schedules it. PR0 through PR2 are not blocked. PR3 stops at its first Build box until the scan is scheduled, and a long PR3 deferral also defers PR4 and PR5 because they stack on PR3.

## Appendix B. Alternatives rejected

- [ ] Rewriting the theme in one large refactor was rejected because it mixes security fixes with behavior changes and makes verification impossible.
- [ ] Suppressing notices with `error_reporting()` was rejected because it hides the underlying PHP 8 defects that PR4 must fix.
- [ ] Adding a new plugin for all payment and login logic immediately was rejected for the first wave because it needs data migration. It stays a follow-up refactor after the security fixes land.
- [ ] Keeping timthumb and merely filtering its parameters was rejected because WordPress native image sizes cover the template use cases with fewer moving parts.

## Appendix C. Risks

- [ ] PR2 changes payment data shape. The owner watches for existing `pay_log` and transient data and must provide a read compatibility fallback for already purchased posts.
- [ ] PR3 changes WeAuth tokens and email binding. The owner watches for an active login flow during deployment, ships behind the existing option toggle, and stops if the captured callback has no signature or server-side verification path.
- [ ] PR4 changes SQL and escaping across shared classes. The owner watches for points totals and admin search regressions in the unit and live lanes.
- [ ] PR5 changes timing and asset paths. The owner watches for missing self-hosted vendor files and stale widget caches after deploy.

## Appendix D. Links and reading list

- [ ] Read `style.css` for the current theme version and asset conventions before PR5.
- [ ] Read `admin/theme-options.php` and `admin/options-config.php` before PR1.
- [ ] Read `functions.php`, `modules/push.php`, and `assets/js/pay.js` before PR2.
- [ ] Read `include/server.php`, `functions.php`, and `pages/weauth.php` before PR3.
- [ ] Read `include/user.php` and `include/email.php` before PR4.
- [ ] Read `~/.config/opencode/skills/how/SKILL.md` before PR1 and PR3.
- [ ] Read `~/.config/opencode/skills/interrogate/SKILL.md` before PR2 and PR3.
- [ ] Keep the decision trail per `~/.config/opencode/skills/show-me-your-work/SKILL.md` in `docs/execution-log.md`.
