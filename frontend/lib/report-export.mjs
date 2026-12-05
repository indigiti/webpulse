// Spreadsheet formula-injection protection for user-supplied text.
export function csvCell(value){
 const text=String(value??'');
 const safe=/^[\s\uFEFF]*[=+\-@]/u.test(text)||/^[\t\r\n]/.test(text)?"'"+text:text;
 return '"'+safe.replace(/"/g,'""')+'"';
}
export function makeReportCsv(rows){
 return rows.map(row=>row.map(csvCell).join(',')).join('\r\n')+'\r\n';
}
