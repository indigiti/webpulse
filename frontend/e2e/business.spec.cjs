const {test,expect}=require('@playwright/test');
test('business intelligence shows explicitly labeled sample, filters and exports',async({page})=>{
 await page.goto('/webpulse/business/');
 await expect(page.getByRole('heading',{name:'Business Intelligence',exact:true})).toBeVisible();
 await expect(page.getByText('DEMO fixtures only. Not measured business results.')).toBeVisible();
 await page.getByLabel('Report type',{exact:true}).selectOption('campaign');
 await expect(page.getByRole('heading',{name:'Campaign and attributed revenue'})).toBeVisible();
 await expect(page.getByRole('heading',{name:/Closed funnel · completion/})).toHaveCount(0);
 const pending=page.waitForEvent('download');await page.getByRole('button',{name:'Export CSV'}).click();expect((await pending).suggestedFilename()).toBe('webpulse-demo-business.csv');
 await page.route('**/api/v1/**',route=>route.fulfill({json:{data:route.request().url().includes('auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}}));
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page.getByRole('heading',{name:'Import aggregate business report'})).toBeVisible();
 await page.getByRole('button',{name:'Load business reports'}).click();
 await expect(page.getByText('No business reports for this filter.')).toBeVisible();
 await expect(page.getByRole('button',{name:'Export CSV'})).toBeDisabled();
});
