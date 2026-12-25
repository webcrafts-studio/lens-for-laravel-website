<?php

it('describes the silent hero film and lets people stop it', function (): void {
    $xpath = homePage();
    $film = $xpath->query('//main//video[@data-loop]')->item(0);

    expect($film)->not->toBeNull()
        ->and($film->hasAttribute('muted'))->toBeTrue()
        ->and($film->hasAttribute('autoplay'))->toBeFalse('The script starts the film only when motion is welcome.')
        ->and($film->getAttribute('aria-label'))->toContain('Silent film', 'coding agent', 'Lens checks it again');

    foreach (['data-src', 'data-src-small', 'poster', 'data-still'] as $attribute) {
        expect(public_path(ltrim(parse_url($film->getAttribute($attribute), PHP_URL_PATH), '/')))->toBeFile();
    }

    expect($xpath->query('//button[@data-pause and @type="button"]')->length)->toBe(1);
});

it('offers the whole film with captions, audio description and a transcript', function (): void {
    $xpath = homePage();
    $player = $xpath->query('//dialog[@id="film-player"]')->item(0);

    expect($player)->not->toBeNull()
        ->and($xpath->query('//button[@data-watch and @aria-controls="film-player" and @aria-haspopup="dialog"]')->length)->toBe(1)
        ->and($xpath->query('.//video[@controls and not(@autoplay)]', $player)->length)->toBe(1);

    $captions = $xpath->query('.//track[@kind="captions" and @srclang="en"]', $player)->item(0);
    expect($captions->getAttribute('label'))->toBe('English');

    foreach ($xpath->query('.//input[@name="sound"]', $player) as $sound) {
        $film = public_path(ltrim(parse_url($sound->getAttribute('value'), PHP_URL_PATH), '/'));

        expect($film)->toBeFile();
        expect((string) file_get_contents(str_replace('.mp4', '.vtt', $film)))->toStartWith('WEBVTT');
    }

    expect($xpath->query('.//input[@name="sound"]', $player)->length)->toBe(2);

    $transcript = $xpath->query('.//details//*[@class="transcript"]', $player)->item(0)->textContent;
    expect($transcript)->toContain('You know that feeling, when something you made is suddenly out there, in the world?', 'And build it for everybody.', 'CC BY 4.0');
});
