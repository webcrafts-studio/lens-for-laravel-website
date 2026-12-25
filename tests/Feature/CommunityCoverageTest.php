<?php

it('links the six community references in the chosen order', function (): void {
    $xpath = homePage();
    $links = $xpath->query('//*[@id="community"]//li/a');
    $references = [
        'https://laravel-news.com/lens-for-laravel-brings-wcag-auditing-to-your-local-dev-workflow' => ['WCAG auditing in your local development workflow', 'Laravel News'],
        'https://podcast.laravel-news.com/255' => ['Episode 255 of the Laravel News Podcast', 'Laravel News Podcast'],
        'https://www.angelcruz.dev/post/lens-laravel-accesibilidad-axe-ai-fix' => ['A technical review, in Spanish', 'Ángel Cruz'],
        'https://www.programmez.com/actualites/lens-laravel-v3-outil-pour-verifier-la-conformite-wcag-2x-39792' => ['Lens for Laravel v3, in French', 'Programmez!'],
        'https://x.com/PovilasKorop/status/2099000377999831096' => ['Shared on X by Povilas Korop', 'Povilas Korop, Laravel Daily'],
        'https://www.linkedin.com/posts/povilas-korop-laravel-developer_new-laravel-package-webcrafts-studiolens-for-laravel-activity-7505589580398522368-2PoF' => ['Shared on LinkedIn by Povilas Korop', 'Povilas Korop, Laravel Daily'],
    ];

    expect($links->length)->toBe(count($references));

    foreach (array_keys($references) as $index => $url) {
        $link = $links->item($index);

        expect($link->getAttribute('href'))->toBe($url)
            ->and(trim($link->textContent))->toBe($references[$url][0])
            ->and(trim($xpath->query('following-sibling::span', $link)->item(0)->textContent))->toBe($references[$url][1])
            ->and($link->getAttribute('target'))->toBe('_blank')
            ->and(explode(' ', $link->getAttribute('rel')))->toContain('noopener', 'noreferrer')
            ->and($link->getAttribute('aria-describedby'))->toBe('new-tab-description');
    }
});
