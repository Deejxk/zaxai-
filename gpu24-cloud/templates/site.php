<?php
if (!defined('ABSPATH')) {
    exit;
}
/** @var string $page @var array $urls @var array $contact @var array $models @var array $categories @var array $config @var string $company @var string $assets @var bool $logged */
$v = GPU24_VERSION;
$titles = [
    'landing'  => $company . ' Cloud · Rent GPUs and launch AI models in one click',
    'login'    => 'Sign in · ' . $company,
    'register' => 'Create your account · ' . $company,
    'forgot'   => 'Reset your password · ' . $company,
    'reset'    => 'Choose a new password · ' . $company,
    'privacy'  => 'Privacy Policy · ' . $company,
    'terms'    => 'Terms and Conditions · ' . $company,
];
$desc = $company . ' Cloud rents powerful cloud GPUs by the hour and installs free open-source AI models for images, video, voice and chat in one click. Pay in naira, pause any time.';
$is_auth = in_array($page, ['login', 'register', 'forgot', 'reset'], true);
$img = function ($id) use ($assets, $v) {
    return esc_url($assets . 'img/models/' . $id . '.jpg?v=' . $v);
};
$mark = file_get_contents(GPU24_DIR . 'templates/mark.php');
$today = 'December 2026';
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="color-scheme" id="g24-color-scheme" content="dark">
<meta name="theme-color" id="g24-theme-color" content="#000000">
<meta name="description" content="<?php echo esc_attr($desc); ?>">
<meta property="og:title" content="<?php echo esc_attr($titles[$page]); ?>">
<meta property="og:description" content="<?php echo esc_attr($desc); ?>">
<meta property="og:image" content="<?php echo esc_url($assets . 'img/models/comfyui-flux.jpg'); ?>">
<meta property="og:type" content="website">
<link rel="icon" type="image/svg+xml" id="g24-favicon" href="<?php echo esc_url($assets . 'img/favicon-dark.svg?v=' . $v); ?>" data-base="<?php echo esc_url($assets . 'img/favicon-'); ?>" data-v="<?php echo esc_attr($v); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url($assets . 'img/apple-touch-icon.png'); ?>">
<title><?php echo esc_html($titles[$page]); ?></title>
<script>
(function () {
  var t = null;
  try { t = localStorage.getItem('g24_theme'); } catch (e) {}
  if (t !== 'light') t = 'dark';
  var d = document.documentElement, c = t === 'light' ? '#f5f6fa' : '#000000';
  d.setAttribute('data-theme', t); d.style.backgroundColor = c;
  document.getElementById('g24-theme-color').setAttribute('content', c);
  document.getElementById('g24-color-scheme').setAttribute('content', t);
  var f = document.getElementById('g24-favicon');
  f.setAttribute('href', f.getAttribute('data-base') + t + '.svg?v=' + f.getAttribute('data-v'));
})();
</script>
<link rel="stylesheet" href="<?php echo esc_url($assets . 'site.css?v=' . $v); ?>">
<?php include GPU24_DIR . 'templates/nozoom.php'; ?>
</head>
<body class="s-body s-<?php echo esc_attr($page); ?>">

<header class="s-nav" id="s-nav">
  <div class="s-wrap s-nav-in">
    <a class="s-logo" href="<?php echo esc_url($urls['home']); ?>" aria-label="<?php echo esc_attr($company); ?> home"><?php echo $mark; // phpcs:ignore ?><span><?php echo esc_html($company); ?></span></a>
    <?php if ($page === 'landing') : ?>
    <nav class="s-links" id="s-links" aria-label="Main">
      <?php
      $menu = [
          ['#models', 'Models', 'See what you can create', 'M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5M9 9h.01'],
          ['#how', 'How it works', 'From sign-up to a running model', 'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'],
          ['#features', 'Features', 'Everything included', 'M13 2 4 14h7l-1 8 9-12h-7z'],
          ['#faq', 'FAQ', 'Quick answers', 'M9.500 9a2.500 2.500 0 1 1 3.500 2.300c-.700.400-1 .900-1 1.700M12 17h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'],
          ['#about', 'About', 'Who we are', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
          ['#contact', 'Contact', 'Talk to our team', 'M3 6h18v12H3zM3 7l9 6 9-6'],
      ];
      foreach ($menu as $n => $it) : ?>
      <a href="<?php echo esc_attr($it[0]); ?>" style="--n:<?php echo (int) $n; ?>"><svg class="s-mi" viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr($it[3]); ?>"/></svg><span class="s-mt"><b><?php echo esc_html($it[1]); ?></b><small><?php echo esc_html($it[2]); ?></small></span><svg class="s-mc" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>
      <?php endforeach; ?>
      <div class="s-menu-cta">
        <?php if ($logged) : ?>
          <a class="s-btn lg full" href="<?php echo esc_url($urls['app']); ?>">Open console</a>
        <?php else : ?>
          <a class="s-btn lg ghost" href="<?php echo esc_url($urls['login']); ?>">Sign in</a>
          <a class="s-btn lg" href="<?php echo esc_url($urls['register']); ?>">Create free account</a>
        <?php endif; ?>
      </div>
    </nav>
    <?php endif; ?>
    <div class="s-nav-act">
      <button class="s-icon" type="button" id="s-theme" aria-label="Switch light and dark mode" title="Light / dark">
        <svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <?php if ($logged) : ?>
        <a class="s-btn" href="<?php echo esc_url($urls['app']); ?>">Open console</a>
      <?php elseif ($is_auth) : ?>
        <a class="s-btn ghost" href="<?php echo esc_url($urls['home']); ?>">Home</a>
      <?php else : ?>
        <a class="s-btn ghost s-hide-sm" href="<?php echo esc_url($urls['login']); ?>">Sign in</a>
        <a class="s-btn" href="<?php echo esc_url($urls['register']); ?>">Get started</a>
      <?php endif; ?>
      <?php if ($page === 'landing') : ?>
      <button class="s-icon s-burger" type="button" id="s-burger" aria-label="Menu" aria-expanded="false" aria-controls="s-links"><span class="s-bars" aria-hidden="true"><i></i><i></i><i></i></span></button>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if ($page === 'landing') :
    $show = [
        ['comfyui-flux', 'Photoreal portraits'], ['wan-video', 'Cinematic video'], ['sdxl-comfyui', 'Fantasy art'], ['z-image-turbo', 'Product and car shots'],
        ['hunyuan-video', 'Sci-fi film scenes'], ['sd-webui', 'Anime illustration'], ['sd35-large', 'Food photography'], ['trellis2-3d', '3D game assets'],
        ['vibevoice', 'Podcast voices'], ['fooocus', 'Architecture renders'], ['ltx-video', 'Fast video clips'], ['yue-music', 'Full songs'],
    ];
    $show = array_values(array_filter($show, function ($s) use ($models) { return isset($models[$s[0]]); }));
    $cats = [
        ['image', 'Images', 'Photoreal pictures, art, edits and upscaling.', 'M4 5h16v14H4zM4 15l4-4 4 4 3-3 5 5M9 9h.01'],
        ['video', 'Video', 'Turn text or a picture into moving scenes.', 'M3 6h13v12H3zM16 10l5-3v10l-5-3'],
        ['voice', 'Voice and music', 'Clone a voice, narrate, sing or compose.', 'M12 3v10M8 7v6a4 4 0 0 0 8 0V7M5 12a7 7 0 0 0 14 0M12 19v2'],
        ['llm', 'Chat and code', 'Private language models with an API.', 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5'],
        ['live', 'Face and lip sync', 'Talking avatars and live portraits.', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0'],
        ['train', 'Training', 'Teach a model your own style or face.', 'M4 19V5M4 19h16M8 15l3-4 3 2 4-6'],
        ['threed', '3D', 'Turn one picture into a 3D model.', 'M12 2l9 5v10l-9 5-9-5V7zM12 12l9-5M12 12v10M12 12L3 7'],
        ['speech', 'Speech to text', 'Transcribe interviews and lectures.', 'M4 6h16M4 12h10M4 18h7M18 14v6M15 17h6'],
    ];
    $counts = [];
    foreach ($models as $m) { $counts[$m['category']] = ($counts[$m['category']] ?? 0) + 1; }
    $total = count($models);
?>
<main>
  <section class="s-hero">
    <div class="s-glow" aria-hidden="true"></div>
    <div class="s-wrap s-hero-in">
      <div class="s-hero-copy">
        <span class="s-pill"><i></i> <?php echo (int) $total; ?> free AI models, ready in one click</span>
        <h1>Powerful GPUs.<br><em>Any AI model.</em><br>One click.</h1>
        <p><?php echo esc_html($company); ?> Cloud rents high-performance GPU servers by the hour and installs the AI model you want for you. Create images, video, voices and chat assistants without buying hardware or touching a command line.</p>
        <div class="s-cta">
          <a class="s-btn lg" href="<?php echo esc_url($logged ? $urls['app'] : $urls['register']); ?>"><?php echo $logged ? 'Open console' : 'Create free account'; ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
          <?php if (!$logged) : ?><a class="s-btn lg ghost" href="<?php echo esc_url($urls['login']); ?>">Sign in</a><?php endif; ?>
        </div>
        <ul class="s-ticks">
          <li>Pay by the hour in naira</li><li>Pause any time</li><li>No setup needed</li>
        </ul>
        <p class="s-built">Built and developed by <b>ZaxCommerce Group</b></p>
      </div>
      <div class="s-hero-art" aria-hidden="true">
        <figure class="a"><img src="<?php echo $img('comfyui-flux'); ?>" alt="" width="1280" height="534"><figcaption>Image · made on <?php echo esc_html($company); ?></figcaption></figure>
        <figure class="b"><img src="<?php echo $img('wan-video'); ?>" alt="" width="1280" height="534" loading="lazy"><figcaption>Video</figcaption></figure>
        <figure class="c"><img src="<?php echo $img('xtts'); ?>" alt="" width="1280" height="534" loading="lazy"><figcaption>Voice</figcaption></figure>
      </div>
    </div>
    <div class="s-wrap">
      <dl class="s-stats">
        <div><dt><?php echo (int) $total; ?>+</dt><dd>open-source models</dd></div>
        <div><dt>1 click</dt><dd>to install and launch</dd></div>
        <div><dt>Hourly</dt><dd>billing, no contract</dd></div>
        <div><dt>24/7</dt><dd>built-in AI assistant</dd></div>
      </dl>
    </div>
  </section>

  <section class="s-sec" id="models">
    <div class="s-wrap">
      <div class="s-head"><span class="s-eyebrow">Made on <?php echo esc_html($company); ?></span><h2>See what you can create</h2><p>Every picture below was generated on a <?php echo esc_html($company); ?> GPU server. Pick a model, press launch and start making your own.</p></div>
      <div class="s-gallery">
        <?php foreach ($show as $i => $s) : $m = $models[$s[0]]; ?>
        <figure class="s-shot<?php echo in_array($i, [0, 5, 6, 11], true) ? ' wide' : ''; ?>">
          <img src="<?php echo $img($m['id']); ?>" alt="<?php echo esc_attr($s[1] . ' created with ' . $m['name']); ?>" width="1280" height="534" loading="lazy" decoding="async">
          <figcaption><b><?php echo esc_html($s[1]); ?></b><span><?php echo esc_html($m['name']); ?></span></figcaption>
        </figure>
        <?php endforeach; ?>
      </div>
      <div class="s-cats">
        <?php foreach ($cats as $c) : if (empty($counts[$c[0]])) { continue; } ?>
        <div class="s-cat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?php echo esc_attr($c[3]); ?>"/></svg><div><b><?php echo esc_html($c[1]); ?></b><span><?php echo esc_html($c[2]); ?></span></div><i><?php echo (int) $counts[$c[0]]; ?></i></div>
        <?php endforeach; ?>
      </div>
      <p class="s-center"><a class="s-btn" href="<?php echo esc_url($logged ? $urls['app'] . '#/market' : $urls['register']); ?>">Browse the Model Market</a></p>
    </div>
  </section>

  <section class="s-sec alt" id="how">
    <div class="s-wrap">
      <div class="s-head"><span class="s-eyebrow">How it works</span><h2>From idea to running model in minutes</h2></div>
      <ol class="s-steps">
        <li><span>1</span><h3>Create your account</h3><p>Sign up free and add funds to your wallet by bank transfer or card. You only spend what you use.</p></li>
        <li><span>2</span><h3>Pick a model</h3><p>Choose from the Model Market, or just tell the AI assistant what you want to make. It picks the right model and GPU for you.</p></li>
        <li><span>3</span><h3>Launch in one click</h3><p>We install everything on a fast GPU server. When it is ready, your workspace opens right in your browser.</p></li>
        <li><span>4</span><h3>Pause when done</h3><p>Pause to stop GPU billing. Your model and files stay saved, so you continue later without waiting again.</p></li>
      </ol>
    </div>
  </section>

  <section class="s-sec" id="features">
    <div class="s-wrap">
      <div class="s-head"><span class="s-eyebrow">Why <?php echo esc_html($company); ?></span><h2>Everything you need to build with AI</h2></div>
      <div class="s-feats">
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg><h3>One-click models</h3><p>No drivers, no downloads, no terminal. Each model is tested and installed for you automatically, free of charge.</p></article>
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/></svg><h3>Pay by the hour, in naira</h3><p>Clear hourly prices with no dollar card needed. Billing stops the moment you pause or delete a server.</p></article>
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.6L19.5 10l-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.4zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/></svg><h3>AI assistant that does the work</h3><p>Ask in plain words. The assistant sets up servers, tests them, pauses them and answers questions about your account.</p></article>
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 9l-4 3 4 3M16 9l4 3-4 3M14 5l-4 14"/></svg><h3>API for developers</h3><p>Create API keys, deploy from your own code, and run serverless endpoints that scale with your traffic.</p></article>
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/></svg><h3>Private and secure</h3><p>Each server is yours alone, protected by its own password. Choose certified data centres for sensitive work.</p></article>
        <article><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM11 18h2"/></svg><h3>Works on every device</h3><p>Use it in the browser or install it as an app on Android, iPhone and Windows. Light and dark mode included.</p></article>
      </div>
    </div>
  </section>

  <section class="s-sec alt" id="about">
    <div class="s-wrap s-about">
      <div>
        <span class="s-eyebrow">About us</span>
        <h2>AI computing power for everyone</h2>
        <p><?php echo esc_html($company); ?> Cloud was built to make serious AI hardware easy to reach. The best open-source models need expensive graphics cards that most creators, students, start-ups and studios cannot buy. We rent that power by the hour, in local currency, and remove the technical setup completely.</p>
        <p>Whether you are making content, building a product, training a model or just learning, you get the same tools the big labs use, and you pay only for the time you need.</p>
        <p><?php echo esc_html($company); ?> is built and developed by <b>ZaxCommerce Group</b>.</p>
        <ul class="s-ticks col"><li>Simple, honest hourly pricing</li><li>Models tested before they reach the market</li><li>Real people on support by email, WhatsApp and Telegram</li></ul>
      </div>
      <figure><img src="<?php echo $img('gpt-oss-120b'); ?>" alt="GPU servers in a data centre" width="1280" height="534" loading="lazy"></figure>
    </div>
  </section>

  <section class="s-sec" id="faq">
    <div class="s-wrap s-narrow">
      <div class="s-head"><span class="s-eyebrow">FAQ</span><h2>Questions, answered</h2></div>
      <div class="s-faq">
        <details><summary>What is <?php echo esc_html($company); ?> Cloud?</summary><p>A cloud service that rents GPU servers by the hour and installs open-source AI models on them for you. You use the model in your browser as soon as it is ready.</p></details>
        <details><summary>Do I need technical skills?</summary><p>No. Pick a model and press launch, or ask the AI assistant. Everything is installed automatically.</p></details>
        <details><summary>How am I charged?</summary><p>You add funds to your wallet in naira. While a server is running, it is billed by the hour from your wallet. Pause it and GPU billing stops; only a small hourly fee for saved storage remains until you delete it.</p></details>
        <details><summary>Are the models really free?</summary><p>Yes. The models are open source and installing them costs nothing. You pay only for the GPU time and saved storage you use.</p></details>
        <details><summary>How do I add funds?</summary><p>By bank transfer or card from the Wallet page. For bank transfers, send your receipt on Telegram or WhatsApp and your wallet is credited after confirmation.</p></details>
        <details><summary>Can I use it from my own app?</summary><p>Yes. Create an API key in the console and deploy servers or call serverless endpoints from your own code.</p></details>
        <details><summary>What happens to my files when I pause?</summary><p>They stay saved with your server. When you resume, you continue where you stopped without downloading the model again.</p></details>
      </div>
    </div>
  </section>

  <section class="s-sec alt" id="contact">
    <div class="s-wrap">
      <div class="s-head"><span class="s-eyebrow">Contact</span><h2>We are here to help</h2><p>Questions before you start, or need help with your account? Reach us any time.</p></div>
      <div class="s-contact">
        <?php if ($contact['email']) : ?><a href="mailto:<?php echo esc_attr($contact['email']); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM3 7l9 6 9-6"/></svg><b>Email</b><span><?php echo esc_html($contact['email']); ?></span></a><?php endif; ?>
        <?php if ($contact['whatsapp']) : ?><a href="https://wa.me/<?php echo esc_attr($contact['whatsapp']); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7zM9 9.500c0 3 2.500 5.500 5.500 5.500l1.500-1.500-2-1-1 1c-1-.5-2-1.500-2.500-2.500l1-1-1-2z"/></svg><b>WhatsApp</b><span>+<?php echo esc_html($contact['whatsapp']); ?></span></a><?php endif; ?>
        <?php if ($contact['telegram']) : ?><a href="https://t.me/<?php echo esc_attr($contact['telegram']); ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 4 3 11l5 2 2 6 3-4 5 4zM8 13l9-6-7 8"/></svg><b>Telegram</b><span>@<?php echo esc_html($contact['telegram']); ?></span></a><?php endif; ?>
        <a href="<?php echo esc_url($logged ? $urls['app'] . '#/assistant' : $urls['register']); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.6L19.5 10l-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.400z"/></svg><b>AI assistant</b><span>Instant answers, 24/7, inside the console</span></a>
      </div>
    </div>
  </section>

  <section class="s-band">
    <div class="s-wrap">
      <h2>Start creating today</h2>
      <p>Create your free account and launch your first model in minutes.</p>
      <a class="s-btn lg light" href="<?php echo esc_url($logged ? $urls['app'] : $urls['register']); ?>"><?php echo $logged ? 'Open console' : 'Get started free'; ?></a>
    </div>
  </section>
</main>

<?php elseif ($is_auth) :
    $side = ['login' => 'flux2-dev', 'register' => 'comfyui-flux', 'forgot' => 'hidream', 'reset' => 'hidream'][$page];
?>
<main class="s-auth">
  <section class="s-auth-card">
    <?php if ($page === 'login') : ?>
      <h1>Welcome back</h1><p class="s-sub">Sign in to your <?php echo esc_html($company); ?> console.</p>
      <form id="s-form" data-kind="login" novalidate>
        <label>Email or username<input type="text" name="login" autocomplete="username" inputmode="email" required></label>
        <label>Password<span class="s-pass"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="s-eye" aria-label="Show password">Show</button></span></label>
        <div class="s-row"><label class="s-check"><input type="checkbox" name="remember" checked> Keep me signed in</label><a href="<?php echo esc_url($urls['forgot']); ?>">Forgot password?</a></div>
        <p class="s-err" role="alert" hidden></p>
        <button class="s-btn lg full" type="submit">Sign in</button>
      </form>
      <p class="s-alt">New to <?php echo esc_html($company); ?>? <a href="<?php echo esc_url($urls['register']); ?>">Create a free account</a></p>
    <?php elseif ($page === 'register') : ?>
      <h1>Create your account</h1><p class="s-sub">Free to join. Pay only for the GPU time you use.</p>
      <form id="s-form" data-kind="register" novalidate>
        <label>Full name<input type="text" name="name" autocomplete="name" required></label>
        <label>Email<input type="email" name="email" autocomplete="email" inputmode="email" required></label>
        <label>Password<span class="s-pass"><input type="password" name="password" autocomplete="new-password" minlength="8" required><button type="button" class="s-eye" aria-label="Show password">Show</button></span><small>At least 8 characters.</small></label>
        <input type="text" name="website" class="s-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <label class="s-check"><input type="checkbox" name="agree" required> <span>I agree to the <a href="<?php echo esc_url($urls['terms']); ?>" target="_blank">Terms</a> and <a href="<?php echo esc_url($urls['privacy']); ?>" target="_blank">Privacy Policy</a></span></label>
        <p class="s-err" role="alert" hidden></p>
        <button class="s-btn lg full" type="submit">Create account</button>
      </form>
      <p class="s-alt">Already have an account? <a href="<?php echo esc_url($urls['login']); ?>">Sign in</a></p>
    <?php elseif ($page === 'forgot') : ?>
      <h1>Reset your password</h1><p class="s-sub">Enter your email and we will send you a link to choose a new password.</p>
      <form id="s-form" data-kind="forgot" novalidate>
        <label>Email<input type="email" name="email" autocomplete="email" inputmode="email" required></label>
        <p class="s-err" role="alert" hidden></p><p class="s-ok" role="status" hidden></p>
        <button class="s-btn lg full" type="submit">Send reset link</button>
      </form>
      <p class="s-alt"><a href="<?php echo esc_url($urls['login']); ?>">Back to sign in</a></p>
    <?php else : ?>
      <h1>Choose a new password</h1><p class="s-sub">Pick a new password for your account.</p>
      <form id="s-form" data-kind="reset" novalidate>
        <label>New password<span class="s-pass"><input type="password" name="password" autocomplete="new-password" minlength="8" required><button type="button" class="s-eye" aria-label="Show password">Show</button></span><small>At least 8 characters.</small></label>
        <p class="s-err" role="alert" hidden></p>
        <button class="s-btn lg full" type="submit">Save and sign in</button>
      </form>
      <p class="s-alt"><a href="<?php echo esc_url($urls['forgot']); ?>">Request a new link</a></p>
    <?php endif; ?>
  </section>
  <aside class="s-auth-side" aria-hidden="true">
    <img src="<?php echo $img($side); ?>" alt="">
    <div><b>Create anything with AI</b><span>Images, video, voice and chat models, ready in one click on fast GPUs.</span><small>Image generated on <?php echo esc_html($company); ?></small></div>
  </aside>
</main>

<?php else : ?>
<main class="s-legal s-wrap s-narrow">
<?php if ($page === 'privacy') : ?>
  <h1>Privacy Policy</h1><p class="s-sub">Last updated: <?php echo esc_html($today); ?></p>
  <p>This policy explains what information <?php echo esc_html($company); ?> Cloud ("<?php echo esc_html($company); ?>", "we", "us") collects when you use our website, console and services, how we use it and the choices you have. We handle personal data in line with the Nigeria Data Protection Act 2023 and other laws that apply to us.</p>
  <h2>1. Information we collect</h2>
  <ul>
    <li><b>Account details:</b> your name, email address and password (stored in hashed form).</li>
    <li><b>Payment records:</b> deposit amounts, references, dates and status. Card payments are handled by our payment processor; we do not store your card number. For bank transfers we keep the reference and any receipt you send us.</li>
    <li><b>Service usage:</b> the servers and models you launch, how long they run, storage used, charges, API keys you create (stored in hashed form) and support messages.</li>
    <li><b>Assistant conversations:</b> messages you send to the built-in AI assistant, so it can answer and act on your request.</li>
    <li><b>Technical data:</b> IP address, browser and device type, and cookies needed to keep you signed in and remember your display preferences.</li>
  </ul>
  <h2>2. Your content</h2>
  <p>Files, prompts, models and outputs on the GPU servers you rent belong to you. We do not look at, sell or use that content to train models. It is removed when you delete the server and its storage.</p>
  <h2>3. How we use information</h2>
  <ul><li>To create and secure your account and provide the services you request.</li><li>To bill usage, process deposits and prevent fraud and abuse.</li><li>To give support and send service messages such as low-balance or security notices.</li><li>To maintain, protect and improve the service.</li><li>To meet legal obligations.</li></ul>
  <h2>4. Who we share it with</h2>
  <p>We do not sell personal data. We share only what is needed with: infrastructure partners that host the GPU servers; payment processors that handle deposits; the AI provider that powers the assistant, which receives the messages you send to it; email and communication providers; and authorities when the law requires it. These partners may process data outside Nigeria; where they do, we rely on appropriate safeguards.</p>
  <h2>5. Cookies</h2>
  <p>We use only essential cookies and local storage: to keep you signed in, protect your session and remember choices such as light or dark mode. We do not use advertising cookies.</p>
  <h2>6. How long we keep it</h2>
  <p>We keep account and billing records while your account is open and afterwards for as long as tax, accounting and legal rules require. Server content is deleted when you delete the server. You can ask us to close your account at any time.</p>
  <h2>7. Security</h2>
  <p>We use encryption in transit, hashed passwords and API keys, access controls and per-server passwords. No online service can be completely secure, so please use a strong, unique password and keep your API keys private.</p>
  <h2>8. Your rights</h2>
  <p>You may ask to see, correct, export or delete your personal data, object to or restrict certain uses, and withdraw consent where we rely on it. You may also complain to the Nigeria Data Protection Commission. To use these rights, contact us using the details below.</p>
  <h2>9. Children</h2>
  <p>The service is for people aged 18 and over. We do not knowingly collect data from children.</p>
  <h2>10. Changes</h2>
  <p>We may update this policy. If the changes are significant we will tell you in the console or by email. The date at the top shows the latest version.</p>
  <h2>11. Contact</h2>
  <p>Questions about privacy? <?php if ($contact['email']) : ?>Email <a href="mailto:<?php echo esc_attr($contact['email']); ?>"><?php echo esc_html($contact['email']); ?></a>.<?php else : ?>Contact us from the <a href="<?php echo esc_url($urls['home']); ?>#contact">contact section</a>.<?php endif; ?></p>
<?php else : ?>
  <h1>Terms and Conditions</h1><p class="s-sub">Last updated: <?php echo esc_html($today); ?></p>
  <p>These terms are an agreement between you and <?php echo esc_html($company); ?> Cloud ("<?php echo esc_html($company); ?>", "we", "us"). By creating an account or using the service you accept them. If you do not agree, please do not use the service.</p>
  <h2>1. The service</h2>
  <p><?php echo esc_html($company); ?> rents cloud GPU servers by the hour and offers one-click installation of third-party open-source AI models, serverless endpoints, an API and an AI assistant. Features may change as we improve the service.</p>
  <h2>2. Your account</h2>
  <p>You must be at least 18 and give accurate information. You are responsible for everything done through your account, your password and your API keys. Tell us quickly if you think your account has been accessed without permission.</p>
  <h2>3. Wallet, prices and billing</h2>
  <ul>
    <li>The service is prepaid. You add funds to your wallet in naira and usage is deducted from it.</li>
    <li>Running servers are billed by the hour at the price shown when you launch. Saved storage is billed hourly for as long as it exists, including while a server is paused.</li>
    <li>If your balance runs out, servers may be paused or stopped, and storage may be deleted after a period of non-payment.</li>
    <li>Prices can change; new prices apply to servers launched or resumed after the change.</li>
    <li>Bank-transfer deposits are credited after we confirm them. Deposits that cannot be confirmed are not credited.</li>
  </ul>
  <h2>4. Refunds</h2>
  <p>Usage already consumed is not refundable. If you believe you were charged in error, contact support within 14 days and we will review it. Unused wallet balance may be refunded on request to the original payer, less any processing costs, unless it came from a bonus or promotion.</p>
  <h2>5. Acceptable use</h2>
  <p>You agree not to use the service to:</p>
  <ul>
    <li>break any law or the rights of others;</li>
    <li>create or share sexual content involving minors, or non-consensual intimate or defamatory content of real people;</li>
    <li>imitate a real person's face, voice or likeness without their consent, or to deceive or defraud anyone; synthetic media of real people must be clearly labelled;</li>
    <li>mine cryptocurrency, send spam, attack or scan other systems, or spread malware;</li>
    <li>resell the service without our written agreement, or try to get around billing or security.</li>
  </ul>
  <p>We may suspend or close accounts that break these rules, and remove servers involved, without refund of amounts already used.</p>
  <h2>6. Your content and third-party models</h2>
  <p>You keep ownership of what you upload and create. You are responsible for it and for having the rights to use it. Models in the Model Market are made by third parties under their own licences; you must follow those licences. We do not guarantee the accuracy, quality or suitability of any model output.</p>
  <h2>7. Availability and data</h2>
  <p>We work to keep the service running but do not promise it will be uninterrupted or error-free. GPU stock varies. Community cloud servers can be less reliable than secure cloud servers. Keep your own backups: deleting a server permanently deletes its storage, and hardware faults can cause data loss.</p>
  <h2>8. Liability</h2>
  <p>The service is provided "as is". To the extent the law allows, we are not liable for indirect or consequential loss, lost profit or lost data, and our total liability for any claim is limited to the amount you paid us in the three months before the claim arose. Nothing in these terms limits liability that cannot be limited by law.</p>
  <h2>9. Ending the agreement</h2>
  <p>You may stop using the service and ask us to close your account at any time. We may suspend or end access if you break these terms or if required by law.</p>
  <h2>10. Changes to these terms</h2>
  <p>We may update these terms. We will post the new version here and, for significant changes, tell you in the console or by email. Continuing to use the service means you accept the updated terms.</p>
  <h2>11. Governing law</h2>
  <p>These terms are governed by the laws of the Federal Republic of Nigeria. Disputes will first be discussed in good faith and, if not resolved, handled by the Nigerian courts.</p>
  <h2>12. Contact</h2>
  <p><?php if ($contact['email']) : ?>Email <a href="mailto:<?php echo esc_attr($contact['email']); ?>"><?php echo esc_html($contact['email']); ?></a><?php else : ?>Use the <a href="<?php echo esc_url($urls['home']); ?>#contact">contact section</a><?php endif; ?> for any question about these terms. See also our <a href="<?php echo esc_url($urls['privacy']); ?>">Privacy Policy</a>.</p>
<?php endif; ?>
</main>
<?php endif; ?>

<div class="s-scrim" id="s-scrim" hidden></div>
<?php if (!$is_auth) : ?>
<footer class="s-foot">
  <div class="s-wrap s-foot-in">
    <div class="s-foot-brand">
      <a class="s-logo" href="<?php echo esc_url($urls['home']); ?>"><?php echo $mark; // phpcs:ignore ?><span><?php echo esc_html($company); ?></span></a>
      <p>Cloud GPUs and one-click AI models, billed by the hour in naira.</p>
    </div>
    <nav aria-label="Product"><b>Product</b><a href="<?php echo esc_url($urls['home']); ?>#models">Models</a><a href="<?php echo esc_url($urls['home']); ?>#how">How it works</a><a href="<?php echo esc_url($urls['home']); ?>#features">Features</a><a href="<?php echo esc_url($urls['home']); ?>#faq">FAQ</a></nav>
    <nav aria-label="Company"><b>Company</b><a href="<?php echo esc_url($urls['home']); ?>#about">About us</a><a href="<?php echo esc_url($urls['home']); ?>#contact">Contact</a><a href="<?php echo esc_url($urls['privacy']); ?>">Privacy Policy</a><a href="<?php echo esc_url($urls['terms']); ?>">Terms and Conditions</a></nav>
    <nav aria-label="Account"><b>Account</b><?php if ($logged) : ?><a href="<?php echo esc_url($urls['app']); ?>">Open console</a><?php else : ?><a href="<?php echo esc_url($urls['login']); ?>">Sign in</a><a href="<?php echo esc_url($urls['register']); ?>">Create account</a><?php endif; ?>
      <?php if ($contact['email']) : ?><a href="mailto:<?php echo esc_attr($contact['email']); ?>"><?php echo esc_html($contact['email']); ?></a><?php endif; ?></nav>
  </div>
  <div class="s-wrap s-copy"><span>© <?php echo esc_html(gmdate('Y') . ' ' . $company); ?> Cloud. All rights reserved. Built by <b>ZaxCommerce Group</b>.</span><span><a href="<?php echo esc_url($urls['privacy']); ?>">Privacy</a> · <a href="<?php echo esc_url($urls['terms']); ?>">Terms</a></span></div>
</footer>
<?php else : ?>
<footer class="s-auth-foot"><a href="<?php echo esc_url($urls['privacy']); ?>">Privacy</a> · <a href="<?php echo esc_url($urls['terms']); ?>">Terms</a> · © <?php echo esc_html(gmdate('Y') . ' ' . $company); ?> · Built by ZaxCommerce Group</footer>
<?php endif; ?>

<script>window.G24S = <?php echo wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?php echo esc_url($assets . 'site.js?v=' . $v); ?>" defer></script>
</body>
</html>
