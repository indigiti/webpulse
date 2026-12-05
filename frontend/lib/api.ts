export const base=process.env.NEXT_PUBLIC_BASE_PATH??'/webpulse';
let csrf='';
export async function api<T>(path:string,method='GET',body?:unknown):Promise<T>{
 const res=await fetch(base+'/api/v1/'+path,{method,credentials:'same-origin',headers:{'Content-Type':'application/json',...(csrf?{'X-CSRF-Token':csrf}:{})},...(body===undefined?{}:{body:JSON.stringify(body)}),cache:'no-store'});
 const json=await res.json().catch(()=>null);
 if(!res.ok||!json||json.error)throw new Error(json?.error?.message??'API unavailable ('+res.status+')');
 if(json.data?.csrf)csrf=json.data.csrf;
 return json.data as T;
}
