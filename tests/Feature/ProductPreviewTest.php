<?php

it('shows real product captures with their size and a text alternative in both themes', function (): void {
    $xpath = homePage();

    foreach (['issue', 'fix'] as $capture) {
        foreach (['light' => 'day', 'dark' => 'night'] as $theme => $class) {
            $picture = $xpath->query('//main//picture[@class="'.$class.'"][.//img[contains(@src,"/assets/screenshots/'.$capture.'-'.$theme.'.webp")]]')->item(0);

            expect($picture)->not->toBeNull();

            foreach (['source' => $capture.'-small', 'img' => $capture] as $tag => $file) {
                $element = $picture->getElementsByTagName($tag)->item(0);
                [$width, $height] = getimagesize(public_path("assets/screenshots/{$file}-{$theme}.webp"));

                expect((int) $element->getAttribute('width'))->toBe($width)
                    ->and((int) $element->getAttribute('height'))->toBe($height);
            }

            expect($picture->getElementsByTagName('img')->item(0)->getAttribute('alt'))->not->toBeEmpty();
        }
    }
});

it('keeps the photos decorative and available', function (): void {
    $photos = homePage()->query('//*[@id="features"]//img');

    expect($photos->length)->toBe(4);

    foreach ($photos as $photo) {
        expect($photo->getAttribute('alt'))->toBe('')
            ->and($photo->getAttribute('loading'))->toBe('lazy')
            ->and(public_path(ltrim(parse_url($photo->getAttribute('src'), PHP_URL_PATH), '/')))->toBeFile();
    }
});

it('pairs each supported frontend with a local decorative logo and readable name', function (): void {
    $xpath = homePage();
    $frontends = ['blade' => 'Blade', 'livewire' => 'Livewire', 'react' => 'React', 'vue' => 'Vue', 'inertia' => 'Inertia'];
    $logos = $xpath->query('//main//li/*[@data-technology-logo]');

    expect($logos->length)->toBe(count($frontends));

    foreach (array_keys($frontends) as $index => $name) {
        $logo = $logos->item($index);

        expect($logo->getAttribute('data-technology-logo'))->toBe($name)
            ->and($logo->hasAttribute('alt'))->toBeTrue()
            ->and($logo->getAttribute('alt'))->toBe('')
            ->and(trim($logo->parentNode->textContent))->toBe($frontends[$name])
            ->and(simplexml_load_file(public_path("assets/brands/{$name}.svg")))->not->toBeFalse();
    }
});

it('gives copyable commands the same text as the commands on screen', function (): void {
    $xpath = homePage();
    $buttons = $xpath->query('//main//button[@data-copy]');

    expect($buttons->length)->toBe(2);

    foreach ($buttons as $button) {
        $lines = $xpath->query('ancestor::*[@class="commands"]//*[@class="line"]', $button);
        $commands = implode("\n", array_map(fn (DOMNode $line): string => $line->textContent, iterator_to_array($lines)));

        expect($button->getAttribute('data-copy'))->toBe($commands);
    }
});

it('names every AI provider and what AI Fix needs', function (): void {
    $text = homePage()->query('//*[@id="ai-fixes"]')->item(0)->textContent;

    expect($text)->toContain('Ollama', 'Gemini', 'OpenAI', 'Anthropic', 'OpenRouter', 'xAI', 'DeepSeek', 'Mistral', 'PHP 8.3+, Laravel 12+');
});
