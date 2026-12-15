<?php

/**
 * Plugin Name: Clinic Core
 * Plugin URI: https://example.com
 * Description: هسته اختصاصی مدیریت و توسعه امکانات درمانگاه
 * Version: 1.0.0
 * Author: Clinic Development
 * Text Domain: clinic-core
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Constants
|--------------------------------------------------------------------------
*/

define('CLINIC_CORE_VERSION', '1.0.0');
define('CLINIC_CORE_FILE', __FILE__);
define('CLINIC_CORE_PATH', plugin_dir_path(__FILE__));
define('CLINIC_CORE_URL', plugin_dir_url(__FILE__));

/*
|--------------------------------------------------------------------------
| Activation
|--------------------------------------------------------------------------
*/

function clinic_core_activate()
{

    if (get_option('clinic_core_settings') === false) {

        add_option('clinic_core_settings', [
            'version' => CLINIC_CORE_VERSION,
        ]);
    }

    update_option('clinic_core_version', CLINIC_CORE_VERSION);
}
register_activation_hook(__FILE__, 'clinic_core_activate');

/*
|--------------------------------------------------------------------------
| Deactivation
|--------------------------------------------------------------------------
*/

function clinic_core_deactivate()
{
    // اطلاعات هنگام غیرفعال‌سازی حفظ می‌شوند.
}
register_deactivation_hook(__FILE__, 'clinic_core_deactivate');

/*
|--------------------------------------------------------------------------
| Include Core Files
|--------------------------------------------------------------------------
*/

$core_files = [
    'post-types.php',
    'taxonomies.php',
    'doctors.php',
    'services.php',
    'schedules.php',
    'clinic-hours.php',
    'exceptions.php',
    'dashboard.php',
];

foreach ($core_files as $file) {

    $file_path = CLINIC_CORE_PATH . 'includes/' . $file;

    if (file_exists($file_path)) {
        require_once $file_path;
    }
}

/*
|--------------------------------------------------------------------------
| Admin Menu
|--------------------------------------------------------------------------
*/

function clinic_core_admin_menu()
{

    add_menu_page(
        'مدیریت درمانگاه',
        'مدیریت درمانگاه',
        'manage_options',
        'clinic-core',
        'clinic_core_render_dashboard_page',
        'dashicons-heart',
        25
    );
}
add_action('admin_menu', 'clinic_core_admin_menu');

/*
|--------------------------------------------------------------------------
| Dashboard Page
|--------------------------------------------------------------------------
*/

function clinic_core_dashboard_page()
{

    if (!current_user_can('manage_options')) {
        return;
    }

?>

    <div class="wrap">

        <h1>مدیریت درمانگاه</h1>

        <p>
            به پنل اختصاصی مدیریت درمانگاه خوش آمدید.
        </p>

        <hr>

        <div style="
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:20px;
            margin-top:25px;
        ">

            <div style="
                background:#fff;
                padding:25px;
                border:1px solid #ddd;
                border-radius:8px;
            ">
                <h2>پزشکان</h2>
                <p>مدیریت اطلاعات و پرونده پزشکان</p>
                <span>در حال توسعه</span>
            </div>

            <div style="
                background:#fff;
                padding:25px;
                border:1px solid #ddd;
                border-radius:8px;
            ">
                <h2>خدمات درمانگاه</h2>
                <p>مدیریت خدمات و دسته‌بندی‌ها</p>
                <span>در حال توسعه</span>
            </div>

            <div style="
                background:#fff;
                padding:25px;
                border:1px solid #ddd;
                border-radius:8px;
            ">
                <h2>برنامه پزشکان</h2>
                <p>مدیریت روزها و ساعات حضور پزشکان</p>
                <span>در حال توسعه</span>
            </div>

            <div style="
                background:#fff;
                padding:25px;
                border:1px solid #ddd;
                border-radius:8px;
            ">
                <h2>ساعات فعالیت</h2>
                <p>مدیریت ساعات کاری درمانگاه و تعطیلات</p>
                <span>در حال توسعه</span>
            </div>

        </div>

        <hr>

        <p>
            <strong>Clinic Core</strong>
            | نسخه <?php echo esc_html(CLINIC_CORE_VERSION); ?>
        </p>

    </div>

<?php
}



/**
 * زیرمنوهای مدیریت درمانگاه
 */
function clinic_core_register_admin_submenus()
{

    $parent = 'clinic-core';

    // داشبورد؛ نخستین گزینه زیرمنو
    add_submenu_page(
        $parent,
        'داشبورد',
        'داشبورد',
        'manage_options',
        'clinic-core',
        'clinic_core_render_dashboard_page'
    );

    // گروه: مدیریت پزشکان
    add_submenu_page(
        $parent,
        'مدیریت پزشکان',
        '— مدیریت پزشکان —',
        'manage_options',
        'clinic-core-section-doctors',
        '__return_null'
    );

    add_submenu_page(
        $parent,
        'همه پزشکان',
        'همه پزشکان',
        'edit_posts',
        'edit.php?post_type=clinic_doctor'
    );

    add_submenu_page(
        $parent,
        'افزودن پزشک',
        'افزودن پزشک',
        'edit_posts',
        'post-new.php?post_type=clinic_doctor'
    );

    add_submenu_page(
        $parent,
        'تخصص‌ها',
        'تخصص‌ها',
        'manage_categories',
        'edit-tags.php?taxonomy=doctor_specialty&post_type=clinic_doctor'
    );

    // گروه: مدیریت خدمات
    add_submenu_page(
        $parent,
        'مدیریت خدمات',
        '— مدیریت خدمات —',
        'manage_options',
        'clinic-core-section-services',
        '__return_null'
    );

    add_submenu_page(
        $parent,
        'همه خدمات',
        'همه خدمات',
        'edit_posts',
        'edit.php?post_type=clinic_service'
    );

    add_submenu_page(
        $parent,
        'افزودن خدمت',
        'افزودن خدمت',
        'edit_posts',
        'post-new.php?post_type=clinic_service'
    );

    add_submenu_page(
        $parent,
        'دسته‌بندی خدمات',
        'دسته‌بندی خدمات',
        'manage_categories',
        'edit-tags.php?taxonomy=clinic_service_category&post_type=clinic_service'
    );


    // گروه: برنامه‌ریزی و زمان‌بندی
    add_submenu_page(
        $parent,
        'برنامه‌ریزی و زمان‌بندی',
        '— برنامه‌ریزی و زمان‌بندی —',
        'manage_options',
        'clinic-core-section-schedule',
        '__return_null'
    );

    // برنامه هفتگی پزشکان
    add_submenu_page(
        $parent,
        'برنامه هفتگی پزشکان',
        'برنامه هفتگی پزشکان',
        'edit_posts',
        'clinic-core-schedules',
        'clinic_core_schedules_page'
    );

    // مدیریت تغییرات برنامه پزشکان
    add_submenu_page(
        $parent,
        'مدیریت تغییرات برنامه پزشکان',
        'تغییرات برنامه پزشکان',
        'manage_options',
        'clinic-core-doctor-changes',
        'clinic_core_doctor_changes_page'
    );

    // ساعات فعالیت درمانگاه
    add_submenu_page(
        $parent,
        'ساعات فعالیت درمانگاه',
        'ساعات فعالیت درمانگاه',
        'manage_options',
        'clinic-core-hours',
        'clinic_core_hours_page'
    );
}
add_action('admin_menu', 'clinic_core_register_admin_submenus', 99);


/**
 * ظاهر عنوان گروه‌ها در زیرمنوی مدیریت درمانگاه
 */

function clinic_core_admin_menu_styles()
{
?>
    <style>
        #adminmenu .wp-submenu a[href="admin.php?page=clinic-core-section-doctors"],
        #adminmenu .wp-submenu a[href="admin.php?page=clinic-core-section-services"],
        #adminmenu .wp-submenu a[href="admin.php?page=clinic-core-section-schedule"],
        #adminmenu .wp-submenu a[href="admin.php?page=clinic-core-section-tools"] {
            pointer-events: none;
            cursor: default;
            color: #8fb8dc !important;
            font-weight: 700;
            border-top: 1px solid #3c4652;
            margin-top: 7px;
            padding-top: 10px;
            padding-bottom: 5px;
        }
    </style>
<?php
}
add_action('admin_head', 'clinic_core_admin_menu_styles');



/**
 * فعال نگه داشتن منوی مدیریت درمانگاه در صفحات تخصص‌ها و دسته‌بندی خدمات
 */
function clinic_core_fix_active_admin_menu($parent_file)
{

    global $current_screen;

    if (!$current_screen) {
        return $parent_file;
    }

    $taxonomy = $current_screen->taxonomy ?? '';

    if (
        $taxonomy === 'doctor_specialty' ||
        $taxonomy === 'clinic_service_category'
    ) {
        return 'clinic-core';
    }

    return $parent_file;
}
add_filter('parent_file', 'clinic_core_fix_active_admin_menu');


/**
 * بارگذاری تقویم شمسی در صفحه تغییرات برنامه پزشکان
 */
function clinic_core_enqueue_persian_datepicker($hook) {

    if (
        !isset($_GET['page']) ||
        sanitize_key(wp_unslash($_GET['page'])) !== 'clinic-core-doctor-changes'
    ) {
        return;
    }

    // استایل تقویم شمسی
    wp_enqueue_style(
        'clinic-core-azar-datepicker',
        CLINIC_CORE_URL . 'admin/css/vendor/datepicker.min.css',
        [],
        CLINIC_CORE_VERSION
    );

    // اسکریپت تقویم شمسی
    wp_enqueue_script(
        'clinic-core-azar-datepicker',
        CLINIC_CORE_URL . 'admin/js/vendor/datepicker.min.js',
        [],
        CLINIC_CORE_VERSION,
        true
    );
}
add_action('admin_enqueue_scripts', 'clinic_core_enqueue_persian_datepicker');
