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

    $legacy_groups = [];
    foreach ((array)($input['phones'] ?? []) as $phone) {
        if (!is_array($phone)) continue;
        $number = sanitize_text_field($phone['number'] ?? '');
        $label_fa = sanitize_text_field($phone['label_fa'] ?? '');
        $label_en = sanitize_text_field($phone['label_en'] ?? '');
        if (isset($phone['extensions']) && is_array($phone['extensions'])) {
            $group = ['label_fa'=>$label_fa, 'label_en'=>$label_en, 'number'=>$number, 'extensions'=>[]];
            foreach ($phone['extensions'] as $extension) {
                if (!is_array($extension)) continue;
                $item = [
                    'extension'=>sanitize_text_field($extension['extension'] ?? ''),
                    'label_fa'=>sanitize_text_field($extension['label_fa'] ?? ''),
                    'label_en'=>sanitize_text_field($extension['label_en'] ?? ''),
                ];
                if (implode('', $item) !== '') $group['extensions'][] = $item;
            }
            if ($number !== '' || $label_fa !== '' || $label_en !== '' || $group['extensions']) $out['phones'][] = $group;
            continue;
        }
        // Merge legacy rows that share the same phone number.
        $key = $number !== '' ? $number : 'legacy-' . count($legacy_groups);
        if (!isset($legacy_groups[$key])) {
            $legacy_groups[$key] = ['label_fa'=>$label_fa, 'label_en'=>$label_en, 'number'=>$number, 'extensions'=>[]];
        }
        $item = [
            'extension'=>sanitize_text_field($phone['extension'] ?? ''),
            'label_fa'=>$label_fa,
            'label_en'=>$label_en,
        ];
        if (implode('', $item) !== '') $legacy_groups[$key]['extensions'][] = $item;
    }
    foreach ($legacy_groups as $group) $out['phones'][] = $group

    $labels = [
        'intro' => 'معرفی درمانگاه',
        'history' => 'تاریخچه',
        'mission' => 'مأموریت و اهداف',
        'facilities' => 'امکانات و تجهیزات',
               'insurance' => 'بیمه‌های طرف قرارداد',
        'achievements' => 'دستاوردها و مزیت‌ها',
    ];
    foreach ((array)($input['insurance_logos'] ?? []) as $insurance) {
        if (!is_array($insurance)) continue;
        $image_id = absint($insurance['image_id'] ?? 0);
        $out['insurance_logos'][] = [
            'name_fa' => sanitize_text_field($insurance['name_fa'] ?? ''),
            'name_en' => sanitize_text_field($insurance['name_en'] ?? ''),
            'image_id' => ($image_id && wp_attachment_is_image($image_id)) ? $image_id : 0,
        ];
    }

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
    $s = wp_parse_args(get_option('clinic_website_about_settings', []), ['map_image'=>0,'map_url'=>'','phones'=>[],'sections'=>[],'insurance_logos'=>[]]);
    $labels = [
        'intro'=>'معرفی درمانگاه','history'=>'تاریخچه','mission'=>'مأموریت و اهداف',
        'facilities'=>'امکانات و تجهیزات',
        'insurance'=>'بیمه‌های طرف قرارداد','achievements'=>'دستاوردها و مزیت‌ها'
    ];
    $map_preview = $s['map_image'] ? wp_get_attachment_image_url($s['map_image'], 'large') : '';
    $phones = $s['phones'] ?: [['label_fa'=>'','label_en'=>'','number'=>'','extensions'=>[]]];
    ?>
    <div class="wrap clinic-website-settings" dir="rtl">
      <h1>تنظیم صفحه درباره ما</h1>
      <p>نشانی از تنظیمات عمومی فوتر و شبکه‌های اجتماعی از همان منبع مشترک فوتر دریافت می‌شوند؛ در اینجا فقط شماره‌ها، نقشه و محتوای معرفی را مدیریت کنید.</p>
      <form method="post" action="options.php">
        <?php settings_fields('clinic_website_about_group'); ?>
        <div class="cws-settings-panel">
          <h2>تلفن‌های درمانگاه</h2>
          <p>هر شماره تلفن را فقط یک‌بار ثبت کنید و داخلی‌های مربوط به آن را در همان کادر اضافه کنید.</p>
          <div id="cw-about-phones">
          <?php foreach ($phones as $i=>$p): ?>
            <div class="cw-about-phone-group" data-index="<?php echo esc_attr($i); ?>">
              <div class="cw-about-phone-main">
                <label>عنوان تلفن<input type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][label_fa]" value="<?php echo esc_attr($p['label_fa']??''); ?>" placeholder="تلفن گویای درمانگاه"></label>
                <label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][label_en]" value="<?php echo esc_attr($p['label_en']??''); ?>" placeholder="Clinic Phone"></label>
                <label>شماره تلفن<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][number]" value="<?php echo esc_attr($p['number']??''); ?>" placeholder="02191693053"></label>
                <button type="button" class="button cw-about-remove-phone">حذف تلفن</button>
              </div>
              <div class="cw-about-extensions"><strong>داخلی‌های این شماره</strong>
                <div class="cw-about-extension-list">
                <?php foreach ((array)($p['extensions']??[]) as $x=>$extension): ?>
                  <div class="cw-about-extension-row">
                    <label>عنوان داخلی<input type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][extensions][<?php echo esc_attr($x); ?>][label_fa]" value="<?php echo esc_attr($extension['label_fa']??''); ?>" placeholder="پذیرش"></label>
                    <label>عنوان انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][extensions][<?php echo esc_attr($x); ?>][label_en]" value="<?php echo esc_attr($extension['label_en']??''); ?>" placeholder="Reception"></label>
                    <label>شماره داخلی<input dir="ltr" type="text" name="clinic_website_about_settings[phones][<?php echo esc_attr($i); ?>][extensions][<?php echo esc_attr($x); ?>][extension]" value="<?php echo esc_attr($extension['extension']??''); ?>" placeholder="1"></label>
                    <button type="button" class="button cw-about-remove-extension">حذف داخلی</button>
                  </div>
                <?php endforeach; ?>
                </div>
                <button type="button" class="button cw-about-add-extension">افزودن داخلی</button>
              </div>
            </div>
          <?php endforeach; ?>
          </div>
          <button type="button" class="button button-primary" id="cw-about-add-phone">افزودن شماره تلفن</button>
        </div>

        <div class="cws-settings-panel">
          <h2>لوگوهای بیمه‌های طرف قرارداد</h2>
          <p>برای هر بیمه نام فارسی و انگلیسی و لوگوی مربعی آن را ثبت کنید. فقط مواردی را اضافه کنید که قرارداد فعال آن‌ها تأیید شده است.</p>
          <div id="cw-about-insurances">
          <?php foreach ((array)($s['insurance_logos'] ?? []) as $i=>$insurance): $logo_url = !empty($insurance['image_id']) ? wp_get_attachment_image_url($insurance['image_id'], 'thumbnail') : ''; ?>
            <div class="cw-about-insurance-row">
              <label>نام بیمه فارسی<input type="text" name="clinic_website_about_settings[insurance_logos][<?php echo esc_attr($i); ?>][name_fa]" value="<?php echo esc_attr($insurance['name_fa']??''); ?>" placeholder="نام بیمه"></label>
              <label>نام بیمه انگلیسی<input dir="ltr" type="text" name="clinic_website_about_settings[insurance_logos][<?php echo esc_attr($i); ?>][name_en]" value="<?php echo esc_attr($insurance['name_en']??''); ?>" placeholder="Insurance name"></label>
              <input type="hidden" class="cw-about-insurance-image-id" name="clinic_website_about_settings[insurance_logos][<?php echo esc_attr($i); ?>][image_id]" value="<?php echo esc_attr($insurance['image_id']??0); ?>">
              <div class="cw-about-insurance-image"><?php if ($logo_url): ?><img src="<?php echo esc_url($logo_url); ?>" alt=""><?php else: ?><span>بدون لوگو</span><?php endif; ?></div>
              <button type="button" class="button cw-about-select-insurance-image">انتخاب لوگو</button>
              <button type="button" class="button cw-about-remove-insurance-image">حذف لوگو</button>
              <button type="button" class="button cw-about-remove-insurance">حذف بیمه</button>
            </div>
          <?php endforeach; ?>
          </div>
          <button type="button" class="button" id="cw-about-add-insurance">افزودن بیمه</button>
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
