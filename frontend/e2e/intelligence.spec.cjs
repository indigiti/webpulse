const {test,expect}=require('@playwright/test');
test('glass intelligence hub exposes demo evidence and planned modules',async({page})=>{
 await page.goto('/webpulse/intelligence/');
 await expect(page.getByRole('heading',{name:'Intelligence 360',exact:true})).toBeVisible();
 await expect(page.getByText('DEMO · Illustrative HTML audit, not a measured website result.')).toBeVisible();
 await expect(page.getByRole('heading',{name:'HTML snapshot audit'})).toBeVisible();
 await expect(page.getByText('5 of 7 evaluated checks passed')).toBeVisible();
 await expect(page.getByRole('heading',{name:'GEO / AI visibility'})).toBeVisible();
 await page.getByRole('button',{name:'Toggle color theme'}).click();
 await expect(page.locator('html')).toHaveAttribute('data-theme','light');
 await page.setViewportSize({width:390,height:844});
 await expect(page.getByRole('heading',{name:'Intelligence 360',exact:true})).toBeVisible();
 expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
});
test('live hub does not fall back to demo audit',async({page})=>{
 await page.route('**/api/v1/**',route=>route.fulfill({json:{data:route.request().url().includes('auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}}));
 await page.goto('/webpulse/intelligence/');
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page.getByRole('button',{name:'Load audit history'})).toBeVisible();
 await page.getByRole('button',{name:'Load audit history'}).click();
 await expect(page.getByText('No saved audits for this filter.')).toBeVisible();
 await expect(page.getByText('5 of 7 evaluated checks passed')).toHaveCount(0);
});
