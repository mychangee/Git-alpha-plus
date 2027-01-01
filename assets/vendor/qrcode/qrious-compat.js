(function () {
    function QRious(options) {
        options = options || {};
        this.element = options.element || null;
        this.size = parseInt(options.size, 10) || 100;
        this.value = options.value == null ? '' : String(options.value);
        this.foreground = options.foreground || '#000000';
        this.background = options.background || '#ffffff';
        this.padding = parseInt(options.padding, 10) || 0;
        this.level = String(options.level || 'L').toUpperCase();
        if (['L', 'M', 'Q', 'H'].indexOf(this.level) === -1) {
            this.level = 'L';
        }
        this.render();
    }

    QRious.prototype.render = function () {
        if (typeof window.qrcode !== 'function') {
            return;
        }
        var qr = window.qrcode(0, this.level);
        qr.addData(this.value);
        qr.make();
        var count = qr.getModuleCount();
        var size = Math.max(1, this.size);
        var padding = Math.max(0, Math.min(this.padding, Math.floor(size / 4)));
        var cell = (size - padding * 2) / count;
        var canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = this.background;
        ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = this.foreground;
        for (var row = 0; row < count; row++) {
            for (var col = 0; col < count; col++) {
                if (qr.isDark(row, col)) {
                    var x = Math.round(padding + col * cell);
                    var y = Math.round(padding + row * cell);
                    var w = Math.round(padding + (col + 1) * cell) - x;
                    var h = Math.round(padding + (row + 1) * cell) - y;
                    ctx.fillRect(x, y, Math.max(1, w), Math.max(1, h));
                }
            }
        }
        if (!this.element) {
            this.element = canvas;
            return;
        }
        if (this.element.tagName === 'CANVAS' && this.element.getContext) {
            this.element.width = size;
            this.element.height = size;
            this.element.getContext('2d').drawImage(canvas, 0, 0);
        } else if (this.element.tagName === 'IMG') {
            this.element.src = canvas.toDataURL('image/png');
        } else if (this.element.getContext) {
            this.element.width = size;
            this.element.height = size;
            this.element.getContext('2d').drawImage(canvas, 0, 0);
        }
    };

    window.QRious = QRious;
})();
