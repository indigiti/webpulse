export const countryCodes='AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW'.split(' ');
export const defaultExtras={referrerUrls:'',socialUrls:'',growthGoal:0,reviewCadence:'weekly',targetCities:'',journeyMeasurement:false,smartReports:false,reportIpFamily:'all'};
export function normalizeEntryPaths(raw,origin){
 const site=new URL(origin);const lines=raw.split(/\r?\n/).map(s=>s.trim()).filter(Boolean);
 if(!lines.length||lines.length>20)throw new Error('Enter 1–20 entry URLs or paths.');
 return [...new Set(lines.map(s=>{if(/[\\?#\s\x00-\x1f]/.test(s)||s.startsWith('//')||s.includes('%'))throw new Error('Entry paths must not contain query strings, encoded paths, fragments or spaces.');const u=new URL(s,site);if((!s.startsWith('/')&&!s.startsWith('https://'))||u.origin!==site.origin||u.username||u.password)throw new Error('Every entry URL must belong to the selected project.');return u.pathname;}))].join('\n');
}

export const engagementPresets=[5,30,60,120,180,240,300];
export function normalizeSourceUrls(raw){
 const items=raw.split(/\r?\n/).map(x=>x.trim()).filter(Boolean);
 if(items.length>20)throw new Error('Maximum 20 reference URLs.');
 return [...new Set(items.map(x=>{
   if(x.length>300||/[\s\\\x00-\x1f]/.test(x))throw new Error('Invalid reference URL.');
   const u=new URL(x);
   if(!['https:','http:'].includes(u.protocol)||!u.hostname.includes('.')||u.username||u.password||u.port||u.search||u.hash)throw new Error('Enter public HTTP(S) reference URLs without credentials, port, query or fragment.');
   return u.origin+u.pathname;
 }))].join('\n');
}
