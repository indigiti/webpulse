const {test,expect}=require('@playwright/test');
test('diagnostics separates LIVE snapshots from TEST service observations',async({page})=>{
 await page.goto('/webpulse/diagnostics/');
 await expect(page.getByRole('heading',{name:'Site Diagnostics',exact:true})).toBeVisible();
 await expect(page.getByText('DEMO · Diagnostics use authorized evidence. No test results are simulated here.')).toBeVisible();
 await page.route('**/api/v1/**',route=>route.fulfill({json:{data:route.request().url().includes('auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}}));
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page.getByRole('heading',{name:'Import authorized diagnostic'})).toBeVisible();
 await page.getByRole('button',{name:'Load diagnostic records'}).click();
 await expect(page.getByText('No snapshot records for this filter.')).toBeVisible();
 await page.getByLabel('Data mode').selectOption('TEST');
 await expect(page.getByRole('heading',{name:'Uptime observations'})).toBeVisible();
 await expect(page.getByRole('heading',{name:'Import authorized diagnostic'})).toHaveCount(0);
});
