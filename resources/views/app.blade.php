<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0B2A66">
        <link rel="icon" type="image/svg+xml" href="/images/logo-sac.svg">
        <link rel="alternate icon" href="/favicon.ico">
        {{-- Application installable (PWA) --}}
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/images/app/apple-touch-icon.png">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="DEAL TO DEAL">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        @php($seo = \App\Support\Seo::head($page['props'] ?? [], '/'.ltrim(request()->path(), '/')))
        <title inertia>{{ $seo['title'] }}</title>
        {{-- Référencement : réglé par le super administrateur (Centre de contrôle → Référencement). --}}
        <meta name="description" content="{{ $seo['description'] }}">
        <meta name="robots" content="{{ $seo['index'] ? 'index, follow' : 'noindex, nofollow' }}">
        <link rel="canonical" href="{{ $seo['url'] }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ \App\Support\SiteSettings::name() }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:url" content="{{ $seo['url'] }}">
        <meta name="twitter:card" content="summary_large_image">
        @if ($seo['google'])<meta name="google-site-verification" content="{{ $seo['google'] }}">@endif
        @if ($seo['bing'])<meta name="msvalidate.01" content="{{ $seo['bing'] }}">@endif
        {{-- Écran d'ouverture : affiché dès les premiers octets, avant le chargement du site. --}}
        <style>
            #splash { position: fixed; inset: 0; z-index: 9999; display: grid; place-items: center; background: radial-gradient(circle at 50% 40%, #1450C8 0%, #0B2A66 55%, #071C45 100%); transition: opacity .45s ease, visibility .45s ease; }
            #splash.is-done { opacity: 0; visibility: hidden; }
            #splash .sp-box { display: flex; flex-direction: column; align-items: center; gap: 18px; }
            #splash .sp-bag { width: 92px; height: 92px; border-radius: 26px; background: #fff; display: grid; place-items: center; box-shadow: 0 18px 40px rgba(0,0,0,.25); animation: sp-drop .7s cubic-bezier(.2,1.4,.4,1) both; }
            #splash .sp-bag img { width: 66px; height: 66px; animation: sp-swing 1.6s ease-in-out .7s infinite; transform-origin: 50% 10%; }
            #splash .sp-word { font: 800 22px/1 Montserrat, system-ui, Arial, sans-serif; color: #fff; letter-spacing: .5px; display: flex; gap: 6px; align-items: center; }
            #splash .sp-word span { opacity: 0; animation: sp-up .5s ease-out both; }
            #splash .sp-word span:nth-child(1) { animation-delay: .35s; }
            #splash .sp-word span:nth-child(2) { animation-delay: .5s; background: #FDB913; color: #071C45; border-radius: 4px; padding: 3px 5px; font-size: 13px; }
            #splash .sp-word span:nth-child(3) { animation-delay: .65s; }
            #splash .sp-tag { font: 600 12px/1 Montserrat, system-ui, Arial, sans-serif; color: rgba(255,255,255,.75); opacity: 0; animation: sp-up .5s ease-out .85s both; }
            #splash .sp-bar { width: 140px; height: 4px; border-radius: 4px; background: rgba(255,255,255,.18); overflow: hidden; }
            #splash .sp-bar i { display: block; width: 40%; height: 100%; border-radius: 4px; background: #FDB913; animation: sp-load 1.1s ease-in-out infinite; }
            @keyframes sp-drop { from { opacity: 0; transform: translateY(-40px) scale(.6); } to { opacity: 1; transform: none; } }
            @keyframes sp-swing { 0%, 100% { transform: rotate(0); } 25% { transform: rotate(-6deg); } 75% { transform: rotate(6deg); } }
            @keyframes sp-up { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
            @keyframes sp-load { from { transform: translateX(-110%); } to { transform: translateX(260%); } }
            @media (prefers-reduced-motion: reduce) { #splash *, #splash { animation: none !important; } #splash .sp-word span, #splash .sp-tag { opacity: 1; } }
        </style>
        @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        <div id="splash" aria-hidden="true">
            <div class="sp-box">
                <div class="sp-bag"><img src="/images/logo-sac.svg" alt=""></div>
                <div class="sp-word"><span>DEAL</span><span>TO</span><span>DEAL</span></div>
                <div class="sp-tag">Vos produits, leur réussite</div>
                <div class="sp-bar"><i></i></div>
            </div>
        </div>
        <script>
            // Animation complète à la première visite de la session ; ensuite l'écran disparaît dès que le site est prêt.
            window.__splashMin = sessionStorage.getItem('d2d-splash') ? 0 : 1300;
            window.__splashStart = Date.now();
            try { sessionStorage.setItem('d2d-splash', '1'); } catch (e) {}
        </script>
        @inertia
    </body>
</html>
