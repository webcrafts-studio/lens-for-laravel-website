<?php

namespace App\Providers;

use App\Documentation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.site', function (ViewInstance $view): void {
            $repository = (string) config('services.github.repository');

            $view->with('githubStars', $this->remoteCount(
                "github-stars:{$repository}",
                "https://api.github.com/repos/{$repository}",
                'stargazers_count',
                60,
                ['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'],
                config('services.github.token'),
            ));
        });

        View::composer('docs.layout', function (ViewInstance $view): void {
            $view->with('searchIndex', app(Documentation::class)->searchIndex());
        });

        View::composer('welcome', function (ViewInstance $view): void {
            $package = (string) config('services.packagist.package');

            $view->with('downloads', $this->remoteCount(
                "packagist-downloads:{$package}",
                "https://packagist.org/packages/{$package}/stats.json",
                'downloads.total',
                12866,
            ));
        });
    }

    /**
     * Read a public counter on the server, kept for six hours, or for five minutes after a failure.
     * Local development shows the placeholder, so it doesn't use up the API limits.
     *
     * @param  array<string, string>  $headers
     */
    private function remoteCount(string $key, string $url, string $path, int $placeholder, array $headers = [], ?string $token = null): ?int
    {
        if ($this->app->isLocal()) {
            return $placeholder;
        }

        $count = Cache::remember(
            $key,
            fn (int|false $count): \DateTimeInterface => now()->addMinutes($count === false ? 5 : 360),
            fn (): int|false => rescue(function () use ($url, $path, $headers, $token): int|false {
                $response = Http::withHeaders(['User-Agent' => config('app.name', 'Laravel'), ...$headers])
                    ->when(filled($token), fn (PendingRequest $request) => $request->withToken($token))
                    ->timeout(3)
                    ->get($url);

                $count = $response->successful() ? $response->json($path) : null;

                return is_int($count) && $count >= 0 ? $count : false;
            }, false, false),
        );

        return $count === false ? null : $count;
    }
}
