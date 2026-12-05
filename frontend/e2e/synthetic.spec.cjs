const {test,expect}=require('@playwright/test');
test('owner creates a bounded test plan and automatically runs its first due check',async({page})=>{
 const id='11111111-1111-4111-8111-111111111111',planId='22222222-2222-4222-8222-222222222222';
 const project={id,title:'Verified fixture',canonicalOrigin:'https://example.org',verificationStatus:'verified',environment:'staging',revision:1};
 const plans=[],runs=[];let createCount=0,runCount=0;
 await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
 await page.route('**/api/v1/**',async route=>{
  const req=route.request(),p=new URL(req.url()).pathname.split('/api/v1/')[1];
  if(p==='auth/me')return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}});
  if(p==='projects')return route.fulfill({json:{data:[project]}});
  if(p==='synthetic'&&req.method()==='POST'){
   expect(req.postDataJSON()).toEqual({projectId:id,path:'/about/',intervalMinutes:15,durationHours:6,authorized:true});
   createCount++;plans.push({id:planId,projectId:id,origin:project.canonicalOrigin,path:'/about/',state:'active',intervalMinutes:15,expiresAt:Math.floor(Date.now()/1000)+21600,nextAt:Math.floor(Date.now()/1000),lastOutcome:null});
   return route.fulfill({json:{data:plans[0]}});
  }
  if(p==='synthetic/'+planId+'/run'){
   runCount++;runs.push({id:'fixture-run',planId,projectId:id,origin:project.canonicalOrigin,path:'/about/',observedAt:new Date().toISOString(),claimedAt:Math.floor(Date.now()/1000),statusCode:200,durationMs:42,bytes:100,outcome:'http-success',state:'complete'});
   return route.fulfill({json:{data:{run:runs[0],message:'Test finished'}}});
  }
  if(p==='synthetic')return route.fulfill({json:{data:{enabled:true,plans,runs}}});
  return route.fulfill({json:{data:[]}});
 });
 await page.goto('/webpulse/synthetic/');
 await expect(page.getByRole('heading',{name:'Authorized synthetic HTTP testing'})).toBeVisible();
 await page.getByLabel('Verified website',{exact:true}).selectOption(id);
 await page.getByLabel('Public content path',{exact:true}).fill('/about/');
 await page.getByRole('checkbox',{name:'I authorize low-rate HTTP testing of this read-only public page.'}).check();
 await page.getByRole('button',{name:'Create plan and run first check',exact:true}).click();
 await expect(page.getByRole('cell',{name:'http-success',exact:true})).toBeVisible();
 expect(createCount).toBe(1);expect(runCount).toBe(1);
});

test('campaign website testing opens the authorized test module with the selected website',async({page})=>{
 const id='11111111-1111-4111-8111-111111111111';
 const project={id,title:'Campaign fixture',canonicalOrigin:'https://example.org',verificationStatus:'verified',environment:'staging',revision:1};
 let writes=0;
 await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
 await page.route('**/api/v1/**',async route=>{
  const req=route.request(),p=new URL(req.url()).pathname.split('/api/v1/')[1];
  if(req.method()!=='GET')writes++;
  if(p==='auth/me')return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}});
  if(p==='projects')return route.fulfill({json:{data:[project]}});
  if(p==='synthetic')return route.fulfill({json:{data:{enabled:true,plans:[],runs:[]}}});
  return route.fulfill({json:{data:[]}});
 });
 await page.goto('/webpulse/projects/detail/?id='+id);
 await page.getByRole('link',{name:'Test campaign website'}).click();
 await expect(page).toHaveURL(/\/webpulse\/synthetic\/\?id=/);
 await expect(page.getByLabel('Verified website',{exact:true})).toHaveValue(id);
 await expect(page.getByText('Campaign website:',{exact:true})).toBeVisible();
 expect(writes).toBe(0);
});

test('snapshot plan sends bounded settings and displays private screenshot action',async({page})=>{
 const id='11111111-1111-4111-8111-111111111111',planId='22222222-2222-4222-8222-222222222222';
 const project={id,title:'Snapshot fixture',canonicalOrigin:'https://example.org',verificationStatus:'verified',environment:'staging',revision:1};
 const plans=[],runs=[];let writes=0;
 await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
 await page.route('**/api/v1/**',async route=>{
  const req=route.request(),p=new URL(req.url()).pathname.split('/api/v1/')[1];
  if(p==='auth/me')return route.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}});
  if(p==='projects')return route.fulfill({json:{data:[project]}});
  if(p==='synthetic'&&req.method()==='POST'){
   expect(req.postDataJSON()).toEqual({projectId:id,path:'/',intervalMinutes:15,durationHours:6,authorized:true,engine:'snapshot',viewport:'mobile',additionalPaths:['/about/'],renderTimeoutMs:5000});
   writes++;plans.push({id:planId,projectId:id,origin:project.canonicalOrigin,path:'/',paths:['/','/about/'],engine:'snapshot',viewport:'mobile',state:'active',intervalMinutes:15,expiresAt:Math.floor(Date.now()/1000)+21600,nextAt:Math.floor(Date.now()/1000),lastOutcome:null});
   return route.fulfill({json:{data:plans[0]}});
  }
  if(p==='synthetic/'+planId+'/run'){
   writes++;runs.push({id:'fixture-run',planId,projectId:id,origin:project.canonicalOrigin,path:'/',observedAt:new Date().toISOString(),claimedAt:Math.floor(Date.now()/1000),statusCode:200,durationMs:42,bytes:100,renderMs:350,engine:'snapshot',viewport:'mobile',screenshotSha256:'fixture',outcome:'http-success',state:'complete'});
   return route.fulfill({json:{data:{run:runs[0],message:'Test finished'}}});
  }
  if(p==='synthetic')return route.fulfill({json:{data:{enabled:true,renderConfigured:true,plans,runs}}});
  return route.fulfill({json:{data:[]}});
 });
 await page.goto('/webpulse/synthetic/');
 await page.getByLabel('Verified website',{exact:true}).selectOption(id);
 await page.getByLabel('Test engine',{exact:true}).selectOption('snapshot');
 await page.getByLabel('Viewport',{exact:true}).selectOption('mobile');
 await page.getByLabel('Additional page paths (optional, up to two, one per line)',{exact:true}).fill('/about/');
 await page.getByRole('checkbox',{name:'I authorize low-rate HTTP testing of this read-only public page.'}).check();
 await page.getByRole('button',{name:'Create plan and run first check',exact:true}).click();
 await expect(page.getByRole('button',{name:'View snapshot',exact:true})).toBeVisible();
 await expect(page.getByRole('cell',{name:/350 ms/})).toBeVisible();
 expect(writes).toBe(2);
});
