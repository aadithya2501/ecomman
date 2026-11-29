// Real-browser check of the desktop layout, DataTables and pop-ups.
// Needs: php artisan migrate:fresh --seed, some items in Malabar Pipes (80+ to test scrolling),
// php artisan serve --port=8123, npm run build, Playwright. Run: node tests/Browser/desktop-check.cjs
const { chromium } = require('playwright');
const B = 'http://127.0.0.1:8123';
(async () => {
  const browser = await chromium.launch(); const errors = []; const R = []; const ok = (n, c) => R.push(`${c ? 'PASS' : 'FAIL'}  ${n}`);
  const login = async (opts, email) => { const ctx = await browser.newContext(opts); const p = await ctx.newPage();
    p.on('pageerror', e => errors.push(e.message)); p.on('dialog', d => { errors.push('dialog: ' + d.message()); d.dismiss(); }); await p.goto(B + '/login'); await p.fill('#email', email); await p.fill('#password', 'password');
    await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]); return p; };
  const fits = (p) => p.evaluate(() => document.documentElement.scrollHeight <= window.innerHeight + 1);
  const desk = { viewport: { width: 1280, height: 800 } };
  const p = await login(desk, 'owner@malabar-pipes-fittings.test');
  for (const path of ['/', '/items', '/stock/low', '/staff', '/units', '/categories', '/settings']) {
    await p.goto(B + path); await p.waitForLoadState('networkidle'); ok(`window never scrolls: ${path}`, await fits(p));
  }
  // rows scroll inside the table, header stays
  await p.goto(B + '/items'); await p.waitForSelector('.dt-container');
  const scroller = p.locator('.dt-layout-table').first();
  const canScroll = await scroller.evaluate(el => el.scrollHeight > el.clientHeight);
  await scroller.evaluate(el => { el.scrollTop = 400; }); await p.waitForTimeout(100);
  const headTop = await p.locator('.dt-table thead th').first().evaluate(el => el.getBoundingClientRect().top);
  const boxTop = await scroller.evaluate(el => el.getBoundingClientRect().top);
  ok('50 rows scroll inside the table and the header row stays visible', canScroll && Math.abs(headTop - boxTop) < 2);
  await p.click('.dt-paging-button:has-text("›")'); await p.waitForTimeout(800);
  ok('paging loads the next 50 from the server', (await p.locator('.dt-info').innerText()).startsWith('51'));
  // staff pop-up
  await p.goto(B + '/staff'); await p.waitForSelector('.dt-container');
  await p.keyboard.press('n'); await p.waitForSelector('#app-modal:not([hidden]) #email');
  await p.fill('#app-modal #name', 'Anu Joseph'); await p.fill('#app-modal #email', 'anu@example.com'); await p.fill('#app-modal #password', 'secret123');
  await p.click('#app-modal button:has-text("Add staff")'); await p.waitForTimeout(1000);
  ok('add staff in a pop-up', (await p.locator('table[data-datatable] tbody').innerText()).includes('Anu Joseph'));
  await p.locator('tr', { hasText: 'Anu Joseph' }).locator('button[title=Remove]').click(); await p.click('[data-confirm-yes]'); await p.waitForTimeout(900);
  ok('remove staff with confirm', !(await p.locator('table[data-datatable] tbody').innerText()).includes('Anu Joseph'));
  await p.selectOption('[data-table-filter][name=status]', 'removed'); await p.waitForTimeout(800);
  ok('removed filter lists them', (await p.locator('table[data-datatable] tbody').innerText()).includes('Anu Joseph'));
  // low stock pop-up
  await p.goto(B + '/stock/low'); await p.waitForSelector('.dt-container');
  const before = await p.locator('.dt-info').innerText();
  await p.locator('table[data-datatable] tbody tr').first().locator('a:has-text("Stock in")').click(); await p.waitForSelector('#app-modal:not([hidden]) #quantity');
  await p.fill('#app-modal #quantity', '50'); await p.click('#app-modal button:has-text("Add to stock")'); await p.waitForTimeout(1000);
  ok('stock in from low stock removes the row from the list', (await p.locator('.dt-info').innerText()) !== before);
  // platform
  const a = await login(desk, 'admin@kada.test');
  ok('platform list fits', await fits(a));
  await a.locator('tr', { hasText: 'Kochi Stationers' }).locator('a[title=Edit]').click(); await a.waitForSelector('#app-modal:not([hidden]) #name');
  await a.fill('#app-modal #name', 'Kochi Stationers & Books'); await a.click('#app-modal button:has-text("Save shop")'); await a.waitForTimeout(1000);
  ok('edit shop in side panel', (await a.locator('table[data-datatable] tbody').innerText()).includes('Kochi Stationers & Books'));
  // phone
  const m = await login({ viewport: { width: 390, height: 844 } }, 'owner@malabar-pipes-fittings.test');
  await m.goto(B + '/items'); await m.waitForSelector('.dt-container');
  ok('phone: page scrolls normally, nothing sideways', (await m.evaluate(() => document.documentElement.scrollWidth)) <= 390);
  await m.screenshot({ path: (process.argv[2] || '/tmp') + '/phone-items.png' });
  await p.screenshot({ path: (process.argv[2] || '/tmp') + '/low-stock.png' });
  console.log(R.join('\n')); console.log('js errors', JSON.stringify(errors)); await browser.close();
})();
