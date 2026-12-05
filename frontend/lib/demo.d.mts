export const sampleDate:string;
export interface Project{id:string;title:string;canonicalOrigin:string;verificationStatus:string;environment:string;revision:number}
export interface DemoEvent{id:string;projectId:string;visitor:string;at:string;country:string;device:string;browser:string;path:string;source:string}
export const demoProjects:Project[];
export const demoEvents:DemoEvent[];
export function summarize(events:DemoEvent[],days:number,project?:string):{views:number;visitors:number;trend:{date:string;views:number}[];events:DemoEvent[];countries:[string,number][];sources:[string,number][];devices:[string,number][]};
