<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" id="g24-color-scheme" content="dark">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="theme-color" id="g24-theme-color" content="#000000">
<link rel="manifest" href="<?php echo esc_url(home_url('/gpu24/?g24_pwa=manifest')); ?>">
<link rel="icon" type="image/svg+xml" id="g24-favicon" href="<?php echo esc_url(GPU24_URL . 'assets/img/favicon-dark.svg?v=' . GPU24_VERSION); ?>" data-base="<?php echo esc_url(GPU24_URL . 'assets/img/favicon-'); ?>" data-v="<?php echo esc_attr(GPU24_VERSION); ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?php echo esc_url(GPU24_URL . 'assets/img/icon-192.png'); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url(GPU24_URL . 'assets/img/apple-touch-icon.png'); ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($settings['company'] ?? 'GPU24'); ?>">
<title><?php echo esc_html($settings['company'] ?? 'GPU24'); ?> Cloud · GPU Console</title>
<script>
// In a browser tab the page must stay inside the area the browser leaves free (above its own bars).
// Only the installed app draws edge to edge.
(function () {
  var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  if (!standalone) {
    var m = document.querySelector('meta[name="viewport"]');
    if (m) m.setAttribute('content', 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no');
  }
})();
</script>
<script>
// Apply saved theme before first paint to avoid a flash.
(function () {
  var t = null;
  try { t = localStorage.getItem('g24_theme'); } catch (e) {}
  if (!t) t = 'dark';
  if (t !== 'light') t = 'dark';
  document.documentElement.setAttribute('data-theme', t);
  var m = document.getElementById('g24-theme-color');
  if (m) m.setAttribute('content', t === 'light' ? '#f5f6fa' : '#000000');
  var cs = document.getElementById('g24-color-scheme');
  if (cs) cs.setAttribute('content', t);
  document.documentElement.style.backgroundColor = t === 'light' ? '#f5f6fa' : '#000000';
  var f = document.getElementById('g24-favicon');
  if (f) f.setAttribute('href', f.getAttribute('data-base') + t + '.svg?v=' + f.getAttribute('data-v'));
})();
</script>
<link rel="stylesheet" href="<?php echo esc_url(GPU24_URL . 'assets/app.css?v=' . GPU24_VERSION); ?>">
<?php include GPU24_DIR . 'templates/nozoom.php'; ?>
</head>
<body class="g24-body">
<a class="g24-skip" href="#g24-view">Skip to content</a>

<div id="g24" class="g24" data-mode="user">

  <aside class="g24-side" aria-label="Primary navigation">
    <a class="g24-brand" href="#/" data-route-home>
      <svg class="g24-mark" viewBox="0 0 64 44" aria-hidden="true"><rect x="2" y="4" width="60" height="30" rx="9.5" fill="var(--logo-a)"/><circle cx="19" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(19 19)"><g class="g24-fan" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><circle cx="45" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(45 19)"><g class="g24-fan rev" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><rect x="11" y="36.500" width="21" height="4.500" rx="2.200" fill="var(--logo-a)"/></svg>
      <span class="g24-brand-text"><strong><?php echo esc_html($settings['company'] ?? 'GPU24'); ?></strong><small>Cloud console</small></span>
    </a>
    <nav id="g24-nav" class="g24-nav"></nav>
    <div class="g24-side-foot" id="g24-side-foot"></div>
  </aside>

  <div class="g24-main">
    <header class="g24-top" id="g24-top">
      <div class="g24-top-nav" id="g24-top-nav">
        <button class="g24-icon-btn" type="button" data-action="nav-back" aria-label="Go back" title="Back"><svg class="ico flip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
        <button class="g24-icon-btn" type="button" data-action="nav-home" aria-label="Go to home" title="Home"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg></button>
      </div>
      <a class="g24-top-logo" href="#/" data-route-home aria-label="Home"><svg class="g24-mark" viewBox="0 0 64 44" aria-hidden="true"><rect x="2" y="4" width="60" height="30" rx="9.5" fill="var(--logo-a)"/><circle cx="19" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(19 19)"><g class="g24-fan" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><circle cx="45" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(45 19)"><g class="g24-fan rev" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><rect x="11" y="36.500" width="21" height="4.500" rx="2.200" fill="var(--logo-a)"/></svg></a>
      <div class="g24-top-title">
        <h1 id="g24-title">GPU Console</h1>
        <p id="g24-sub"></p>
      </div>
      <div class="g24-top-actions">
        <button class="g24-switch" id="g24-switch" type="button" data-action="toggle-mode" hidden>
          <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 16V4m0 0L3 8m4-4 4 4M17 8v12m0 0 4-4m-4 4-4-4"/></svg>
          <span id="g24-switch-label">Admin panel</span>
        </button>
        <button class="g24-icon-btn" type="button" data-action="toggle-theme" aria-label="Switch to dark mode" title="Toggle theme" id="g24-theme">
          <svg class="ico ico-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
          <svg class="ico ico-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
        <div id="g24-user" class="g24-user"></div>
      </div>
    </header>

    <main id="g24-view" class="g24-view" tabindex="-1">
      <div class="g24-loading" role="status">Loading console…</div>
    </main>
  </div>

  <nav id="g24-tabbar" class="g24-tabbar" aria-label="Mobile navigation"></nav>
  <div id="g24-modal" class="g24-modal" hidden></div>
  <div id="g24-toasts" class="g24-toasts" aria-live="polite"></div>
</div>

<script>
window.GPU24 = <?php echo wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>
<script src="<?php echo esc_url(GPU24_URL . 'assets/app.js?v=' . GPU24_VERSION); ?>" defer></script>
</body>
</html>
