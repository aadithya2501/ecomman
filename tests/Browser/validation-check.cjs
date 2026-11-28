// Real-browser check of the jQuery validation. Needs: php artisan migrate:fresh --seed,
// php artisan serve --port=8123, npm run build, and Playwright (npx playwright).
// Run: node tests/Browser/validation-check.cjs /tmp
const { chromium } = require('playwright');
const B = 'http://127.0.0.1:8123';
(async () => {
  const browser = await chromium.launch(); const errors = []; const results = [];
  const ok = (name, cond) => results.push(`${cond ? 'PASS' : 'FAIL'}  ${name}`);
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage(); p.on('pageerror', e => errors.push(e.message));
  let posts = 0; p.on('request', r => { if (r.method() === 'POST' && !r.url().includes('/login')) posts++; });
  await p.goto(B + '/login'); await p.fill('#email', 'owner@malabar-pipes-fittings.test'); await p.fill('#password', 'password');
  await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
  const errText = async (sel) => (await p.locator(sel).locator('xpath=..').locator('p.js-error:visible').allInnerTexts()).join(' | ');

  await p.goto(B + '/items/create'); posts = 0;
  await p.click('button:has-text("Save item")'); await p.waitForTimeout(300);
  ok('empty item form is blocked in the browser (no request sent)', posts === 0 && p.url().endsWith('/items/create'));
  ok('name shows "Please fill this in."', (await errText('#name')).includes('Please fill this in.'));

  for (const [v, good] of [['12.345', false], ['1,250.50', true], ['₹1250', true], ['abc', false], ['', true]]) {
    await p.fill('#sale_price', v); await p.locator('#sale_price').blur(); await p.waitForTimeout(100);
    const e = await errText('#sale_price'); ok(`sale price "${v}" ${good ? 'accepted' : 'rejected'}`, good ? e === '' : e.includes('1,250.50'));
  }
  await p.selectOption('#unit_id', { label: 'Metre (m)' });
  await p.fill('#reorder_level', '2.5'); await p.locator('#reorder_level').blur(); await p.waitForTimeout(100);
  ok('2.5 metres accepted', (await errText('#reorder_level')) === '');
  await p.selectOption('#unit_id', { label: 'Pieces (pcs)' }); await p.waitForTimeout(150);
  ok('switching to pieces flags 2.5', (await errText('#reorder_level')).includes('whole numbers'));
  await p.fill('#hsn_code', '123'); await p.locator('#hsn_code').blur(); await p.waitForTimeout(100);
  ok('HSN 123 rejected', (await errText('#hsn_code')).includes('4, 6 or 8'));
  // valid form submits
  await p.fill('#name', 'Validation test item'); await p.fill('#reorder_level', '5'); await p.fill('#hsn_code', '3917'); await p.fill('#sale_price', '₹1,250.50');
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("Save item")')]);
  ok('valid item saves (server accepts browser-valid input)', /\/items\/\d+$/.test(p.url()));
  const itemUrl = p.url();

  await p.goto(itemUrl + '/stock-in'); posts = 0;
  for (const [v, good] of [['2.5', false], ['0', false], ['3', true]]) {
    await p.fill('#quantity', v); await p.locator('#quantity').blur(); await p.waitForTimeout(100);
    const e = await errText('#quantity'); ok(`stock in "${v}" pcs ${good ? 'accepted' : 'rejected'}`, good ? e === '' : e !== '');
  }

  await p.goto(B + '/settings');
  await p.fill('#gstin', '29ABCDE1234F1Z5'); await p.locator('#gstin').blur(); await p.waitForTimeout(100);
  ok('GSTIN from Karnataka flagged for a Kerala shop', (await errText('#gstin')).includes("don't match"));
  await p.selectOption('#state_code', '29'); await p.locator('#gstin').focus(); await p.locator('#gstin').blur(); await p.waitForTimeout(100);
  ok('…and accepted once the state is Karnataka', (await errText('#gstin')) === '');

  await p.goto(B + '/staff/create'); posts = 0;
  await p.fill('#name', 'X'); await p.fill('#email', 'not-an-email'); await p.fill('#password', 'short');
  await p.click('button:has-text("Add staff")'); await p.waitForTimeout(300);
  ok('bad email and short password blocked', posts === 0 && (await errText('#email')).includes('valid email') && (await errText('#password')).includes('at least 8'));
  await p.screenshot({ path: process.argv[2] + '/staff-validation.png' });

  await p.goto(B + '/units'); await p.waitForSelector('.dt-container');
  await p.click('a[data-shortcut=new]'); await p.waitForSelector('#app-modal:not([hidden]) #code'); posts = 0;
  await p.fill('#app-modal #code', '9x'); await p.fill('#app-modal #name', 'Bad');
  await p.click('#app-modal button:has-text("Add unit")'); await p.waitForTimeout(300);
  ok('unit code "9x" blocked in the pop-up', posts === 0);

  console.log(results.join('\n')); console.log('js errors', JSON.stringify(errors));
  await browser.close();
})();
