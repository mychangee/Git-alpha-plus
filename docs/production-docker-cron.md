# Production WP-Cron with Docker Compose

Use a dedicated WP-Cron sidecar instead of relying on browser-triggered loopback requests. Add the following service to the production Compose file, reusing the same WordPress data volume, database settings, and network as the existing `wordpress` service.

```yaml
services:
  wp-cron:
    image: wordpress:cli-php8.2
    depends_on:
      wordpress:
        condition: service_started
      mysql:
        condition: service_healthy
    restart: unless-stopped
    entrypoint: ["/bin/sh", "-c"]
    command:
      - |
        while true; do
          wp cron event run --due-now --path=/var/www/html --allow-root
          sleep 60
        done
    environment:
      WORDPRESS_DB_HOST: mysql:3306
      WORDPRESS_DB_NAME: wordpress
      WORDPRESS_DB_USER: wordpress
      WORDPRESS_DB_PASSWORD: wordpress
    volumes:
      - wp_data:/var/www/html
      - ./themes/Git-alpha:/var/www/html/wp-content/themes/Git-alpha
```

Adjust volume names, paths, database credentials, and service names to match the production Compose file. Keep one scheduler only: when this sidecar is enabled, set `DISABLE_WP_CRON=true` in the WordPress configuration so loopback requests do not run the same queue concurrently.

```php
define('DISABLE_WP_CRON', true);
```

If `DISABLE_WP_CRON` was added through `WORDPRESS_CONFIG_EXTRA`, include that constant there instead of editing `wp-config.php` manually.

Verify after deploy:

```bash
docker compose logs -f wp-cron
docker compose exec wp-cron wp cron event list --path=/var/www/html --allow-root
```

After a publish or comment, `git_async_last_cron_run` should update and the WordPress admin notice about overdue async jobs should disappear.

If a sidecar cannot be used, configure a host cron with the same command:

```cron
* * * * * cd /var/www/html && wp cron event run --due-now --allow-root >> /var/log/wp-cron.log 2>&1
```
