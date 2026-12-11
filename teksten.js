const tcaConfig=JSON.parse(window.frameElement?.dataset.tcaConfig||'{}');
const tcaSettings=tcaConfig.settings||{};
const tcaStandard=tcaConfig.standard||{};
const tcaEuro=value=>new Intl.NumberFormat('nl-NL',{style:'currency',currency:'EUR'}).format(value);
const tcaTransferRate=tcaSettings.transfer_rate??72.60;
const tcaTransferHours=tcaSettings.transfer_hours??3;
const tcaTransferEstimate=Math.round(tcaTransferRate*tcaTransferHours*100)/100;
const tcaTransferDuration=String(tcaTransferHours).replace('.',',')+' uur';
const tcaHeading=(group,fallback)=>tcaStandard[group]?.heading||fallback;
const tcaOption=(group,id,field,fallback)=>tcaStandard[group]?.options?.[id]?.[field]||fallback;
const tcaText=(selector,value)=>{
 const element=document.querySelector(selector);
 if(element&&value!==undefined)element.textContent=value;
};
const tcaFieldLabel=(input,text)=>{
 const label=input?.closest('label');
 const node=label&&Array.from(label.childNodes).find(item=>item.nodeType===3&&item.textContent.trim());
 if(node&&text)node.textContent=text;
};
function tcaStaticTexts(sections){
 const headings={
  device:'#start h2',setup:'#setup h2',contact_start:'#contact-intro h2',budget:'#budget-details summary',
  monitor:'#monitor',peripherals:'#peripherals',ram:'#ram',ssd:'#ssd',warranty:'#warranty',
  software:'#software',extras:'#extras'
 };
 for(const [id,selector] of Object.entries(headings)){
  const element=document.querySelector(selector);
  const target=element?.classList.contains('choices')?element.closest('fieldset')?.querySelector('legend'):element;
  const text=tcaStandard[id]?.heading;
  if(!target||!text)continue;
  const textNode=Array.from(target.childNodes).find(node=>node.nodeType===3&&node.textContent.trim());
  if(textNode)textNode.textContent=text+' ';
 }
 for(const [index,id] of [[0,'priority'],[1,'uses'],[3,'places'],[5,'transfer'],[6,'upgrades']]){
  const text=tcaStandard[id]?.heading;
  if(text)sections[index].querySelector('h2').textContent=text;
 }
 const migration=tcaStandard.migration?.heading;
 if(migration)sections[5].querySelector('legend').textContent=migration;
 for(const group of ['priority','migration']){
  document.querySelectorAll('input[name="'+group+'"]').forEach(input=>{
   const label=input.closest('label');
   for(const [field,tag] of [['title','b'],['description','small']]){
    const text=tcaOption(group,input.value,field);
    if(text)label.querySelector(tag).textContent=text;
   }
  });
 }
 tcaText('#transfer-estimate','Gemiddeld '+tcaTransferDuration+' à '+tcaEuro(tcaTransferRate)+' per uur, dus circa '+tcaEuro(tcaTransferEstimate)+'.');
 if(!tcaOption('migration','ja','description')){
  tcaText('label:has([name="migration"][value="ja"]) small','Gemiddeld '+tcaEuro(tcaTransferEstimate)+' · achteraf op basis van gewerkte uren');
 }
 for(const type of ['desktop','laptop'])tcaText('.device[data-type="'+type+'"] strong',tcaOption('device',type,'title'));
 tcaText('[for="budget"] b',tcaOption('budget','label','title'));
 tcaText('#budget-details small',tcaOption('budget','label','description'));
 for(const [prefix,group] of [['contact','contact_start'],['request','contact_end']]){
  for(const key of ['name','surname','email','phone'])tcaFieldLabel(document.getElementById(prefix+'-'+key),tcaOption(group,key,'title'));
 }
 const company=tcaSettings.name||'de winkel';
 for(const [selector,value] of [['#contact-intro > p',tcaSettings.intro],['#consent-text',tcaSettings.consent],['#privacy-text',tcaSettings.privacy]]){
  if(value!==undefined)tcaText(selector,value.replaceAll('{bedrijf}',()=>company));
 }
 const privacyLink=document.querySelector('#privacy-link');
 if(/^https?:\/\//i.test(tcaSettings.privacy_url||'')){
  privacyLink.href=tcaSettings.privacy_url;
  privacyLink.hidden=false;
 }
 document.querySelector('#summary-intro').hidden=true;
 document.querySelector('#summary-footer').hidden=true;
}
