jQuery(function($){
 let phoneIndex=0;
 $('#cw-about-phones .cw-about-phone-group').each(function(){
  const n=parseInt($(this).attr('data-index'),10);
  if(!Number.isNaN(n)) phoneIndex=Math.max(phoneIndex,n+1);
 });
 function extensionRow(phone,index){
  return '<div class="cw-about-extension-row">'+
   '<label>عنوان داخلی<input type="text" name="clinic_website_about_settings[phones]['+phone+'][extensions]['+index+'][label_fa]" placeholder="پذیرش"></label>'+
   '<label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones]['+phone+'][extensions]['+index+'][label_en]" placeholder="Reception"></label>'+
   '<label>شماره داخلی<input dir="ltr" type="text" name="clinic_website_about_settings[phones]['+phone+'][extensions]['+index+'][extension]" placeholder="1"></label>'+
   '<button type="button" class="button cw-about-remove-extension">حذف داخلی</button></div>';
 }
 $('#cw-about-add-phone').on('click',function(){
  const i=phoneIndex++;
  const html='<div class="cw-about-phone-group" data-index="'+i+'">'+
   '<div class="cw-about-phone-main">'+
   '<label>عنوان تلفن<input type="text" name="clinic_website_about_settings[phones]['+i+'][label_fa]" placeholder="تلفن گویای درمانگاه"></label>'+
   '<label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones]['+i+'][label_en]" placeholder="Clinic Phone"></label>'+
   '<label>شماره تلفن<input dir="ltr" type="text" name="clinic_website_about_settings[phones]['+i+'][number]" placeholder="02191693053"></label>'+
   '<button type="button" class="button cw-about-remove-phone">حذف تلفن</button></div>'+
   '<div class="cw-about-extensions"><strong>داخلی‌های این شماره</strong><div class="cw-about-extension-list"></div>'+
   '<button type="button" class="button cw-about-add-extension">افزودن داخلی</button></div></div>';
  $('#cw-about-phones').append(html);
 });
 $(document).on('click','.cw-about-remove-phone',function(){$(this).closest('.cw-about-phone-group').remove();});
 $(document).on('click','.cw-about-add-extension',function(){
  const group=$(this).closest('.cw-about-phone-group'); let next=0;
  group.find('.cw-about-extension-row').each(function(){
   const name=$(this).find('input').first().attr('name');
   const m=name.match(/\[extensions\]\[(\d+)\]/); if(m) next=Math.max(next,parseInt(m[1],10)+1);
  });
  group.find('.cw-about-extension-list').append(extensionRow(group.attr('data-index'),next));
 });
 $(document).on('click','.cw-about-remove-extension',function(){$(this).closest('.cw-about-extension-row').remove();});
 $('.cw-about-select-map').on('click',function(e){
  e.preventDefault();
  const frame=wp.media({title:'انتخاب تصویر نقشه',button:{text:'استفاده از این تصویر'},multiple:false,library:{type:'image'}});
  frame.on('select',function(){const image=frame.state().get('selection').first().toJSON();$('#cw_about_map_image').val(image.id);$('#cw_about_map_image_preview').html($('<img>',{src:image.url,alt:''}));});
  frame.open();
 });
 $('.cw-about-remove-map').on('click',function(e){e.preventDefault();$('#cw_about_map_image').val('0');$('#cw_about_map_image_preview').html($('<span>').text('هنوز تصویری انتخاب نشده است'));});
 let insuranceIndex=$('#cw-about-insurances .cw-about-insurance-row').length;
 $('#cw-about-add-insurance').on('click',function(){
  const i=insuranceIndex++;
  $('#cw-about-insurances').append('<div class="cw-about-insurance-row">'+
   '<label>نام بیمه فارسی<input type="text" name="clinic_website_about_settings[insurance_logos]['+i+'][name_fa]" placeholder="نام بیمه"></label>'+
   '<label>نام بیمه انگلیسی<input type="text" dir="ltr" name="clinic_website_about_settings[insurance_logos]['+i+'][name_en]" placeholder="Insurance name"></label>'+
   '<input type="hidden" class="cw-about-insurance-image-id" name="clinic_website_about_settings[insurance_logos]['+i+'][image_id]" value="0">'+
   '<div class="cw-about-insurance-image"><span>بدون لوگو</span></div>'+
   '<button type="button" class="button cw-about-select-insurance-image">انتخاب لوگو</button>'+
   '<button type="button" class="button cw-about-remove-insurance-image">حذف لوگو</button>'+
   '<button type="button" class="button cw-about-remove-insurance">حذف بیمه</button></div>');
 });
 $(document).on('click','.cw-about-remove-insurance',function(){$(this).closest('.cw-about-insurance-row').remove();});
 $(document).on('click','.cw-about-select-insurance-image',function(e){
  e.preventDefault(); const row=$(this).closest('.cw-about-insurance-row');
  const frame=wp.media({title:'انتخاب لوگوی بیمه',button:{text:'استفاده از این لوگو'},multiple:false,library:{type:'image'}});
  frame.on('select',function(){const image=frame.state().get('selection').first().toJSON();row.find('.cw-about-insurance-image-id').val(image.id);row.find('.cw-about-insurance-image').html($('<img>',{src:image.url,alt:''}));});
  frame.open();
 });
 $(document).on('click','.cw-about-remove-insurance-image',function(e){
  e.preventDefault(); const row=$(this).closest('.cw-about-insurance-row');
  row.find('.cw-about-insurance-image-id').val('0');row.find('.cw-about-insurance-image').html($('<span>').text('بدون لوگو'));
 });
});
