// assets/js/natal.js — neve leve em canvas (desligada para quem prefere menos movimento)
(function () {
    'use strict';

    var canvas = document.getElementById('snow');
    if (!canvas || !canvas.getContext) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var ctx = canvas.getContext('2d');
    var flakes = [];
    var width = 0;
    var height = 0;
    var ratio = Math.min(window.devicePixelRatio || 1, 2);

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        var total = Math.min(90, Math.round(width / 14));
        flakes = [];
        for (var i = 0; i < total; i++) {
            flakes.push({
                x: Math.random() * width,
                y: Math.random() * height,
                r: 1 + Math.random() * 2.6,
                speed: 0.35 + Math.random() * 0.9,
                sway: Math.random() * Math.PI * 2
            });
        }
    }

    function draw() {
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
        ctx.shadowColor = 'rgba(120, 60, 40, 0.25)';
        ctx.shadowBlur = 3;
        for (var i = 0; i < flakes.length; i++) {
            var f = flakes[i];
            f.y += f.speed;
            f.sway += 0.012;
            f.x += Math.sin(f.sway) * 0.4;
            if (f.y > height + 4) { f.y = -4; f.x = Math.random() * width; }
            ctx.beginPath();
            ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
            ctx.fill();
        }
        if (!document.hidden) window.requestAnimationFrame(draw);
    }

    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) window.requestAnimationFrame(draw);
    });

    resize();
    window.requestAnimationFrame(draw);
})();
