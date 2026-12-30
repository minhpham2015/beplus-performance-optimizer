/**
 * Browser test of the YouTube preview image (dev-only: lives in docs/, never shipped).
 *
 * YouTube itself is replaced by a stand-in page, so this checks our side only: the player is not requested before
 * the click, a far preview image waits for the scroll, the layout stays, the player gets the autoplay permission and
 * a Referer (YouTube refuses to play without one), "Back" leaves the page, and it works without JavaScript.
 *
 * Needs Playwright with Chromium. Run: node docs/youtube-preview-browser-test.js
 */
const { execFileSync } = require('child_process'), http = require('http'), path = require('path');
const { chromium } = require('playwright');

const root = path.join(__dirname, '..');
const html = execFileSync('php', ['-r', `define('ABSPATH', 1);
function apply_filters($t, $v) { return $v; } function __($s) { return $s; }
foreach (array('utils', 'css', 'lazy-html') as $c) { require $argv[1] . '/includes/class-bepluspb-' . $c . '.php'; }
echo BEPLUSPB_Lazy_HTML::process('<!doctype html><html><head><title>t</title></head><body style="margin:0">'
  . '<iframe id="near" style="border:0" width="560" height="315" src="https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed&amp;start=5" title="A &quot;b&quot; &lt;i&gt;" allow="accelerometer; autoplay"></iframe>'
  . '<div style="height:9000px"></div><iframe id="far" loading="lazy" width="560" height="315" src="https://www.youtube-nocookie.com/embed/aaaaaaaaaaa"></iframe></body></html>', array('lazy_html_youtube' => 1));`, root], { encoding: 'utf8' });

let failed = 0;
const ok = (c, m) => { console.log((c ? 'ok   ' : 'FAIL ') + m); if (!c) { failed++; } };

(async () => {
  const server = http.createServer((req, res) => { res.setHeader('content-type', 'text/html; charset=utf-8'); res.end(req.url === '/start' ? 'start' : html); });
  await new Promise(r => server.listen(0, '127.0.0.1', r));
  const base = 'http://127.0.0.1:' + server.address().port + '/';
  const browser = await chromium.launch({ args: ['--autoplay-policy=document-user-activation-required'] });

  for (const js of [true, false]) {
    const label = js ? '' : ' (JavaScript off)';
    const ctx = await browser.newContext({ javaScriptEnabled: js, viewport: { width: 1200, height: 800 } });
    const page = await ctx.newPage(), log = [];
    const has = part => log.some(r => r.url.includes(part));
    await ctx.route(/ytimg\.com|youtube/, route => {
      const req = route.request();
      log.push({ url: req.url(), referer: req.headers().referer || '' });
      if (req.url().includes('ytimg')) { return route.fulfill({ contentType: 'image/svg+xml', body: '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="360"/>' }); }
      return route.fulfill({ contentType: 'text/html', body: '<p id="player">player</p><script>document.title = new AudioContext().state</script>' });
    });
    await page.goto(base + 'start');
    await page.goto(base);
    await page.waitForTimeout(700);
    ok(has('/vi/dQw4w9WgXcQ/hqdefault.jpg') && !has('/embed/'), 'the preview image loads, the player does not' + label);
    const box = await page.locator('#near').boundingBox();
    ok(box.width === 560 && box.height === 315, 'the iframe keeps its size' + label);
    const link = page.frameLocator('#near').locator('a');
    ok(await link.getAttribute('aria-label') === 'Play video: A "b" <i>', 'the link has the video title as text' + label);
    if (js) {
      ok(!has('aaaaaaaaaaa'), 'a far preview image is not requested');
      await page.keyboard.press('Tab');
      await page.keyboard.press('Enter');
    } else {
      await link.click();
    }
    await page.frameLocator('#near').locator('#player').waitFor({ timeout: 5000 });
    const player = log.find(r => r.url.includes('/embed/'));
    ok(player.url === 'https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed&start=5&autoplay=1', 'the player opens in the same frame with its parameters' + label);
    ok(player.referer.startsWith(base), 'the player gets a Referer' + label);
    if (js) {
      ok(await page.frames()[1].title() === 'running', 'the player may start with sound after the click');
      await page.locator('#far').scrollIntoViewIfNeeded();
      await page.waitForTimeout(500);
      ok(has('/vi/aaaaaaaaaaa/'), 'the far preview image loads when scrolled to');
      await page.goBack();
      ok(page.url() === base + 'start', '"Back" leaves the page, not only the player');
    }
    await ctx.close();
  }
  await browser.close();
  server.close();
  console.log(failed ? failed + ' FAILED' : 'ALL OK');
  process.exit(failed ? 1 : 0);
})();
