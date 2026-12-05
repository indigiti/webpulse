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

test('report toolbar keeps filters, buttons and helper text separated at desktop and mobile widths',async({page})=>{
 await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
 await page.route('**/api/v1/**',route=>route.fulfill({json:{data:route.request().url().includes('auth/me')?{name:'owner',role:'owner',csrf:'fixture'}:[]}}));
 await page.goto('/webpulse/business/');
 await expect(page.getByRole('button',{name:'Load business reports'})).toBeVisible();
 await expect(page.getByRole('button',{name:'Export CSV'})).toBeDisabled();
 for(const width of [1920,1440,900,390,320]){
  await page.setViewportSize({width,height:900});
  const result=await page.locator('.report-toolbar').evaluate(el=>{
   const f=el.querySelector('.report-filter-grid').getBoundingClientRect(),a=el.querySelector('.report-action-row').getBoundingClientRect(),p=el.querySelector('.report-help').getBoundingClientRect();
   const btn=el.querySelector('.button.outline');
   const bounds=el.getBoundingClientRect();
   return {filterGap:a.top-f.bottom,helpGap:p.top-a.bottom,overflow:Array.from(el.querySelectorAll('input,select,button')).some(x=>x.getBoundingClientRect().right>bounds.right+1),outline:getComputedStyle(btn).outlineStyle};
  });
  expect(result.filterGap).toBeGreaterThanOrEqual(12);
  expect(result.helpGap).toBeGreaterThanOrEqual(12);
  expect(result.overflow).toBe(false);
  expect(result.outline).toBe('none');
 }
});
