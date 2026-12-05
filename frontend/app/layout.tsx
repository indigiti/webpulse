import './globals.css';
import type {Metadata} from 'next';
export const metadata:Metadata={title:'WebPulse | Website Intelligence',description:'Measured website intelligence and authorized monitoring'};
export default function Layout({children}:{children:React.ReactNode}){return <html lang="en"><body>{children}</body></html>}
