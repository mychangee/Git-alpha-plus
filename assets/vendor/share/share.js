(function () {
    function absoluteUrl() {
        return window.location.href;
    }

    function shareLinks(url, title) {
        var encodedUrl = encodeURIComponent(url);
        var encodedTitle = encodeURIComponent(title || '');
        return [
            ['新浪微博', 'https://service.weibo.com/share/share.php?url=' + encodedUrl + '&title=' + encodedTitle],
            ['QQ空间', 'https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey?url=' + encodedUrl + '&title=' + encodedTitle],
            ['QQ好友', 'https://connect.qq.com/widget/shareqq/index.html?url=' + encodedUrl + '&title=' + encodedTitle],
            ['人人网', 'http://widget.renren.com/dialog/share?resourceUrl=' + encodedUrl + '&title=' + encodedTitle]
        ];
    }

    function openShare(url) {
        if (!url) return;
        window.open(url, '_blank', 'width=620,height=480,noopener,noreferrer');
    }

    function copyText(text, input) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(function () {});
            return;
        }
        if (input) {
            input.focus();
            input.select();
            try {
                document.execCommand('copy');
            } catch (err) {}
        }
    }

    function closeOverlay() {
        var existing = document.getElementById('git-share-overlay');
        if (existing) {
            existing.parentNode.removeChild(existing);
        }
    }

    function makeOverlay() {
        closeOverlay();
        var overlay = document.createElement('div');
        overlay.id = 'git-share-overlay';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;';
        var panel = document.createElement('div');
        panel.style.cssText = 'background:#fff;color:#222;border-radius:8px;padding:18px 20px;max-width:360px;width:calc(100% - 40px);font:14px/1.6 sans-serif;box-shadow:0 12px 35px rgba(0,0,0,.25);';
        overlay.appendChild(panel);
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) closeOverlay();
        });
        document.body.appendChild(overlay);
        return panel;
    }

    function closeButton(panel) {
        var close = document.createElement('button');
        close.type = 'button';
        close.textContent = '关闭';
        close.style.cssText = 'margin-top:12px;padding:6px 14px;border:0;border-radius:4px;background:#40a57d;color:#fff;cursor:pointer;';
        close.addEventListener('click', closeOverlay);
        panel.appendChild(close);
    }

    function showWeixin() {
        var url = absoluteUrl();
        var panel = makeOverlay();
        var heading = document.createElement('h3');
        heading.textContent = '分享到微信';
        heading.style.cssText = 'margin:0 0 10px;font-size:16px;';
        panel.appendChild(heading);
        var canvas = document.createElement('canvas');
        if (window.QRious) {
            canvas.style.cssText = 'display:block;margin:0 auto 10px;width:220px;height:220px;';
            new window.QRious({element: canvas, size: 220, value: url});
            panel.appendChild(canvas);
        }
        var input = document.createElement('input');
        input.type = 'text';
        input.readOnly = true;
        input.value = url;
        input.style.cssText = 'width:100%;box-sizing:border-box;margin:0 0 8px;padding:6px;border:1px solid #ccc;border-radius:4px;';
        panel.appendChild(input);
        var copy = document.createElement('button');
        copy.type = 'button';
        copy.textContent = '复制链接';
        copy.style.cssText = 'padding:6px 14px;border:0;border-radius:4px;background:#7ad071;color:#fff;cursor:pointer;';
        copy.addEventListener('click', function () {
            copyText(url, input);
            copy.textContent = '已复制';
        });
        panel.appendChild(copy);
        closeButton(panel);
    }

    function showMore() {
        var url = absoluteUrl();
        var title = document.title || '';
        if (navigator.share) {
            navigator.share({title: title, url: url}).catch(function () {});
            return;
        }
        var panel = makeOverlay();
        var heading = document.createElement('h3');
        heading.textContent = '分享本文';
        heading.style.cssText = 'margin:0 0 10px;font-size:16px;';
        panel.appendChild(heading);
        shareLinks(url, title).forEach(function (item) {
            var link = document.createElement('a');
            link.href = '#';
            link.textContent = item[0];
            link.style.cssText = 'display:block;padding:6px 0;color:#1dc9b7;text-decoration:none;';
            link.addEventListener('click', function (event) {
                event.preventDefault();
                openShare(item[1]);
                closeOverlay();
            });
            panel.appendChild(link);
        });
        var input = document.createElement('input');
        input.type = 'text';
        input.readOnly = true;
        input.value = url;
        input.style.cssText = 'width:100%;box-sizing:border-box;margin:8px 0;padding:6px;border:1px solid #ccc;border-radius:4px;';
        panel.appendChild(input);
        var copy = document.createElement('button');
        copy.type = 'button';
        copy.textContent = '复制链接';
        copy.style.cssText = 'padding:6px 14px;border:0;border-radius:4px;background:#7ad071;color:#fff;cursor:pointer;';
        copy.addEventListener('click', function () {
            copyText(url, input);
            copy.textContent = '已复制';
        });
        panel.appendChild(copy);
        closeButton(panel);
    }

    function bindShare() {
        if (!document.addEventListener) return;
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeOverlay();
        });
        document.addEventListener('click', function (event) {
            var node = event.target;
            while (node && node !== document && !(node.className && String(node.className).indexOf('bdsharebuttonbox') !== -1)) {
                node = node.parentNode;
            }
            if (!node || node === document) return;
            var target = event.target;
            while (target && target !== node && !(target.getAttribute && target.getAttribute('data-cmd'))) {
                target = target.parentNode;
            }
            if (!target || !target.getAttribute) return;
            var cmd = target.getAttribute('data-cmd');
            if (!cmd) return;
            var url = absoluteUrl();
            var title = document.title || '';
            if (cmd === 'count') {
                event.preventDefault();
                return;
            }
            if (cmd === 'weixin') {
                event.preventDefault();
                showWeixin();
                return;
            }
            if (cmd === 'more') {
                event.preventDefault();
                showMore();
                return;
            }
            var links = shareLinks(url, title);
            var map = {tsina: 0, qzone: 1, sqq: 2, renren: 3};
            if (typeof map[cmd] !== 'undefined') {
                event.preventDefault();
                openShare(links[map[cmd]][1]);
            }
        }, false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindShare, false);
    } else {
        bindShare();
    }
})();
