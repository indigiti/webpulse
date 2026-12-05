export const base=process.env.NEXT_PUBLIC_BASE_PATH??'/webpulse';
let csrf='';
export class ApiError extends Error {constructor(message:string,public status:number,public requestId?:string,public code?:string){super(message);this.name='ApiError';}}
export async function api<T>(path:string,method='GET',body?:unknown):Promise<T>{
 const res=await fetch(base+'/api/v1/'+path,{method,credentials:'same-origin',headers:{'Content-Type':'application/json',...(csrf?{'X-CSRF-Token':csrf}:{})},...(body===undefined?{}:{body:JSON.stringify(body)}),cache:'no-store'});
 const json=await res.json().catch(()=>null);
 if(res.status===401&&path!=='auth/login'&&path!=='auth/link'&&path!=='auth/options'&&path!=='auth/setup-owner'&&path!=='auth/me'){csrf='';if(typeof window!=='undefined')window.dispatchEvent(new Event('wp-session-expired'));}
 if(!res.ok||!json||json.error)throw new ApiError(json?.error?.message??'API unavailable ('+res.status+')',res.status,typeof json?.requestId==='string'?json.requestId:undefined,typeof json?.error?.code==='string'?json.error.code:undefined);
 if(json.data?.csrf)csrf=json.data.csrf;
 if(path==='auth/logout')csrf='';
 return json.data as T;
}
