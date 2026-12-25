<?php

use App\Documentation;

it('shares all documentation pages with the documentation search', function () {
    $response = $this->get('/docs/ai-fix-engine')->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $element = $document->getElementById('docs-search-index');
    $index = json_decode($element->textContent, true, 512, JSON_THROW_ON_ERROR);

    expect($index)->toHaveCount(13);

    foreach ($index as $page) {
        expect($page['content'])->not->toBeEmpty()
            ->and($page['url'])->toBe(route('docs.show', $page['slug']));
    }

    expect(collect($index)->firstWhere('slug', 'ai-fix-engine')['content'])->toContain('Ollama');
});

it('offers search in the documentation only', function () {
    $this->get('/')->assertSuccessful()->assertDontSee('docs-search', false)->assertDontSee('data-search-open', false);

    $document = new DOMDocument;
    @$document->loadHTML($this->get('/docs/ai-fix-engine')->assertSuccessful()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@data-search-open]')->length)->toBe(1)
        ->and($xpath->query('//aside//button[@data-search-open and not(ancestor::details)]')->length)->toBe(1);
});

it('keeps normal hyphens in page text and accessible labels', function (string $url) {
    $response = $this->get($url)->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML(mb_convert_encoding($response->getContent(), 'HTML-ENTITIES', 'UTF-8'));
    $xpath = new DOMXPath($document);
    foreach ($xpath->query('//body//text()[not(ancestor::script)] | //@aria-label | //@title | //head/title/text()') as $node) {
        expect($node->nodeValue)->not->toMatch('/[\x{2013}\x{2014}]/u');
    }
})->with(array_merge(['/'], array_map(fn (array $item): string => '/docs/'.$item['slug'], array_merge(...array_values((new Documentation)->navigation)))));

it('retains chapter order and stable anchors on all documentation pages', function () {
    $documentation = new Documentation;
    $pages = array_merge(...array_values($documentation->navigation));

    foreach ($pages as $page) {
        $response = $this->get(route('docs.show', $page['slug']))->assertSuccessful();
        $response->assertSee('aria-current="page"', false);
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);
        expect($xpath->query('//main//h1')->length)->toBe(1);
        foreach ($xpath->query('//aside[contains(@class,"docs-toc")]//nav//a') as $link) {
            expect($document->getElementById(substr($link->getAttribute('href'), 1)))->not->toBeNull();
        }
    }
});

it('ships the chosen branding in the matching export sizes', function () {
    foreach (['lens-mark.png' => [512, 512], 'lens-logo.png' => [840, 256], 'lens-logo-dark.png' => [840, 256], 'apple-touch-icon.png' => [180, 180], 'social-card.png' => [1200, 630]] as $file => $size) {
        expect(array_slice(getimagesize(public_path('assets/'.$file)), 0, 2))->toBe($size);
    }

    $art = simplexml_load_file(public_path('assets/lens-workflow.svg'));
    expect((string) $art['viewBox'])->toBe('0 0 1280 680');
});

it('shows a chat in which the agent calls real Lens tools', function (): void {
    $page = homePage();
    $section = $page->query('//*[@id="mcp"]')->item(0);
    $calls = collect($page->query('.//*[@class="calls"]//code', $section))
        ->map(fn (DOMNode $call): string => str($call->textContent)->after('Tool call: ')->before(' ')->toString())->all();

    expect($calls)->toBe(['lens_scan', 'lens_issue_context', 'lens_verify'])
        ->and(array_keys(app(\LensForLaravel\LensForLaravel\Mcp\ToolCatalog::class)->definitions()))->toContain(...$calls)
        ->and($section->textContent)->toContain('Claude Code and Codex', 'You: ', 'Agent: ')
        ->and($page->query('.//*[@class="diff"]', $section)->item(0)->textContent)->toContain('Removed: ', 'Added: ', 'aria-label="Remove"')
        ->and($page->query('.//ol[@class="steps"]/li', $section)->length)->toBe(3)
        ->and($page->query('.//a[@href="'.route('docs.show', 'mcp').'"]', $section)->length)->toBe(1);
});

it('shares the navigation and menu on every kind of page', function (string $url) {
    $response = $this->get($url)->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $menu = $document->getElementById('site-menu');

    expect($xpath->query('//header//button[@data-menu-open and @aria-controls="site-menu" and @aria-haspopup="dialog"]')->length)->toBe(1)
        ->and($menu->tagName)->toBe('dialog')
        ->and($xpath->query('.//button[@data-close]', $menu)->length)->toBe(1)
        ->and($xpath->query('.//button[@data-theme-toggle]', $menu)->length)->toBe(1);

    foreach ([route('docs'), route('docs.show', 'upgrade-v3')] as $destination) {
        expect($xpath->query('//header[contains(@class,"site-header")]//a[@href="'.$destination.'"]')->length)->toBe(1)
            ->and($xpath->query('.//a[@href="'.$destination.'"]', $menu)->length)->toBe(1);
    }

    expect($xpath->query('//header//*[@data-theme-toggle]')->length)->toBe(1)
        ->and($xpath->query('//header//a[contains(@class,"github-link")]')->length)->toBe(1);
})->with(['/', '/docs/ai-fix-engine']);

it('keeps reading and control colors accessible on actual panel surfaces', function (string $selector) {
    $colors = accessibilityThemeVariables($selector);
    foreach (['--lens-page', '--lens-panel'] as $surface) {
        foreach (['--lens-body', '--lens-muted', '--lens-accent'] as $text) {
            expect(accessibilityContrastRatio($colors[$text], $colors[$surface]))->toBeGreaterThanOrEqual(4.5);
        }
        expect(accessibilityContrastRatio($colors['--lens-control'], $colors[$surface]))->toBeGreaterThanOrEqual(3.0);
    }
})->with([':root', '.dark']);

it('numbers no sections for decoration', function (): void {
    $document = new DOMDocument;
    @$document->loadHTML($this->get('/')->assertSuccessful()->getContent());

    foreach ((new DOMXPath($document))->query('//main//text()[not(ancestor::script)]') as $node) {
        expect($node->nodeValue)->not->toMatch('/\b0[1-9]\b/');
    }
});

it('shows the install commands in the hero', function (): void {
    $page = homePage();
    $commands = $page->query('//*[@class="intro"]//*[@class="commands"]')->item(0);
    $lines = collect($page->query('.//*[@class="line"]', $commands))->map->textContent->all();

    expect($lines)->toBe([
        'composer require webcrafts-studio/lens-for-laravel --dev',
        'npm install puppeteer --save-dev',
        'php artisan lens:install',
    ]);
});

it('points every in-page link on the homepage at an existing section', function (): void {
    $page = homePage();

    foreach ($page->query('//a[starts-with(@href, "#")]/@href') as $href) {
        expect($page->query('//*[@id="'.substr($href->nodeValue, 1).'"]')->length)->toBe(1);
    }
});

it('loads scripts and styles only from its own address', function (string $url): void {
    $document = new DOMDocument;
    @$document->loadHTML($this->get($url)->assertSuccessful()->getContent());

    foreach ((new DOMXPath($document))->query('//script/@src | //link[@rel="stylesheet" or @rel="preload" or @rel="modulepreload"]/@href | //iframe/@src | //img/@src') as $source) {
        expect($source->nodeValue)->toStartWith(url('/'));
    }
})->with(['/', '/docs/installation']);

it('draws every icon with the shared component', function (string $url): void {
    $document = new DOMDocument;
    @$document->loadHTML(mb_convert_encoding($this->get($url)->assertSuccessful()->getContent(), 'HTML-ENTITIES', 'UTF-8'));
    $xpath = new DOMXPath($document);

    expect($xpath->query('//body//svg[not(contains(@class, "icon")) and not(ancestor::a[contains(@class, "github-link")])]')->length)->toBe(0)
        ->and($xpath->query('//body//svg[contains(@class, "icon") and not(*)]')->length)->toBe(0)
        ->and($xpath->query('//body')->item(0)->textContent)->not->toMatch('/[✓✔✕✖×●★☆⌘▶►]/u');
})->with(['/', '/docs/introduction']);

test('every colored plane has a lens drawing that exists', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));
    preg_match_all('~url\(\'(/assets/art/[a-z]+\.svg)\'\)~', $css, $drawings);

    expect(array_unique($drawings[1]))->toHaveCount(4);
    foreach ($drawings[1] as $drawing) {
        expect(public_path($drawing))->toBeFile();
    }

    expect(substr_count($this->get('/')->assertOk()->getContent(), 'class="plane '))->toBe(5);
});
