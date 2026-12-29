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
