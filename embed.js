window.addEventListener('message',event=>{
 if(event.origin!==location.origin||!event.data)return;
 const frame=Array.from(document.querySelectorAll('iframe.tca-embed')).find(item=>item.contentWindow===event.source);
 if(!frame)return;
 if(event.data.type==='tca-height'&&Number.isFinite(event.data.height)){
  frame.style.height=Math.max(100,event.data.height)+'px';
  frame.contentDocument.body.style.fontFamily=getComputedStyle(frame.parentElement).fontFamily;
 }
 if(event.data.type==='tca-step'&&frame.getBoundingClientRect().top<0)frame.scrollIntoView({block:'start'});
});
document.querySelectorAll('iframe.tca-embed').forEach(frame=>{
 function fit(){
  const main=frame.contentDocument?.querySelector('main');
  if(main)frame.style.height=Math.ceil(main.getBoundingClientRect().height)+2+'px';
 }
 frame.addEventListener('load',fit);
 fit();
});