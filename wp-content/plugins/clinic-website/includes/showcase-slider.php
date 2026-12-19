<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت صفحه مستقل مدیریت اسلایدر گالری صفحه اصلی
 */
add_action('admin_menu', 'clinic_website_register_showcase_menu');

function clinic_website_register_showcase_menu()
{
    add_submenu_page(
        'clinic-website-settings',
        'مدیریت اسلایدر گالری',
        'اسلایدر گالری',
        'manage_options',
        'clinic-website-showcase',
        'clinic_website_render_showcase_settings'
    );
}

/**
 * ثبت و پاک‌سازی اسلایدها؛ ساختار جدید شامل تصویر و متن فارسی/انگلیسی است.
 * مقادیر قدیمی که فقط شناسه تصویر هستند نیز برای سازگاری پذیرفته می‌شوند.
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

    $slides = [];

    foreach ($input as $item) {
        if (!is_array($item)) {
            $item = ['image' => $item];
        }

        $image_id = absint($item['image'] ?? 0);
        if (!$image_id || !wp_attachment_is_image($image_id)) {
            continue;
        }

        $slides[] = [
            'image' => $image_id,
            'title_fa' => sanitize_text_field($item['title_fa'] ?? ''),
            'description_fa' => sanitize_textarea_field($item['description_fa'] ?? ''),
            'title_en' => sanitize_text_field($item['title_en'] ?? ''),
            'description_en' => sanitize_textarea_field($item['description_en'] ?? ''),
        ];
    }

    return $slides;
}

/**
 * نمایش فرم یک اسلاید در پنل مدیریت
 */
function clinic_website_render_showcase_slide_row($index, $slide)
{
    $image_id = absint($slide['image'] ?? (is_numeric($slide) ? $slide : 0));
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'large') : '';
    $field_id = 'clinic_showcase_image_' . $index;
    ?>
    <div class="cws-showcase-image-row">
        <input
            type="hidden"
            class="cws-showcase-image-id"
            id="<?php echo esc_attr($field_id); ?>"
            name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>][image]"
            value="<?php echo esc_attr($image_id); ?>">

        <div class="cws-showcase-row-heading">
            <strong class="cws-showcase-row-number"><?php echo esc_html(sprintf('اسلاید %d', $index + 1)); ?></strong>
            <div class="cws-showcase-image-actions">
                <button type="button" class="button button-primary cws-select-image" data-target="<?php echo esc_attr($field_id); ?>">انتخاب تصویر</button>
                <button type="button" class="button cws-showcase-move-up">انتقال به بالا</button>
                <button type="button" class="button cws-showcase-move-down">انتقال به پایین</button>
                <button type="button" class="button cws-showcase-remove-row">حذف اسلاید</button>
            </div>
        </div>

        <div id="<?php echo esc_attr($field_id); ?>_preview" class="cws-image-preview">
            <?php if ($image_url) : ?>
                <img src="<?php echo esc_url($image_url); ?>" alt="">
            <?php else : ?>
                <span>هنوز تصویری انتخاب نشده است</span>
            <?php endif; ?>
        </div>

        <div class="cws-showcase-fields">
            <div class="cws-showcase-language-fields">
                <h3>محتوای فارسی</h3>
                <label>
                    عنوان اسلاید
                    <input type="text" class="regular-text" data-field="title_fa"
                        name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>][title_fa]"
                        value="<?php echo esc_attr($slide['title_fa'] ?? ''); ?>" placeholder="مثلاً بخش تصویربرداری">
                </label>
                <label>
                    توضیحات
                    <textarea rows="3" class="large-text" data-field="description_fa"
                        name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>][description_fa]"
                        placeholder="توضیح کوتاه درباره این تصویر"><?php echo esc_textarea($slide['description_fa'] ?? ''); ?></textarea>
                </label>
            </div>

            <div class="cws-showcase-language-fields" dir="ltr">
                <h3>English content</h3>
                <label>
                    Slide title
                    <input type="text" class="regular-text" data-field="title_en"
                        name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>][title_en]"
                        value="<?php echo esc_attr($slide['title_en'] ?? ''); ?>" placeholder="e.g. Imaging Department">
                </label>
                <label>
                    Description
                    <textarea rows="3" class="large-text" data-field="description_en"
                        name="clinic_website_showcase_images[<?php echo esc_attr($index); ?>][description_en]"
                        placeholder="A short description of this image"><?php echo esc_textarea($slide['description_en'] ?? ''); ?></textarea>
                </label>
            </div>
        </div>
    </div>
    <?php
}

/**
 * صفحه مدیریت اسلایدر
 */
function clinic_website_render_showcase_settings()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $slides = get_option('clinic_website_showcase_images', []);
    $slides = is_array($slides) ? $slides : [];
    ?>
    <div class="wrap cws-showcase-admin" dir="rtl">
        <h1>مدیریت اسلایدر گالری صفحه اصلی</h1>
        <p class="description">این گالری بعد از بخش خدمات صفحه اصلی نمایش داده می‌شود. برای هر اسلاید تصویر، عنوان و توضیحات فارسی و انگلیسی تعریف کنید. ترتیب اسلایدها با دکمه‌های جابه‌جایی قابل تنظیم است.</p>

        <form method="post" action="options.php">
            <?php settings_fields('clinic_website_showcase_group'); ?>
            <input type="hidden" name="clinic_website_showcase_images[__empty][image]" value="0">

            <div class="cws-showcase-image-list">
                <?php foreach ($slides as $index => $slide) :
                    if (!is_array($slide)) {
                        $slide = ['image' => absint($slide)];
                    }
                    clinic_website_render_showcase_slide_row((int) $index, $slide);
                endforeach; ?>
            </div>

            <p class="cws-showcase-add-wrap">
                <button type="button" class="button cws-showcase-add-row">افزودن اسلاید جدید</button>
            </p>

            <?php submit_button('ذخیره اسلایدر گالری'); ?>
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
