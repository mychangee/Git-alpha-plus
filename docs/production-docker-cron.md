# Production WP-Cron with Docker Compose

## Why WP-Cron is required

The theme's asynchronous work depends on WordPress scheduled events:

- Weibo sync, Baidu submit and Baidu record checks
- ServerChan comment notifications
- Bing login background refresh
- External shortcode metadata fetches
- Theme update checks

WordPress core scheduled tasks also use WP-Cron. Installations using this theme must have a working runner: a Compose sidecar, a host scheduler, or a reliable loopback. For Docker deployments the sidecar is recommended.

## Recommended Compose sidecar

For a complete sanitized Compose example see `docs/production-docker-compose.yml` and `docs/production-docker.env.example`. Copy the values into an untracked `.env` file next to `compose.yaml`; never commit real paths or passwords.

The sidecar runs WP-CLI directly against the same mounted WordPress directory and joins the Compose network where the MySQL service is reachable as `mysql`.

```yaml
services:
  wp-cron:
    image: wordpress:cli-php8.2
    restart: unless-stopped
    depends_on:
      mysql:
        condition: service_healthy
      wp:
        condition: service_started
    entrypoint: ["/bin/sh", "-c"]
    command:
      - |
        while true; do
          wp cron event run --due-now --path=/var/www/html --allow-root
          sleep 60
        done
    volumes:
      - "${WORDPRESS_DIR}:/var/www/html"
```

Set `DISABLE_WP_CRON` in `wp-config.php` so only the sidecar runs the queue:

```php
define('DISABLE_WP_CRON', true);
```

## Loopback alternative and why it is not used here

The default WordPress loopback calls the configured site URL, usually a public HTTPS domain such as `https://example.com/wp-cron.php`, from inside the PHP container. That request can traverse DNS, a load balancer, reverse proxy, NAT hairpinning, TLS termination, WAF, or HTTP authentication. In Docker it can fail when the container cannot reach its own public URL, and it adds latency and dependence on the public network path.

The sidecar does not make an HTTP request at all. It loads the same WordPress files through WP-CLI and connects directly to MySQL on the Compose network, avoiding Apache, DNS, TLS, the reverse proxy, and public firewall rules.

## Other options

- Host cron or systemd timer calling `wp cron event run --due-now` through `docker compose exec` or `docker exec`.
- Kubernetes CronJob if the production deployment moves to Kubernetes.
- `supercronic` or `crond` sidecar for multi-schedule setups.

`ALTERNATE_WP_CRON` is not recommended because it executes scheduled work during page requests and can delay responses.

## Separate Compose projects for MySQL and WordPress

When MySQL and WordPress are managed by separate Compose projects, keep them reachable by name with a shared external Docker network. This is preferred over publishing MySQL to the host.

### Recommended: shared external network

Create the network once on the host:

```bash
docker network create wp-shared
```

MySQL project:

```yaml
services:
  mysql:
    image: mysql:8.2
    container_name: mysql
    restart: unless-stopped
    environment:
      MYSQL_ROOT_PASSWORD: "${MYSQL_ROOT_PASSWORD}"
    volumes:
      - "${MYSQL_DATA_DIR}:/var/lib/mysql"
    networks:
      wp-shared:
        aliases:
          - mysql

networks:
  wp-shared:
    external: true
```

WordPress project:

```yaml
services:
  wp:
    image: wordpress:7.2-php8.2-apache
    restart: unless-stopped
    ports:
      - "8080:80"
    volumes:
      - "${WORDPRESS_DIR}:/var/www/html"
    networks:
      - wp-shared

  wp-cron:
    image: wordpress:cli-php8.2
    restart: unless-stopped
    entrypoint: ["/bin/sh", "-c"]
    command:
      - |
        while true; do
          wp cron event run --due-now --path=/var/www/html --allow-root
          sleep 60
        done
    volumes:
      - "${WORDPRESS_DIR}:/var/www/html"
    networks:
      - wp-shared

networks:
  wp-shared:
    external: true
```

Keep `DB_HOST` equal to `mysql` in `wp-config.php`. The MySQL project must be running and attached to `wp-shared` before WordPress starts; `depends_on` and health checks cannot cross Compose projects, and `wp-cron` retries the queue every 60 seconds.

Do not rely on legacy `external_links` here. It only works reliably on the default bridge network, not with a Compose project network.

### Alternative: connect through published host port

Publish MySQL on the host, preferably loopback-only:

```yaml
services:
  mysql:
    ports:
      - "127.0.0.1:3306:3306"
```

Then point WordPress at the host gateway:

```php
define('DB_HOST', 'host.docker.internal:3306');
```

On Linux add this to the WordPress services:

```yaml
extra_hosts:
  - "host.docker.internal:host-gateway"
```

Differences:

- Shared Docker network: container-to-container DNS, no host port exposure, lower latency, requires one-time `docker network create` and shared network membership.
- Host port: simpler standalone Compose files, but depends on host port binding and firewall, exposes MySQL outside the container network, and adds a host network hop.
