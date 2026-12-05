// Starter planning labels, not an exhaustive gazetteer or geocoded dataset.
const cities:Record<string,string[]>={
 IN:['Pune','Mumbai','Delhi','New Delhi','Bengaluru','Hyderabad','Chennai','Kolkata','Ahmedabad','Surat','Nagpur','Nashik','Jaipur','Lucknow','Kanpur','Indore','Bhopal','Patna','Kochi','Coimbatore','Chandigarh','Guwahati','Bhubaneswar','Visakhapatnam','Thane','Pimpri-Chinchwad','Kolhapur','Solapur','Aurangabad','Mysuru'],
 US:['New York','Los Angeles','Chicago','Houston','Phoenix','Philadelphia','San Antonio','San Diego','Dallas','Austin','Seattle','Boston','Miami','Atlanta','San Francisco','Washington DC'],
 GB:['London','Manchester','Birmingham','Liverpool','Leeds','Bristol','Edinburgh','Glasgow','Cardiff','Belfast'],
 CA:['Toronto','Vancouver','Montreal','Calgary','Ottawa','Edmonton'],
 AU:['Sydney','Melbourne','Brisbane','Perth','Adelaide','Canberra'],
 AE:['Dubai','Abu Dhabi','Sharjah'],SG:['Singapore'],DE:['Berlin','Munich','Hamburg','Frankfurt'],FR:['Paris','Lyon','Marseille'],JP:['Tokyo','Osaka','Kyoto'],KR:['Seoul','Busan'],BR:['São Paulo','Rio de Janeiro','Brasília'],ZA:['Johannesburg','Cape Town','Durban'],NL:['Amsterdam','Rotterdam'],NZ:['Auckland','Wellington'],ID:['Jakarta','Surabaya'],MY:['Kuala Lumpur','George Town'],TH:['Bangkok','Chiang Mai'],PH:['Manila','Cebu City'],VN:['Hanoi','Ho Chi Minh City'],IT:['Rome','Milan','Naples'],ES:['Madrid','Barcelona','Valencia'],SA:['Riyadh','Jeddah'],KE:['Nairobi','Mombasa'],EG:['Cairo','Alexandria']
};
export function searchCities(query:string,selected:string[]){const q=query.trim().toLocaleLowerCase();if(!q)return [];return Object.entries(cities).flatMap(([code,names])=>names.map(name=>({code,name,label:name+' ('+code+')'}))).filter(c=>!selected.includes(c.label)&&(c.name.toLocaleLowerCase().includes(q)||c.code.toLowerCase()===q)).slice(0,12)}
