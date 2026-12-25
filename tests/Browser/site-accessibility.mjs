import assert from 'node:assert/strict';
import { writeFile } from 'node:fs/promises';
import puppeteer from 'puppeteer';

const configuration = JSON.parse(process.argv[2] || '{}');
const baseUrl = configuration.baseUrl;
const paths = configuration.paths || ['/'];
assert.ok(baseUrl, 'Pass the built website URL through the Pest browser test.');

const axeResponse = await fetch('https://cdn.jsdelivr.net/npm/axe-core@4.14.0/axe.min.js');
assert.ok(axeResponse.ok, `axe-core download failed: ${axeResponse.status}`);
const axeSource = await axeResponse.text();
const browser = await puppeteer.launch({
    headless: true,
    acceptInsecureCerts: new URL(baseUrl).hostname.endsWith('.test'),
});
const failures = [];
const summary = { pages: 0, axeScans: 0, reflow: 0, keyboard: 0, axeVersion: null, manualReview: new Map() };
const record = (context, message) => failures.push(`${context}: ${message}`);
const viewports = [{ name: 'desktop', width: 1440, height: 1000 }, { name: 'mobile', width: 320, height: 800 }];
const themes = ['light', 'dark'];
const pauseForLayout = page => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));

async function openPage(path, viewport, theme) {
    const page = await browser.newPage();
    page.setDefaultTimeout(8000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') { errors.push(message.text()); } });
    await page.setViewport({ width: viewport.width, height: viewport.height });
    await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }, { name: 'prefers-color-scheme', value: theme }]);
    await page.evaluateOnNewDocument(value => localStorage.setItem('lens-theme', value), theme);
    const response = await page.goto(new URL(path, baseUrl).href, { waitUntil: 'networkidle0' });
    assert.equal(response.status(), 200, `${path} must load successfully`);
    await page.addStyleTag({ content: '#herd-ai-host { display: none !important; }' });
    await page.evaluate(() => document.fonts.ready);
    assert.equal(await page.evaluate(() => document.documentElement.classList.contains('dark')), theme === 'dark');
    await page.addScriptTag({ content: axeSource });
    return { page, errors };
}

async function audit(page, context, root = null) {
    const result = await page.evaluate(async selector => {
        const result = await axe.run(selector ? document.querySelector(selector) : document, {
            runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] },
        });
        return {
            version: axe.version,
            violations: result.violations.map(rule => ({
                id: rule.id,
                impact: rule.impact,
                nodes: rule.nodes.map(node => ({ target: node.target, message: node.failureSummary })),
            })),
            incomplete: result.incomplete.map(rule => ({ id: rule.id, targets: rule.nodes.map(node => node.target) })),
        };
    }, root);
    summary.axeVersion = result.version;
    summary.axeScans += 1;
    result.violations.forEach(rule => record(context, `${rule.impact} ${rule.id}: ${JSON.stringify(rule.nodes)}`));
    result.incomplete.forEach(rule => {
        const key = `${rule.id}: ${JSON.stringify(rule.targets)}`;
        summary.manualReview.set(key, (summary.manualReview.get(key) || 0) + 1);
    });
}

async function checkReflow(page, context) {
    const result = await page.evaluate(() => {
        const root = document.documentElement;
        const clipped = [...document.querySelectorAll('body *')].filter(element => {
            const style = getComputedStyle(element);
            const rect = element.getBoundingClientRect();
            const hasText = [...element.childNodes].some(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
            return hasText && rect.width > 0 && rect.height > 0 && style.position !== 'absolute'
                && ['hidden', 'clip'].includes(style.overflowY) && element.scrollHeight > element.clientHeight + 2;
        }).map(element => `${element.tagName.toLowerCase()}.${element.className}: ${element.textContent.trim().slice(0, 80)}`);
        return { width: innerWidth, scrollWidth: root.scrollWidth, clipped };
    });
    if (result.scrollWidth > result.width + 1) {
        record(context, `viewport overflow (${result.scrollWidth}px content in ${result.width}px viewport)`);
    }
    result.clipped.forEach(element => record(context, `vertically clipped text in ${element}`));
}

async function checkHome(page, context, viewport) {
    const hero = await page.evaluate(() => {
        const rectangle = selector => { const { left, right, top, bottom } = document.querySelector(selector).getBoundingClientRect(); return { left, right, top, bottom }; };
        return { copy: rectangle('.intro'), film: rectangle('.film'), paused: document.querySelector('[data-loop]').paused, label: document.querySelector('[data-pause]').textContent.trim() };
    });
    assert.equal(hero.paused, true, 'The hero film must not start for people who prefer reduced motion.');
    assert.equal(hero.label, 'Play film');
    if (viewport.width > 900) {
        assert.ok(hero.copy.right <= hero.film.left + 1, 'The film must sit beside the hero text.');
        assert.ok(hero.film.bottom <= viewport.height, 'The whole film must fit on the first screen.');
    } else {
        assert.ok(hero.film.top >= hero.copy.bottom - 1, 'The film must follow the hero text on small screens.');
    }

    const small = await page.evaluate(() => [...document.querySelectorAll('body *')]
        .filter(element => element.getClientRects().length > 0
            && [...element.childNodes].some(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim())
            && parseFloat(getComputedStyle(element).fontSize) < 15)
        .map(element => element.textContent.trim().slice(0, 80)));
    small.forEach(text => record(context, `text must be at least 15px: ${text}`));

    for (const view of ['headings', 'landmarks', 'contrast', 'targets']) {
        await page.evaluate(value => {
            if (document.querySelector('[data-inspector]').hidden) { document.querySelector('[data-inspect]').click(); }
            document.querySelector(`[name=show][value=${value}]`).click();
        }, view);
        await pauseForLayout(page);
        assert.ok(await page.$eval('[data-result]', output => output.textContent.length > 20), `The inspector must describe ${view}.`);
        await checkReflow(page, `${context} inspector ${view}`);
    }
    await audit(page, `${context} inspector`, '[data-inspector]');
    await page.evaluate(() => document.querySelector('[data-inspect-close]').click());
}

async function checkPage(path, viewport, theme) {
    const context = `${path} ${theme} ${viewport.name}`;
    const { page, errors } = await openPage(path, viewport, theme);
    try {
        await audit(page, context);
        await checkReflow(page, context);
        if (path === '/') { await checkHome(page, context, viewport); }
        const missingTargets = await page.evaluate(() => [...document.querySelectorAll('[aria-controls]')].flatMap(element =>
            element.getAttribute('aria-controls').split(/\s+/).filter(id => !document.getElementById(id))));
        missingTargets.forEach(id => record(context, `aria-controls references a missing target: ${id}`));
        const inaccessibleScrollers = await page.evaluate(() => [...document.querySelectorAll('.docs-table-wrapper, .docs-prose pre')]
            .filter(element => element.scrollWidth > element.clientWidth + 1 && element.tabIndex !== 0)
            .map(element => element.className || element.tagName));
        inaccessibleScrollers.forEach(element => record(context, `overflowing technical content is not keyboard focusable: ${element}`));
        summary.pages += 1;

        if (await page.$('.faq')) {
            await page.$$eval('.faq details', details => details.forEach(detail => { detail.open = true; }));
            await pauseForLayout(page);
            await audit(page, `${context} expanded FAQ`, '.faq');
        }

        await page.evaluate(() => {
            const textSizes = [...document.querySelectorAll('body, body *')]
                .filter(element => !(element instanceof SVGElement))
                .map(element => [element, getComputedStyle(element).fontSize]);
            textSizes.forEach(([element, size]) => element.style.setProperty('font-size', `${parseFloat(size) * 2}px`, 'important'));
        });
        await pauseForLayout(page);
        await checkReflow(page, `${context} 200% text`);
        summary.reflow += 1;

        await page.evaluate(() => {
            document.querySelectorAll('body, body *').forEach(element => element.style.removeProperty('font-size'));
        });
        await page.addStyleTag({ content: `
            body *:not(svg):not(svg *) { line-height: 1.5 !important; letter-spacing: .12em !important; word-spacing: .16em !important; }
            p { margin-bottom: 2em !important; }
        ` });
        await pauseForLayout(page);
        await checkReflow(page, `${context} text spacing`);
        summary.reflow += 1;
        errors.forEach(error => record(context, `browser error: ${error}`));
    } finally {
        await page.close();
    }
}

async function expectFocused(page, selector, message) {
    await pauseForLayout(page);
    assert.equal(await page.evaluate(value => document.activeElement.matches(value), selector), true, message);
    await assertFocusVisible(page);
}

async function assertFocusVisible(page) {
    const visibility = await page.evaluate(() => {
        const element = document.activeElement;
        const rectangle = element.getBoundingClientRect();
        const style = getComputedStyle(element);
        const header = document.querySelector('.site-header');
        const headerBottom = element.closest('.site-header, dialog, .skip-link') ? 0 : header.getBoundingClientRect().bottom;
        return {
            control: element.matches('a, button, input, summary'),
            visible: rectangle.width > 0 && rectangle.height > 0 && rectangle.bottom > Math.max(0, headerBottom)
                && rectangle.top < innerHeight && rectangle.right > 0 && rectangle.left < innerWidth,
            indicator: style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) >= 2,
            element: element.outerHTML.slice(0, 180),
        };
    });
    if (visibility.control) {
        assert.ok(visibility.visible, `Keyboard focus must remain visible: ${visibility.element}`);
        assert.ok(visibility.indicator, `Keyboard controls must show their focus outline: ${visibility.element}`);
    }
}

async function focusWithKeyboard(page, selector, limit = 120) {
    for (let index = 0; index < limit; index += 1) {
        if (await page.evaluate(value => document.activeElement.matches(value), selector)) {
            await assertFocusVisible(page);
            return;
        }
        await page.keyboard.press('Tab');
    }
    throw new Error(`Could not reach ${selector} using Tab`);
}

async function checkFilm(page, context) {
    await focusWithKeyboard(page, '[data-watch]');
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => document.querySelector('#film-player').open);
    assert.equal(await page.evaluate(() => Boolean(document.activeElement.closest('#film-player'))), true, 'The player must receive focus.');
    await page.$eval('#film-player details', details => { details.open = true; });
    await audit(page, `${context} film player`, '#film-player');
    await checkReflow(page, `${context} film player`);
    await page.keyboard.press('Escape');
    assert.equal(await page.$eval('#film-player', dialog => dialog.open), false);
    await page.waitForFunction(() => document.querySelector('[data-film]').paused);
    await expectFocused(page, '[data-watch]', 'Closing the player must restore its button.');
}

async function checkKeyboard(path, viewport, theme) {
    const context = `${path} ${theme} ${viewport.name} keyboard`;
    const { page, errors } = await openPage(path, viewport, theme);
    try {
        await page.keyboard.press('Tab');
        await expectFocused(page, '.skip-link', 'The first tab stop must be the skip link.');
        await page.keyboard.press('Enter');
        await expectFocused(page, '#main-content', 'The skip link must move focus to main content.');

        if (path.startsWith('/docs/')) {
            await focusWithKeyboard(page, '[data-search-open]');
            await page.keyboard.press('Enter');
            await expectFocused(page, '#docs-search-input', 'Search must focus its labelled input.');
            await page.keyboard.type('Ollama');
            await page.waitForFunction(() => document.querySelector('#search-results a'));
            await audit(page, `${context} search open`, '#docs-search');
            await checkReflow(page, `${context} search open`);
            await page.keyboard.press('Tab');
            await expectFocused(page, '#search-results a', 'Search results must be keyboard reachable.');
            await focusWithKeyboard(page, '#docs-search [data-close]');
            await page.keyboard.down('Shift');
            await page.keyboard.press('Tab');
            await page.keyboard.up('Shift');
            await expectFocused(page, '#search-results li:last-child a', 'Shift+Tab must wrap inside search.');
            await page.keyboard.press('Escape');
            assert.equal(await page.$eval('#docs-search', dialog => dialog.open), false);
            await expectFocused(page, '[data-search-open]', 'Closing search must restore trigger focus.');
        }

        if (viewport.name === 'mobile') {
            await focusWithKeyboard(page, '[data-menu-open]');
            await page.keyboard.press('Enter');
            await page.waitForFunction(() => document.querySelector('#site-menu').open);
            await audit(page, `${context} menu open`, '#site-menu');
            await checkReflow(page, `${context} menu open`);
            await focusWithKeyboard(page, '#site-menu a');
            await page.keyboard.press('Escape');
            await expectFocused(page, '[data-menu-open]', 'Escape must restore the menu button.');

            if (path === '/') {
                await page.keyboard.press('Enter');
                await focusWithKeyboard(page, '#site-menu a[href$="#features"]');
                await page.keyboard.press('Enter');
                await pauseForLayout(page);
                assert.equal(await page.$eval('#site-menu', dialog => dialog.open), false, 'A section link must close the menu.');
                const top = await page.$eval('#features', section => section.getBoundingClientRect().top);
                assert.ok(top >= -1 && top < 200, 'A section link must show its section.');
            }
        }

        if (path.startsWith('/docs/')) {
            await page.evaluate(() => {
                Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: async () => {} } });
            });
            await focusWithKeyboard(page, '.code-block-copy');
            await page.keyboard.press('Enter');
            await page.waitForFunction(() => document.querySelector('#copy-status').textContent === 'Copied to clipboard.');
            assert.equal(await page.evaluate(() => document.activeElement.dataset.copyState), 'copied');
            assert.equal(await page.evaluate(() => document.activeElement.querySelector('.icon-check').checkVisibility() && !document.activeElement.querySelector('.icon-copy').checkVisibility()), true);
            await page.evaluate(() => {
                Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: async () => { throw new Error('Clipboard denied for test'); } } });
            });
            await page.keyboard.press('Enter');
            await page.waitForFunction(() => document.querySelector('.copy-feedback-message')?.textContent.includes('Could not copy'));
            await checkReflow(page, `${context} visible copy failure`);
        } else {
            await checkFilm(page, context);
        }
        errors.forEach(error => record(context, `browser error: ${error}`));
        summary.keyboard += 1;
    } catch (error) {
        record(context, error.message);
    } finally {
        await page.close();
    }
}

async function checkResponsiveFocus(theme) {
    const context = `/docs/installation ${theme} responsive focus`;
    const { page } = await openPage('/docs/installation', viewports[0], theme);
    try {
        await focusWithKeyboard(page, '.docs-search-trigger');
        await page.keyboard.press('Enter');
        await page.setViewport({ width: 320, height: 800 });
        await pauseForLayout(page);
        await page.keyboard.press('Escape');
        await expectFocused(page, '.docs-search-trigger', 'Search must return to its trigger after the sidebar closes.');

        await focusWithKeyboard(page, '[data-chapters] summary');
        await page.setViewport({ width: 1440, height: 1000 });
        await pauseForLayout(page);
        await expectFocused(page, '[data-chapters] a[aria-current="page"]', 'Hiding the chapter summary must focus the current chapter.');

        await page.setViewport({ width: 1000, height: 1000 });
        await pauseForLayout(page);
        await focusWithKeyboard(page, '.mobile-toc summary');
        await page.setViewport({ width: 1440, height: 1000 });
        await pauseForLayout(page);
        await expectFocused(page, '#main-content', 'Hiding the mobile table of contents summary must focus main content.');
        await page.setViewport({ width: 1000, height: 1000 });
        await pauseForLayout(page);
        await focusWithKeyboard(page, '.mobile-toc summary');
        await page.keyboard.press('Enter');
        await page.keyboard.press('Tab');
        await expectFocused(page, '.mobile-toc a', 'The mobile table of contents must expose keyboard links.');
        const target = await page.evaluate(() => document.activeElement.hash);
        await page.setViewport({ width: 1440, height: 1000 });
        await pauseForLayout(page);
        await expectFocused(page, target, 'Hiding a focused table of contents link must focus its target heading.');
        summary.keyboard += 1;
    } catch (error) {
        record(context, error.message);
    } finally {
        await page.close();
    }
}

try {
    const jobs = paths.flatMap(path => themes.flatMap(theme => viewports.map(viewport => ({ path, viewport, theme }))));
    let next = 0;
    await Promise.all(Array.from({ length: 4 }, async () => {
        while (next < jobs.length) {
            const job = jobs[next++];
            try { await checkPage(job.path, job.viewport, job.theme); }
            catch (error) { record(`${job.path} ${job.theme} ${job.viewport.name}`, error.stack); }
        }
    }));
    for (const path of ['/', '/docs/installation'].filter(path => paths.includes(path))) {
        for (const theme of themes) {
            for (const viewport of viewports) { await checkKeyboard(path, viewport, theme); }
        }
    }
    if (paths.includes('/docs/installation')) {
        for (const theme of themes) { await checkResponsiveFocus(theme); }
    }
} finally {
    await browser.close();
}

const report = JSON.stringify({
    ...summary,
    manualReview: [...summary.manualReview].map(([check, states]) => ({ check, states })),
    failures,
}, null, 2);
if (process.env.LENS_BROWSER_TEST_REPORT) { await writeFile(process.env.LENS_BROWSER_TEST_REPORT, report); }
console.log(report);
process.exitCode = failures.length ? 1 : 0;
