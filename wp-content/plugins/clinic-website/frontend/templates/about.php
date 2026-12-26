<?php
if (!defined('ABSPATH')) exit;
get_header();
$lang = function_exists('clinic_website_get_current_language') ? clinic_website_get_current_language() : 'fa';
$en = $lang === 'en';
$dir = $en ? 'ltr' : 'rtl';
$s = get_option('clinic_website_about_settings', []);
$sections = $s['sections'] ?? [];
$order = ['intro','history','mission','facilities','insurance','achievements'];
$defaults = [
 'intro'=>['معرفی درمانگاه','About the Clinic'],'history'=>['تاریخچه','Our History'],
 'mission'=>['مأموریت و اهداف','Mission & Goals'],'facilities'=>['امکانات و تجهیزات','Facilities & Equipment'],
 'insurance'=>['بیمه‌های طرف قرارداد','Insurance'],
 'achievements'=>['دستاوردها و مزیت‌ها','Achievements']
];
$phones = is_array($s['phones']??null) ? $s['phones'] : [];
$general = function_exists('clinic_website_get_settings') ? clinic_website_get_settings() : get_option('clinic_website_settings',[]);
$address = $en ? ($general['footer_address_en']??'') : ($general['footer_address_fa']??'');
if (!$address) $address = $general['footer_address_fa']??'';
$socials = function_exists('clinic_website_get_social_links') ? clinic_website_get_social_links() : [];
$map_id = absint($s['map_image']??0);
$map_image = $map_id ? wp_get_attachment_image_url($map_id,'large') : '';
$map_link = $s['map_url']??'';
?>
<main class="cw-about-page" dir="<?php echo esc_attr($dir); ?>">
 <section class="cw-about-hero"><div class="cw-about-container">
  <span class="cw-about-eyebrow"><?php echo $en?'SHAHID SOLEIMANI CLINIC':'درمانگاه ۲۰ رمضان'; ?></span>
  <h1><?php echo $en?'About Us':'درباره درمانگاه'; ?></h1>
  <p><?php echo $en?'Learn more about our clinic, facilities and commitment to care.':'آشنایی با مجموعه، امکانات و رویکرد ما در ارائه خدمات سلامت'; ?></p>
 </div></section>
 <div class="cw-about-container cw-about-content">
  <?php foreach ($order as $key):
    $v = $sections[$key]??[];
    $title = $en ? (($v['title_en']??'') ?: ($v['title_fa']??'') ?: $defaults[$key][1]) : (($v['title_fa']??'') ?: $defaults[$key][0]);
    $body = $en ? (($v['text_en']??'') ?: ($v['text_fa']??'')) : ($v['text_fa']??'');
    if (trim(wp_strip_all_tags($body))==='') continue;
  ?>
   <section class="cw-about-section cw-about-section-<?php echo esc_attr($key); ?>">
    <div class="cw-about-section-heading"><span class="cw-about-section-mark"></span><h2><?php echo esc_html($title); ?></h2></div>
    <div class="cw-about-section-text"><?php echo wp_kses_post(wpautop($body)); ?></div>
   </section>
   <?php if ($key === 'insurance' && !empty($s['insurance_logos']) && is_array($s['insurance_logos'])): ?>
    <div class="cw-about-insurance-grid">
     <?php foreach ($s['insurance_logos'] as $insurance):
       $logo_id = absint($insurance['image_id'] ?? 0);
       if (!$logo_id || !wp_attachment_is_image($logo_id)) continue;
       $insurance_name = $en ? (($insurance['name_en'] ?? '') ?: ($insurance['name_fa'] ?? '')) : ($insurance['name_fa'] ?? '');
     ?>
      <div class="cw-about-insurance-item">
       <?php echo wp_get_attachment_image($logo_id, 'medium', false, ['class'=>'cw-about-insurance-logo','alt'=>esc_attr($insurance_name)]); ?>
       <?php if ($insurance_name !== ''): ?><span><?php echo esc_html($insurance_name); ?></span><?php endif; ?>
      </div>
     <?php endforeach; ?>
    </div>
   <?php endif; ?>
  <?php endforeach; ?>
  <section class="cw-about-contact">
   <div class="cw-about-contact-heading"><span class="cw-about-eyebrow"><?php echo $en?'GET IN TOUCH':'راه‌های ارتباطی'; ?></span><h2><?php echo $en?'Contact & Location':'تماس و موقعیت درمانگاه'; ?></h2></div>
   <div class="cw-about-contact-grid">
    <div class="cw-about-contact-card"><h3><?php echo $en?'Phone Numbers':'تلفن‌های درمانگاه'; ?></h3>
     <?php if ($phones): ?><div class="cw-about-phone-list">
      <?php foreach ($phones as $p):
        $number=trim($p['number']??''); if($number==='') continue;
        $label=$en?(($p['label_en']??'')?:($p['label_fa']??'')):($p['label_fa']??'');
        $tel=preg_replace('/[^0-9+]/','',$number);
      ?>
       <div class="cw-about-phone-group">
        <div class="cw-about-phone-main">
         <?php if($label!==''): ?><span class="cw-about-phone-label"><?php echo esc_html($label); ?></span><?php endif; ?>
         <a class="cw-about-phone-number" dir="ltr"
            href="<?php echo esc_attr('tel:'.$tel); ?>"
            data-phone-copy="<?php echo esc_attr($tel); ?>"
            title="<?php echo esc_attr($en ? 'Click to call on mobile or copy on desktop' : 'در موبایل برای تماس و در رایانه برای کپی شماره کلیک کنید'); ?>"><?php echo esc_html($number); ?></a>
         <span class="cw-about-phone-copy-status" aria-live="polite" data-success="<?php echo esc_attr($en ? 'Copied' : 'شماره کپی شد'); ?>"></span>
        </div>
        <?php if(!empty($p['extensions']) && is_array($p['extensions'])): ?>
         <ul class="cw-about-extension-list">
          <?php foreach($p['extensions'] as $extension):
            $ext=trim($extension['extension']??'');
            $ext_label=$en?(($extension['label_en']??'')?:($extension['label_fa']??'')):($extension['label_fa']??'');
            if($ext==='' && $ext_label==='') continue;
          ?>
           <li><?php if($ext_label!==''): ?><span><?php echo esc_html($ext_label); ?></span><?php endif; ?>
            <?php if($ext!==''): ?><strong><?php echo $en?'Ext.':'داخلی'; ?> <?php echo esc_html($ext); ?></strong><?php endif; ?>
           </li>
          <?php endforeach; ?>
         </ul>
        <?php endif; ?>
       </div>
      <?php endforeach; ?>
     </div><?php endif; ?>
    </div>
    <div class="cw-about-contact-card"><h3><?php echo $en?'Address & Location':'نشانی و موقعیت'; ?></h3>
     <?php if($address): ?><p class="cw-about-address"><?php echo nl2br(esc_html($address)); ?></p><?php endif; ?>
     <?php if($map_image): ?>
      <?php if($map_link): ?><a class="cw-about-map-link" href="<?php echo esc_url($map_link); ?>" target="_blank" rel="noopener noreferrer"><?php endif; ?>
       <img src="<?php echo esc_url($map_image); ?>" alt="<?php echo esc_attr($en?'Clinic map':'نقشه موقعیت درمانگاه'); ?>" loading="lazy">
      <?php if($map_link): ?></a><a class="cw-about-map-text-link" href="<?php echo esc_url($map_link); ?>" target="_blank" rel="noopener noreferrer"><?php echo $en?'Open in Google Maps':'مشاهده مسیر در گوگل‌مپ'; ?> ↗</a><?php endif; ?>
     <?php endif; ?>
    </div>
   </div>
   <?php $socials=array_filter($socials,function($x){return !empty($x['url']);}); ?>
   <?php if($socials): ?><div class="cw-about-social-card"><h3><?php echo $en?'Follow Us':'شبکه‌های اجتماعی'; ?></h3><div class="cw-about-social-list">
    <?php foreach($socials as $key=>$social): $labels=['eitaa'=>'Eitaa','rubika'=>'Rubika','bale'=>'Bale']; $label=$en?($labels[$key]??$social['label']):$social['label']; ?>
     <a href="<?php echo esc_url($social['url']); ?>" target="_blank" rel="noopener noreferrer">
      <?php if(!empty($social['logo_id'])) echo wp_get_attachment_image($social['logo_id'],'thumbnail',false,['class'=>'cw-about-social-logo','alt'=>esc_attr($label)]); ?>
      <span><?php echo esc_html($label); ?></span>
     </a>
    <?php endforeach; ?>
   </div></div><?php endif; ?>
  </section>
 </div>
</main>
<script>
(function () {
    document.addEventListener('click', function (event) {
        const link = event.target.closest('.cw-about-phone-number');
        if (!link) return;

        const isTouchDevice = window.matchMedia('(max-width: 700px), (pointer: coarse)').matches;
        if (isTouchDevice) return;

        event.preventDefault();
        const phone = link.getAttribute('data-phone-copy') || link.textContent.trim();
        const status = link.parentElement.querySelector('.cw-about-phone-copy-status');

        function showCopied() {
            if (!status) return;
            status.textContent = status.getAttribute('data-success') || 'Copied';
            window.setTimeout(function () { status.textContent = ''; }, 1800);
        }

        function fallbackCopy() {
            const field = document.createElement('textarea');
            field.value = phone;
            field.setAttribute('readonly', '');
            field.style.position = 'absolute';
            field.style.left = '-9999px';
            document.body.appendChild(field);
            field.select();
            try { document.execCommand('copy'); showCopied(); } finally { field.remove(); }
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(phone).then(showCopied).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }
    });
})();
</script>
<?php get_footer(); ?>