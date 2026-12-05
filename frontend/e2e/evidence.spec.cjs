const {test,expect}=require('@playwright/test');
test('evidence filters and no live fixture fallback',async({page})=>{
 await page.goto('/webpulse/evidence/');
 await expect(page.getByRole('heading',{name:'Evidence & Briefings',exact:true})).toBeVisible();
 await expect(page.getByText('DEMO · Sample search report, not actual measurements.')).toBeVisible();
 await page.getByLabel('Evidence type').selectOption('geo');
 await expect(page.getByText('No evidence loaded.')).toBeVisible();
 await page.route('**/api/v1/**',route=>route.fulfill({json:{data:route.request().url().includes('auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}}));
 await page.getByLabel('Data mode').selectOption('LIVE');
 await page.getByRole('button',{name:'Load evidence and briefings'}).click();
 await expect(page.getByText('No records for this filter.')).toBeVisible();
 await expect(page.getByText('DEMO · Sample search report, not actual measurements.')).toHaveCount(0);
});
