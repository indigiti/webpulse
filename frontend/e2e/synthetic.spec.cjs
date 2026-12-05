const {test,expect}=require('@playwright/test');
test('owner creates and runs a bounded test plan with separate measured results',async({page})=>{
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
 await page.getByRole('button',{name:'Create test plan',exact:true}).click();
 await page.getByRole('button',{name:'Run due check',exact:true}).click();
 await expect(page.getByRole('cell',{name:'http-success',exact:true})).toBeVisible();
 expect(createCount).toBe(1);expect(runCount).toBe(1);
});
