<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * نمایش تنظیمات صفحه اصلی
 */
function clinic_website_render_home_settings($section = 'hero')
{

    if (!current_user_can('manage_options')) {
        return;
    }

    $defaults = [
        'hero_image' => 0,
        'about_image' => 0,
        'about_video' => 0,
        'slides' => [
            [
                'image' => 0,
                'enabled' => 1,
                'fa' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
                'en' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
            ],
            [
                'image' => 0,
                'enabled' => 1,
                'fa' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
                'en' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
            ],
            [
                'image' => 0,
                'enabled' => 1,
                'fa' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
                'en' => [
                    'title' => '',
                    'description' => '',
                    'button_text' => '',
                    'button_url' => '',
                ],
            ],
        ],
        'fa' => [
            'title' => '',
            'description' => '',
            'button_text' => '',
            'button_url' => '',
            'about_title' => '',
            'about_description' => '',
        ],
        'en' => [
            'title' => '',
            'description' => '',
            'button_text' => '',
            'button_url' => '',
            'about_title' => '',
            'about_description' => '',
        ],
    ];

    $settings = wp_parse_args(
        get_option('clinic_website_home_settings', []),
        $defaults
    );

    $settings['fa'] = wp_parse_args($settings['fa'] ?? [], $defaults['fa']);
    $settings['en'] = wp_parse_args($settings['en'] ?? [], $defaults['en']);

    $image_url = $settings['hero_image']
        ? wp_get_attachment_image_url($settings['hero_image'], 'large')
        : '';

    $about_image_url = !empty($settings['about_image'])
        ? wp_get_attachment_image_url($settings['about_image'], 'large')
        : '';
    $about_video_id = absint($settings['about_video'] ?? 0);
    $about_video_url = $about_video_id ? wp_get_attachment_url($about_video_id) : '';

?>

    <div class="wrap clinic-website-settings" dir="rtl">

        <h2><?php
            $section_titles = [
                'hero' => 'تنظیمات بنر اصلی',
                'intro' => 'معرفی درمانگاه در صفحه اصلی',
                'slider' => 'اسلایدر صفحه اصلی',
            ];
            echo esc_html($section_titles[$section] ?? 'تنظیمات صفحه اصلی');
        ?></h2>

        <p>تنظیمات این بخش را ویرایش و به‌صورت مستقل ذخیره کنید.</p>

        <form method="post" action="options.php">

            <?php settings_fields('clinic_website_home_group'); ?>

            <?php if ($section === 'hero') : ?>
            <div class="cws-settings-panel">

                <h2>تصویر بنر اصلی</h2>

                <p>تصویر پس‌زمینه بنر صفحه اصلی را انتخاب کنید.</p>

                <input
                    type="hidden"
                    id="clinic_home_hero_image"
                    name="clinic_website_home_settings[hero_image]"
                    value="<?php echo esc_attr($settings['hero_image']); ?>">

                <div id="clinic_home_hero_image_preview" class="cws-image-preview">
                    <?php if ($image_url) : ?>
                        <img src="<?php echo esc_url($image_url); ?>" alt="">
                    <?php else : ?>
                        <span>هنوز تصویری برای بنر اصلی انتخاب نشده است</span>
                    <?php endif; ?>
                </div>

                <button
                    type="button"
                    class="button button-primary cws-select-image"
                    data-target="clinic_home_hero_image">
                    انتخاب تصویر بنر اصلی
                </button>

                <button
                    type="button"
                    class="button cws-remove-image"
                    data-target="clinic_home_hero_image">
                    حذف تصویر بنر اصلی
                </button>

                <hr>

                <h2>محتوای فارسی بنر</h2>

                <table class="form-table">

                    <tr>
                        <th>عنوان اصلی</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                name="clinic_website_home_settings[fa][title]"
                                value="<?php echo esc_attr($settings['fa']['title']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>توضیحات</th>
                        <td>
                            <textarea
                                class="large-text"
                                rows="4"
                                name="clinic_website_home_settings[fa][description]"><?php echo esc_textarea($settings['fa']['description']); ?></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th>متن دکمه</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                name="clinic_website_home_settings[fa][button_text]"
                                value="<?php echo esc_attr($settings['fa']['button_text']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>لینک دکمه</th>
                        <td>
                            <input
                                type="url"
                                class="regular-text"
                                dir="ltr"
                                name="clinic_website_home_settings[fa][button_url]"
                                value="<?php echo esc_attr($settings['fa']['button_url']); ?>">
                        </td>
                    </tr>

                </table>

                <hr>

                <h2>English Hero Content</h2>

                <table class="form-table">

                    <tr>
                        <th>Title</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                dir="ltr"
                                name="clinic_website_home_settings[en][title]"
                                value="<?php echo esc_attr($settings['en']['title']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>Description</th>
                        <td>
                            <textarea
                                class="large-text"
                                rows="4"
                                dir="ltr"
                                name="clinic_website_home_settings[en][description]"><?php echo esc_textarea($settings['en']['description']); ?></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th>Button Text</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                dir="ltr"
                                name="clinic_website_home_settings[en][button_text]"
                                value="<?php echo esc_attr($settings['en']['button_text']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>Button URL</th>
                        <td>
                            <input
                                type="url"
                                class="regular-text"
                                dir="ltr"
                                name="clinic_website_home_settings[en][button_url]"
                                value="<?php echo esc_attr($settings['en']['button_url']); ?>">
                        </td>
                    </tr>

                </table>


                <hr>

                <?php submit_button('ذخیره تنظیمات بنر اصلی'); ?>

            </div>
            <?php endif; ?>

            <?php if ($section === 'intro') : ?>
            <div class="cws-settings-panel">
                <h2>بخش معرفی درمانگاه</h2>

                <p>تصویر و محتوای معرفی درمانگاه در زیر بنر صفحه اصلی نمایش داده خواهد شد.</p>

                <h3>رسانه معرفی درمانگاه</h3>

                <p>برای این بخش می‌توانید تصویر یا ویدئو انتخاب کنید. ویدئو باید بین ۱ تا ۵ دقیقه باشد؛ فرمت MP4 با کُدک H.264 پیشنهاد می‌شود. در صورت انتخاب ویدئو، ویدئو در صفحه اصلی نمایش داده می‌شود.</p>

                <input
                    type="hidden"
                    id="clinic_home_about_image"
                    name="clinic_website_home_settings[about_image]"
                    value="<?php echo esc_attr($settings['about_image']); ?>">

                <div id="clinic_home_about_image_preview" class="cws-image-preview">
                    <?php if ($about_image_url) : ?>
                        <img src="<?php echo esc_url($about_image_url); ?>" alt="">
                    <?php else : ?>
                        <span>هنوز تصویری انتخاب نشده است</span>
                    <?php endif; ?>
                </div>

                <button
                    type="button"
                    class="button button-primary cws-select-image"
                    data-target="clinic_home_about_image">
                    انتخاب تصویر معرفی
                </button>

                <button
                    type="button"
                    class="button cws-remove-image"
                    data-target="clinic_home_about_image">
                    حذف تصویر
                </button>

                <hr>

                <input
                    type="hidden"
                    id="clinic_home_about_video"
                    name="clinic_website_home_settings[about_video]"
                    value="<?php echo esc_attr($about_video_id); ?>">

                <div id="clinic_home_about_video_preview" class="cws-image-preview">
                    <?php if ($about_video_url) : ?>
                        <video src="<?php echo esc_url($about_video_url); ?>" controls muted playsinline preload="metadata" style="max-width:100%;height:auto;"></video>
                    <?php else : ?>
                        <span>هنوز ویدئویی انتخاب نشده است</span>
                    <?php endif; ?>
                </div>

                <button
                    type="button"
                    class="button button-primary cws-select-video"
                    data-target="clinic_home_about_video">
                    انتخاب ویدئوی معرفی
                </button>

                <button
                    type="button"
                    class="button cws-remove-video"
                    data-target="clinic_home_about_video">
                    حذف ویدئو
                </button>

                <hr>

                <h3>محتوای فارسی معرفی</h3>

                <table class="form-table">
                    <tr>
                        <th>عنوان معرفی</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                name="clinic_website_home_settings[fa][about_title]"
                                value="<?php echo esc_attr($settings['fa']['about_title']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>توضیحات معرفی</th>
                        <td>
                            <textarea
                                class="large-text"
                                rows="5"
                                name="clinic_website_home_settings[fa][about_description]"><?php echo esc_textarea($settings['fa']['about_description']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <hr>

                <h3>English About Content</h3>

                <table class="form-table">
                    <tr>
                        <th>About Title</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                dir="ltr"
                                name="clinic_website_home_settings[en][about_title]"
                                value="<?php echo esc_attr($settings['en']['about_title']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th>About Description</th>
                        <td>
                            <textarea
                                class="large-text"
                                rows="5"
                                dir="ltr"
                                name="clinic_website_home_settings[en][about_description]"><?php echo esc_textarea($settings['en']['about_description']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <hr>

                <?php submit_button('ذخیره اطلاعات معرفی درمانگاه'); ?>

            </div>
            <?php endif; ?>

            <?php if ($section === 'slider') : ?>
            <div class="cws-settings-panel">
                <h2>اسلایدر تصاویر صفحه اصلی</h2>

                <p>حداکثر سه تصویر برای نمایش در اسلایدر صفحه اصلی انتخاب کنید.</p>

                <?php for ($i = 0; $i < 3; $i++) :

                    $slide = $settings['slides'][$i] ?? [];
                    $slide_image = absint($slide['image'] ?? 0);

                    $slide_image_url = $slide_image
                        ? wp_get_attachment_image_url($slide_image, 'large')
                        : '';

                ?>

                    <section class="cws-slide-accordion">
                        <button
                            type="button"
                            class="cws-slide-toggle"
                            aria-expanded="false"
                            aria-controls="cws-slide-editor-<?php echo $i; ?>">
                            <span class="cws-slide-toggle-title">اسلاید شماره <?php echo $i + 1; ?></span>
                            <span class="cws-slide-toggle-action">ویرایش <span aria-hidden="true">⌄</span></span>
                        </button>
                        <div id="cws-slide-editor-<?php echo $i; ?>" class="cws-slide-editor" hidden>
                    <div class="cws-settings-panel">

                        <input
                            type="hidden"
                            id="clinic_home_slide_image_<?php echo $i; ?>"
                            name="clinic_website_home_settings[slides][<?php echo $i; ?>][image]"
                            value="<?php echo esc_attr($slide_image); ?>">

                        <div
                            id="clinic_home_slide_image_<?php echo $i; ?>_preview"
                            class="cws-image-preview">

                            <?php if ($slide_image_url) : ?>
                                <img src="<?php echo esc_url($slide_image_url); ?>" alt="">
                            <?php else : ?>
                                <span>هنوز تصویری انتخاب نشده است</span>
                            <?php endif; ?>

                        </div>

                        <button
                            type="button"
                            class="button button-primary cws-select-image"
                            data-target="clinic_home_slide_image_<?php echo $i; ?>">
                            انتخاب تصویر
                        </button>

                        <button
                            type="button"
                            class="button cws-remove-image"
                            data-target="clinic_home_slide_image_<?php echo $i; ?>">
                            حذف تصویر
                        </button>

                        <p>
                            <label>
                                <input
                                    type="checkbox"
                                    name="clinic_website_home_settings[slides][<?php echo $i; ?>][enabled]"
                                    value="1"
                                    <?php checked($slide['enabled'] ?? 1, 1); ?>>
                                فعال‌بودن این اسلاید
                            </label>
                        </p>

                        <hr>

                        <h4>محتوای فارسی</h4>

                        <table class="form-table">
                            <?php foreach (
                                [
                                    'title' => 'عنوان',
                                    'description' => 'توضیحات',
                                    'button_text' => 'متن دکمه',
                                    'button_url' => 'لینک دکمه',
                                ] as $field => $label
                            ) : ?>

                                <tr>
                                    <th><?php echo esc_html($label); ?></th>
                                    <td>
                                        <?php if ($field === 'description') : ?>
                                            <textarea
                                                class="large-text"
                                                rows="3"
                                                name="clinic_website_home_settings[slides][<?php echo $i; ?>][fa][description]"><?php echo esc_textarea($slide['fa']['description'] ?? ''); ?></textarea>
                                        <?php else : ?>
                                            <input
                                                type="<?php echo $field === 'button_url' ? 'url' : 'text'; ?>"
                                                class="regular-text"
                                                name="clinic_website_home_settings[slides][<?php echo $i; ?>][fa][<?php echo $field; ?>]"
                                                value="<?php echo esc_attr($slide['fa'][$field] ?? ''); ?>">
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </table>

                        <hr>

                        <h4>English Content</h4>

                        <table class="form-table">
                            <?php foreach (
                                [
                                    'title' => 'Title',
                                    'description' => 'Description',
                                    'button_text' => 'Button Text',
                                    'button_url' => 'Button URL',
                                ] as $field => $label
                            ) : ?>

                                <tr>
                                    <th><?php echo esc_html($label); ?></th>
                                    <td>
                                        <?php if ($field === 'description') : ?>
                                            <textarea
                                                class="large-text"
                                                rows="3"
                                                dir="ltr"
                                                name="clinic_website_home_settings[slides][<?php echo $i; ?>][en][description]"><?php echo esc_textarea($slide['en']['description'] ?? ''); ?></textarea>
                                        <?php else : ?>
                                            <input
                                                type="<?php echo $field === 'button_url' ? 'url' : 'text'; ?>"
                                                class="regular-text"
                                                dir="ltr"
                                                name="clinic_website_home_settings[slides][<?php echo $i; ?>][en][<?php echo $field; ?>]"
                                                value="<?php echo esc_attr($slide['en'][$field] ?? ''); ?>">
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </table>

                        <?php submit_button('ذخیره تغییرات اسلاید شماره ' . ($i + 1)); ?>

                    </div>
                        </div>
                    </section>

                <?php endfor; ?>

                <?php submit_button('ذخیره تنظیمات صفحه اصلی'); ?>
            </div>
            <?php endif; ?>

        </form>

    </div>

<?php
}

/**
 * ثبت تنظیمات صفحه اصلی
 */
add_action('admin_init', 'clinic_website_register_home_settings');

function clinic_website_register_home_settings()
{

    register_setting(
        'clinic_website_home_group',
        'clinic_website_home_settings',
        [
            'sanitize_callback' => 'clinic_website_sanitize_home_settings',
            'default' => [],
        ]
    );
}

/**
 * اعتبارسنجی اطلاعات بنر اصلی
 */
function clinic_website_sanitize_home_settings($input)
{
    $existing = get_option('clinic_website_home_settings', []);
    $input = is_array($input) ? $input : [];
    $input = array_replace_recursive(is_array($existing) ? $existing : [], $input);
    $output = [];

    // اطلاعات فارسی و انگلیسی بنر و معرفی
    foreach (['fa', 'en'] as $lang) {

        $data = $input[$lang] ?? [];

        $output[$lang] = [
            'title' => sanitize_text_field($data['title'] ?? ''),
            'description' => sanitize_textarea_field($data['description'] ?? ''),
            'button_text' => sanitize_text_field($data['button_text'] ?? ''),
            'button_url' => esc_url_raw($data['button_url'] ?? ''),
            'about_title' => sanitize_text_field($data['about_title'] ?? ''),
            'about_description' => sanitize_textarea_field($data['about_description'] ?? ''),
        ];
    }

    // تصویر بنر
    $image_id = absint($input['hero_image'] ?? 0);

    $output['hero_image'] = (
        $image_id && wp_attachment_is_image($image_id)
    ) ? $image_id : 0;

    // تصویر معرفی
    $about_image_id = absint($input['about_image'] ?? 0);

    $output['about_image'] = (
        $about_image_id && wp_attachment_is_image($about_image_id)
    ) ? $about_image_id : 0;

    // ویدئوی بخش معرفی درمانگاه: فقط ویدئوهای ۶۰ تا ۳۰۰ ثانیه پذیرفته می‌شوند.
    $about_video_id = absint($input['about_video'] ?? 0);
    $about_video_mime = $about_video_id ? get_post_mime_type($about_video_id) : '';
    $about_video_valid = (
        $about_video_id &&
        get_post_type($about_video_id) === 'attachment' &&
        is_string($about_video_mime) &&
        strpos($about_video_mime, 'video/') === 0
    );

    $about_video_duration = 0;
    if ($about_video_valid) {
        $video_metadata = wp_get_attachment_metadata($about_video_id);
        if (is_array($video_metadata) && !empty($video_metadata['length'])) {
            $about_video_duration = (float) $video_metadata['length'];
        }
        if ($about_video_duration <= 0 && function_exists('wp_read_video_metadata')) {
            $video_file = get_attached_file($about_video_id);
            if ($video_file && file_exists($video_file)) {
                $read_metadata = wp_read_video_metadata($video_file);
                if (is_array($read_metadata) && !empty($read_metadata['length'])) {
                    $about_video_duration = (float) $read_metadata['length'];
                }
            }
        }
    }

    if (!$about_video_id) {
        $output['about_video'] = 0;
    } elseif ($about_video_valid && $about_video_duration >= 60 && $about_video_duration <= 300) {
        $output['about_video'] = $about_video_id;
    } else {
        $previous_video_id = absint($existing['about_video'] ?? 0);
        $previous_mime = $previous_video_id ? get_post_mime_type($previous_video_id) : '';
        $previous_valid = (
            $previous_video_id &&
            get_post_type($previous_video_id) === 'attachment' &&
            is_string($previous_mime) &&
            strpos($previous_mime, 'video/') === 0
        );
        $previous_metadata = $previous_valid ? wp_get_attachment_metadata($previous_video_id) : [];
        $previous_duration = (is_array($previous_metadata) && !empty($previous_metadata['length']))
            ? (float) $previous_metadata['length']
            : 0;
        $output['about_video'] = (
            $previous_valid && $previous_duration >= 60 && $previous_duration <= 300
        ) ? $previous_video_id : 0;

        add_settings_error(
            'clinic_website_home_settings',
            'about_video_duration',
            'ویدئوی بخش معرفی باید بین ۱ تا ۵ دقیقه باشد. ویدئوی قبلی در صورت معتبر بودن حفظ شد.',
            'error'
        );
    }

    // اعتبارسنجی حداکثر سه اسلاید
    $output['slides'] = [];

    for ($i = 0; $i < 3; $i++) {

        $slide = $input['slides'][$i] ?? [];

        // تصویر اسلاید
        $slide_image_id = absint($slide['image'] ?? 0);

        $output['slides'][$i] = [
            'image' => (
                $slide_image_id && wp_attachment_is_image($slide_image_id)
            ) ? $slide_image_id : 0,

            'enabled' => !empty($slide['enabled']) ? 1 : 0,

            'fa' => [],
            'en' => [],
        ];

        // محتوای فارسی و انگلیسی هر اسلاید
        foreach (['fa', 'en'] as $lang) {

            $content = $slide[$lang] ?? [];

            $output['slides'][$i][$lang] = [
                'title' => sanitize_text_field($content['title'] ?? ''),

                'description' => sanitize_textarea_field(
                    $content['description'] ?? ''
                ),

                'button_text' => sanitize_text_field(
                    $content['button_text'] ?? ''
                ),

                'button_url' => esc_url_raw(
                    $content['button_url'] ?? ''
                ),
            ];
        }
    }

    return $output;
}

/**
 * بارگذاری ابزار انتخاب تصویر در تنظیمات صفحه اصلی
 */
add_action('admin_enqueue_scripts', 'clinic_website_home_settings_assets');

function clinic_website_home_settings_assets()
{

    if (
        !isset($_GET['page']) ||
        sanitize_key(wp_unslash($_GET['page'])) !== 'clinic-website-settings' || !in_array(isset($_GET['section']) ? sanitize_key(wp_unslash($_GET['section'])) : 'hero', ['hero', 'intro', 'slider'], true)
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

    wp_enqueue_script(
        'clinic-website-admin-settings',
        CLINIC_WEBSITE_URL . 'admin/js/settings.js',
        ['jquery', 'media-editor', 'media-views'],
        CLINIC_WEBSITE_VERSION,
        true
    );
}
