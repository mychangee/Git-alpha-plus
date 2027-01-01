setCookie('wp-nocache', 1, 500);

(function () {
    function payPost(action, data, callback) {
        var payload = $.extend({
            action: action,
            nonce: (window.gitPay && window.gitPay.nonce) ? window.gitPay.nonce : ''
        }, data || {});
        $.post(window.gitPay.url, payload, function (response) {
            var parsed = null;
            try { parsed = JSON.parse(response); } catch (e) { parsed = null; }
            if (callback) callback(parsed);
        });
    }

    function showContent(content) {
        $('#hide_notice').hide();
        $('#hide_notice').after("<div class='content-hide-tips'><span class='rate label label-warning'>付费内容：</span><p>" + content + "</p></div>");
    }

    function showError(parsed, fallback) {
        swal('操作失败', (parsed && parsed.data && parsed.data.message) ? parsed.data.message : fallback, 'error');
    }

    function getcontent(id, orderId, token) {
        payPost('getcontent', { id: id, order_id: orderId, token: token }, function (parsed) {
            if (parsed && parsed.success && parsed.data) {
                showContent(parsed.data.content);
            } else {
                showError(parsed, '内容读取失败');
            }
        });
    }

    function issueTokenAndShow(id, orderId) {
        payPost('addcode', { id: id, order_id: orderId }, function (parsed) {
            if (parsed && parsed.success && parsed.data && parsed.data.token) {
                localStorage.setItem('payjs_view_id:' + id, orderId);
                getcontent(id, orderId, parsed.data.token);
            } else {
                showError(parsed, '支付订单尚未完成');
            }
        });
    }

    function checkcode(id, code, silent) {
        payPost('check_code', { id: id, code: code }, function (parsed) {
            if (parsed && parsed.success && parsed.data && parsed.data.token) {
                localStorage.setItem('payjs_view_id:' + id, parsed.data.order_id);
                getcontent(id, parsed.data.order_id, parsed.data.token);
            } else if (!silent) {
                swal('查看失败', '服务器不存在此提取码，请重新输入', 'error');
            }
        });
    }

    function checkpayjs(id, orderId) {
        payPost('checkpayjs', { id: id, orderid: orderId }, function (parsed) {
            if (parsed && parsed.success && parsed.data && parsed.data.status === 'paid') {
                issueTokenAndShow(id, orderId);
            } else {
                showError(parsed, '您的支付没有成功，请重试');
            }
        });
    }

    function payjs(id, way) {
        payPost('payjs_view', { id: id, way: way }, function (parsed) {
            if (!parsed || !parsed.success || !parsed.data) {
                showError(parsed, '支付下单失败');
                return;
            }
            var d = parsed.data;
            localStorage.setItem('payjs_view_id:' + id, d.order_id);
            swal('支付金额：' + d.amount + '元', {
                content: {
                    element: 'div',
                    attributes: { innerHTML: '<p><img id="pqrious" /></p>' }
                },
                closeOnClickOutside: false,
                button: '支付已完成'
            }).then(function () {
                checkpayjs(id, d.order_id);
            });
            var img = document.getElementById('pqrious');
            if (window.QRious && img) {
                new QRious({ element: img, size: 300, value: d.qr || d.pay_url });
            }
        });
    }

    function payway(id) {
        swal('点此开始扫码', '支持支付宝、微信，支付过程中请勿刷新页面！', 'warning', {
            buttons: ['支付宝', '微信'],
            dangerMode: true,
            closeOnClickOutside: false
        }).then(function (way) {
            payjs(id, way ? 'wechat' : 'alipay');
        });
    }

    window.getcontent = getcontent;
    window.payjs = payjs;
    window.payway = payway;
    window.checkcode = checkcode;
    window.pay_view = function () {
        var id = $('#pay_view').data('id');
        swal('查看付费内容', '如未支付，请先支付，如已支付，请点击已支付', 'warning', {
            buttons: ['扫码支付', '我已支付'],
            dangerMode: true,
            closeOnClickOutside: false
        }).then(function (paid) {
            if (paid) {
                var stored = localStorage.getItem('payjs_view_id:' + id);
                if (stored && /^G[0-9a-f]{24}$/.test(stored)) {
                    checkpayjs(id, stored);
                } else if (stored) {
                    checkcode(id, stored);
                } else {
                    swal('请输入您的支付提取码:', {
                        content: 'input',
                        button: '验证提取码'
                    }).then(function (code) {
                        checkcode(id, code);
                    });
                }
            } else {
                payway(id);
            }
        });
    };

    window.restorePaidContent = function () {
        var id = $('#pay_view').data('id');
        if (!id) return;
        var key = 'payjs_view_id:' + id;
        var value = localStorage.getItem(key);
        if (!value) return;
        if (/^G[0-9a-f]{24}$/.test(value)) {
            issueTokenAndShow(id, value);
        } else {
            checkcode(id, value, true);
        }
    };
})();

if ($('#pay_view').length > 0) {
    setTimeout(window.restorePaidContent, 1000);
}
