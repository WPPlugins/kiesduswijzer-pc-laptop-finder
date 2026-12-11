function kdwApplyStyle(config, element=document.documentElement){
 element.dataset.kdwTheme='basis';
 if(/^#[0-9a-f]{6}$/i.test(config.accent||'')){
  element.style.setProperty('--kdw-accent',config.accent);
  const c=config.accent.slice(1).match(/../g).map(value=>parseInt(value,16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
  element.style.setProperty('--kdw-button-ink',.2126*c[0]+.7152*c[1]+.0722*c[2]>.18?'#111':'#fff');
 }
}
const kdwThemePanel=document.querySelector('.kdw-theme-admin');
if(kdwThemePanel){
 const form=kdwThemePanel.querySelector('form');
 const update=()=>kdwApplyStyle({accent:form.elements.accent.value});
 form.addEventListener('input',update);
 form.querySelector('#kdw-preview-size').onclick=event=>{
  const mobile=form.classList.toggle('kdw-mobile');
  event.target.setAttribute('aria-pressed',String(mobile));
  event.target.textContent=mobile?'Desktoppreview':'Mobiele preview';
 };
 update();
}
