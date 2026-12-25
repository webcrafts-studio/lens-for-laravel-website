<?php

it('gives controls a touch target of at least 44 pixels', function (): void {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch('/\.tool\s*\{[^}]*min-height:\s*44px/')
        ->toMatch('/\.button\s*\{[^}]*min-height:\s*48px/')
        ->toMatch('/\.code-block-copy\s*\{[^}]*min-height:\s*44px/');
});

it('keeps the section addresses that other sites link to', function (string $id): void {
    $document = new DOMDocument;
    @$document->loadHTML($this->get('/')->assertSuccessful()->getContent());
    $section = $document->getElementById($id);

    expect($section)->not->toBeNull()
        ->and($section->tagName)->toBe('section')
        ->and(trim($document->getElementById($section->getAttribute('aria-labelledby'))->textContent))->not->toBeEmpty();
})->with(['features', 'mcp', 'ai-fixes', 'ci-cd', 'community']);

it('connects every documentation search trigger to its labelled modal', function () {
    $response = $this->get('/docs/configuration')->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $dialog = $document->getElementById('docs-search');

    expect($dialog->tagName)->toBe('dialog');
    expect($document->getElementById($dialog->getAttribute('aria-labelledby'))->textContent)
        ->toBe('Search documentation');

    foreach ($xpath->query('//*[@data-search-open]') as $trigger) {
        expect($trigger->tagName)->toBe('button')
            ->and($trigger->getAttribute('type'))->toBe('button')
            ->and($trigger->getAttribute('aria-controls'))->toBe($dialog->getAttribute('id'))
            ->and($trigger->getAttribute('aria-haspopup'))->toBe('dialog');
    }

    $input = $document->getElementById('docs-search-input');
    expect($xpath->query('//label[@for="docs-search-input"]')->length)->toBe(1)
        ->and($document->getElementById($input->getAttribute('aria-controls'))->tagName)->toBe('ul')
        ->and($document->getElementById($input->getAttribute('aria-describedby'))->textContent)
        ->toContain('Escape to close');

    foreach (['search-status', 'copy-status'] as $id) {
        $status = $document->getElementById($id);
        expect($status->getAttribute('role'))->toBe('status')
            ->and($status->getAttribute('aria-atomic'))->toBe('true');
    }

    expect($document->getElementById('copy-status')->getAttribute('class'))->toBe('sr-only');
});

it('exposes the current documentation page in a named breadcrumb', function () {
    $response = $this->get('/docs/configuration')->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $breadcrumb = $xpath->query('//main//nav[@aria-label="Breadcrumb"]')->item(0);

    expect($breadcrumb)->not->toBeNull()
        ->and($xpath->query('.//*[@aria-current="page"]', $breadcrumb)->item(0)->textContent)->toBe('Config File');
});

it('gives documentation tables column associations before JavaScript runs', function () {
    $response = $this->get('/docs/configuration')->assertSuccessful();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $headers = $xpath->query('//main//table//th');

    expect($headers->length)->toBeGreaterThan(0);

    foreach ($headers as $header) {
        expect($header->getAttribute('scope'))->toBe('col');
    }
});
