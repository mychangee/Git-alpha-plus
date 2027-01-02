首先，请饶恕我用了这个无比拗口的标题来形容这款主题，因为这就是他的真实写照！

![Git:一款比付费主题更像是付费主题的WordPress免费主题](https://cdn.jsdelivr.net/gh/yunluo/GitCafeApi/IMG/2015051808553935.jpg "Git:一款比付费主题更像是付费主题的WordPress免费主题")

[主题食用说明](https://gitcafe.net/archives/3275.html)

[主题下载](http://a.gitcafe.net/Git-alpha.zip)
## 生产环境 WP-Cron 配置

本主题的异步任务依赖 WordPress 定时任务正常执行。生产环境请确保存在可用的 WP-Cron 触发器：

- 推荐按 `docs/production-docker-cron.md` 在 Docker Compose 中运行 `wp-cron` sidecar
- 或让 WordPress loopback 能稳定访问自身 `wp-cron.php`
- 或配置外部调度执行 `wp cron event run --due-now`

启用独立 WP-Cron 调度器时，请在 `wp-config.php` 中设置：

```php
define('DISABLE_WP_CRON', true);
```

Docker 部署请参考脱敏示例 `docs/production-docker-compose.yml` 和 `docs/production-docker.env.example`，真实密码和路径放到未提交的 `.env` 文件。
