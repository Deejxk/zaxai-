<?php
/** Installable web app: manifest, service worker, offline page, install help and the animated splash screen. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SWM_PWA {
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'serve' ), 0 );
	}

	public static function manifest_url() { return add_query_arg( 'zaxms_manifest', '1', home_url( '/' ) ); }
	public static function sw_url() { return add_query_arg( 'zaxms_sw', SWM_VERSION, home_url( '/' ) ); }
	public static function offline_url() { return add_query_arg( 'zaxms_offline', '1', home_url( '/' ) ); }

	public static function serve() {
		if ( isset( $_GET['zaxms_manifest'] ) ) { self::manifest(); }
		if ( isset( $_GET['zaxms_sw'] ) ) { self::service_worker(); }
		if ( isset( $_GET['zaxms_offline'] ) ) { self::offline(); }
	}

	private static function manifest() {
		$app = SWM_Site::url( 'app' );
		$id  = SWM_Icons::logo_id();
		$data = array(
			'id'               => wp_make_link_relative( $app ),
			'name'             => 'ZaxMultiSpace',
			'short_name'       => 'ZaxMS',
			'description'      => 'Private browsers and Android cloud phones — one isolated space for every account.',
			'start_url'        => add_query_arg( 'source', 'pwa', $app ),
			'scope'            => wp_make_link_relative( home_url( '/' ) ),
			'display'          => 'standalone',
			'display_override' => array( 'standalone', 'minimal-ui' ),
			'orientation'      => 'any',
			'background_color' => '#0B0F1E',
			'theme_color'      => '#0B0F1E',
			'categories'       => array( 'productivity', 'business', 'utilities' ),
			'icons'            => array(
				array( 'src' => SWM_Icons::logo_url( '192', $id ), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => SWM_Icons::logo_url( '512', $id ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => SWM_Icons::logo_url( 'maskable', $id ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
				array( 'src' => SWM_Icons::logo_url( 'svg', $id ), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any' ),
			),
			'shortcuts'        => array(
				array( 'name' => 'My devices', 'url' => $app . '#workspaces', 'icons' => array( array( 'src' => SWM_Icons::logo_url( '192', $id ), 'sizes' => '192x192' ) ) ),
				array( 'name' => 'Sessions', 'url' => $app . '#sessions', 'icons' => array( array( 'src' => SWM_Icons::logo_url( '192', $id ), 'sizes' => '192x192' ) ) ),
				array( 'name' => 'Getting started', 'url' => $app . '#guide', 'icons' => array( array( 'src' => SWM_Icons::logo_url( '192', $id ), 'sizes' => '192x192' ) ) ),
			),
		);
		nocache_headers();
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( $data, JSON_UNESCAPED_SLASHES );
		exit;
	}

	private static function service_worker() {
		$version = SWM_VERSION . '-' . SWM_Icons::logo_id();
		$precache = array(
			self::offline_url(),
			SWM_URL . 'assets/css/zx.css?ver=' . SWM_VERSION,
			SWM_URL . 'assets/js/zx-core.js?ver=' . SWM_VERSION,
			SWM_Icons::logo_url( 'svg' ),
			SWM_Icons::logo_url( '192' ),
		);
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: no-cache' );
		header( 'Service-Worker-Allowed: /' );
		?>
/* ZaxMultiSpace service worker — offline page and fast static assets. Never caches API calls or signed-in pages. */
const CACHE = 'zaxms-<?php echo esc_js( $version ); ?>';
const OFFLINE = <?php echo wp_json_encode( self::offline_url() ); ?>;
const PRECACHE = <?php echo wp_json_encode( $precache ); ?>;
const ASSETS = <?php echo wp_json_encode( wp_make_link_relative( SWM_URL . 'assets/' ) ); ?>;
self.addEventListener('install', (e) => { e.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting())); });
self.addEventListener('activate', (e) => { e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('zaxms-') && k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin || url.pathname.includes('/wp-json/') || url.pathname.includes('/wp-admin') || url.pathname.includes('wp-login')) return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }
  if (url.pathname.startsWith(ASSETS)) {
    e.respondWith(caches.open(CACHE).then((cache) => cache.match(req).then((hit) => {
      const net = fetch(req).then((res) => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => hit);
      return hit || net;
    })));
  }
});
		<?php
		exit;
	}

	private static function offline() {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — ZaxMultiSpace</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0B0F1E;color:#E8EAF6;font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:24px}.m{width:88px;height:88px;margin:0 auto 22px;animation:f 3s ease-in-out infinite}.m svg{width:100%;height:100%}h1{font-size:26px;margin:0 0 8px}p{color:#9AA3BD;margin:0 0 24px;max-width:340px}button{border:0;border-radius:14px;padding:14px 22px;font:600 15px inherit;background:linear-gradient(135deg,#7C6CFF,#2FD6C4);color:#fff;cursor:pointer}@keyframes f{50%{transform:translateY(-8px)}}</style></head>
<body><main><div class="m"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?></div><h1>You are offline</h1><p>ZaxMultiSpace needs an internet connection to reach your devices. Check your connection and try again.</p><button onclick="location.reload()">Try again</button></main></body></html>
		<?php
		exit;
	}

	/** Head tags for every ZaxMS screen. */
	public static function head() {
		$id = SWM_Icons::logo_id();
		echo '<link rel="manifest" href="' . esc_url( self::manifest_url() ) . '">' . "\n";
		// Animated SVG favicon where one exists (animates in Firefox; other browsers show the still frame).
		$fav = is_readable( SWM_DIR . 'assets/logos/favicon-' . $id . '.svg' ) ? SWM_URL . 'assets/logos/favicon-' . $id . '.svg?ver=' . SWM_VERSION : SWM_Icons::logo_url( 'svg', $id );
		echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( $fav ) . '">' . "\n";
		echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( SWM_Icons::logo_url( '192', $id ) ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( SWM_Icons::logo_url( 'apple', $id ) ) . '">' . "\n";
		echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="ZaxMS"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="application-name" content="ZaxMultiSpace">' . "\n";
		echo '<script>window.ZX_PWA=' . wp_json_encode( array( 'sw' => self::sw_url(), 'scope' => wp_make_link_relative( home_url( '/' ) ) ) ) . ';</script>' . "\n";
	}

	/** Animated 5-second splash, shown once per browsing session and every time the installed app launches. */
	public static function splash() {
		?>
		<div class="zx-splash" id="zx-splash" role="status" aria-label="<?php esc_attr_e( 'Loading ZaxMultiSpace', 'zaxmultispace' ); ?>">
			<div class="zx-splash-bg" aria-hidden="true"><i></i><i></i><i></i></div>
			<div class="zx-splash-center">
				<div class="zx-splash-logo" aria-hidden="true">
					<span class="zx-splash-ring"></span><span class="zx-splash-ring"></span><span class="zx-splash-ring"></span>
					<span class="zx-splash-orbit"><b></b></span>
					<span class="zx-splash-mark" data-logo="<?php echo esc_attr( SWM_Icons::logo_id() ); ?>"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?><i class="zx-splash-shine"></i></span>
				</div>
				<p class="zx-splash-word" aria-hidden="true"><?php foreach ( str_split( 'ZaxMultiSpace' ) as $n => $ch ) : ?><span style="--i:<?php echo (int) $n; ?>"<?php echo $n >= 3 ? ' class="is-b"' : ''; ?>><?php echo esc_html( $ch ); ?></span><?php endforeach; ?></p>
				<p class="zx-splash-tag"><?php esc_html_e( 'Private browsers · Android cloud phones', 'zaxmultispace' ); ?></p>
				<div class="zx-splash-bar" aria-hidden="true"><i></i></div>
			</div>
			<button type="button" class="zx-splash-skip" data-splash-skip><?php esc_html_e( 'Skip', 'zaxmultispace' ); ?></button>
		</div>
		<script>(function(){var s=document.getElementById('zx-splash');if(!s)return;var k='zx-splash-seen',seen=false;try{seen=sessionStorage.getItem(k)==='1';sessionStorage.setItem(k,'1');}catch(e){}if(seen){s.remove();return;}document.documentElement.classList.add('zx-splashing');var done=function(){if(!s.isConnected)return;s.classList.add('is-out');document.documentElement.classList.remove('zx-splashing');setTimeout(function(){s.remove();document.dispatchEvent(new Event('zx:splash-done'));},650);};setTimeout(done,5000);s.querySelector('[data-splash-skip]').addEventListener('click',done);})();</script>
		<?php
	}

	/** "Install app" button. Hidden until the device can install (or on iOS Safari, where it opens instructions). */
	public static function install_button( $class = '', $label = true ) {
		return '<button type="button" class="zx-install-btn ' . esc_attr( $class ) . '" data-install hidden>' . SWM_Icons::svg( 'phone' ) . ( $label ? '<span>' . esc_html__( 'Install app', 'zaxmultispace' ) . '</span>' : '' ) . '</button>';
	}

	/** Beginner-friendly install instructions (used on iPhone/iPad and as a fallback). */
	public static function install_sheet() {
		?>
		<div class="zx-sheet zx-install-sheet" data-sheet="install" hidden>
			<div class="zx-sheet-backdrop" data-sheet-close></div>
			<div class="zx-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="zx-install-title">
				<div class="zx-sheet-grip" aria-hidden="true"></div>
				<div class="zx-install-head"><span class="zx-install-icon"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?></span><div><h2 id="zx-install-title"><?php esc_html_e( 'Install ZaxMultiSpace', 'zaxmultispace' ); ?></h2><p><?php esc_html_e( 'Add the app to your home screen — it opens full-screen like a normal app.', 'zaxmultispace' ); ?></p></div></div>
				<div class="zx-install-os" data-install-os="ios">
					<p class="zx-sheet-label"><?php esc_html_e( 'iPhone & iPad (Safari)', 'zaxmultispace' ); ?></p>
					<ol class="zx-install-steps">
						<li><b>1</b><span><?php esc_html_e( 'Tap the Share button', 'zaxmultispace' ); ?> <i class="zx-ios-share" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3m0 0L8 7m4-4 4 4"/><path d="M8 10H6a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-2"/></svg></i> <?php esc_html_e( 'at the bottom (or top) of Safari.', 'zaxmultispace' ); ?></span></li>
						<li><b>2</b><span><?php esc_html_e( 'Scroll down and tap “Add to Home Screen”.', 'zaxmultispace' ); ?></span></li>
						<li><b>3</b><span><?php esc_html_e( 'Tap “Add” in the top-right corner. The ZaxMS icon appears on your home screen.', 'zaxmultispace' ); ?></span></li>
					</ol>
				</div>
				<div class="zx-install-os" data-install-os="android">
					<p class="zx-sheet-label"><?php esc_html_e( 'Android (Chrome)', 'zaxmultispace' ); ?></p>
					<ol class="zx-install-steps">
						<li><b>1</b><span><?php esc_html_e( 'Tap the ⋮ menu in the top-right corner of Chrome.', 'zaxmultispace' ); ?></span></li>
						<li><b>2</b><span><?php esc_html_e( 'Tap “Install app” (or “Add to Home screen”).', 'zaxmultispace' ); ?></span></li>
						<li><b>3</b><span><?php esc_html_e( 'Tap “Install”. Open ZaxMS from your home screen or app drawer.', 'zaxmultispace' ); ?></span></li>
					</ol>
				</div>
				<div class="zx-install-os" data-install-os="desktop">
					<p class="zx-sheet-label"><?php esc_html_e( 'Computer (Chrome or Edge)', 'zaxmultispace' ); ?></p>
					<ol class="zx-install-steps"><li><b>1</b><span><?php esc_html_e( 'Click the install icon at the right end of the address bar, then click “Install”.', 'zaxmultispace' ); ?></span></li></ol>
				</div>
				<div class="zx-sheet-actions"><button type="button" class="zx-btn zx-btn-primary zx-btn-block" data-sheet-close><?php esc_html_e( 'Got it', 'zaxmultispace' ); ?></button></div>
			</div>
		</div>
		<div class="zx-install-banner" data-install-banner hidden>
			<span class="zx-install-icon"><?php echo SWM_Icons::mark_svg(); // phpcs:ignore ?></span>
			<div><strong><?php esc_html_e( 'Get the ZaxMS app', 'zaxmultispace' ); ?></strong><small><?php esc_html_e( 'Install it on your home screen for one-tap access.', 'zaxmultispace' ); ?></small></div>
			<button type="button" class="zx-btn zx-btn-primary zx-btn-sm" data-install-go><?php esc_html_e( 'Install', 'zaxmultispace' ); ?></button>
			<button type="button" class="zx-icon-btn zx-icon-btn-sm" data-install-dismiss aria-label="<?php esc_attr_e( 'Not now', 'zaxmultispace' ); ?>"><?php echo SWM_Icons::svg( 'x' ); // phpcs:ignore ?></button>
		</div>
		<?php
	}
}
