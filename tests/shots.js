// Use the settings page and the generator page as an administrator, and take pictures of them.
const { chromium } = require('playwright');
const fs = require('fs');
(async () => {
  const dir = process.argv[2], site = 'http://127.0.0.1:9473/wp-admin/';
  fs.mkdirSync(dir, { recursive: true });
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 860 } });
  page.setDefaultTimeout(90000);
  // WooCommerce sends the first visit to its setup guide.
  await page.goto(site);
  await page.goto(site + 'admin.php?page=coupon-code-format');
  await page.screenshot({ path: dir + '/first.png' });
  await page.fill('#flintccf_prefix', 'SPRING-');
  await page.fill('#flintccf_length', '8');
  await page.fill('#flintccf_group', '4');
  await page.click('#submit');
  await page.waitForLoadState('load');
  console.log('example code:', await page.textContent('table code'));
  await page.screenshot({ path: dir + '/screenshot-1.png' });
  await page.goto(site + 'admin.php?page=woocommerce_coupon_generator');
  console.log('generator page:', page.url());
  await page.screenshot({ path: dir + '/generator.png', fullPage: true });
  await page.goto(site + 'post-new.php?post_type=shop_coupon');
  await page.click('.generate-coupon-code');
  console.log('button on the coupon page:', await page.inputValue('#title'));
  await page.screenshot({ path: dir + '/screenshot-3.png' });
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
