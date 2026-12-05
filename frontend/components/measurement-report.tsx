'use client';
import {useMemo} from 'react';
import {Card} from './ui';
export function AggregateReport({rows,project,days}:{rows:Record<string,unknown>[];project:string;days:number}){
 const selected=useMemo(()=>rows.filter(r=>r.mode==='LIVE'&&(project==='all'||r.projectId===project)&&typeof r.date==='string'&&r.date>=new Date(Date.now()-days*86400000).toISOString().slice(0,10)),[rows,project,days]);
 const total=(key:string)=>selected.reduce((n,r)=>n+(typeof r[key]==='number'?r[key] as number:0),0);
 const sessions=total('sessions'),views=total('views'),bounces=total('bounces');
 const sources:Record<string,number>={};
 for(const row of selected){if(row.providers&&typeof row.providers==='object')for(const [name,n] of Object.entries(row.providers))if(typeof n==='number')sources[name]=(sources[name]||0)+n;}
 return <div><div className="kpis">{[['Page views',views],['Sessions',sessions],['Bounce rate',sessions?(100*bounces/sessions).toFixed(1)+'%':'—'],['Pages per session',sessions?(views/sessions).toFixed(2):'—']].map(([label,value])=><Card key={label}><div className="metric-label">{label}</div><div className="metric-value">{selected.length?value:'—'}</div><small>Imported aggregate data</small></Card>)}</div>
 <p className="muted">Covered project-days: {selected.length}. No unique visitor estimate: daily aggregate sessions cannot establish distinct people across dates.</p><div className="tablewrap"><table><thead><tr><th>Observed source classification</th><th>Sessions</th></tr></thead><tbody>{Object.entries(sources).sort((a,b)=>b[1]-a[1]).map(([n,v])=><tr key={n}><td>{n}</td><td>{v}</td></tr>)}</tbody></table></div><div className="tablewrap"><table><thead><tr><th>UTC day</th><th>Views</th><th>Sessions</th><th>Source export</th></tr></thead><tbody>{[...selected].sort((a,b)=>String(b.date).localeCompare(String(a.date))).map((r,i)=><tr key={String(r.id||i)}><td>{String(r.date)}</td><td>{String(r.views)}</td><td>{String(r.sessions)}</td><td>{String(r.source)}</td></tr>)}</tbody></table></div></div>
}
export function MonitoringReport({rows}:{rows:Record<string,unknown>[]}){
 return <div className="tablewrap"><table><thead><tr><th>UTC day</th><th>Region</th><th>Probe</th><th>IP family</th><th>Checks</th><th>Failed</th></tr></thead><tbody>{rows.filter(r=>r.mode==='TEST').map((r,i)=><tr key={String(r.id||i)}>{['date','region','probeName','ipFamily','completedChecks','failedChecks'].map(k=><td key={k}>{String(r[k]??'—')}</td>)}</tr>)}</tbody></table><p className="muted">Imported TEST monitoring records only; not visitor traffic. Probe execution is not connected.</p></div>
}
