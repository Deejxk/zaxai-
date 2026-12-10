<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Serves the standalone console at /gpu24/. It is a separate document from
 * wp-admin and the front-end theme, so the user and admin panels never load
 * WordPress chrome.
 */
class GPU24_App
{
    public static function init()
    {
        add_action('init', [__CLASS__, 'add_rewrite']);
        add_filter('query_vars', function ($vars) {
            $vars[] = 'gpu24_app';
            return $vars;
        });
        add_action('template_redirect', [__CLASS__, 'render']);
    }

    /** Two entry points: /gpu24/ (user panel) and /gpu24/admin/ (admin panel). */
    public static function add_rewrite()
    {
        add_rewrite_rule('^gpu24/admin/?$', 'index.php?gpu24_app=admin', 'top');
        add_rewrite_rule('^gpu24/?$', 'index.php?gpu24_app=user', 'top');
    }

    /** The site root is the console: visitors never land on the default WordPress page. */
    public static function redirect_home()
    {
        if (is_front_page() && !get_query_var('gpu24_app')) {
            wp_safe_redirect(home_url('/gpu24/'), 302);
            exit;
        }
    }

    /**
     * /gpu24/?open={pod}&port={n} — a GPU24 page that shows a pod's web tool full screen.
     * The address bar stays on gpu24.cloud and a GPU24 waiting screen covers the time the tool takes to start.
     */
    private static function open_page($pod, $port)
    {
        $target = GPU24_REST::pod_target($pod, $port);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $check = esc_url_raw(rest_url('gpu24/v1/open/' . preg_replace('/[^A-Za-z0-9]/', '', $pod) . '/' . (int) $port));
        $home = esc_url(home_url('/gpu24/'));
        ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>GPU24</title><meta name="theme-color" content="#0b0b0f">
<style>
html,body{margin:0;height:100%;background:#0b0b0f;color:#f4f4f6;font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
iframe{position:fixed;inset:0;width:100%;height:100%;border:0;background:#0b0b0f}
.w{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:24px;text-align:center}
.b{font-weight:800;font-size:22px;letter-spacing:-.01em}.b i{font-style:normal;color:#8b7cf6}
.s{width:34px;height:34px;border-radius:50%;border:3px solid #26262e;border-top-color:#8b7cf6;animation:r .8s linear infinite}
@keyframes r{to{transform:rotate(360deg)}}
p{margin:0;color:#a3a3ad;max-width:420px}a.k{display:inline-block;margin-top:6px;padding:11px 18px;border-radius:12px;background:#8b7cf6;color:#0b0b0f;font-weight:700;text-decoration:none}
a.l{color:#8b7cf6}
</style></head><body>
<div class="w" id="w"><div class="b">GPU<i>24</i></div>
<?php if ($target === '') : ?>
<p>This link is no longer active. The pod may have been deleted.</p><a class="k" href="<?php echo $home; ?>">Back to GPU24</a>
<?php else : ?>
<div class="s" id="s"></div><p id="m">Opening your workspace…</p><a class="k" id="k" href="#" rel="noopener" hidden>Continue</a>
<?php endif; ?></div>
<?php if ($target !== '') : ?>
<script>
(function(){
var T=<?php echo wp_json_encode($target . '/'); ?>,C=<?php echo wp_json_encode($check); ?>,n=0,m=document.getElementById('m');
function go(){
  fetch(C,{cache:'no-store'}).then(function(r){return r.json()}).then(function(d){
    if(d&&d.ready){
      if(d.embed){var f=document.createElement('iframe');f.src=T;f.allow='camera *; microphone *; fullscreen *; autoplay *; clipboard-read *; clipboard-write *; display-capture *';f.setAttribute('allowfullscreen','');f.referrerPolicy='no-referrer';document.body.appendChild(f);f.onload=function(){document.getElementById('w').style.display='none'};return}
      document.getElementById('s').style.display='none';m.textContent='Your workspace is ready. It opens in its own window.';var k=document.getElementById('k');k.href=T;k.hidden=false;return}
    n++;m.textContent=n>3?'Still starting. Models take a few minutes to load after a pod starts. This page opens by itself when it is ready.':'Opening your workspace…';setTimeout(go,n>20?6000:3000);
  }).catch(function(){setTimeout(go,4000)});
}
go();
})();
</script>
<?php endif; ?>
</body></html><?php
        exit;
    }

    /** Web app manifest and service worker, served under /gpu24/ so the app can be installed. */
    private static function pwa($what)
    {
        $settings = GPU24_Cloud::settings();
        $name = trim((string) ($settings['company'] ?? '')) ?: 'GPU24';
        $img  = GPU24_URL . 'assets/img/';
        nocache_headers();
        if ($what === 'manifest') {
            header('Content-Type: application/manifest+json; charset=utf-8');
            echo wp_json_encode([
                'id'               => '/gpu24/',
                'name'             => $name . ' Cloud',
                'short_name'       => $name,
                'description'      => 'Rent GPUs, deploy AI models and manage your wallet.',
                'start_url'        => home_url('/gpu24/'),
                'scope'            => home_url('/gpu24/'),
                'display'          => 'standalone',
                'orientation'      => 'any',
                'background_color' => '#000000',
                'theme_color'      => '#000000',
                'icons'            => [
                    ['src' => $img . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                    ['src' => $img . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                    ['src' => $img . 'icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
                ],
            ], JSON_UNESCAPED_SLASHES);
            exit;
        }
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /gpu24/');
        $assets = wp_json_encode(GPU24_URL . 'assets/');
        $ver    = wp_json_encode('g24-' . GPU24_VERSION);
        echo "var CACHE = {$ver}, ASSETS = {$assets};\n";
        echo <<<'JS'
var OFFLINE = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#000000"><title>Offline</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#000;color:#f4f4f6;font:16px/1.5 -apple-system,Segoe UI,Roboto,sans-serif;text-align:center;padding:24px}button{margin-top:16px;border:0;border-radius:14px;padding:12px 22px;font:inherit;font-weight:700;background:#8b7cf6;color:#0b0b0d}</style></head><body><div><h1 style="font-size:22px;margin:0 0 6px">You are offline</h1><p style="color:#9a9aa6;margin:0">Check your internet connection and try again.</p><button onclick="location.reload()">Try again</button></div></body></html>';
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k.indexOf('g24-') === 0 && k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () { return new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }); }));
    return;
  }
  if (req.url.indexOf(ASSETS) === 0 && req.url.indexOf('/live/') === -1) {
    e.respondWith(caches.open(CACHE).then(function (cache) {
      return cache.match(req).then(function (hit) {
        var net = fetch(req).then(function (res) { if (res && res.ok) cache.put(req, res.clone()); return res; });
        return hit || net;
      });
    }));
  }
});
JS;
        exit;
    }

    public static function render()
    {
        $app = get_query_var('gpu24_app');
        if (!$app) {
            return;
        }

        if (isset($_GET['open'])) {
            self::open_page((string) wp_unslash($_GET['open']), (int) ($_GET['port'] ?? 0));
        }

        $pwa = isset($_GET['g24_pwa']) ? sanitize_key((string) wp_unslash($_GET['g24_pwa'])) : '';
        if ($pwa === 'manifest' || $pwa === 'sw') {
            self::pwa($pwa);
        }

        // The console is for signed-in customers only; visitors go to the sign-in page.
        if (!is_user_logged_in()) {
            wp_safe_redirect(add_query_arg('redirect_to', rawurlencode(home_url($app === 'admin' ? '/gpu24/admin/' : '/gpu24/')), home_url('/login/')), 302);
            exit;
        }

        $settings = GPU24_Cloud::settings();
        $user     = wp_get_current_user();
        $logged   = is_user_logged_in();
        $home     = home_url('/gpu24/');
        $admin_url = home_url('/gpu24/admin/');
        $start    = $app === 'admin' ? 'admin' : 'user';

        $config = [
            'start'        => $start,
            'adminUrl'     => $admin_url,
            'userUrl'      => $home,
            'restUrl'      => rest_url(GPU24_REST::NS),
            'assetsUrl'    => GPU24_URL . 'assets/',
            'nonce'        => wp_create_nonce('wp_rest'),
            'loggedIn'     => $logged,
            'isAdmin'      => $logged && current_user_can('manage_options'),
            'user'         => $logged ? ['id' => $user->ID, 'name' => $user->display_name, 'email' => $user->user_email] : null,
            'loginUrl'     => wp_login_url($start === 'admin' ? $admin_url : $home),
            'registerUrl'  => wp_registration_url(),
            'logoutUrl'    => $logged ? wp_logout_url(home_url('/')) : null,
            'resetUrl'     => wp_lostpassword_url($home),
            'homeUrl'      => $home,
            'version'      => GPU24_VERSION,
            'siteUrl'      => home_url('/'),
            'company'      => $settings['company'],
            'supportEmail' => $settings['support_email'],
        ];

        status_header(200);
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow', true);
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
        include GPU24_DIR . 'templates/app.php';
        exit;
    }
}
