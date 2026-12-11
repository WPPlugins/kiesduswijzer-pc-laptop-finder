const kdwFeatureNames={touch:'Touchscreen',light:'Backlit keyboard',num:'Numeric keypad',usb:'USB-C charging',finger:'Fingerprint reader',mat:'Matte display',wifi:'Wifi',compact:'Compact case',dual:'Dual monitors',expand:'Upgradeable'};
function kdwSize(inches){return inches<14?0:inches<15?1:2}
function kdwChecks(product,config){
 const {type,uses=[],features=[],place,budget,kit=0}=config;
 if(type&&type!==product.type)return ['Different type of computer'];
 const failures=[];
 const tier=uses.includes('video')?2:uses.some(id=>id==='photo'||id==='tabs')?1:0;
 if(product.tier<tier)failures.push('Insufficient for the selected tasks');
 if(uses.includes('game')&&!product.gpu)failures.push('No dedicated graphics card for gaming');
 const sizes={travel:0,both:1,desk:2};
 if(product.type==='laptop'&&!features.includes('touch')&&Object.hasOwn(sizes,place)&&Math.abs(kdwSize(product.size)-sizes[place])>1)failures.push('Screen size is too far from your preference');
 for(const feature of features){
  if(feature==='touch'&&!product.features.includes(feature))failures.push(kdwFeatureNames[feature]||feature);
 }
 if(Number(budget)>0&&product.price+kit>Number(budget))failures.push('Above your maximum of '+kdwMoney(Number(budget)));
 return failures;
}
function kdwMoney(value){return new Intl.NumberFormat('en-IE',{style:'currency',currency:'EUR'}).format(value)}
function kdwInitStyle(style){kdwApplyStyle(style);}
function kdwProductDetails(product){
 if(!product)return [];
 return [product.condition&&'Condition: '+product.condition,
  product.type==='laptop'&&product.battery!==''&&product.battery!=null?'Battery health: '+product.battery+'%':'',
  product.included&&'Included: '+product.included,product.ports&&'Ports: '+product.ports].filter(Boolean);
}
