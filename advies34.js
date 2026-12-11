const kdwFeatureNames={touch:'Touchscreen',light:'Verlicht toetsenbord',num:'Numeriek toetsenbord',usb:'Opladen via USB-C',finger:'Vingerafdruklezer',mat:'Mat scherm',wifi:'Wifi',compact:'Compacte behuizing',dual:'Twee schermen',expand:'Uitbreidbaar'};
function kdwSize(inches){return inches<14?0:inches<15?1:2}
function kdwChecks(product,config){
 const {type,uses=[],features=[],place,budget,kit=0}=config;
 if(type&&type!==product.type)return ['Ander computertype'];
 const failures=[];
 const tier=uses.includes('video')?2:uses.some(id=>id==='photo'||id==='tabs')?1:0;
 if(product.tier<tier)failures.push('Onvoldoende voor het gekozen gebruik');
 if(uses.includes('game')&&!product.gpu)failures.push('Geen aparte videokaart voor games');
 const sizes={travel:0,both:1,desk:2};
 if(product.type==='laptop'&&!features.includes('touch')&&Object.hasOwn(sizes,place)&&Math.abs(kdwSize(product.size)-sizes[place])>1)failures.push('Schermformaat wijkt te veel af');
 for(const feature of features){
  if(feature==='touch'&&!product.features.includes(feature))failures.push(kdwFeatureNames[feature]||feature);
 }
 if(Number(budget)>0&&product.price+kit>Number(budget))failures.push('Boven het maximum van '+kdwMoney(Number(budget)));
 return failures;
}
function kdwMoney(value){return new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(value)}
function kdwInitStyle(style){kdwApplyStyle(style);}
function kdwProductDetails(product){
 if(!product)return [];
 return [product.condition&&'Staat: '+product.condition,
  product.type==='laptop'&&product.battery!==''&&product.battery!=null?'Accugezondheid: '+product.battery+'%':'',
  product.included&&'Meegeleverd: '+product.included,product.ports&&'Aansluitingen: '+product.ports].filter(Boolean);
}
