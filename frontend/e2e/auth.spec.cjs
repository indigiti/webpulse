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
 await expect(page.getByRole('alert').filter({hasText:'fixture-ref'})).toBeVisible();
 await expect(page.getByLabel('Password',{exact:true})).toHaveCount(0);
 await expect(page.getByRole('heading',{name:'Visitors worldwide'})).toHaveCount(0);
 await page.getByRole('link',{name:'Projects',exact:true}).click();
 await expect(page.getByRole('heading',{name:'Backend unavailable'})).toBeVisible();
 await expect(page.getByLabel('Password',{exact:true})).toHaveCount(0);
});

test('expired authenticated session returns to the single login route',async({page})=>{
 let signed=true;
 await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(!signed)return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
  return route.fulfill({json:{data:p==='auth/me'?{name:'owner',role:'owner',csrf:'fixture'}:[]}});
 });
 await page.goto('/webpulse/analytics/');
 await expect(page.getByRole('heading',{name:'Imported first-party aggregate reports'})).toBeVisible();
 signed=false;
 await page.getByRole('button',{name:'Load aggregate reports',exact:true}).click();
 await expect(page).toHaveURL(/\/webpulse\/login\/\?return=/);
 await expect(page.getByRole('heading',{name:'Workspace sign-in'})).toBeVisible();
 await expect(page.getByLabel('Password',{exact:true})).toBeVisible();
 expect(new URL(page.url()).searchParams.get('return')).toBe('/analytics/');
});

test('one-time link is scrubbed and requires confirmation before sign-in',async({page})=>{
 const token='a'.repeat(64);let signed=false;let redeemed=0;
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(p==='auth/link'){expect(route.request().postDataJSON()).toEqual({token});redeemed++;signed=true;return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}})}
  if(p==='auth/me'&&!signed)return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
  return route.fulfill({json:{data:p==='auth/me'?{name:'owner',role:'owner',csrf:'fixture'}:[]}});
 });
 await page.goto('/webpulse/login/?return=%2Fprojects%2F#token='+token);
 await expect(page.getByRole('button',{name:'Continue with secure link'})).toBeVisible();
 expect(new URL(page.url()).hash).toBe('');expect(redeemed).toBe(0);
 await page.getByRole('button',{name:'Continue with secure link'}).click();
 await expect(page).toHaveURL(/\/webpulse\/projects\/$/);
 await expect(page.getByRole('heading',{name:'Explore your projects'})).toBeVisible();
 expect(redeemed).toBe(1);
});

test('browser requests passwordless email without entering an address or password',async({page})=>{
 let requested=0;
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(p==='auth/request-link'){expect(route.request().postDataJSON()).toEqual({});requested++;return route.fulfill({json:{data:{accepted:true}}})}
  return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
 });
 await page.goto('/webpulse/login/');
 await page.getByRole('button',{name:'Email me a secure sign-in link'}).click();
 await expect(page.getByText(/Check the configured administrator mailbox/)).toBeVisible();
 expect(requested).toBe(1);
});

test('initial owner setup is browser-only and hides unconfigured email',async({page})=>{
 let configured=false,submitted=0;const fixture='a'.repeat(64);
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(p==='auth/options')return route.fulfill({json:{data:{ownerConfigured:configured,ownerSetup:configured?'configured':'ready',emailAvailable:false}}});
  if(p==='auth/setup-owner'){expect(route.request().postDataJSON()).toEqual({username:'owner',activationKey:fixture,password:'fixture-strong-password',confirmation:'fixture-strong-password'});submitted++;configured=true;return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}})}
  if(p==='auth/me'&&!configured)return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
  return route.fulfill({json:{data:p==='auth/me'?{name:'owner',role:'owner',csrf:'fixture'}:[]}});
 });
 await page.goto('/webpulse/login/?return=%2Fprojects%2F');
 await expect(page.getByRole('heading',{name:'One-time owner setup'})).toBeVisible();
 await expect(page.getByRole('button',{name:'Email me a secure sign-in link'})).toHaveCount(0);
 await page.getByLabel('Private activation key',{exact:true}).fill(fixture);
 await page.getByLabel('New password',{exact:true}).fill('fixture-strong-password');
 await page.getByLabel('Confirm new password',{exact:true}).fill('fixture-strong-password');
 await page.getByRole('button',{name:'Create owner and sign in'}).click();
 await expect(page).toHaveURL(/\/webpulse\/projects\/$/);
 expect(submitted).toBe(1);
});
test('initial setup cannot proceed without private activation',async({page})=>{
 await page.route('**/api/v1/**',route=>route.request().url().endsWith('/auth/options')?route.fulfill({json:{data:{ownerConfigured:false,ownerSetup:'activation_required',emailAvailable:false}}}):route.fulfill({status:401,json:{error:{message:'Sign in required'}}}));
 await page.goto('/webpulse/login/');
 await expect(page.getByRole('heading',{name:'One-time owner setup'})).toBeVisible();
 await expect(page.getByRole('button',{name:'Create owner and sign in'})).toHaveCount(0);
 await expect(page.getByRole('button',{name:'Check setup activation'})).toBeVisible();
});

test('private setup link hides the activation field and creates owner with chosen password',async({page})=>{
 const fixture='b'.repeat(64);let submitted=0,configured=false;
 await page.route('**/api/v1/**',async route=>{
  const p=new URL(route.request().url()).pathname.split('/api/v1/')[1];
  if(p==='auth/options')return route.fulfill({json:{data:{ownerConfigured:false,ownerSetup:'ready',emailAvailable:false}}});
  if(p==='auth/setup-owner'){expect(route.request().postDataJSON()).toEqual({username:'myadmin',activationKey:fixture,password:'fixture-strong-password',confirmation:'fixture-strong-password'});submitted++;configured=true;return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}})}
  if(p==='auth/me'&&!configured)return route.fulfill({status:401,json:{error:{message:'Sign in required'}}});
  return route.fulfill({json:{data:p==='auth/me'?{name:'owner',role:'owner',csrf:'fixture'}:[]}});
 });
 await page.goto('/webpulse/login/?return=%2Fprojects%2F#setup='+fixture);
 await expect(page.getByText('Private setup link loaded. Choose your password below.')).toBeVisible();
 expect(new URL(page.url()).hash).toBe('');
 await expect(page.getByLabel('Private activation key',{exact:true})).toHaveCount(0);
 await page.getByLabel('Administrator username',{exact:true}).fill('myadmin');
 await page.getByLabel('New password',{exact:true}).fill('fixture-strong-password');
 await page.getByLabel('Confirm new password',{exact:true}).fill('fixture-strong-password');
 await page.getByRole('button',{name:'Create owner and sign in'}).click();
 await expect(page).toHaveURL(/\/webpulse\/projects\/$/);
 expect(submitted).toBe(1);
});
