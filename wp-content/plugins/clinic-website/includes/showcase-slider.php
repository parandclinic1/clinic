<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت صفحه مستقل مدیریت اسلایدر نمایشی تصاویر
 */
add_action('admin_menu', 'clinic_website_register_showcase_menu');

function clinic_website_register_showcase_menu()
{
    add_submenu_page(
        'clinic-website-settings',
        'مدیریت اسلایدر تصاویر',
        'اسلایدر تصاویر',
        'manage_options',
        'clinic-website-showcase',
        'clinic_website_render_showcase_settings'
    );
}

/**
 * ثبت و اعتبارسنجی تصاویر اسلایدر نمایشی
 */
add_action('admin_init', 'clinic_website_register_showcase_settings');

function clinic_website_register_showcase_settings()
{
    register_setting(
        'clinic_website_showcase_group',
        'clinic_website_showcase_images',
        [
            'type' => 'array',
            'sanitize_callback' => 'clinic_website_sanitize_showcase_images',
            'default' => [],
        ]
    );
}

function clinic_website_sanitize_showcase_images($input)
{
    if (!is_array($input)) {
        return [];
    }

    $images = [];

    foreach ($input as $attachment_id) {
        $attachment_id = absint($attachment_id);

        if ($attachment_id && wp_attachment_is_image($attachment_id)) {
            $images[] = $attachment_id;
        }
    }

    return array_values(array_unique($images));
}

/**
 * رابط مدیریت؛ هر اسلاید فقط یک تصویر دارد.
 */
function clinic_website_render_showcase_settings()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $image_ids = get_option('clinic_website_showcase_images', []);
    $image_ids = is_array($image_ids) ? $image_ids : [];
    ?>
    <div class="wrap cws-showcase-admin" dir="rtl">
        <h1>مدیریت اسلایدر تصاویر صفحه اصلی</h1>
        <p>تصاویر این اسلایدر بعد از بخش معرفی خدمات در صفحه اصلی نمایش داده می‌شوند. ترتیب تصاویر را با دکمه‌های جابه‌جایی تنظیم کنید.</p>

        <form method="post" action="options.php">
            <?php settings_fields('clinic_website_showcase_group'); ?>
            <input type="hidden" name="clinic_website_showcase_images[__empty]" value="0">

            <div class="cws-showcase-image-list">
                <?php foreach ($image_ids as $index => $attachment_id) :
                    $attachment_id = absint($attachment_id);
                    if (!$attachment_id || !wp_attachment_is_image($attachment_id)) {
                        continue;
                    }
                    $image_url = wp_get_attachment_image_url($attachment_id, 'large');
                    $field_id = 'clinic_showcase_image_' . $index;
                ?>
                    <div class="cws-showcase-image-row">
                        <input
                            type="hidden"
                            class="cws-showcase-image-id"
                            id="<?php echo esc_attr($field_id); ?>"
                            name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>]"
                            value="<?php echo esc_attr($attachment_id); ?>">

                        <div id="<?php echo esc_attr($field_id); ?>_preview" class="cws-image-preview">
                            <img src="<?php echo esc_url($image_url); ?>" alt="">
                        </div>

                        <div class="cws-showcase-image-actions">
                            <button type="button" class="button button-primary cws-select-image" data-target="<?php echo esc_attr($field_id); ?>">انتخاب تصویر</button>
                            <button type="button" class="button cws-showcase-move-up">انتقال به بالا</button>
                            <button type="button" class="button cws-showcase-move-down">انتقال به پایین</button>
                            <button type="button" class="button cws-showcase-remove-row">حذف اسلاید</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <p>
                <button type="button" class="button cws-showcase-add-row">افزودن تصویر</button>
            </p>

            <?php submit_button('ذخیره اسلایدر تصاویر'); ?>
        </form>
    </div>
    <?php
}

/**
 * بارگذاری کتابخانه رسانه و استایل‌های همین صفحه
 */
add_action('admin_enqueue_scripts', 'clinic_website_showcase_admin_assets');

function clinic_website_showcase_admin_assets($hook)
{
    if (
        !isset($_GET['page']) ||
        sanitize_key(wp_unslash($_GET['page'])) !== 'clinic-website-showcase'
    ) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_style(
        'clinic-website-admin-settings',
        CLINIC_WEBSITE_URL . 'admin/css/settings.css',
        [],
        CLINIC_WEBSITE_VERSION
    );

    wp_enqueue_style(
        'clinic-website-showcase-admin',
        CLINIC_WEBSITE_URL . 'admin/css/showcase-slider.css',
        ['clinic-website-admin-settings'],
        CLINIC_WEBSITE_VERSION
    );

    wp_enqueue_script(
        'clinic-website-admin-settings',
        CLINIC_WEBSITE_URL . 'admin/js/settings.js',
        ['jquery', 'media-editor', 'media-views'],
        CLINIC_WEBSITE_VERSION,
        true
    );
}
