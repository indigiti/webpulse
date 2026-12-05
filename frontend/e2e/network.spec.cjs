const {test,expect}=require('@playwright/test');
test('network demo filters and export remain separate from live',async({page})=>{
 await page.goto('/webpulse/network/');
 await expect(page.getByRole('heading',{name:'Network Intelligence',exact:true})).toBeVisible();
 await expect(page.getByText('DEMO · Fixed illustrative reports, not actual monitoring.')).toBeVisible();
 await page.getByLabel('Network family').selectOption('ipv6');
 await expect(page.getByRole('heading',{name:'IPv4 / IPv6 comparison'})).toBeVisible();
 const download=page.waitForEvent('download');await page.getByRole('button',{name:'Export CSV'}).click();expect((await download).suggestedFilename()).toBe('webpulse-demo-network.csv');
 await page.route('**/api/v1/**',async route=>{const path=new URL(route.request().url()).pathname;await route.fulfill({json:{data:path.endsWith('/auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}})});
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page.getByText('Monitoring belongs to TEST mode; no network records are included in LIVE traffic.')).toBeVisible();
 await expect(page.getByRole('button',{name:'Export CSV'})).toBeDisabled();
});
