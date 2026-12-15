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
    $input = is_array($input) ? $input : [];
    $input = array_replace_recursive(is_array($existing) ? $existing : [], $input);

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
        'persian_font' => ['vazirmatn', 'iransans', 'estedad'],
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
        'primary_color' => '#142B49',
        'gold_color' => '#C6A15B',
        'background_color' => '#F5F7FA'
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
        'footer_website',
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

    // لینک‌های سریع فارسی و انگلیسی
    foreach (['footer_links_fa', 'footer_links_en'] as $field) {

        $page_ids = $input[$field] ?? [];

        if (!is_array($page_ids)) {
            $page_ids = [];
        }

        $page_ids = array_unique(
            array_filter(array_map('absint', $page_ids))
        );

        $valid_pages = [];

        foreach ($page_ids as $page_id) {

            if (get_post_type($page_id) === 'page') {
                $valid_pages[] = $page_id;
            }
        }

        $output[$field] = $valid_pages;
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

        // معرفی درمانگاه
        'footer_title_fa' => '',
        'footer_title_en' => '',
        'footer_description_fa' => '',
        'footer_description_en' => '',

        // اطلاعات تماس
        'footer_phone' => '',
        'footer_address_fa' => '',
        'footer_address_en' => '',
        'footer_website' => '',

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
                    <tr>
                        <th>وب‌سایت</th>
                        <td>
                            <input type="url" class="regular-text" dir="ltr"
                                name="clinic_website_settings[footer_website]"
                                value="<?php echo esc_attr($settings['footer_website']); ?>"
                                placeholder="https://clinic20ramezan.ir">
                        </td>
                    </tr>
                </table>

                <hr>

                <?php endif; ?>

                <?php if ($section === 'social') : ?>
                <h2>شبکه‌های اجتماعی درمانگاه</h2>

                <p>برای هر شبکه، لوگو و لینک اختصاصی را انتخاب کنید.</p>

                <div class="cws-social-settings-grid">

                    <div class="cws-social-setting-card">

                        <h3>ایتا</h3>

                        <?php
                        clinic_website_render_image_field(
                            'footer_eitaa_logo',
                            'لوگوی ایتا',
                            $settings['footer_eitaa_logo']
                        );
                        ?>

                        <label>لینک صفحه ایتا</label>

                        <input
                            type="url"
                            class="regular-text"
                            dir="ltr"
                            name="clinic_website_settings[footer_eitaa]"
                            value="<?php echo esc_attr($settings['footer_eitaa']); ?>"
                            placeholder="https://eitaa.com/...">

                    </div>

                    <div class="cws-social-setting-card">

                        <h3>روبیکا</h3>

                        <?php
                        clinic_website_render_image_field(
                            'footer_rubika_logo',
                            'لوگوی روبیکا',
                            $settings['footer_rubika_logo']
                        );
                        ?>

                        <label>لینک صفحه روبیکا</label>

                        <input
                            type="url"
                            class="regular-text"
                            dir="ltr"
                            name="clinic_website_settings[footer_rubika]"
                            value="<?php echo esc_attr($settings['footer_rubika']); ?>"
                            placeholder="https://rubika.ir/...">

                    </div>

                    <div class="cws-social-setting-card">

                        <h3>بله</h3>

                        <?php
                        clinic_website_render_image_field(
                            'footer_bale_logo',
                            'لوگوی بله',
                            $settings['footer_bale_logo']
                        );
                        ?>

                        <label>لینک صفحه بله</label>

                        <input
                            type="url"
                            class="regular-text"
                            dir="ltr"
                            name="clinic_website_settings[footer_bale]"
                            value="<?php echo esc_attr($settings['footer_bale']); ?>"
                            placeholder="https://ble.ir/...">

                    </div>

                </div>

                <hr>

                <?php endif; ?>

                <?php if ($section === 'footer') : ?>
                <h3>۴. لینک‌های سریع فارسی</h3>

                <?php
                $footer_pages = get_pages([
                    'post_status' => 'publish',
                    'sort_column' => 'menu_order,post_title',
                ]);

                $selected_fa_pages = array_map(
                    'absint',
                    (array) $settings['footer_links_fa']
                );
                ?>

                <div style="background:#fff;border:1px solid #ddd;padding:15px;max-width:650px;">
                    <?php foreach ($footer_pages as $footer_page) : ?>

                        <?php
                        if (
                            function_exists('clinic_website_is_language_root_page') &&
                            clinic_website_is_language_root_page($footer_page->ID)
                        ) {
                            continue;
                        }

                        $page_language = clinic_website_get_page_language($footer_page->ID);

                        if ($page_language !== 'fa') {
                            continue;
                        }
                        ?>

                        <label style="display:block;margin:10px 0;">
                            <input type="checkbox"
                                name="clinic_website_settings[footer_links_fa][]"
                                value="<?php echo esc_attr($footer_page->ID); ?>"
                                <?php checked(in_array((int) $footer_page->ID, $selected_fa_pages, true)); ?>>
                            <?php echo esc_html($footer_page->post_title); ?>
                        </label>

                    <?php endforeach; ?>
                </div>

                <hr>

                <h3>۵. English Quick Links</h3>

                <?php
                $selected_en_pages = array_map(
                    'absint',
                    (array) $settings['footer_links_en']
                );
                ?>

                <div style="background:#fff;border:1px solid #ddd;padding:15px;max-width:650px;direction:ltr;">
                    <?php foreach ($footer_pages as $footer_page) : ?>

                        <?php
                        if (
                            function_exists('clinic_website_is_language_root_page') &&
                            clinic_website_is_language_root_page($footer_page->ID)
                        ) {
                            continue;
                        }

                        $page_language = clinic_website_get_page_language($footer_page->ID);

                        if ($page_language !== 'en') {
                            continue;
                        }
                        ?>

                        <label style="display:block;margin:10px 0;">
                            <input type="checkbox"
                                name="clinic_website_settings[footer_links_en][]"
                                value="<?php echo esc_attr($footer_page->ID); ?>"
                                <?php checked(in_array((int) $footer_page->ID, $selected_en_pages, true)); ?>>
                            <?php echo esc_html($footer_page->post_title); ?>
                        </label>

                    <?php endforeach; ?>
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
                        <th>رنگ پس‌زمینه</th>
                        <td>
                            <input type="color"
                                name="clinic_website_settings[background_color]"
                                value="<?php echo esc_attr($settings['background_color']); ?>">
                            <code><?php echo esc_html($settings['background_color']); ?></code>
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
