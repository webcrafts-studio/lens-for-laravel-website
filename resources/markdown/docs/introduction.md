# Introduction

Lens for Laravel finds accessibility issues in your Laravel app and points you to the code behind them. It's a Composer package that runs on your machine, with a dashboard and an Artisan command.

## How It Works

1. Lens opens your pages in headless Chromium, so JavaScript runs as it does for a visitor.
2. [axe-core](https://github.com/dequelabs/axe-core) checks each page against WCAG 2.0, 2.1, or 2.2, at the level you choose.
3. Lens looks for the Blade, React, or Vue file and line that each failing element came from.

You can fix an issue yourself, let your coding assistant do it through [Lens MCP](/docs/mcp), or review a suggestion from [AI Fix](/docs/ai-fix-engine). Then scan again to confirm that it's gone.

## Requirements

- Lens needs PHP 8.2+, Laravel 10, 11, 12, or 13, a recent Node.js LTS, and Puppeteer (21+ recommended).
- Lens MCP is optional. It needs Laravel 10.49+ and `laravel/mcp` `>=0.5.3 <0.10` or `^1.0`.
- AI Fix is optional. It needs PHP 8.3+, Laravel 12 or 13, and `laravel/ai` `>=0.3.2 <0.12` or `^1.0`.

## Where to Go Next

- [Installation](/docs/installation) adds Lens to your project.
- [Quick Start](/docs/quick-start) takes you through your first scan.
- [Scanning Modes](/docs/scanning-modes) covers whole sites, pages behind login, and open menus or form errors.
- [CLI Reference](/docs/cli-reference) shows how to run Lens in CI.
- [Version 3 Upgrades](/docs/upgrade-v3) lists what's new in each release.

## What a Scan Can't Tell You

axe-core automates many high-confidence accessibility checks, but neither axe-core nor Lens can determine full WCAG conformance. A clean scan doesn't guarantee compliance with the ADA, Section 508, EN 301 549, or the European Accessibility Act. Test with a keyboard and a screen reader too, and review the result by hand.
