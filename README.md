# Git-alpha-plus

Git-alpha-plus 是一款基于 Git 主题继续维护的 WordPress 主题，包含安全性、性能和兼容性改进。

- 项目仓库：https://github.com/mychangee/Git-alpha-plus
- 版本发布：https://github.com/mychangee/Git-alpha-plus/releases
- 更新日志：https://github.com/mychangee/Git-alpha-plus/blob/main/CHANGELOG.md
- 来源与致谢：见 [CREDITS.md](CREDITS.md)

## 安装

从 Releases 下载 `Git-alpha-<version>.zip`，在 WordPress 后台“外观 -> 主题 -> 添加主题 -> 上传主题”上传并启用；或解压到 `wp-content/themes/`。

![Git-alpha-plus](screenshot.png)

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
