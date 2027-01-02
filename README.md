# Git-alpha-plus

Git-alpha-plus 是一款基于 Git 主题继续维护的 WordPress 主题，包含安全性、性能和兼容性改进。

![Git-alpha-plus](screenshot.png)

## 项目链接

- 项目仓库：https://github.com/mychangee/Git-alpha-plus
- 版本发布：https://github.com/mychangee/Git-alpha-plus/releases
- 更新日志：[CHANGELOG.md](CHANGELOG.md)
- 来源与致谢：[CREDITS.md](CREDITS.md)
- 未来规划：[docs/theme-roadmap.md](docs/theme-roadmap.md)
- 问题反馈：https://github.com/mychangee/Git-alpha-plus/issues

## 环境要求

- WordPress 7.2
- PHP 8.2
- MySQL 8

以上组合已在生产 Docker Compose 环境验证。使用其他版本时，请先在测试环境确认兼容性。

## 安装

从 [Releases](https://github.com/mychangee/Git-alpha-plus/releases) 下载 `Git-alpha-<version>.zip`，然后任选一种方式安装：

1. 在 WordPress 后台进入“外观 -> 主题 -> 添加主题 -> 上传主题”，上传 zip 并启用。
2. 解压后放到 `wp-content/themes/` 目录，在后台启用主题。

主题目录名保持 `Git-alpha` 时，现有主题设置和子主题路径不会变化。

## 更新

1. 备份数据库和当前主题目录。
2. 用新版本覆盖 `wp-content/themes/Git-alpha/`。
3. 进入后台确认主题版本和站点页面正常。

主题选项保存在 WordPress 数据库中，正常覆盖主题文件不会清除已有设置。

## 生产环境 WP-Cron 配置

本主题的异步任务依赖 WordPress 定时任务正常执行。生产环境请确保存在可用的 WP-Cron 触发器：

- 推荐按 [docs/production-docker-cron.md](docs/production-docker-cron.md) 在 Docker Compose 中运行 `wp-cron` sidecar
- 或让 WordPress loopback 能稳定访问自身 `wp-cron.php`
- 或配置外部调度执行 `wp cron event run --due-now`

启用独立 WP-Cron 调度器时，请在 `wp-config.php` 中设置：

```php
define('DISABLE_WP_CRON', true);
```

Docker 部署请参考脱敏示例 [docs/production-docker-compose.yml](docs/production-docker-compose.yml) 和 [docs/production-docker.env.example](docs/production-docker.env.example)，真实密码和路径放到未提交的 `.env` 文件。

国内服务器拉取 Docker 镜像可参考 [docs/china-docker-mirrors.md](docs/china-docker-mirrors.md)。

## 发布流程

版本号以 `style.css` 中的 `Version` 字段为准，发布说明维护在 [CHANGELOG.md](CHANGELOG.md)。

推送 `vX.Y.Z` 格式的 tag 会触发 `.github/workflows/release.yml`，自动完成：

- 校对 tag 与 `style.css` 版本
- 构建排除 `tests/`、`docs/`、`.github/` 的发布包
- 生成 SHA-256 校验文件
- 提取对应版本的 CHANGELOG 章节作为 Release notes
- 上传 `Git-alpha-<version>.zip` 和 `.sha256` 到 GitHub Release

## 许可证

当前项目及修改部分以 Apache License 2.0 发布，详见 [LICENSE](LICENSE)。原始 Git 主题的作者与来源信息保留在 [CREDITS.md](CREDITS.md)。
