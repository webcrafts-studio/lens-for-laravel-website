import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import puppeteer from 'puppeteer';

let input = '';
for await (const chunk of process.stdin) input += chunk;
const { html, cssPath } = JSON.parse(input);
const browser = await puppeteer.launch({ headless: true });
try {
    const page = await browser.newPage();
    await page.setRequestInterception(true);
    page.on('request', request => request.abort());
    await page.setContent(html.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '').replace(/<link\b[^>]*>/gi, ''));
    await page.addStyleTag({ path: cssPath });
    const source = await readFile('resources/js/app.js', 'utf8');
    await page.addScriptTag({ content: source.replace(/^import .*;$/gm, '').replace(/^.*import\('.*$/gm, '') });
    const settle = () => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    for (const width of [320, 390, 740, 820, 1023, 1024, 1100, 1101, 1200, 1280, 1440]) {
        await page.setViewport({ width, height: 900 });
        await settle();
        const layout = await page.evaluate(() => {
            const shown = selector => [...document.querySelectorAll(selector)].filter(element => element.getClientRects().length > 0);
            const rect = element => { const { left, right, top, height } = element.getBoundingClientRect(); return { left, right, middle: top + height / 2, height }; };
            return {
                header: rect(document.querySelector('.site-header')),
                controls: shown('.site-header .brand, .site-header .tool').map(rect).sort((a, b) => a.left - b.left),
                navigation: shown('.site-header nav').length,
                menu: shown('.site-header .menu').length,
                overflow: document.documentElement.scrollWidth > innerWidth,
            };
        });
        assert.equal(layout.navigation, width >= 1024 ? 1 : 0, `Navigation visibility at ${width}px`);
        assert.equal(layout.menu, width >= 1024 ? 0 : 1, `Menu visibility at ${width}px`);
        assert.ok(layout.header.height <= 89, `Header must remain one row at ${width}px`);
        assert.ok(!layout.overflow, `No horizontal overflow at ${width}px`);
        layout.controls.forEach((control, index) => {
            assert.ok(control.height >= 43.5, `Header controls must be easy to hit at ${width}px`);
            assert.ok(Math.abs(control.middle - layout.controls[0].middle) < 2, `Header controls must share one row at ${width}px`);
            assert.ok(index === 0 || control.left >= layout.controls[index - 1].right - 1, `Header controls must not overlap at ${width}px`);
        });
    }
    const menu = () => page.$eval('#site-menu', dialog => dialog.open);
    const focused = selector => page.$eval(selector, element => element === document.activeElement);
    await page.setViewport({ width: 390, height: 900 });
    await settle();
    await page.click('[data-menu-open]');
    assert.equal(await menu(), true);
    assert.equal(await page.evaluate(() => Boolean(document.activeElement.closest('#site-menu'))), true, 'Opening the menu must move focus into it.');
    await page.keyboard.press('Escape');
    await settle();
    assert.equal(await menu(), false);
    assert.equal(await focused('[data-menu-open]'), true, 'Closing the menu must return focus to its button.');
    await page.click('[data-menu-open]');
    await page.mouse.click(8, 600);
    assert.equal(await menu(), false, 'A click beside the menu must close it.');
    await page.click('[data-menu-open]');
    await page.setViewport({ width: 1024, height: 900 });
    await settle();
    assert.equal(await menu(), false, 'The menu must close when the navigation returns.');
} finally {
    await browser.close();
}
