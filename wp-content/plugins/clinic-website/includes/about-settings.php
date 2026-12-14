<?php
if (!defined('ABSPATH')) exit;

add_action('admin_init', function () {
    register_setting('clinic_website_about_group', 'clinic_website_about_settings', [
        'sanitize_callback' => 'clinic_website_sanitize_about_settings',
        'default' => [],
    ]);
});

function clinic_website_sanitize_about_settings($input) {
    $input = is_array($input) ? $input : [];
    $out = ['map_image' => 0, 'map_url' => esc_url_raw($input['map_url'] ?? ''), 'phones' => [], 'sections' => []];
    $map = absint($input['map_image'] ?? 0);
    $out['map_image'] = ($map && wp_attachment_is_image($map)) ? $map : 0;

    foreach ((array)($input['phones'] ?? []) as $phone) {
        if (!is_array($phone)) continue;
        $row = [
            'label_fa' => sanitize_text_field($phone['label_fa'] ?? ''),
            'label_en' => sanitize_text_field($phone['label_en'] ?? ''),
            'number' => sanitize_text_field($phone['number'] ?? ''),
            'extension' => sanitize_text_field($phone['extension'] ?? ''),
        ];
        if (implode('', $row) !== '') $out['phones'][] = $row;
    }

    $labels = [
        'intro' => 'معرفی درمانگاه',
        'history' => 'تاریخچه',
        'mission' => 'مأموریت و اهداف',
        'facilities' => 'امکانات و تجهیزات',
        'infrastructure' => 'زیرساخت و فضای درمانی',
        'insurance' => 'بیمه‌های طرف قرارداد',
        'achievements' => 'دستاوردها و مزیت‌ها',
    ];
    foreach ($labels as $key => $label) {
        $s = $input['sections'][$key] ?? [];
        $out['sections'][$key] = [
            'title_fa' => sanitize_text_field($s['title_fa'] ?? $label),
            'text_fa' => wp_kses_post($s['text_fa'] ?? ''),
            'title_en' => sanitize_text_field($s['title_en'] ?? ''),
            'text_en' => wp_kses_post($s['text_en'] ?? ''),
        ];
    }
    return $out;
}

add_action('admin_menu', function () {
    add_submenu_page('clinic-website', 'تنظیم صفحه درباره ما', 'تنظیم صفحه درباره ما', 'manage_options', 'clinic-website-about', 'clinic_website_render_about_settings');
});

function clinic_website_render_about_settings() {
    if (!current_user_can('manage_options')) return;
    $s = wp_parse_args(get_option('clinic_website_about_settings', []), ['map_image'=>0,'map_url'=>'','phones'=>[],'sections'=>[]]);
    $labels = [
        'intro'=>'معرفی درمانگاه','history'=>'تاریخچه','mission'=>'مأموریت و اهداف',
        'facilities'=>'امکانات و تجهیزات','infrastructure'=>'زیرساخت و فضای درمانی',
        'insurance'=>'بیمه‌های طرف قرارداد','achievements'=>'دستاوردها و مزیت‌ها'
    ];
    $map_preview = $s['map_image'] ? wp_get_attachment_image_url($s['map_image'], 'large') : '';
    $phones = $s['phones'] ?: [['label_fa'=>'','label_en'=>'','number'=>'','extension'=>'']];
    ?>
    <div class="wrap clinic-website-settings" dir="rtl">
      <h1>تنظیم صفحه درباره ما</h1>
      <p>نشانی از تنظیمات عمومی فوتر و شبکه‌های اجتماعی از همان منبع مشترک فوتر دریافت می‌شوند؛ در اینجا فقط شماره‌ها، نقشه و محتوای معرفی را مدیریت کنید.</p>
      <form method="post" action="options.php">
        <?php settings_fields('clinic_website_about_group'); ?>
        <div class="cws-settings-panel">
          <h2>تلفن‌های درمانگاه</h2>
          <p>برای هر شماره عنوان، شماره تلفن و در صورت نیاز داخلی ثبت کنید.</p>
          <div id="cw-about-phones">
          <?php foreach ($phones as $i=>$p): ?>
            <div class="cw-about-phone-row">
              <label>عنوان فارسی<input type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][label_fa]" value="<?php echo esc_attr($p['label_fa']??''); ?>" placeholder="پذیرش"></label>
              <label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][label_en]" value="<?php echo esc_attr($p['label_en']??''); ?>" placeholder="Reception"></label>
              <label>شماره تلفن<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][number]" value="<?php echo esc_attr($p['number']??''); ?>" placeholder="02191693053"></label>
              <label>داخلی (اختیاری)<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][extension]" value="<?php echo esc_attr($p['extension']??''); ?>" placeholder="4"></label>
              <button type="button" class="button cw-about-remove-phone">حذف</button>
            </div>
          <?php endforeach; ?>
          </div>
          <button type="button" class="button" id="cw-about-add-phone">افزودن شماره تلفن</button>
        </div>

        <div class="cws-settings-panel">
          <h2>تصویر و لینک نقشه</h2>
          <p>تصویر نقشه را انتخاب و لینک Google Maps را وارد کنید. کلیک روی تصویر در سایت، همین لینک را باز می‌کند.</p>
          <input type="hidden" id="cw_about_map_image" name="clinic_website_about_settings[map_image]" value="<?php echo esc_attr($s['map_image']); ?>">
          <div id="cw_about_map_image_preview" class="cws-image-preview">
            <?php if ($map_preview): ?><img src="<?php echo esc_url($map_preview); ?>" alt=""><?php else: ?><span>هنوز تصویری انتخاب نشده است</span><?php endif; ?>
          </div>
          <button type="button" class="button button-primary cw-about-select-map">انتخاب تصویر نقشه</button>
          <button type="button" class="button cw-about-remove-map">حذف تصویر</button>
          <p><label>لینک Google Maps<br><input class="large-text" dir="ltr" type="url" name="clinic_website_about_settings[map_url]" value="<?php echo esc_attr($s['map_url']); ?>" placeholder="https://maps.google.com/..."></label></p>
        </div>

        <?php foreach ($labels as $key=>$label):
          $v = wp_parse_args($s['sections'][$key]??[], ['title_fa'=>$label,'text_fa'=>'','title_en'=>'','text_en'=>'']);
        ?>
          <div class="cws-settings-panel">
            <h2><?php echo esc_html($label); ?></h2>
            <h3>محتوای فارسی</h3>
            <p><label>عنوان<br><input class="large-text" type="text" name="clinic_website_about_settings[sections][<?php echo esc_attr($key); ?>][title_fa]" value="<?php echo esc_attr($v['title_fa']); ?>"></label></p>
            <p><label>متن<br><textarea class="large-text" rows="5" name="clinic_website_about_settings[sections][<?php echo esc_attr($key); ?>][text_fa]"><?php echo esc_textarea($v['text_fa']); ?></textarea></label></p>
            <hr><h3>English Content</h3>
            <p><label>Title<br><input class="large-text" dir="ltr" type="text" name="clinic_website_about_settings[sections][<?php echo esc_attr($key); ?>][title_en]" value="<?php echo esc_attr($v['title_en']); ?>"></label></p>
            <p><label>Text<br><textarea class="large-text" dir="ltr" rows="5" name="clinic_website_about_settings[sections][<?php echo esc_attr($key); ?>][text_en]"><?php echo esc_textarea($v['text_en']); ?></textarea></label></p>
          </div>
        <?php endforeach; ?>
        <?php submit_button('ذخیره تنظیمات صفحه درباره ما'); ?>
      </form>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string)$hook, 'clinic-website-about') === false) return;
    wp_enqueue_media();
    wp_enqueue_style('clinic-website-about-admin', CLINIC_WEBSITE_URL.'admin/css/about-settings.css', [], CLINIC_WEBSITE_VERSION);
    wp_enqueue_script('clinic-website-about-admin', CLINIC_WEBSITE_URL.'admin/js/about-settings.js', ['jquery','media-editor','media-views'], CLINIC_WEBSITE_VERSION, true);
});
