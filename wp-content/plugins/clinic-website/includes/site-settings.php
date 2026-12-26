<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت تنظیمات
 */
add_action('admin_init', 'clinic_website_register_settings');

function clinic_website_register_settings()
{

    register_setting(
        'clinic_website_settings_group',
        'clinic_website_settings',
        [
            'sanitize_callback' => 'clinic_website_sanitize_settings',
            'default' => []
        ]
    );
}

/**
 * اعتبارسنجی تنظیمات
 */

function clinic_website_sanitize_settings($input)
{
    $existing = get_option('clinic_website_settings', []);
    $submitted_input = is_array($input) ? $input : [];
    $input = array_replace_recursive(is_array($existing) ? $existing : [], $submitted_input);

    $output = [];

    // لوگوها

    // لوگوهای سایت و شبکه‌های اجتماعی
    $image_fields = [
        'header_logo',
        'footer_logo',
        'footer_eitaa_logo',
        'footer_rubika_logo',
        'footer_bale_logo',
    ];

    foreach ($image_fields as $field) {

        $id = absint($input[$field] ?? 0);

        $output[$field] = (
            $id && wp_attachment_is_image($id)
        ) ? $id : 0;
    }


    // فونت‌ها
    $fonts = [
        'persian_font' => ['vazirmatn', 'iransans', 'estedad', 'yekan'],
        'english_font' => ['inter', 'roboto', 'poppins']
    ];

    foreach ($fonts as $field => $allowed) {

        $value = sanitize_key($input[$field] ?? '');

        $output[$field] = in_array($value, $allowed, true)
            ? $value
            : ($field === 'persian_font' ? 'vazirmatn' : 'inter');
    }

    // رنگ‌ها
    $colors = [
        'primary_color' => '#164A68',
        'gold_color' => '#C5A46D',
        'background_color' => '#F4F8FA',
        'surface_color' => '#FFFFFF',
        'text_color' => '#263B4A',
        'muted_color' => '#718391'
    ];

    foreach ($colors as $field => $default) {

        $color = sanitize_hex_color($input[$field] ?? '');

        $output[$field] = $color ?: $default;
    }

    // معرفی درمانگاه
    $text_fields = [
        'footer_title_fa',
        'footer_title_en',
        'footer_description_fa',
        'footer_description_en',
        'footer_phone',
        'footer_address_fa',
        'footer_address_en',
        'footer_copyright_fa',
        'footer_copyright_en'
    ];

    foreach ($text_fields as $field) {

        $value = $input[$field] ?? '';

        if (
            $field === 'footer_description_fa' ||
            $field === 'footer_description_en'
        ) {
            $output[$field] = sanitize_textarea_field($value);
        } else {
            $output[$field] = sanitize_text_field($value);
        }
    }

    // شبکه‌های اجتماعی
    $social_fields = [
        'footer_eitaa',
        'footer_rubika',
        'footer_bale'
    ];

    foreach ($social_fields as $field) {

        $output[$field] = esc_url_raw(
            $input[$field] ?? ''
        );
    }

    // شبکه‌های اجتماعی قابل افزودن و حذف
    $social_rows = array_key_exists('footer_socials', $submitted_input)
        ? $submitted_input['footer_socials']
        : (isset($submitted_input['footer_socials_present'])
            ? []
            : ($existing['footer_socials'] ?? null));

    if (is_array($social_rows)) {
        $clean_social_rows = [];
        foreach ($social_rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = sanitize_text_field($row['label'] ?? '');
            $url = esc_url_raw(trim($row['url'] ?? ''));
            $logo_id = absint($row['logo_id'] ?? 0);
            if ($logo_id && !wp_attachment_is_image($logo_id)) {
                $logo_id = 0;
            }
            if ($label !== '' || $url !== '' || $logo_id) {
                $clean_social_rows[] = [
                    'label' => $label,
                    'url' => $url,
                    'logo_id' => $logo_id,
                ];
            }
        }
        $output['footer_socials'] = array_values($clean_social_rows);
    }

    // لینک‌های سریع مستقل فارسی و انگلیسی (عنوان و آدرس)
    foreach (['footer_links_fa', 'footer_links_en'] as $field) {
        $language_marker = $field === 'footer_links_fa' ? 'footer_links_fa_present' : 'footer_links_en_present';
        $rows = array_key_exists($field, $submitted_input)
            ? $submitted_input[$field]
            : (isset($submitted_input[$language_marker]) ? [] : ($existing[$field] ?? []));
        $clean_rows = [];

        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $label = sanitize_text_field($row['label'] ?? '');
                $url = esc_url_raw(trim($row['url'] ?? ''));
                if ($label !== '' && $url !== '') {
                    $clean_rows[] = ['label' => $label, 'url' => $url];
                }
            }
        }

        $output[$field] = array_values($clean_rows);
    }

    return $output;
}


/**
 * نمایش صفحه تنظیمات عمومی
 */
function clinic_website_render_general_settings($section = 'logos')
{

    if (!current_user_can('manage_options')) {
        return;
    }

    // $defaults = [
    //     'header_logo' => 0,
    //     'footer_logo' => 0,
    //     'persian_font' => 'vazirmatn',
    //     'english_font' => 'inter',
    //     'primary_color' => '#142B49',
    //     'gold_color' => '#C6A15B',
    //     'background_color' => '#F5F7FA'
    // ];


    $defaults = [
        'header_logo' => 0,
        'footer_logo' => 0,

        'persian_font' => 'vazirmatn',
        'english_font' => 'inter',

        'primary_color' => '#142B49',
        'gold_color' => '#C6A15B',
        'background_color' => '#F5F7FA',
        'surface_color' => '#FFFFFF',
        'text_color' => '#263447',
        'muted_color' => '#718096',

        // معرفی درمانگاه
        'footer_title_fa' => '',
        'footer_title_en' => '',
        'footer_description_fa' => '',
        'footer_description_en' => '',

        // اطلاعات تماس
        'footer_phone' => '',
        'footer_address_fa' => '',
        'footer_address_en' => '',

        // شبکه‌های اجتماعی
        'footer_eitaa' => '',
        'footer_rubika' => '',
        'footer_bale' => '',

        'footer_eitaa_logo' => 0,
        'footer_rubika_logo' => 0,
        'footer_bale_logo' => 0,

        // لینک‌های سریع
        'footer_links_fa' => [],
        'footer_links_en' => [],

        // کپی‌رایت
        'footer_copyright_fa' => '',
        'footer_copyright_en' => '',
    ];


    $settings = wp_parse_args(
        get_option('clinic_website_settings', []),
        $defaults
    );

?>

    <div class="wrap clinic-website-settings" dir="rtl">

        <h2>تنظیمات عمومی وب‌سایت</h2>

        <p>مدیریت لوگو، فونت و رنگ‌بندی هویت بصری درمانگاه.</p>

        <form method="post" action="options.php">

            <?php settings_fields('clinic_website_settings_group'); ?>

            <div class="cws-settings-panel">

                <?php if ($section === 'logos') : ?>
                <h2>لوگوهای وب‌سایت</h2>

                <?php
                clinic_website_render_image_field(
                    'header_logo',
                    'لوگوی هدر',
                    $settings['header_logo']
                );

                clinic_website_render_image_field(
                    'footer_logo',
                    'لوگوی فوتر',
                    $settings['footer_logo']
                );
                ?>

                <hr>


                <hr>

                <?php endif; ?>

                <?php if ($section === 'footer') : ?>
                <h2>مدیریت فوتر وب‌سایت</h2>

                <p>اطلاعات فوتر را برای هر زبان به‌صورت مستقل تنظیم کنید.</p>

                <h3>۱. معرفی درمانگاه</h3>

                <table class="form-table">
                    <tr>
                        <th>عنوان فارسی</th>
                        <td>
                            <input type="text" class="regular-text"
                                name="clinic_website_settings[footer_title_fa]"
                                value="<?php echo esc_attr($settings['footer_title_fa']); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th>عنوان انگلیسی</th>
                        <td>
                            <input type="text" class="regular-text"
                                dir="ltr"
                                name="clinic_website_settings[footer_title_en]"
                                value="<?php echo esc_attr($settings['footer_title_en']); ?>">
                        </td>
                    </tr>
                    <tr>
                        <th>توضیحات فارسی</th>
                        <td>
                            <textarea rows="3" class="large-text"
                                name="clinic_website_settings[footer_description_fa]"><?php echo esc_textarea($settings['footer_description_fa']); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th>توضیحات انگلیسی</th>
                        <td>
                            <textarea rows="3" class="large-text" dir="ltr"
                                name="clinic_website_settings[footer_description_en]"><?php echo esc_textarea($settings['footer_description_en']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <hr>

                <h3>۲. اطلاعات تماس</h3>

                <table class="form-table">
                    <tr>
                        <th>شماره تماس</th>
                        <td>
                            <input type="text" class="regular-text" dir="ltr"
                                name="clinic_website_settings[footer_phone]"
                                value="<?php echo esc_attr($settings['footer_phone']); ?>"
                                placeholder="02191693053">
                        </td>
                    </tr>
                    <tr>
                        <th>آدرس فارسی</th>
                        <td>
                            <textarea rows="2" class="large-text"
                                name="clinic_website_settings[footer_address_fa]"><?php echo esc_textarea($settings['footer_address_fa']); ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th>آدرس انگلیسی</th>
                        <td>
                            <textarea rows="2" class="large-text" dir="ltr"
                                name="clinic_website_settings[footer_address_en]"><?php echo esc_textarea($settings['footer_address_en']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <hr>

                <?php endif; ?>

                <?php if ($section === 'social') : ?>
                <h2>شبکه‌های اجتماعی درمانگاه</h2>
                <p>می‌توانید هر تعداد شبکه اجتماعی اضافه یا حذف کنید. برای هر مورد، نام، لینک و در صورت نیاز لوگو را ثبت کنید.</p>
                <?php
                $saved_settings = get_option('clinic_website_settings', []);
                if (array_key_exists('footer_socials', $saved_settings) && is_array($settings['footer_socials'] ?? null)) {
                    $social_rows = $settings['footer_socials'];
                } else {
                    $social_rows = [
                        ['label' => 'ایتا', 'url' => $settings['footer_eitaa'], 'logo_id' => $settings['footer_eitaa_logo']],
                        ['label' => 'روبیکا', 'url' => $settings['footer_rubika'], 'logo_id' => $settings['footer_rubika_logo']],
                        ['label' => 'بله', 'url' => $settings['footer_bale'], 'logo_id' => $settings['footer_bale_logo']],
                    ];
                }
                ?>
                <input type="hidden" name="clinic_website_settings[footer_socials_present]" value="1">
                <div id="cws-social-settings-list" class="cws-social-settings-grid">
                    <?php foreach ($social_rows as $i => $social) :
                        $logo_id = absint($social['logo_id'] ?? 0);
                        $logo_url = $logo_id ? wp_get_attachment_image_url($logo_id, 'thumbnail') : '';
                        $image_target = 'clinic_social_logo_' . sanitize_html_class((string) $i);
                    ?>
                    <div class="cws-social-setting-card">
                        <label>نام شبکه اجتماعی
                            <input type="text" class="regular-text"
                                name="clinic_website_settings[footer_socials][<?php echo esc_attr($i); ?>][label]"
                                value="<?php echo esc_attr($social['label'] ?? ''); ?>"
                                placeholder="مثلاً ایتا">
                        </label>
                        <label>لینک صفحه
                            <input type="url" class="regular-text" dir="ltr"
                                name="clinic_website_settings[footer_socials][<?php echo esc_attr($i); ?>][url]"
                                value="<?php echo esc_attr($social['url'] ?? ''); ?>"
                                placeholder="https://...">
                        </label>
                        <input type="hidden" id="<?php echo esc_attr($image_target); ?>"
                            name="clinic_website_settings[footer_socials][<?php echo esc_attr($i); ?>][logo_id]"
                            value="<?php echo esc_attr($logo_id); ?>">
                        <div id="<?php echo esc_attr($image_target); ?>_preview" class="cws-image-preview">
                            <?php if ($logo_url) : ?>
                                <img src="<?php echo esc_url($logo_url); ?>" alt="">
                            <?php else : ?>
                                <span>بدون لوگو</span>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button button-primary cws-select-image"
                            data-target="<?php echo esc_attr($image_target); ?>">انتخاب لوگو</button>
                        <button type="button" class="button cws-remove-image"
                            data-target="<?php echo esc_attr($image_target); ?>">حذف لوگو</button>
                        <button type="button" class="button cws-remove-social">حذف شبکه</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="button button-primary cws-add-social">افزودن شبکه اجتماعی</button>
                <hr>
                <?php endif; ?>

                <?php if ($section === 'footer') : ?>
                <h3>۴. لینک‌های سریع فارسی</h3>
                <p>برای هر لینک، عنوان و آدرس دقیق صفحه را وارد کنید. آدرس می‌تواند مربوط به برگه، آرشیو اختصاصی پزشکان و خدمات یا هر مسیر معتبر دیگری باشد.</p>
                <?php $fa_links = is_array($settings['footer_links_fa']) ? $settings['footer_links_fa'] : []; ?>
                <input type="hidden" name="clinic_website_settings[footer_links_fa_present]" value="1">\n                <div class="cws-footer-links-editor" data-language="fa">
                    <div class="cws-footer-link-rows">
                        <?php foreach ($fa_links as $index => $link) : ?>
                            <div class="cws-footer-link-row">
                                <input type="text" name="clinic_website_settings[footer_links_fa][<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($link['label'] ?? ''); ?>" placeholder="عنوان فارسی">
                                <input type="url" dir="ltr" name="clinic_website_settings[footer_links_fa][<?php echo esc_attr($index); ?>][url]" value="<?php echo esc_attr($link['url'] ?? ''); ?>" placeholder="https://clinic20ramezan.ir/...">
                                <button type="button" class="button cws-remove-footer-link">حذف</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button cws-add-footer-link">افزودن لینک فارسی</button>
                </div>

                <hr>

                <h3>۵. English Quick Links</h3>
                <p>Enter a separate English title and destination URL for each link.</p>
                <?php $en_links = is_array($settings['footer_links_en']) ? $settings['footer_links_en'] : []; ?>
                <input type="hidden" name="clinic_website_settings[footer_links_en_present]" value="1">\n                <div class="cws-footer-links-editor" data-language="en" dir="ltr">
                    <div class="cws-footer-link-rows">
                        <?php foreach ($en_links as $index => $link) : ?>
                            <div class="cws-footer-link-row">
                                <input type="text" dir="ltr" name="clinic_website_settings[footer_links_en][<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($link['label'] ?? ''); ?>" placeholder="English title">
                                <input type="url" dir="ltr" name="clinic_website_settings[footer_links_en][<?php echo esc_attr($index); ?>][url]" value="<?php echo esc_attr($link['url'] ?? ''); ?>" placeholder="https://clinic20ramezan.ir/en/...">
                                <button type="button" class="button cws-remove-footer-link">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="button cws-add-footer-link">Add English link</button>
                </div>

                <hr>

                <h3>۶. متن کپی‌رایت</h3>

                <table class="form-table">
                    <tr>
                        <th>کپی‌رایت فارسی</th>
                        <td>
                            <input type="text" class="large-text"
                                name="clinic_website_settings[footer_copyright_fa]"
                                value="<?php echo esc_attr($settings['footer_copyright_fa']); ?>"
                                placeholder="تمامی حقوق متعلق به درمانگاه شهید سلیمانی است.">
                        </td>
                    </tr>
                    <tr>
                        <th>کپی‌رایت انگلیسی</th>
                        <td>
                            <input type="text" class="large-text" dir="ltr"
                                name="clinic_website_settings[footer_copyright_en]"
                                value="<?php echo esc_attr($settings['footer_copyright_en']); ?>">
                        </td>
                    </tr>
                </table>

                <hr>

                <?php endif; ?>

                <?php if ($section === 'theme') : ?>
                <h2>فونت‌های وب‌سایت</h2>

                <table class="form-table">

                    <tr>
                        <th>فونت فارسی</th>
                        <td>
                            <select name="clinic_website_settings[persian_font]">
                                <option value="vazirmatn" <?php selected($settings['persian_font'], 'vazirmatn'); ?>>وزیرمتن</option>
                                <option value="iransans" <?php selected($settings['persian_font'], 'iransans'); ?>>ایران‌سنس</option>
                                <option value="estedad" <?php selected($settings['persian_font'], 'estedad'); ?>>استعداد</option>
                                <option value="yekan" <?php selected($settings['persian_font'], 'yekan'); ?>>یکان‌بخ</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th>فونت انگلیسی</th>
                        <td>
                            <select name="clinic_website_settings[english_font]">
                                <option value="inter" <?php selected($settings['english_font'], 'inter'); ?>>Inter</option>
                                <option value="roboto" <?php selected($settings['english_font'], 'roboto'); ?>>Roboto</option>
                                <option value="poppins" <?php selected($settings['english_font'], 'poppins'); ?>>Poppins</option>
                            </select>
                        </td>
                    </tr>

                </table>

                <hr>

                <h2>رنگ‌بندی اصلی</h2>

                <table class="form-table">

                    <tr>
                        <th>رنگ سرمه‌ای اصلی</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[primary_color]"
                                value="<?php echo esc_attr($settings['primary_color']); ?>">
                            <code><?php echo esc_html($settings['primary_color']); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>رنگ طلایی</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[gold_color]"
                                value="<?php echo esc_attr($settings['gold_color']); ?>">
                            <code><?php echo esc_html($settings['gold_color']); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>رنگ پس‌زمینه اصلی</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[background_color]"
                                value="<?php echo esc_attr($settings['background_color']); ?>">
                            <code><?php echo esc_html($settings['background_color']); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>رنگ سطح کارت‌ها و پنل‌ها</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[surface_color]"
                                value="<?php echo esc_attr($settings['surface_color']); ?>">
                            <code><?php echo esc_html($settings['surface_color']); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>رنگ متن اصلی</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[text_color]"
                                value="<?php echo esc_attr($settings['text_color']); ?>">
                            <code><?php echo esc_html($settings['text_color']); ?></code>
                        </td>
                    </tr>

                    <tr>
                        <th>رنگ متن فرعی</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[muted_color]"
                                value="<?php echo esc_attr($settings['muted_color']); ?>">
                            <code><?php echo esc_html($settings['muted_color']); ?></code>
                        </td>
                    </tr>

                </table>

                <?php endif; ?>

                <?php submit_button('ذخیره تنظیمات'); ?>

            </div>

        </form>

    </div>

<?php
}

/**
 * فیلد انتخاب تصویر
 */
function clinic_website_render_image_field($field, $title, $attachment_id)
{

    $image_url = $attachment_id
        ? wp_get_attachment_image_url($attachment_id, 'medium')
        : '';

?>

    <div class="cws-image-field">

        <h3><?php echo esc_html($title); ?></h3>

        <input
            type="hidden"
            id="<?php echo esc_attr($field); ?>"
            name="clinic_website_settings[<?php echo esc_attr($field); ?>]"
            value="<?php echo esc_attr($attachment_id); ?>">

        <div id="<?php echo esc_attr($field); ?>_preview" class="cws-image-preview">

            <?php if ($image_url) : ?>
                <img src="<?php echo esc_url($image_url); ?>" alt="">
            <?php else : ?>
                <span>هنوز تصویری انتخاب نشده است</span>
            <?php endif; ?>

        </div>

        <button type="button"
            class="button button-primary cws-select-image"
            data-target="<?php echo esc_attr($field); ?>">
            انتخاب تصویر
        </button>

        <button type="button"
            class="button cws-remove-image"
            data-target="<?php echo esc_attr($field); ?>">
            حذف تصویر
        </button>

    </div>

<?php
}

/**
 * بارگذاری ابزار انتخاب تصویر
 */

add_action('admin_enqueue_scripts', 'clinic_website_settings_assets');

function clinic_website_settings_assets($hook)
{

    // فقط در صفحه تنظیمات عمومی اجرا شود
    if (
        !isset($_GET['page']) ||
        sanitize_key(wp_unslash($_GET['page'])) !== 'clinic-website-settings' || !in_array(isset($_GET['section']) ? sanitize_key(wp_unslash($_GET['section'])) : 'logos', ['logos', 'social', 'footer', 'theme'], true)
    ) {
        return;
    }

    // بارگذاری کتابخانه رسانه وردپرس
    wp_enqueue_media();

    // فایل CSS
    wp_enqueue_style(
        'clinic-website-admin-settings',
        CLINIC_WEBSITE_URL . 'admin/css/settings.css',
        [],
        CLINIC_WEBSITE_VERSION
    );

    // فایل JavaScript
    wp_enqueue_script(
        'clinic-website-admin-settings',
        CLINIC_WEBSITE_URL . 'admin/js/settings.js',
        ['jquery', 'media-editor', 'media-views'],
        CLINIC_WEBSITE_VERSION,
        true
    );
}
