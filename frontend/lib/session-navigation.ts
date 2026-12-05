import {base} from './api';
const allowed=new Set(['/','/intelligence/','/evidence/','/diagnostics/','/business/','/projects/','/projects/detail/','/campaigns/','/synthetic/','/analytics/','/scheduler/','/network/','/workers/','/insights/','/logs/','/keys/','/health/','/backup/','/settings/']);
export function safeReturn(value:string|null):string{
 if(!value||!value.startsWith('/')||value.startsWith('//')||/[\\\x00-\x20]/.test(value))return '/';
 try{const url=new URL(value,'https://webpulse.invalid');if(url.origin!=='https://webpulse.invalid'||!allowed.has(url.pathname))return '/';const id=url.searchParams.get('id');return url.pathname+(id&&/^[a-zA-Z0-9-]{1,100}$/.test(id)?'?id='+encodeURIComponent(id):'');}catch{return '/';}
}
export function loginUrl():string{
 const path=location.pathname.startsWith(base+'/')?location.pathname.slice(base.length):'/';
 return base+'/login/?return='+encodeURIComponent(safeReturn(path+location.search));
}
export function goToLogin(){location.replace(loginUrl());}
