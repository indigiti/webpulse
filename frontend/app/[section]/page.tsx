import Workspace from '../../components/workspace';
export function generateStaticParams(){return ['intelligence','evidence','diagnostics','business','projects','campaigns','synthetic','analytics','scheduler','workers','network','insights','logs','keys','settings','health','backup'].map(section=>({section}))}
export default async function Page({params}:{params:Promise<{section:string}>}){return <Workspace section={(await params).section}/>}
