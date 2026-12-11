jQuery(function($){
 const closeQuick=()=>{
  $('.tca-quick-row').prop('hidden',true).each(function(){this.querySelector('form').reset()});
  $('.tca-quick-toggle').attr('aria-expanded','false');
 };
 $('.tca-quick-toggle').on('click',function(){
  const open=this.getAttribute('aria-expanded')!=='true';
  closeQuick();
  if(open){
   this.setAttribute('aria-expanded','true');
   $(this).closest('tr').next('.tca-quick-row').prop('hidden',false).find('[name=name]').trigger('focus');
  }
 });
 $('.tca-quick-cancel').on('click',function(){
  const toggle=$(this).closest('tr').prev().find('.tca-quick-toggle');
  closeQuick();
  toggle.trigger('focus');
 });
 function filter(){
  const text=$('#tca-search').val().toLowerCase(),kind=$('#tca-filter').val();
  closeQuick();
  $('.tca3 tbody tr[data-type]').each(function(){
   $(this).toggle((!kind||[this.dataset.type,this.dataset.state].includes(kind))&&this.textContent.toLowerCase().includes(text));
  });
 }
 $('#tca-filter,#tca-search').on('change input',filter);
 if(!$('#tca-type').length)return;
 const field=k=>$('.tca3 [name="'+k+'"]');
 function sync(){
  const type=$('#tca-type').val(),laptop=type==='laptop';
  $('[data-for]').each(function(){$(this).toggle(this.dataset.for===type)});
  field('size').prop('disabled',!laptop).closest('label').toggle(laptop);
  if(!Number(field('photo').val()))$('#tca-preview').attr('src',$('#tca-img-'+type).val());
  const surface=laptop&&(field('surface').prop('checked')||/^Microsoft Surface Laptop\b/i.test(field('name').val()));
  if(surface)field('f_touch').prop('checked',true);
  for(const key of ['ram','ssd']){
   const base=Number(field(key).val()),max=field('max'+key);
   if(Number(max.val())<base||(surface&&key==='ram'))max.val(base);
   max.attr('min',base).prop('readOnly',surface&&key==='ram');
  }
 }
 $('#tca-type,[name=surface],[name=ram],[name=ssd],[name=name]').on('change',sync);
 sync();
 $('#tca-media').click(function(){
  const frame=wp.media({title:'Productfoto kiezen',library:{type:'image'},button:{text:'Deze foto gebruiken'},multiple:false});
  frame.on('select',function(){const img=frame.state().get('selection').first().toJSON();field('photo').val(img.id);$('#tca-preview').attr('src',img.url)});
  frame.open();
 });
 $('#tca-reset').click(function(){field('photo').val(0);sync()});
 $('#tca-delete').closest('form').on('submit',()=>window.confirm('Deze computer definitief verwijderen? Je kunt hem ook tijdelijk verbergen.'));
});
