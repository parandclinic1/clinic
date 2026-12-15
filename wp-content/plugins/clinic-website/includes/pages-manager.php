<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * تنظیمات صفحات اصلی سایت
 */
function clinic_website_get_managed_pages()
{

    return [
        'home' => [
            'title' => 'صفحه اصلی',
            'fa' => ['خانه', 'صفحه اصلی'],
            'en' => ['Home'],
            'icon' => 'dashicons-admin-home',
        ],

        'doctors' => [
            'title' => 'پزشکان',
            'fa' => ['صفحه پزشکان'],
            'en' => ['Doctors'],
            'icon' => 'dashicons-groups',
        ],

        'services' => [
            'title' => 'خدمات',
            'fa' => ['صفحه خدمات درمانی'],
            'en' => ['Services'],
            'icon' => 'dashicons-heart',
        ],

        'about' => [
            'title' => 'درباره ما',
            'fa' => ['درباره ما'],
            'en' => ['About Us', 'About'],
            'icon' => 'dashicons-info',
        ],

        'schedules' => [
            'title' => 'برنامه پزشکان',
            'fa' => ['برنامه پزشکان', 'برنامه پزشکان درمانگاه'],
            'en' => ['Doctors Schedule', 'Doctor Schedule'],
            'icon' => 'dashicons-calendar-alt',
        ],
    ];
}

/**
 * پیدا کردن برگه بر اساس عنوان
 */
function clinic_website_find_managed_page($titles)
{

    $pages = get_pages([
        'post_status' => 'publish',
        'number' => 0,
    ]);

    foreach ($pages as $page) {
        foreach ($titles as $title) {
            if (mb_strtolower(trim($page->post_title)) === mb_strtolower(trim($title))) {
                return $page;
            }
        }
    }

    return null;
}

/**
 * نمایش داشبورد مدیریت صفحات
 */
function clinic_website_render_pages()
{

    if (!current_user_can('manage_options')) {
        return;
    }

    $managed_pages = clinic_website_get_managed_pages();

?>
    <div class="wrap cwm-pages-admin" dir="rtl">

        <header class="cwm-pages-hero">
            <div class="cwm-pages-hero-copy">
                <span class="cwm-pages-eyebrow">CONTENT MANAGEMENT</span>
                <h1>مدیریت صفحات وب‌سایت</h1>
                <p>وضعیت صفحات اصلی وب‌سایت را بررسی کنید و نسخه فارسی یا انگلیسی هر صفحه را ویرایش کنید.</p>
            </div>
            <div class="cwm-pages-hero-icon" aria-hidden="true">
                <span class="dashicons dashicons-admin-page"></span>
            </div>
        </header>

        <div class="cwm-pages-section-heading">
            <div>
                <h2>صفحات اصلی درمانگاه</h2>
                <p>برای هر صفحه، وضعیت انتشار دو زبان و دسترسی ویرایش نمایش داده شده است.</p>
            </div>
            <span class="cwm-pages-count"><?php echo esc_html(count($managed_pages)); ?> صفحه</span>
        </div>

        <div class="cwm-pages-grid">

            <?php foreach ($managed_pages as $key => $page_data) :

                $fa_page = clinic_website_find_managed_page($page_data['fa']);
                $en_page = clinic_website_find_managed_page($page_data['en']);

            ?>

                <div class="cwm-page-card">

                    <div class="cwm-page-card-icon">
                        <span class="dashicons <?php echo esc_attr($page_data['icon']); ?>"></span>
                    </div>

                    <h2><?php echo esc_html($page_data['title']); ?></h2>

                    <div class="cwm-page-card-status">

                        <div class="cwm-language-status">
                            <span>فارسی</span>

                            <?php if ($fa_page) : ?>
                                <span class="cwm-status-ready">موجود</span>
                            <?php else : ?>
                                <span class="cwm-status-missing">پیدا نشد</span>
                            <?php endif; ?>
                        </div>

                        <div class="cwm-language-status">
                            <span>English</span>

                            <?php if ($en_page) : ?>
                                <span class="cwm-status-ready">موجود</span>
                            <?php else : ?>
                                <span class="cwm-status-missing">پیدا نشد</span>
                            <?php endif; ?>
                        </div>

                    </div>

                    <div class="cwm-page-card-actions">

                        <?php if ($fa_page) : ?>
                            <a class="button button-primary"
                                href="<?php echo esc_url(get_edit_post_link($fa_page->ID)); ?>">
                                ویرایش فارسی
                            </a>
                        <?php endif; ?>

                        <?php if ($en_page) : ?>
                            <a class="button"
                                href="<?php echo esc_url(get_edit_post_link($en_page->ID)); ?>">
                                ویرایش انگلیسی
                            </a>
                        <?php endif; ?>

                        <?php if ($key === 'home') : ?>
                            <a class="button button-primary"
                                href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-home')); ?>">
                                تنظیم صفحه اصلی
                            </a>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>
<?php
}

/**
 * ثبت صفحه تنظیمات اختصاصی صفحه اصلی
 */
add_action('admin_menu', 'clinic_website_register_home_settings_page');

function clinic_website_register_home_settings_page()
{

    add_submenu_page(
        null,
        'تنظیم صفحه اصلی',
        'تنظیم صفحه اصلی',
        'manage_options',
        'clinic-website-home',
        'clinic_website_render_home_settings'
    );
}

/**
 * نمایش تنظیمات صفحه اصلی
 */
function clinic_website_render_home_settings()
{

    if (!current_user_can('manage_options')) {
        return;
    }

    $defaults = [
        'hero_image' => 0,
        'about_image' => 0,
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

?>

    <div class="wrap clinic-website-settings" dir="rtl">

        <h1>تنظیمات صفحه اصلی</h1>

        <p>مدیریت بنر اصلی صفحه نخست وب‌سایت.</p>

        <form method="post" action="options.php">

            <?php settings_fields('clinic_website_home_group'); ?>

            <div class="cws-settings-panel">

                <h2>تصویر بنر اصلی</h2>

                <input
                    type="hidden"
                    id="clinic_home_hero_image"
                    name="clinic_website_home_settings[hero_image]"
                    value="<?php echo esc_attr($settings['hero_image']); ?>">

                <div id="clinic_home_hero_image_preview" class="cws-image-preview">

                    <?php if ($image_url) : ?>
                        <img src="<?php echo esc_url($image_url); ?>" alt="">
                    <?php else : ?>
                        <span>هنوز تصویری انتخاب نشده است</span>
                    <?php endif; ?>

                </div>

                <button
                    type="button"
                    class="button button-primary cws-select-image"
                    data-target="clinic_home_hero_image">
                    انتخاب تصویر بنر
                </button>

                <button
                    type="button"
                    class="button cws-remove-image"
                    data-target="clinic_home_hero_image">
                    حذف تصویر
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

                <h2>بخش معرفی درمانگاه</h2>

                <p>تصویر و محتوای معرفی درمانگاه در زیر بنر صفحه اصلی نمایش داده خواهد شد.</p>

                <h3>تصویر معرفی درمانگاه</h3>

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

                <h2>اسلایدر تصاویر صفحه اصلی</h2>

                <p>حداکثر سه تصویر برای نمایش در اسلایدر صفحه اصلی انتخاب کنید.</p>

                <?php for ($i = 0; $i < 3; $i++) :

                    $slide = $settings['slides'][$i] ?? [];
                    $slide_image = absint($slide['image'] ?? 0);

                    $slide_image_url = $slide_image
                        ? wp_get_attachment_image_url($slide_image, 'large')
                        : '';

                ?>

                    <div class="cws-settings-panel">

                        <h3>اسلاید شماره <?php echo $i + 1; ?></h3>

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

                    </div>

                <?php endfor; ?>

                <hr>

                <?php submit_button('ذخیره تنظیمات صفحه اصلی'); ?>


            </div>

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
        sanitize_key(wp_unslash($_GET['page'])) !== 'clinic-website-home'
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
