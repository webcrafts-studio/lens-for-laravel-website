@extends('layouts.site')
@section('title', ($pageTitle ?? 'Docs').' - Lens for Laravel')
@section('description', 'Lens for Laravel documentation: installation, scanning, source mapping, AI fixes, and CLI workflows.')
@section('skip-label', 'documentation')
@section('body')
<div class="docs-grid wrap rule">
    <aside class="docs-sidebar" aria-label="Documentation chapters">
        <div class="docs-rail">
        <button type="button" class="docs-search-trigger" data-search-open aria-haspopup="dialog" aria-controls="docs-search" aria-keyshortcuts="Meta+K Control+K"><x-icon name="search"/><span>Find in the docs</span><kbd aria-hidden="true"><x-icon name="command"/>K</kbd></button>
        <details class="docs-chapters" data-chapters open>
            <summary>Documentation <x-icon name="plus"/></summary>
            <nav id="docs-nav" aria-label="Documentation">
                @foreach ($navigation as $section => $items)
                    <div class="nav-section"><h2>{{ str($section)->lower()->title() }}</h2>
                        <ul>
                        @foreach ($items as $item)
                            <li><a href="{{ route('docs.show', $item['slug']) }}" @if($currentSlug === $item['slug']) aria-current="page" @endif>{{ $item['title'] }}</a></li>
                        @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </details>
        </div>
    </aside>
    <div class="docs-content">
        <main id="main-content" tabindex="-1">
            <nav class="docs-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Lens</a><span aria-hidden="true">/</span><a href="{{ route('docs') }}">Documentation</a><span aria-hidden="true">/</span><span aria-current="page">{{ $pageTitle }}</span></nav>
            @if(count($toc))
                <details class="mobile-toc"><summary>On this page <x-icon name="plus"/></summary><nav aria-label="On this page, mobile"><ul>@foreach($toc as $heading)<li><a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a></li>@endforeach</ul></nav></details>
            @endif
            <article class="docs-prose">@yield('content')</article>
        </main>
        @if($prev || $next)
            <nav class="docs-pagination" aria-label="Documentation pagination">
                @if($prev)<a href="{{ route('docs.show', $prev['slug']) }}"><span>Previous</span><strong>{{ $prev['title'] }}</strong></a>@else<div></div>@endif
                @if($next)<a href="{{ route('docs.show', $next['slug']) }}"><span>Next</span><strong>{{ $next['title'] }}</strong></a>@endif
            </nav>
        @endif
    </div>
    @if(count($toc))<aside class="docs-toc" aria-label="Page contents and sponsoring"><div><nav aria-label="On this page"><h2>On this page</h2><ul>@foreach($toc as $heading)<li><a href="#{{ $heading['id'] }}" @class(['toc-nested' => $heading['level'] === 'h3'])>{{ $heading['title'] }}</a></li>@endforeach</ul></nav><a class="docs-sponsor" href="https://github.com/sponsors/jakub-lipinski" target="_blank" rel="noopener noreferrer" aria-describedby="new-tab-description"><x-icon name="heart" />Sponsor Lens</a></div></aside>@endif
</div>
<dialog class="search-dialog" id="docs-search" aria-labelledby="search-title">
    <div class="search-heading">
        <h2 id="search-title">Search documentation</h2>
        <button class="tool" type="button" data-close>Close search</button>
    </div>
    <label for="docs-search-input" class="sr-only">Search all documentation</label>
    <input type="search" id="docs-search-input" placeholder="Try Ollama, source mapping, or CI" autocomplete="off"
        aria-controls="search-results" aria-describedby="search-help">
    <p id="search-status" class="search-status" role="status" aria-atomic="true">Search across all documentation pages.</p>
    <ul id="search-results" class="search-results" role="list"></ul>
    <p id="search-help" class="search-help">Tab to explore results. Escape to close. Ctrl or Command and K to search.</p>
</dialog>
<script type="application/json" id="docs-search-index">{!! json_encode($searchIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
