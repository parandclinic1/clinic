<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت محل نمایش منوی اصلی سایت
 */
add_action('after_setup_theme', 'clinic_website_register_menus');

function clinic_website_register_menus()
{
    register_nav_menus([
        'primary_fa' => 'منوی اصلی فارسی',
        'primary_en' => 'منوی اصلی انگلیسی',
    ]);
}


/**
 * شناسایی آیتم نوبت‌دهی آنلاین در منوی اصلی و افزودن کلاس اختصاصی.
 */
function clinic_website_mark_appointment_menu_item($classes, $item, $args, $depth)
{
    if ($depth !== 0 || empty($item->title)) {
        return $classes;
    }

    $title = wp_strip_all_tags($item->title);
    $title = str_replace(['ي', 'ى', 'ك', "\u{200c}", ' '], ['ی', 'ی', 'ک', '', ''], $title);
    $title = function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);

    $appointment_titles = [
        'نوبتدهیآنلاین',
        'نوبتدهیانلاین',
        'onlineappointment',
        'onlinereservation',
        'bookappointment',
    ];

    if (in_array($title, $appointment_titles, true)) {
        $classes[] = 'cw-appointment-menu-item';
    }

    return $classes;
}
add_filter('nav_menu_css_class', 'clinic_website_mark_appointment_menu_item', 10, 4);

/**
 * افزودن آیکون تقویم به لینک نوبت‌دهی آنلاین.
 */
function clinic_website_add_appointment_menu_icon($title, $item, $args, $depth)
{
    if ($depth === 0 && !empty($item->title)) {
        $normalized_title = wp_strip_all_tags($item->title);
        $normalized_title = str_replace(['ي', 'ى', 'ك', "\u{200c}", ' '], ['ی', 'ی', 'ک', '', ''], $normalized_title);
        $normalized_title = function_exists('mb_strtolower') ? mb_strtolower($normalized_title, 'UTF-8') : strtolower($normalized_title);
        $is_appointment = in_array($normalized_title, ['نوبتدهیآنلاین', 'نوبتدهیانلاین', 'onlineappointment', 'onlinereservation', 'bookappointment'], true);
    } else {
        $is_appointment = false;
    }

    if ($is_appointment) {
        $title = '<span class="cw-appointment-menu-icon" aria-hidden="true"></span>' . $title;
    }

    return $title;
}
add_filter('nav_menu_item_title', 'clinic_website_add_appointment_menu_icon', 10, 4);

/**
 * بارگذاری استایل هدر
 */
add_action('wp_enqueue_scripts', 'clinic_website_enqueue_header_assets');

function clinic_website_enqueue_header_assets()
{
    wp_enqueue_style(
        'clinic-website-header',
        CLINIC_WEBSITE_URL . 'frontend/css/header.css',
        ['clinic-website-variables'],
        CLINIC_WEBSITE_VERSION
    );

    wp_enqueue_script(
        'clinic-website-mobile-menu',
        CLINIC_WEBSITE_URL . 'frontend/js/mobile-menu.js',
        [],
        CLINIC_WEBSITE_VERSION,
        true
    );
}

/**
 * نمایش هدر اصلی وب‌سایت
 */
function clinic_website_render_header()
{

    $logo_id = absint(
        clinic_website_get_setting('header_logo', 0)
    );

    $site_name = get_bloginfo('name');
    $menu_location = clinic_website_is_english() ? 'primary_en' : 'primary_fa';

?>
    
<header class="cw-site-header">
    <div class="cw-header-container" dir="<?php echo clinic_website_is_english() ? 'ltr' : 'rtl'; ?>">

        <!-- بخش اول: لوگو -->
        <div class="cw-header-brand">
            <a href="<?php echo esc_url(clinic_website_get_language_home_url(clinic_website_is_english() ? 'en' : 'fa')); ?>"
               class="cw-header-logo"
               aria-label="<?php echo esc_attr($site_name); ?>">

                <?php if ($logo_id && wp_attachment_is_image($logo_id)) : ?>

                    <?php
                    echo wp_get_attachment_image(
                        $logo_id,
                        'full',
                        false,
                        [
                            'class' => 'cw-header-logo-image',
                            'alt'   => esc_attr($site_name),
                        ]
                    );
                    ?>

                <?php else : ?>

                    <span class="cw-header-site-name">
                        <?php echo esc_html($site_name); ?>
                    </span>

                <?php endif; ?>

            </a>
        </div>


        <!-- دکمه منوی موبایل -->
        <button class="cw-mobile-menu-toggle"
                type="button"
                aria-expanded="false"
                aria-controls="cw-primary-navigation"
                aria-label="<?php echo esc_attr(clinic_website_is_english() ? 'Open menu' : 'باز کردن فهرست'); ?>">
            <span class="cw-mobile-menu-toggle-lines" aria-hidden="true">
                <span></span><span></span><span></span>
            </span>
        </button>

        <!-- بخش دوم: منوی اصلی -->
        <nav id="cw-primary-navigation"
             class="cw-primary-navigation"
             dir="<?php echo clinic_website_is_english() ? 'ltr' : 'rtl'; ?>"
             aria-label="<?php echo esc_attr(clinic_website_is_english() ? 'Main menu' : 'منوی اصلی'); ?>">

            <?php
            wp_nav_menu([
                'theme_location' => $menu_location,
                'container'      => false,
                'menu_class'     => 'cw-primary-menu',
                'menu_id'        => 'cw-primary-menu',
                'depth'          => 2,
                'fallback_cb'    => false,
            ]);
            ?>

        </nav>


        <!-- بخش سوم: کنترل‌های هدر -->
        <div class="cw-header-actions">

            <?php
            $target_language = clinic_website_is_english() ? 'fa' : 'en';
            $language_label = clinic_website_is_english() ? 'FA' : 'EN';
            $language_url = clinic_website_get_language_switch_url($target_language);
            ?>

            <!-- تغییر زبان -->
            <a class="cw-language-switch"
               href="<?php echo esc_url($language_url); ?>"
               aria-label="<?php echo esc_attr($target_language === 'en' ? 'Switch to English' : 'تغییر زبان به فارسی'); ?>">
                <span class="cw-language-switch-icon" aria-hidden="true">文</span>
                <span class="cw-language-switch-label"><?php echo esc_html($language_label); ?></span>
            </a>


            <!-- کلید تغییر تم -->
            <label class="cw-theme-toggle" title="تغییر تم روشن و تاریک">

                <input type="checkbox"
                       id="cw-theme-toggle"
                       role="switch"
                       aria-label="تغییر تم روشن و تاریک"
                       aria-checked="false">

                <span class="cw-theme-toggle-track">
                    <span class="cw-theme-toggle-thumb"></span>
                </span>

            </label>

        </div>

    </div>
</header>

<?php
}
