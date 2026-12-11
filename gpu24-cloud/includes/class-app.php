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
        $token = $target !== '' ? GPU24_REST::pod_token($pod, $port) : '';
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $check = esc_url_raw(rest_url('gpu24/v1/open/' . preg_replace('/[^A-Za-z0-9]/', '', $pod) . '/' . (int) $port));
        $home = esc_url(home_url('/gpu24/'));
        $back = esc_url(home_url('/gpu24/') . '#/pods/' . preg_replace('/[^A-Za-z0-9]/', '', $pod));
        ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>GPU24 Workspace</title><meta name="theme-color" content="#000000">
<link rel="icon" href="<?php echo esc_url(GPU24_URL . 'assets/img/favicon-dark.svg'); ?>">
<style>
*{box-sizing:border-box}html,body{margin:0;height:100%;background:#000;color:#f4f4f6;font:15px/1.5 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
body{display:flex;flex-direction:column;height:100dvh;overflow:hidden}
.bar{flex:none;height:54px;display:flex;align-items:center;gap:12px;padding:0 14px;padding-left:max(14px,env(safe-area-inset-left));padding-right:max(14px,env(safe-area-inset-right));border-bottom:1px solid #25252c;background:#050507}
.brand{display:flex;align-items:center;gap:9px;text-decoration:none;color:#f4f4f6;font-weight:800;font-size:16px;letter-spacing:-.01em}
.g24-mark{width:42px;height:29px;display:block;--logo-a:#a394ff;--logo-b:#0b0b0d}
.g24-fan{transform-box:fill-box;transform-origin:center;animation:sp 3.2s linear infinite}.g24-fan.rev{animation-direction:reverse}
.sep{width:1px;height:22px;background:#25252c}.what{color:#9a9aa6;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.st{display:inline-flex;align-items:center;gap:7px;padding:5px 11px;border-radius:999px;background:#121216;border:1px solid #25252c;font-size:12px;font-weight:600;color:#b9b9c6;white-space:nowrap}
.st i{width:7px;height:7px;border-radius:50%;background:#e0a63a}.st.ok i{background:#34c98a;box-shadow:0 0 0 4px rgba(52,201,138,.18)}
.sp{flex:1}
.btn{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 13px;border-radius:12px;border:1px solid #25252c;background:#121216;color:#f4f4f6;font:inherit;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}
.btn:hover{border-color:#8b7cf6}/* GPU buttons: a graphics-card shroud with cooling fins and a flowing light bar */ .btn.p { position: relative; isolation: isolate; overflow: hidden; border-color: #6f5fe6; color: #fff; background: linear-gradient(180deg, #a094ff 0%, #8172f5 48%, #6a58e8 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.28), inset 0 -3px 0 rgba(10,8,30,.28), 0 10px 26px -14px rgba(139,124,246,.95); transition: transform .16s ease, box-shadow .22s ease, filter .22s ease, border-color .22s ease; } .btn.p::before { content: ""; position: absolute; inset: 0; z-index: -1; pointer-events: none; background: linear-gradient(105deg, transparent 38%, rgba(255,255,255,.34) 50%, transparent 62%) -160% 0 / 220% 100% no-repeat, repeating-linear-gradient(90deg, rgba(255,255,255,.11) 0 1px, transparent 1px 5px); -webkit-mask-image: linear-gradient(90deg, #000 0, rgba(0,0,0,.25) 22%, rgba(0,0,0,.25) 78%, #000 100%); mask-image: linear-gradient(90deg, #000 0, rgba(0,0,0,.25) 22%, rgba(0,0,0,.25) 78%, #000 100%); transition: background-position .7s ease; } .btn.p::after { content: ""; position: absolute; left: 10%; right: 10%; bottom: 0; height: 2px; z-index: -1; pointer-events: none; border-radius: 2px 2px 0 0; background: linear-gradient(90deg, #5eead4, #c4b5fd, #f0abfc, #5eead4, #c4b5fd) 0 0 / 200% 100%; box-shadow: 0 0 10px rgba(94,234,212,.85); animation: g24-led 3.2s linear infinite; } .btn.p:hover { transform: translateY(-1px); filter: brightness(1.06); color: #fff; background: linear-gradient(180deg, #a094ff 0%, #8172f5 48%, #6a58e8 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.34), inset 0 -3px 0 rgba(10,8,30,.28), 0 16px 34px -12px rgba(139,124,246,1), 0 0 0 1px rgba(163,148,255,.45); } .btn.p:hover::before { background-position: 160% 0, 0 0; } .btn.p:hover::after { animation-duration: 1.1s; left: 4%; right: 4%; } .btn.p:active { transform: translateY(1px) scale(.985); filter: brightness(.96); } .btn.p svg { transition: transform .25s ease; } .btn.p:hover svg { transform: translateX(1px) scale(1.08); } .btn:not(.p) { color: #f4f4f6; border-color: #2e2e3a; background: linear-gradient(180deg, #1c1c25 0%, #131319 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.06), inset 0 -2px 0 rgba(0,0,0,.4); } .btn:not(.p)::before { opacity: .55; } .btn:not(.p)::after { opacity: .35; box-shadow: none; } .btn:not(.p):hover { color: #fff; border-color: #8b7cf6; background: linear-gradient(180deg, #23223a 0%, #16151f 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.08), 0 12px 26px -16px rgba(139,124,246,.9); } .btn:not(.p):hover::after { opacity: 1; box-shadow: 0 0 10px rgba(139,124,246,.9); } .btn.zd { border-color: #d43c41; background: linear-gradient(180deg, #f2666a 0%, #e5484d 50%, #c9353a 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.25), inset 0 -3px 0 rgba(40,0,0,.3), 0 10px 24px -14px rgba(229,72,77,.9); } .btn.zd::after { background: linear-gradient(90deg, #fbbf24, #fecaca, #fb7185, #fbbf24, #fecaca) 0 0 / 200% 100%; box-shadow: 0 0 10px rgba(251,191,36,.8); } .btn.zd:hover { background: linear-gradient(180deg, #f2666a 0%, #e5484d 50%, #c9353a 100%); box-shadow: inset 0 1px 0 rgba(255,255,255,.3), 0 16px 30px -12px rgba(229,72,77,1); } .btn.p.zz { color: #2a2163; border-color: #fff; background: linear-gradient(180deg, #ffffff 0%, #ece9ff 100%); box-shadow: inset 0 -3px 0 rgba(106,88,232,.18), 0 10px 26px -14px rgba(0,0,0,.6); } .btn.p.zz:hover { color: #2a2163; background: linear-gradient(180deg, #ffffff 0%, #e2ddff 100%); } .btn.p.zz::before { background: linear-gradient(105deg, transparent 38%, rgba(139,124,246,.28) 50%, transparent 62%) -160% 0 / 220% 100% no-repeat, repeating-linear-gradient(90deg, rgba(106,88,232,.13) 0 1px, transparent 1px 5px); } .btn.p:disabled, .btn.p[disabled] { transform: none; filter: saturate(.55); } .btn.p:disabled::after, .btn.p[disabled]::after { animation: none; opacity: .25; box-shadow: none; } @keyframes g24-led { to { background-position: -200% 0; } } @media (prefers-reduced-motion: reduce) { .btn.p::after { animation: none; } .btn.p, .btn.p::before, .btn.p svg { transition: none; } }.btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.btn.p{background:#8b7cf6;border-color:#8b7cf6;color:#0b0b0d;height:44px;padding:0 20px;font-size:15px;font-weight:700}
.stage{flex:1;position:relative;min-height:0;background:#050506}
iframe{position:absolute;inset:0;width:100%;height:100%;border:0;background:#050506}
.w{position:absolute;inset:0;display:grid;place-items:center;padding:20px;background:radial-gradient(900px 420px at 50% -10%,rgba(139,124,246,.14),transparent 60%);overflow:auto}
.card{width:min(440px,100%);text-align:center;padding:26px 22px;border-radius:28px;border:1px solid #2a2550;background:radial-gradient(120% 120% at 50% 0%,#1b1740 0%,#0c0b14 55%,#0b0b0d 100%)}
.ga{width:100%;max-width:280px;height:auto;display:block;margin:0 auto 8px;overflow:visible;animation:fl 4.5s ease-in-out infinite}
.ga-ring{fill:#0b0b10;stroke:rgba(255,255,255,.1)}.ga-well{fill:#08080c}.ga-hub{fill:#1b1a2a;stroke:rgba(255,255,255,.14)}.ga-cap{fill:#8b7cf6}
.ga-fan{fill:#6d63b8;transform-box:fill-box;transform-origin:center;animation:sp .8s linear infinite}.ga-fan.rev{animation-direction:reverse}
.ga-led{animation:led 2.4s ease-in-out infinite;filter:drop-shadow(0 0 5px rgba(139,124,246,.9))}
.ga-sweep{fill:rgba(255,255,255,.16);animation:sw 2.6s ease-in-out infinite}
.still .ga-fan{animation-duration:6s}.still .ga-sweep{display:none}
h1{font-size:20px;margin:6px 0 4px;letter-spacing:-.01em}p{margin:0 auto;color:#9a9aa6;max-width:38ch}
.pb{height:7px;border-radius:999px;background:#1a1a22;overflow:hidden;margin:16px 0 8px}.pb i{display:block;height:100%;width:35%;border-radius:inherit;background:linear-gradient(90deg,#8b7cf6,#5eead4);animation:ind 1.6s ease-in-out infinite}
.t{font-size:13px;color:#9a9aa6;font-variant-numeric:tabular-nums}
.act{margin-top:16px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
@keyframes sp{to{transform:rotate(360deg)}}@keyframes fl{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@keyframes led{0%,100%{opacity:.55}50%{opacity:1}}@keyframes sw{0%{transform:translateX(0) skewX(-18deg)}100%{transform:translateX(400px) skewX(-18deg)}}
@keyframes ind{0%{transform:translateX(-110%)}100%{transform:translateX(300%)}}
@media(max-width:560px){.bar{height:48px;gap:8px;padding:0 10px}.what,.sep{display:none}.btn span{display:none}.btn{padding:0 10px}.btn.p span{display:inline}.g24-mark{width:36px;height:25px}.brand{font-size:15px}.st{padding:4px 9px}}
@media(prefers-reduced-motion:reduce){.ga,.ga-fan,.ga-sweep,.ga-led,.g24-fan{animation:none}}
</style></head><body>
<header class="bar"><a class="brand" href="<?php echo $home; ?>" aria-label="GPU24 console"><svg class="g24-mark" viewBox="0 0 64 44" aria-hidden="true"><rect x="2" y="4" width="60" height="30" rx="9.5" fill="var(--logo-a)"/><circle cx="19" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(19 19)"><g class="g24-fan" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><circle cx="45" cy="19" r="10.6" fill="var(--logo-b)"/><g transform="translate(45 19)"><g class="g24-fan rev" fill="var(--logo-a)"><path transform="rotate(0)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(60)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(120)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(180)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(240)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/><path transform="rotate(300)" d="M0 0C-2.3-3-2.1-7.200.800-9.400 3.100-6.600 2.700-3 0 0Z"/></g><circle r="2.5" fill="var(--logo-a)"/></g><rect x="11" y="36.500" width="21" height="4.500" rx="2.200" fill="var(--logo-a)"/></svg><span>GPU24</span></a>
<span class="sep"></span><span class="what">Model workspace</span><span class="sp"></span>
<?php if ($target !== '') : ?><span class="st" id="st"><i></i><b id="stt">Starting</b></span>
<button class="btn" id="fs" type="button" aria-label="Full screen"><svg viewBox="0 0 24 24"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg><span>Full screen</span></button><?php endif; ?>
<a class="btn" href="<?php echo $target !== '' ? $back : $home; ?>" aria-label="Back to console"><svg viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg><span>Console</span></a></header>
<main class="stage" id="stage"><div class="w" id="w"><div class="card" id="card"><svg class="ga" viewBox="0 0 320 190" role="img" aria-label="Graphics card"><defs><linearGradient id="gb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2c2946"/><stop offset="1" stop-color="#121119"/></linearGradient><linearGradient id="gl" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8b7cf6"/><stop offset=".5" stop-color="#5eead4"/><stop offset="1" stop-color="#8b7cf6"/></linearGradient><clipPath id="gc"><rect x="26" y="34" width="278" height="112" rx="16"/></clipPath></defs><rect x="12" y="26" width="12" height="134" rx="3" fill="#3a3a48"/><g fill="#d9a441"><rect x="62.0" y="153" width="4.4" height="11" rx="1"/><rect x="69.4" y="153" width="4.4" height="11" rx="1"/><rect x="76.8" y="153" width="4.4" height="11" rx="1"/><rect x="84.2" y="153" width="4.4" height="11" rx="1"/><rect x="91.6" y="153" width="4.4" height="11" rx="1"/><rect x="99.0" y="153" width="4.4" height="11" rx="1"/><rect x="106.4" y="153" width="4.4" height="11" rx="1"/><rect x="113.8" y="153" width="4.4" height="11" rx="1"/><rect x="121.2" y="153" width="4.4" height="11" rx="1"/><rect x="128.6" y="153" width="4.4" height="11" rx="1"/><rect x="136.0" y="153" width="4.4" height="11" rx="1"/><rect x="143.4" y="153" width="4.4" height="11" rx="1"/><rect x="150.8" y="153" width="4.4" height="11" rx="1"/><rect x="158.2" y="153" width="4.4" height="11" rx="1"/><rect x="165.6" y="153" width="4.4" height="11" rx="1"/><rect x="173.0" y="153" width="4.4" height="11" rx="1"/></g><rect x="48" y="144" width="150" height="10" rx="2" fill="#14351f"/><rect x="26" y="34" width="278" height="112" rx="16" fill="url(#gb)" stroke="rgba(255,255,255,.12)" stroke-width="1.2"/><g clip-path="url(#gc)"><rect x="-40" y="34" width="70" height="112" class="ga-sweep"/></g><g fill="rgba(255,255,255,.1)"><rect x="147.0" y="50" width="1.8" height="80" rx=".9"/><rect x="151.2" y="50" width="1.8" height="80" rx=".9"/><rect x="155.4" y="50" width="1.8" height="80" rx=".9"/><rect x="159.6" y="50" width="1.8" height="80" rx=".9"/><rect x="163.8" y="50" width="1.8" height="80" rx=".9"/><rect x="168.0" y="50" width="1.8" height="80" rx=".9"/><rect x="172.2" y="50" width="1.8" height="80" rx=".9"/></g><g transform="translate(92 90)"><circle r="45" class="ga-ring"/><circle r="40" class="ga-well"/><g class="ga-fan"><path transform="rotate(0)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(40)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(80)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(120)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(160)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(200)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(240)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(280)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(320)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/></g><circle r="8.0" class="ga-hub"/><circle r="3.2" class="ga-cap"/></g><g transform="translate(232 90)"><circle r="45" class="ga-ring"/><circle r="40" class="ga-well"/><g class="ga-fan rev"><path transform="rotate(0)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(40)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(80)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(120)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(160)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(200)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(240)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(280)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/><path transform="rotate(320)" d="M0 0C-9.6 -12.0 -8.0 -29.6 4.0 -36.0 13.6 -24.8 11.2 -11.2 0 0Z"/></g><circle r="8.0" class="ga-hub"/><circle r="3.2" class="ga-cap"/></g><rect x="40" y="40" width="250" height="3.4" rx="1.7" fill="url(#gl)" class="ga-led"/><rect x="262" y="26" width="30" height="9" rx="2.5" fill="#23232d"/></svg>
<?php if ($target === '') : ?>
<h1>This workspace is closed</h1><p>The link is no longer active. The pod may have been paused or deleted.</p><div class="act"><a class="btn p" href="<?php echo $home; ?>"><span>Back to GPU24</span></a></div>
<?php else : ?>
<h1 id="h">Starting your workspace</h1><p id="m">Your GPU is loading the model. This page opens by itself when it is ready.</p>
<div class="pb" id="pb"><i></i></div><div class="t" id="t">0:00</div>
<div class="act"><a class="btn p" id="k" href="#" target="_blank" rel="noopener" hidden><span>Open workspace</span></a></div>
<?php endif; ?></div></div></main>
<?php if ($target !== '') : ?>
<script>
(function(){
var T=<?php echo wp_json_encode($target . GPU24_REST::pod_path($pod, $port) . ($token === '' ? '' : ((int) $port === 8888 ? 'lab?token=' : '?key=') . rawurlencode($token))); ?>,C=<?php echo wp_json_encode($check); ?>,n=0,t0=Date.now(),done=false;
var MV=<?php echo wp_json_encode(esc_url_raw(rest_url('gpu24/v1/pods/' . preg_replace('/[^A-Za-z0-9]/', '', $pod) . '/move'))); ?>,NC=<?php echo wp_json_encode(is_user_logged_in() ? wp_create_nonce('wp_rest') : ''); ?>,moving=false;
window.addEventListener('message',function(e){
  var f=document.querySelector('#stage iframe');if(!f||e.source!==f.contentWindow||!e.data||e.data.g24!=='move-gpu'||moving)return;
  moving=true;$('st').style.display='';$('st').className='st';$('stt').textContent='Moving to a new GPU';
  function bad(m){moving=false;$('stt').textContent='Move failed';try{f.contentWindow.postMessage({g24:'move-failed',message:m},'*')}catch(x){}}
  fetch(MV,{method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':NC,'Content-Type':'application/json'},body:'{}'}).then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d}})}).then(function(x){
    if(!x.ok||!x.d||!x.d.open_url){bad((x.d&&x.d.message)||'Could not move your model. Try again.');return}
    location.replace(x.d.open_url);
  }).catch(function(){bad('Network problem. Check your connection and try again.')});
});
function $(i){return document.getElementById(i)}
var timer=setInterval(function(){if(done)return;var s=Math.floor((Date.now()-t0)/1000);$('t').textContent=Math.floor(s/60)+':'+('0'+s%60).slice(-2)},1000);
function ready(){done=true;clearInterval(timer);$('st').className='st ok';$('stt').textContent='Ready'}
function go(){
  fetch(C,{cache:'no-store'}).then(function(r){return r.json()}).then(function(d){
    if(d&&d.ready){
      if(d.embed){var f=document.createElement('iframe');f.src=T;f.title='Model workspace';f.allow='camera *; microphone *; fullscreen *; autoplay *; clipboard-read *; clipboard-write *; display-capture *';f.setAttribute('allowfullscreen','');f.referrerPolicy='no-referrer';$('stage').appendChild(f);f.onload=function(){ready();$('w').style.display='none';setTimeout(function(){$('st').style.display='none'},2500)};return}
      ready();$('card').className='card still';$('pb').style.display='none';$('t').style.display='none';$('h').textContent='Your workspace is ready';$('m').textContent='This tool opens in its own window.';var k=$('k');k.href=T;k.hidden=false;return}
    n++;if(n>3)$('m').textContent='Still starting. Models take a few minutes to load after a pod starts. This page opens by itself when it is ready.';setTimeout(go,n>20?6000:3000);
  }).catch(function(){setTimeout(go,4000)});
}
$('fs').onclick=function(){var el=document.documentElement;if(document.fullscreenElement){document.exitFullscreen()}else if(el.requestFullscreen){el.requestFullscreen()}else if(el.webkitRequestFullscreen){el.webkitRequestFullscreen()}};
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
// Device notifications: a model is live (or did not start). Tapping opens the assistant chat with the link.
self.addEventListener('push', function (e) {
  var d = {};
  try { d = e.data ? e.data.json() : {}; } catch (x) { d = { body: e.data ? e.data.text() : '' }; }
  var icon = ASSETS + 'img/icon-192.png';
  e.waitUntil(self.registration.showNotification(d.title || 'GPU24', {
    body: d.body || 'Open the chat to see the update.',
    icon: icon, badge: icon, tag: d.tag || 'gpu24', renotify: true, requireInteraction: true,
    data: { url: d.url || self.registration.scope + '#/assistant' }
  }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var url = (e.notification.data && e.notification.data.url) || self.registration.scope + '#/assistant';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
    for (var i = 0; i < list.length; i++) {
      var c = list[i];
      if (c.url.indexOf(self.registration.scope) === 0 && 'focus' in c) {
        c.postMessage({ g24: 'open-chat' });
        return c.focus().then(function (w) { return w && w.navigate ? w.navigate(url).catch(function () {}) : null; });
      }
    }
    return self.clients.openWindow(url);
  }));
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
