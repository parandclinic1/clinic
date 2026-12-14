jQuery(function($){
 let index=$('#cw-about-phones .cw-about-phone-row').length;
 $('#cw-about-add-phone').on('click',function(){
  const i=index++;
  $('#cw-about-phones').append(`<div class="cw-about-phone-row">
   <label>عنوان فارسی<input type="text" name="clinic_website_about_settings[phones][${i}][label_fa]" placeholder="پذیرش"></label>
   <label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones][${i}][label_en]" placeholder="Reception"></label>
   <label>شماره تلفن<input dir="ltr" type="text" name="clinic_website_about_settings[phones][${i}][number]" placeholder="02191693053"></label>
   <label>داخلی (اختیاری)<input dir="ltr" type="text" name="clinic_website_about_settings[phones][${i}][extension]" placeholder="4"></label>
   <button type="button" class="button cw-about-remove-phone">حذف</button></div>`);
 });
 $(document).on('click','.cw-about-remove-phone',function(){$(this).closest('.cw-about-phone-row').remove();});
 $('.cw-about-select-map').on('click',function(e){
  e.preventDefault();
  const frame=wp.media({title:'انتخاب تصویر نقشه',button:{text:'استفاده از این تصویر'},multiple:false,library:{type:'image'}});
  frame.on('select',function(){const image=frame.state().get('selection').first().toJSON();$('#cw_about_map_image').val(image.id);$('#cw_about_map_image_preview').html($('<img>',{src:image.url,alt:''}));});
  frame.open();
 });
 $('.cw-about-remove-map').on('click',function(e){e.preventDefault();$('#cw_about_map_image').val('0');$('#cw_about_map_image_preview').html($('<span>').text('هنوز تصویری انتخاب نشده است'));});
});
