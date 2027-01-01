(function () {
    function openShare(url) {
        if (!url) return;
        window.open(url, '_blank', 'width=620,height=480,noopener,noreferrer');
    }

    function bindShare() {
        if (!document.addEventListener) return;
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
            if (!cmd || cmd === 'count' || cmd === 'more') return;
            event.preventDefault();
            var url = encodeURIComponent(window.location.href);
            var title = encodeURIComponent(document.title || '');
            var share = '';
            if (cmd === 'tsina') {
                share = 'https://service.weibo.com/share/share.php?url=' + url + '&title=' + title;
            } else if (cmd === 'qzone') {
                share = 'https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey?url=' + url + '&title=' + title;
            } else if (cmd === 'sqq') {
                share = 'https://connect.qq.com/widget/shareqq/index.html?url=' + url + '&title=' + title;
            } else if (cmd === 'renren') {
                share = 'http://widget.renren.com/dialog/share?resourceUrl=' + url + '&title=' + title;
            }
            openShare(share);
        }, false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindShare, false);
    } else {
        bindShare();
    }
})();
