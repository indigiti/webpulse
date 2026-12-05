const {test,expect}=require('@playwright/test');
test('one sign-in route, session reuse, logout and no repeated forms',async({page})=>{
 let signed=false;let logins=0;
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(p==='auth/login'){signed=true;logins++;return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}})}
  if(p==='auth/logout'){signed=false;return route.fulfill({json:{data:{signedOut:true}}})}
  if(p==='auth/me'&&!signed)return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
  return route.fulfill({json:{data:p==='auth/me'?{name:'owner',role:'owner',csrf:'fixture'}:[]}});
 });
 await page.goto('/webpulse/projects/');
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page).toHaveURL(/\/webpulse\/login\/\?return=/);
 await page.getByLabel('Password',{exact:true}).fill('local-fixture');
 await page.getByRole('button',{name:'Sign in',exact:true}).click();
 await expect(page).toHaveURL(/\/webpulse\/projects\/$/);
 await expect(page.getByRole('heading',{name:'Explore your projects'})).toBeVisible();
 await page.getByRole('link',{name:'Analytics',exact:true}).click();
 await expect(page.getByRole('heading',{name:'Analytics',exact:true})).toBeVisible();
 await expect(page.getByLabel('Password',{exact:true})).toHaveCount(0);
 await page.reload();
 await expect(page.getByRole('heading',{name:'Imported first-party aggregate reports'})).toBeVisible();
 expect(logins).toBe(1);
 await page.getByRole('link',{name:'Settings',exact:true}).click();
 await page.getByRole('button',{name:'Sign out',exact:true}).click();
 await expect(page).toHaveURL(/\/webpulse\/login\//);
 await expect(page.getByRole('button',{name:'Sign in',exact:true})).toBeVisible();
});
test('backend failure never prompts for a password or displays demo data',async({page})=>{
 await page.route('**/api/v1/**',route=>route.fulfill({status:503,json:{error:{code:'BACKEND_CONFIGURATION',message:'PHP configuration failed'},requestId:'fixture-ref'}}));
 await page.goto('/webpulse/');
 await page.getByLabel('Data mode').selectOption('LIVE');
 await expect(page.getByRole('heading',{name:'Backend unavailable'})).toBeVisible();
 await expect(page.getByRole('alert')).toContainText('fixture-ref');
 await expect(page.getByLabel('Password',{exact:true})).toHaveCount(0);
 await expect(page.getByRole('heading',{name:'Visitors worldwide'})).toHaveCount(0);
 await page.getByRole('link',{name:'Projects',exact:true}).click();
 await expect(page.getByRole('heading',{name:'Backend unavailable'})).toBeVisible();
 await expect(page.getByLabel('Password',{exact:true})).toHaveCount(0);
});
