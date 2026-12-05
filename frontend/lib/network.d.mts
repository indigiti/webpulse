export interface Metric {samples:number;totalMs:number}
export interface NetworkRow {id:string;projectId:string;date:string;mode:string;region:string;probeName:string;ipFamily:string;completedChecks:number;failedChecks:number;probeId?:string|null;provenance?:string;metrics?:{latency?:Metric;dns?:Metric;ttfb?:Metric;response?:Metric;dnsFailures?:number;tlsDaysRemaining?:number;httpStatuses?:Record<string,number>;asn?:number;isp?:string}}
export interface Summary {checks:number;failed:number;successRate:number|null;latency:{value:number|null;samples:number};dns:{value:number|null;samples:number};ttfb:{value:number|null;samples:number};response:{value:number|null;samples:number};tlsMinimum:number|null;dnsFailures:number|null;statuses:Record<string,number>}
export function networkSummary(rows:NetworkRow[]):Summary;
export function groupNetwork(rows:NetworkRow[],key:(r:NetworkRow)=>string):(Summary&{name:string})[];
export function csvCell(value:unknown):string;
export function networkCsv(rows:NetworkRow[]):string;
