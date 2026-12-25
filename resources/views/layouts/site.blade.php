<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lens for Laravel: find and fix accessibility issues')</title>
    <meta name="description" content="@yield('description', 'Lens scans your Laravel app in a real browser, checks it against WCAG and takes you to the Blade, React or Vue file behind each issue.')">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#17181b" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Lens for Laravel: find and fix accessibility issues')">
    <meta property="og:description" content="@yield('description', 'Lens scans your Laravel app in a real browser, checks it against WCAG and takes you to the Blade, React or Vue file behind each issue.')">
    <meta property="og:image" content="{{ asset('assets/social-card.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <script>
        (() => {
            let saved;
            try {
                saved = localStorage.getItem('lens-theme');
            } catch (_) {}
            document.documentElement.classList.toggle('dark', saved === 'dark' || (!saved && matchMedia(
                '(prefers-color-scheme: dark)').matches));
        })();
    </script>
    <link rel="preload" href="{{ Vite::asset('resources/fonts/hanken.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <a href="#main-content" class="skip-link">Skip to @yield('skip-label', 'main content')</a>
    <header class="site-header wrap">
        <div class="top pad">
            <x-brand />
            <nav aria-label="Main navigation">
                <ul>
                    <li><a class="tool" href="{{ route('docs') }}" @if (request()->routeIs('docs*') && ! request()->is('docs/upgrade-v3')) aria-current="true" @endif>Documentation</a></li>
                    <li><a class="tool" href="{{ route('docs.show', 'upgrade-v3') }}" @if (request()->is('docs/upgrade-v3')) aria-current="page" @endif>Upgrade guide</a></li>
                    <li><x-github-stars-link :stars="$githubStars" class="tool" /></li>
                </ul>
            </nav>
            <button class="tool" type="button" data-theme-toggle aria-pressed="false">Dark theme</button>
            <button class="tool menu" type="button" data-menu-open aria-haspopup="dialog" aria-controls="site-menu">Menu</button>
        </div>
    </header>

    @yield('body')

    <footer class="site-footer wrap rule">
        <div class="in pad">
            <x-brand />
            <nav aria-label="Footer">
                <ul>
                    <li><a class="tool" href="{{ route('docs') }}">Documentation</a></li>
                    <li><a class="tool" href="https://github.com/{{ config('services.github.repository') }}" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">GitHub</a></li>
                    <li><a class="tool" href="https://github.com/{{ config('services.github.repository') }}/issues" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Report an issue</a></li>
                    <li><a class="tool" href="https://github.com/sponsors/jakub-lipinski" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Sponsor</a></li>
                </ul>
            </nav>
        </div>
        <div class="footer-note pad">
            <p>axe-core automates many high-confidence checks, but neither axe-core nor Lens proves full WCAG conformance. Manual testing remains required.</p>
            <p>Created by <a href="https://lipinskijakub.pl/" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Jakub Lipiński</a>. MIT license.</p>
        </div>
        <nav class="also pad rule" aria-labelledby="also-try">
            <h2 id="also-try">Also try</h2>
            <ul>
                <li><a href="https://oxidize.lipinskijakub.pl/" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><img src="{{ asset('assets/oxidize-mark.svg') }}" width="24" height="24" alt=""><span><strong>Oxidize for Laravel</strong> PHP and Rust side by side</span></a></li>
                <li><a href="https://consent.lipinskijakub.pl/" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><img src="{{ asset('assets/consent-mark.svg') }}" width="24" height="24" alt=""><span><strong>Consent for Laravel</strong> cookie consent</span></a></li>
            </ul>
        </nav>
    </footer>

    <dialog class="side" id="site-menu" aria-label="Menu">
        <div class="close"><button class="tool" type="button" data-close>Close menu</button></div>
        <nav aria-label="Mobile navigation">
            <ul>
                <li><a class="tool" href="{{ route('home') }}#features">What Lens looks for</a></li>
                <li><a class="tool" href="{{ route('docs') }}">Documentation</a></li>
                <li><a class="tool" href="{{ route('docs.show', 'upgrade-v3') }}">Upgrade guide</a></li>
                <li><a class="tool" href="https://github.com/{{ config('services.github.repository') }}" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">GitHub</a></li>
                <li><button class="tool" type="button" data-theme-toggle aria-pressed="false">Dark theme</button></li>
            </ul>
        </nav>
    </dialog>

    <div id="copy-status" class="sr-only" role="status" aria-atomic="true"></div>
    <template id="copy-icons"><x-icon name="copy"/><x-icon name="check"/></template>
    <span id="new-tab-description" hidden>Opens in a new tab.</span>
</body>

</html>
