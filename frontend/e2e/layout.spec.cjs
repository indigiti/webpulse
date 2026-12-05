const {test,expect}=require('@playwright/test');
const id='11111111-1111-4111-8111-111111111111';
const project={id,title:'Verified layout fixture',canonicalOrigin:'https://example.org',verificationStatus:'verified',environment:'staging',revision:1};
const routes=['','intelligence/','evidence/','diagnostics/','business/','projects/','projects/detail/?id='+id,'campaigns/','synthetic/','analytics/','scheduler/','network/','workers/','insights/','logs/','keys/','health/','backup/','settings/','login/'];
async function checkSpacing(page){
 return page.evaluate(()=>{
  const issues=[];
  const visible=e=>e.getClientRects().length>0&&getComputedStyle(e).visibility!=='hidden';
  const rect=e=>e.getBoundingClientRect();
  const root=document.documentElement;
  if(root.scrollWidth>root.clientWidth+2)issues.push('page overflow '+root.scrollWidth+' > '+root.clientWidth);
  for(const panel of document.querySelectorAll('.panel,.passwordless-panel')){
   if(!visible(panel))continue;
   const children=Array.from(panel.children).filter(visible);
   for(let i=1;i<children.length;i++){
    const a=children[i-1],b=children[i];
    const isAction=e=>e.matches('.button,.action-row,.intel-actions,.auth-actions');
    if(!((a.matches('p')&&isAction(b))||(isAction(a)&&b.matches('p'))))continue;
    const ra=rect(a),rb=rect(b);
    // Horizontally arranged items are intentionally separate columns.
    if(ra.right<=rb.left+1||rb.right<=ra.left+1)continue;
    if(rb.top-ra.bottom<6)issues.push('text/action gap '+Math.round(rb.top-ra.bottom)+'px: '+a.textContent.trim().slice(0,48)+' / '+b.textContent.trim().slice(0,48));
   }
  }
  return issues;
 });
}
for(const route of routes){
 test('responsive layout: '+(route||'overview/'),async({page})=>{
  const login=route==='login/';
  await page.addInitScript(()=>sessionStorage.setItem('wp-mode','LIVE'));
  await page.route('**/api/v1/**',async r=>{
   const path=new URL(r.request().url()).pathname.split('/api/v1/')[1];
   if(path==='auth/me')return login?r.fulfill({status:401,json:{error:{message:'Sign in required'}}}):r.fulfill({json:{data:{name:'owner',role:'owner',csrf:'fixture'}}});
   if(path==='auth/options')return r.fulfill({json:{data:{ownerConfigured:false,ownerSetup:'ready',emailAvailable:false}}});
   if(path==='projects')return r.fulfill({json:{data:[project]}});
   if(path==='synthetic')return r.fulfill({json:{data:{enabled:true,plans:[],runs:[]}}});
   return r.fulfill({json:{data:[]}});
  });
  await page.setViewportSize({width:1440,height:900});
  await page.goto('/webpulse/'+route);
  if(login)await expect(page.getByRole('heading',{name:'One-time owner setup'})).toBeVisible();
  else {
   await expect(page.locator('article .panel').first()).toBeVisible();
   await expect(page.getByRole('heading',{name:'Checking workspace session'})).toHaveCount(0);
   await expect(page.getByRole('heading',{name:'Backend unavailable'})).toHaveCount(0);
  }
  if(route==='synthetic/')await expect(page.getByRole('button',{name:'Refresh test records'})).toBeVisible();
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:900});
   await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
   expect(await checkSpacing(page),route+' at '+width+'px').toEqual([]);
  }
 });
}
