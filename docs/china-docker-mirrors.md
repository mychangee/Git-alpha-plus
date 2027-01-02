# Docker Hub mirrors for CN deployments

When Docker Hub (`registry-1.docker.io`) is slow or unavailable, configure registry mirrors in `/etc/docker/daemon.json`. Mirrors only accelerate Docker Hub images; mirror hostnames still require working DNS on the host.

```json
{
  "registry-mirrors": [
    "https://docker.1panel.live",
    "https://docker.m.daocloud.io",
    "https://docker.1ms.run"
  ]
}
```

Back up an existing file first, merge the `registry-mirrors` key if other settings exist, then reload Docker:

```bash
sudo systemctl restart docker
```

Temporarily stopping/restarting the Docker daemon affects running containers. Keep the old daemon.json backup so the change can be rolled back.

Check DNS and mirror endpoints from the host:

```bash
getent hosts docker.1panel.live docker.m.daocloud.io docker.1ms.run
curl -I --max-time 10 https://docker.1panel.live/v2/
```

Verified tags used by the production Compose template:

| Image | Tag | Digest |
| --- | --- | --- |
| `mysql` | `8.2` | `sha256:212fe73edca5df6ff14826d5eb975c914bfb91f82a2e923f9050568f99525da1` |
| `wordpress` | `7.2-php8.2-apache` | `sha256:ba9655c8b17ef2ea9e17ba2bd54a7545739e6c5f2b33fb7d79ce4776daaec931` |
| `wordpress` | `cli-php8.2` | `sha256:37143993f895ab1f081fd95155013e2eacdd8614cd6cbb9324f0a1ee2e63e9d2` |

Pull after DNS and mirror configuration are working:

```bash
sudo docker pull mysql:8.2
sudo docker pull wordpress:7.2-php8.2-apache
sudo docker pull wordpress:cli-php8.2
```

If a mirror does not have a specific tag, the other configured mirrors are tried by Docker; if all fail with a manifest error rather than DNS timeout, verify the tag against another mirror before changing Compose image tags.

Note: `docker.nju.edu.cn` returned HTTP 403 and `docker.mirrors.sjtug.sjtu.edu.cn` failed TLS handshake during verification, so do not rely on those as the only mirrors. `docker.m.daocloud.io` requires the normal Docker Hub token flow and works, but host DNS must resolve its domain first.
