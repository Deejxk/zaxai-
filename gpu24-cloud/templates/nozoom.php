<script>
/* App-like behaviour: no pinch zoom, no double-tap zoom, no ctrl+wheel zoom. */
(function () {
  var opt = { passive: false, capture: true };
  function stop(e) { e.preventDefault(); }
  ['gesturestart', 'gesturechange', 'gestureend'].forEach(function (n) { document.addEventListener(n, stop, opt); });
  document.addEventListener('touchstart', function (e) { if (e.touches.length > 1) e.preventDefault(); }, opt);
  document.addEventListener('touchmove', function (e) { if (e.touches.length > 1 || (typeof e.scale === 'number' && e.scale !== 1)) e.preventDefault(); }, opt);
  var last = 0, lx = 0, ly = 0;
  document.addEventListener('touchend', function (e) {
    var t = e.changedTouches && e.changedTouches[0];
    if (!t) return;
    var now = Date.now(), near = Math.abs(t.clientX - lx) < 40 && Math.abs(t.clientY - ly) < 40;
    var el = e.target && e.target.closest ? e.target.closest('a, button, input, textarea, select, label, summary, [data-action], [role="button"]') : null;
    if (now - last < 350 && near && !el) e.preventDefault();
    last = now; lx = t.clientX; ly = t.clientY;
  }, opt);
  document.addEventListener('wheel', function (e) { if (e.ctrlKey) e.preventDefault(); }, opt);
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && ['+', '-', '=', '0'].indexOf(e.key) !== -1) e.preventDefault();
  }, true);
})();
</script>
