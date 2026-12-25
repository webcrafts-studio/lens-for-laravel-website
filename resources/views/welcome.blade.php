@extends('layouts.site')
@section('body')
<main id="main-content" tabindex="-1">
<div class="wrap rule">
  <div class="hero">
    <div class="intro">
      <h1>Find and fix accessibility issues in your Laravel app</h1>
      <p class="lead">Lens opens your pages in a real browser, checks them against WCAG and shows the line of code behind each issue. Your coding agent can write the fix, and Lens scans again to see if it worked.</p>
      <div class="commands"><div class="commands-head"><span>Add it to your project</span><button class="tool" type="button" data-copy="composer require webcrafts-studio/lens-for-laravel --dev&#10;npm install puppeteer --save-dev&#10;php artisan lens:install"><x-icon name="copy"/><x-icon name="check"/>Copy<span class="sr-only"> the install commands</span></button></div><pre><code><span class="line"><span class="w">composer</span> <span class="w">require</span> <span class="w">webcrafts-studio/</span><span class="w">lens-for-laravel</span> <span class="w">--dev</span></span><span class="line"><span class="w">npm</span> <span class="w">install</span> <span class="w">puppeteer</span> <span class="w">--save-dev</span></span><span class="line"><span class="w">php</span> <span class="w">artisan</span> <span class="w">lens:install</span></span></code></pre></div>
      <div class="row"><a class="button" href="{{ route('docs.show', 'quick-start') }}">Read the quick start</a><a class="button plain" href="#dashboard">See the dashboard</a>
        @if ($downloads !== null)
          <p class="downloads"><strong>{{ number_format($downloads) }}</strong> <span>downloads</span></p>
        @endif
      </div>
      <p class="small">Free and open source, for PHP 8.2+ and Laravel 10 to 13.</p>
    </div>
    <div class="film">
      <video data-loop muted loop playsinline preload="none" poster="{{ asset('assets/film/lens-epic-poster.webp') }}" data-still="{{ asset('assets/film/lens-epic-still.webp') }}" data-src="{{ asset('assets/film/lens-epic-loop.mp4') }}" data-src-small="{{ asset('assets/film/lens-epic-loop-small.mp4') }}" width="1360" height="1200" aria-label="Silent film with captions. People surf, sprint and dance, and use the web by touch, by voice or by ear. Lens finds an image without a text alternative in the code, a coding agent writes it and Lens checks it again."></video>
      <div class="controls">
        <button class="tool" type="button" data-pause hidden><x-icon name="pause"/><x-icon name="play"/><span data-pause-text>Pause film</span></button>
        <button class="tool" type="button" data-watch aria-haspopup="dialog" aria-controls="film-player"><x-icon name="volume-2"/>Watch with sound, 39 seconds</button>
      </div>
    </div>
  </div>

  <div class="stack pad rule"><span>Works with</span><ul role="list">@foreach (['blade' => 'Blade', 'livewire' => 'Livewire', 'react' => 'React', 'vue' => 'Vue', 'inertia' => 'Inertia'] as $technology => $label)<li><x-technology-logo :name="$technology"/>{{ $label }}</li>@endforeach</ul></div>

  <section class="split rule blue" id="mcp" aria-labelledby="agent-title">
    <div class="copy">
      <h2 id="agent-title">Your agent writes the fix and Lens checks it</h2>
      <p>Lens works with Claude Code and Codex. Ask for a fix in your own words, and the agent uses Lens to find the issue and to test its change.</p>
      <ol class="steps" role="list">
        <li><x-icon name="message-square"/><div><h3>You ask</h3><p>Name one page or the whole site.</p></div></li>
        <li><x-icon name="file-pen"/><div><h3>The agent makes the change</h3><p>Lens gives it the failing element and the code around it.</p></div></li>
        <li><x-icon name="scan-search"/><div><h3>Lens scans again</h3><p>You find out if the fix worked and if it broke anything else.</p></div></li>
      </ol>
      <p class="more"><a href="{{ route('docs.show', 'mcp') }}">Connect Claude Code or Codex</a></p>
    </div>
    <div class="plane voice">
      <div class="chat">
        <p class="chat-head">Chat with your agent</p>
        <ol role="list">
          <li class="you"><p><span class="sr-only">You: </span>Fix the accessibility issues on /cart</p></li>
          <li>
            <p><span class="sr-only">Agent: </span>I’ll start with a scan of the page.</p>
            <ul class="calls" role="list">
              <li><x-icon name="wrench"/><code><span class="sr-only">Tool call: </span>lens_scan /cart</code><span>1 issue found</span></li>
              <li><x-icon name="wrench"/><code><span class="sr-only">Tool call: </span>lens_issue_context</code><span>cart.blade.php, line 18</span></li>
            </ul>
          </li>
          <li>
            <p><span class="sr-only">Agent: </span>The remove button has no name, so a screen reader can’t say what it does. I’m adding one.</p>
            <code class="diff"><span class="out"><span class="sr-only">Removed: </span><span aria-hidden="true">− </span>&lt;button wire:click="remove"&gt;</span><span class="in"><span class="sr-only">Added: </span><span aria-hidden="true">+ </span>&lt;button wire:click="remove" aria-label="Remove"&gt;</span></code>
            <ul class="calls" role="list">
              <li><x-icon name="wrench"/><code><span class="sr-only">Tool call: </span>lens_verify</code><span>1 issue gone, 0 new</span></li>
            </ul>
          </li>
          <li><p><span class="sr-only">Agent: </span>Done. The button has a name now, and the second scan found nothing new.</p></li>
        </ol>
      </div>
    </div>
  </section>

  <section class="section pad rule" id="features" aria-labelledby="people-title">
    <div class="head"><h2 id="people-title">What Lens looks for, and who it helps</h2><p>The checks follow WCAG 2.0, 2.1 or 2.2, at the level you choose. These are some of the issues they find.</p></div>
    <ul class="people" role="list">
      <li><img src="{{ asset('assets/photos/listen.webp') }}" width="800" height="600" alt="" loading="lazy"><div><h3><x-icon name="volume-x"/>Nothing to read out</h3><p>Buttons, links, images and fields without a name. A screen reader can say what they are, but not what they do.</p></div></li>
      <li><img src="{{ asset('assets/photos/braille.webp') }}" width="800" height="600" alt="" loading="lazy"><div><h3><x-icon name="heading"/>No way to skim</h3><p>Missing page titles, languages, landmarks and headings, which people use to move around with speech or braille.</p></div></li>
      <li><img src="{{ asset('assets/photos/hand.webp') }}" width="800" height="600" alt="" loading="lazy"><div><h3><x-icon name="keyboard"/>Hard to reach</h3><p>Scrolling areas a keyboard can’t get into and, with WCAG 2.2, buttons that are too small or too close together.</p></div></li>
      <li><img src="{{ asset('assets/photos/glasses.webp') }}" width="800" height="600" alt="" loading="lazy"><div><h3><x-icon name="contrast"/>Hard to see</h3><p>Text that blends into its background, links marked only with color, and pages that block zoom.</p></div></li>
    </ul>
  </section>

  <section class="split flip rule yellow" id="dashboard" aria-labelledby="h-dashboard">
    <div class="copy">
      <h2 id="h-dashboard">Go from the report to the file in one click</h2>
      <p>The dashboard runs inside your own app. Each issue shows the failing element, the rule it breaks and the file, which opens in your editor.</p>
      <ul class="steps" role="list">
        <li><x-icon name="scan-eye"/><div><h3>Element preview</h3><p>See the failing element highlighted on its page.</p></div></li>
        <li><x-icon name="history"/><div><h3>History</h3><p>Compare two scans to see what was fixed and what came back.</p></div></li>
        <li><x-icon name="file-down"/><div><h3>PDF report</h3><p>Send the results to someone who doesn’t have the project running.</p></div></li>
      </ul>
      <p class="more"><a href="{{ route('docs.show', 'dashboard') }}">See what the dashboard does</a></p>
    </div>
    <div class="plane aperture"><div class="shot"><picture class="day"><source media="(max-width: 760px)" srcset="{{ asset('assets/screenshots/issue-small-light.webp') }}" width="716" height="952"><img src="{{ asset('assets/screenshots/issue-light.webp') }}" width="1308" height="700" loading="lazy" alt="An issue in the Lens dashboard. It is a WCAG A issue called label. It shows an email input without a label and a button that opens checkout.blade.php at line 33."></picture><picture class="night"><source media="(max-width: 760px)" srcset="{{ asset('assets/screenshots/issue-small-dark.webp') }}" width="716" height="952"><img src="{{ asset('assets/screenshots/issue-dark.webp') }}" width="1308" height="700" loading="lazy" alt="An issue in the Lens dashboard. It is a WCAG A issue called label. It shows an email input without a label and a button that opens checkout.blade.php at line 33."></picture></div></div>
  </section>

  <section class="section pad rule" id="scans" aria-labelledby="h-scans">
    <div class="head"><h2 id="h-scans">Scan the screens a quick check never opens</h2><p>Menus, form errors and account pages have issues too. Scan them from the dashboard or with <code>php artisan lens:audit</code>.</p></div>
    <dl class="list">
      <div><dt><x-icon name="file"/>Chosen pages</dt><dd>One address or a list of them</dd><dd><code>/login /register</code></dd></div>
      <div><dt><x-icon name="network"/>The whole site</dt><dd>Follows your links, including those JavaScript adds</dd><dd><code>--crawl</code></dd></div>
      <div><dt><x-icon name="mouse-pointer-click"/>Open menus and errors</dt><dd>Repeats clicks and typing you recorded, then scans</dd><dd><code>--states=menu.states</code></dd></div>
      <div><dt><x-icon name="lock-keyhole"/>Pages behind login</dt><dd>Signs in as a user you choose</dd><dd><code>--as-user=1</code></dd></div>
      <div><dt><x-icon name="badge-check"/>A newer standard</dt><dd>WCAG 2.0, 2.1 or 2.2</dd><dd><code>--wcag=2.2</code></dd></div>
    </dl>
    <p class="more"><a href="{{ route('docs.show', 'scanning-modes') }}">Choose a scanning mode</a></p>
  </section>

  <section class="split rule teal" id="ai-fixes" aria-labelledby="h-ai">
    <div class="copy"><h2 id="h-ai">No agent? Fix issues from the dashboard</h2><p>AI Fix drafts a change, and you read the diff before it touches your file. The issue stays open until a new scan confirms it’s gone.</p><p>It’s optional. With Ollama the code stays on your machine. Gemini, OpenAI, Anthropic, OpenRouter, xAI, DeepSeek and Mistral work too, and receive the code around the issue.</p><p class="small">Needs PHP 8.3+, Laravel 12+ and laravel/ai.</p><p class="more"><a href="{{ route('docs.show', 'ai-fix-engine') }}">Set up AI Fix</a></p></div>
    <div class="plane focus"><div class="shot"><picture class="day"><source media="(max-width: 760px)" srcset="{{ asset('assets/screenshots/fix-small-light.webp') }}" width="720" height="1296"><img src="{{ asset('assets/screenshots/fix-light.webp') }}" width="1308" height="1024" loading="lazy" alt="The AI Fix window. It explains that a photo has no text alternative and shows a diff that adds the text Red tulips in a vase, with buttons to reject, edit, or accept and apply."></picture><picture class="night"><source media="(max-width: 760px)" srcset="{{ asset('assets/screenshots/fix-small-dark.webp') }}" width="720" height="1296"><img src="{{ asset('assets/screenshots/fix-dark.webp') }}" width="1308" height="1024" loading="lazy" alt="The AI Fix window. It explains that a photo has no text alternative and shows a diff that adds the text Red tulips in a vase, with buttons to reject, edit, or accept and apply."></picture></div></div>
  </section>

  <section class="split flip rule red" id="ci-cd" aria-labelledby="h-ci">
    <div class="copy"><h2 id="h-ci">Fail the build only when an issue is new</h2><p>Save the issues you already know about as a baseline. From then on, CI fails when a change adds another one, and you can work through the old ones over time.</p><p class="more"><a href="{{ route('docs.show', 'cli-reference') }}">See all command options</a></p></div>
    <div class="plane frame"><div class="commands"><div class="commands-head"><span>Baseline and check</span></div><pre><code><span class="line"><span class="note"># Once, after you review the report</span><span class="w">php</span> <span class="w">artisan</span> <span class="w">lens:audit</span> <span class="w">--wcag=2.2</span> <span class="w">--aa</span> <span class="w">--baseline</span></span><span class="line"><span class="note"># In CI</span><span class="w">php</span> <span class="w">artisan</span> <span class="w">lens:audit</span> <span class="w">--wcag=2.2</span> <span class="w">--aa</span> <span class="w">--fail-on-new</span></span></code></pre></div></div>
  </section>

  <section class="section pad rule" id="limits" aria-labelledby="h-limits">
    <div class="head"><h2 id="h-limits">After a clean scan, test it by hand</h2><p>No tool can prove that a page meets WCAG. Lens checks what a machine can decide, so you have more time for the rest.</p></div>
    <div class="tiles">
      <div class="tile teal"><h3><x-icon name="scan-line"/>Lens checks</h3><ul role="list"><li><x-icon name="check"/>Names of fields, buttons and links</li><li><x-icon name="check"/>Contrast between text and background</li><li><x-icon name="check"/>ARIA roles and attributes</li><li><x-icon name="check"/>Page title, language and landmarks</li><li><x-icon name="check"/>Target size, with WCAG 2.2</li></ul></div>
      <div class="tile blue"><h3><x-icon name="hand"/>You check</h3><ul role="list"><li><x-icon name="hand"/>Does the alt text say what the picture means?</li><li><x-icon name="hand"/>Does the focus follow the order of the page?</li><li><x-icon name="hand"/>Can you finish the task with a screen reader?</li><li><x-icon name="hand"/>Do error messages say what to do next?</li><li><x-icon name="hand"/>Does everything still work at 400% zoom?</li></ul></div>
    </div>
  </section>

  <section class="section pad rule try" aria-labelledby="inspect-title">
    <div><h2 id="inspect-title">See how this page is built</h2><p>Show its headings, landmarks, contrast and target sizes. Your browser measures them on the spot.</p></div>
    <button class="button plain" type="button" data-inspect><x-icon name="scan-search"/>Inspect this page</button>
  </section>

  <section class="section pad rule columns" id="community" aria-labelledby="h-press">
    <h2 id="h-press">What others wrote about Lens</h2>
    <ul class="list press" role="list">
      <li><img class="outlet" src="{{ asset('assets/coverage-laravel-news.svg') }}" width="87" height="86" alt="" loading="lazy"><a href="https://laravel-news.com/lens-for-laravel-brings-wcag-auditing-to-your-local-dev-workflow" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">WCAG auditing in your local development workflow</a><span>Laravel News</span></li>
      <li><img class="outlet" src="{{ asset('assets/coverage-laravel-news-podcast.webp') }}" width="800" height="800" alt="" loading="lazy"><a href="https://podcast.laravel-news.com/255" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Episode 255<span class="sr-only"> of the Laravel News Podcast</span></a><span>Laravel News Podcast</span></li>
      <li><img class="outlet dark-logo" src="{{ asset('assets/coverage-angel-cruz.svg') }}" width="925" height="125" alt="" loading="lazy"><a href="https://www.angelcruz.dev/post/lens-laravel-accesibilidad-axe-ai-fix" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">A technical review, in Spanish</a><span>Ángel Cruz</span></li>
      <li><img class="outlet" src="{{ asset('assets/coverage-programmez.png') }}" width="264" height="55" alt="" loading="lazy"><a href="https://www.programmez.com/actualites/lens-laravel-v3-outil-pour-verifier-la-conformite-wcag-2x-39792" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Lens for Laravel v3, in French</a><span>Programmez!</span></li>
      <li><img class="outlet dark-logo" src="{{ asset('assets/coverage-x.svg') }}" width="1200" height="1227" alt="" loading="lazy"><a href="https://x.com/PovilasKorop/status/2099000377999831096" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Shared on X<span class="sr-only"> by Povilas Korop</span></a><span>Povilas Korop, Laravel Daily</span></li>
      <li><img class="outlet" src="{{ asset('assets/coverage-linkedin.svg') }}" width="28" height="28" alt="" loading="lazy"><a href="https://www.linkedin.com/posts/povilas-korop-laravel-developer_new-laravel-package-webcrafts-studiolens-for-laravel-activity-7505589580398522368-2PoF" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Shared on LinkedIn<span class="sr-only"> by Povilas Korop</span></a><span>Povilas Korop, Laravel Daily</span></li>
    </ul>
  </section>

  <section class="section pad rule columns" id="questions" aria-labelledby="h-questions">
    <h2 id="h-questions">Questions before you install</h2>
    <div class="faq">
      <details open><summary>Does Lens prove that my site meets WCAG?<x-icon name="plus"/></summary><p>No. A scan finds many issues, but a full evaluation also needs testing with a keyboard and a screen reader, and a person who judges the result.</p></details>
      <details><summary>Can I use it without AI?<x-icon name="plus"/></summary><p>Yes. Scans, source files, history, PDF reports and CI baselines all work without it.</p></details>
      <details><summary>Where does my code go?<x-icon name="plus"/></summary><p>Scans run on your machine. If you turn on AI Fix with a cloud provider, that provider receives the code around the issue you ask about. Ollama on its default local address keeps it on your machine.</p></details>
      <details><summary>Will it always find the right line?<x-icon name="plus"/></summary><p>Not always. Lens matches the rendered element with your Blade, React and Vue files. Very dynamic components can still need a manual search.</p></details>
    </div>
  </section>

  {{-- The first sponsors' logos go here, above the text. The $25 tier on GitHub Sponsors promises the place. --}}
  <section class="section pad rule sponsor" id="sponsor" aria-labelledby="h-sponsor">
    <div><h2 id="h-sponsor">Sponsor Lens</h2><p>Lens is free and MIT licensed, and I build it in my spare time. From $25 a month, your company’s logo goes here and in the README.</p></div>
    <a class="button plain" href="https://github.com/sponsors/jakub-lipinski" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><x-icon name="heart"/>Become a sponsor</a>
  </section>

  <section class="split rule blue" id="install" aria-labelledby="h-end">
    <div class="copy"><h2 id="h-end">Scan your first page</h2><p>Install the package, open <code>/lens-for-laravel/dashboard</code> in your app and enter an address.</p><p class="more"><a href="{{ route('docs.show', 'installation') }}">Read the installation guide</a><br><a href="{{ route('docs.show', 'upgrade-v3') }}">See what’s new in v3.6.0</a></p></div>
    <div class="plane shutter"><div class="commands">
    <div class="commands-head"><span>Add it to your project</span><button class="tool" type="button" data-copy="composer require webcrafts-studio/lens-for-laravel --dev&#10;npm install puppeteer --save-dev&#10;php artisan lens:install"><x-icon name="copy"/><x-icon name="check"/>Copy<span class="sr-only"> the install commands</span></button></div>
    <pre><code><span class="line"><span class="w">composer</span> <span class="w">require</span> <span class="w">webcrafts-studio/</span><span class="w">lens-for-laravel</span> <span class="w">--dev</span></span><span class="line"><span class="w">npm</span> <span class="w">install</span> <span class="w">puppeteer</span> <span class="w">--save-dev</span></span><span class="line"><span class="w">php</span> <span class="w">artisan</span> <span class="w">lens:install</span></span></code></pre>
    </div></div>
  </section>
</div>
</main>

<dialog class="player" id="film-player" aria-labelledby="h-player" data-player>
  <div class="close"><h2 id="h-player">The Lens film</h2><button class="tool" type="button" data-close>Close film</button></div>
  <video controls playsinline preload="none" poster="{{ asset('assets/film/lens-epic-wide.webp') }}" width="1920" height="1080" data-film><track kind="captions" src="{{ asset('assets/film/lens-epic.vtt') }}" srclang="en" label="English"></video>
  <fieldset class="sound"><legend>Sound</legend><label><input type="radio" name="sound" value="{{ asset('assets/film/lens-epic.mp4') }}" checked>Narration</label><label><input type="radio" name="sound" value="{{ asset('assets/film/lens-epic-described.mp4') }}">Narration and audio description</label></fieldset>
  <p class="small">The words in the film follow the voice. Turn on captions in the player to read whole sentences.</p>
  <details><summary>Film transcript and credits<x-icon name="plus"/></summary>
    <div class="transcript">
      <p>Epic electronic music plays under a deep, calm voice. The words appear one at a time as the narrator says them, while moving pictures pile up on top of each other.</p>
      <p>“You know that feeling, when something you made is suddenly out there, in the world?” Somebody with a prosthetic leg carries a surfboard along the beach. Orange ink swirls. Somebody has lunch at their laptop. A sprinter takes off, a skydiver falls above an island, and bright kayaks dot the sea.</p>
      <p>“And people are actually using it.” Somebody in a wheelchair waves at their laptop. Somebody in a bright blouse cheers with both arms up. Somebody works on a park bench, and somebody in yellow dances.</p>
      <p>“Some of us tap. Some of us talk to it. And some of us just listen.” Fingers read braille. Somebody types on a laptop with one bionic hand. Two people talk to their phones, one of them in dark glasses. Two more listen through big headphones.</p>
      <p>“And it works. For every single one of us.” People talk with their hands, above a jellyfish. Somebody walks through town with a white cane. Red curls and a decorated cochlear implant follow, then two people laughing out loud.</p>
      <p>“That’s what Lens is for.” Pink and blue light streams out from the center.</p>
      <p>“It goes through your Laravel app, finds what gets in people’s way, and shows you where it is in the code.” Light runs down a Blade template and stops at an image without a text alternative. The image, a whale seen from the air, appears above resources/views/events/show.blade.php, line 24.</p>
      <p>“Your agent writes the fix, and Lens checks it again.” The missing text is typed in: alt="A whale coming up for air". The line turns from red to blue, and color runs through the whole page.</p>
      <p>“So go build something amazing.” Two whales, somebody surfing a wave, somebody posing in orange silk, and somebody paddling on a board.</p>
      <p>“And build it for everybody.” A spiral of balconies under a glass dome, somebody grinning next to a boxing ring, and a wheelchair basketball player taking a shot.</p>
      <p>The music rises. Crystals in every color, the sprinter again, two people behind a blue hoop, a dancer against red light, soap bubbles with somebody laughing among them, and the sun.</p>
      <p>The film ends with the Lens for Laravel logo, the line “Find and fix accessibility issues in your Laravel app” and the address lens.lipinskijakub.pl.</p>
      <p>Footage: <a href="https://www.pexels.com/" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">Pexels</a>, NASA’s Goddard Space Flight Center, and <a href="https://commons.wikimedia.org/wiki/File:%D0%A4%D0%B5%D0%BD%D0%BE%D0%BB._%D0%A0%D0%B0%D1%81%D0%BF%D0%BB%D0%B0%D0%B2%D0%BB%D0%B5%D0%BD%D0%B8%D0%B5_%D0%BE%D1%82_%D0%B4%D1%8B%D1%85%D0%B0%D0%BD%D0%B8%D1%8F.webm" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><span lang="ru">Фенол. Расплавление от дыхания</span></a> and <a href="https://commons.wikimedia.org/wiki/File:%D0%A0%D0%B0%D0%B7%D1%80%D1%83%D1%88%D0%B5%D0%BD%D0%B8%D0%B5_%D0%BA%D1%80%D0%B8%D1%81%D1%82%D0%B0%D0%BB%D0%BB%D0%BE%D0%B2_2.webm" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><span lang="ru">Разрушение кристаллов 2</span></a> by Alexander Klepnev, <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description">CC BY 4.0</a>, cropped and color graded. Music: “Ramp It Up” by Ahjay Stelino, Mixkit. The voices are computer generated.</p>
    </div></details>
</dialog>

<section class="inspector" aria-labelledby="h-inspector" data-inspector hidden><div class="in pad">
  <h2 id="h-inspector">Page inspector</h2>
  <fieldset><legend class="sr-only">Show</legend>
    <label><input type="radio" name="show" value="headings" checked>Headings</label><label><input type="radio" name="show" value="landmarks">Landmarks</label><label><input type="radio" name="show" value="contrast">Contrast</label><label><input type="radio" name="show" value="targets">Target size</label>
  </fieldset>
  <button class="button" type="button" data-inspect-close>Close<span class="sr-only"> the inspector</span></button>
  <output data-result></output>
</div></section>
@endsection
