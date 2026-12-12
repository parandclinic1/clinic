
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ثبت منوی اصلی مدیریت وب‌سایت
 */
add_action('admin_menu', 'clinic_website_register_admin_menu');

function clinic_website_register_admin_menu() {

    add_menu_page(
        'مدیریت وب‌سایت',
        'مدیریت وب‌سایت',
        'manage_options',
        'clinic-website',
        'clinic_website_render_dashboard',
        'dashicons-admin-site-alt3',
        58
    );

    add_submenu_page(
        'clinic-website',
        'داشبورد',
        'داشبورد',
        'manage_options',
        'clinic-website',
        'clinic_website_render_dashboard'
    );

    add_submenu_page(
        'clinic-website',
        'مدیریت صفحات',
        'مدیریت صفحات',
        'manage_options',
        'clinic-website-pages',
        'clinic_website_render_pages'
    );

    add_submenu_page(
        'clinic-website',
        'تنظیمات عمومی',
        'تنظیمات عمومی',
        'manage_options',
        'clinic-website-settings',
        'clinic_website_render_settings'
    );
}

/**
 * داشبورد اصلی
 */
function clinic_website_render_dashboard() {

    if (!current_user_can('manage_options')) {
        return;
    }

    ?>

    <div class="wrap" dir="rtl">

        <h1>مدیریت وب‌سایت درمانگاه</h1>

        <p>
            به پنل مدیریت طراحی و محتوای وب‌سایت درمانگاه ۲۰ رمضان خوش آمدید.
        </p>

        <div style="
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(230px,1fr));
            gap:20px;
            margin-top:25px;
        ">

            <div style="background:#fff;padding:24px;border:1px solid #ddd;border-radius:12px;">
                <span class="dashicons dashicons-admin-page" style="font-size:32px;width:40px;height:40px;color:#142B49;"></span>
                <h2>مدیریت صفحات</h2>
                <p>مدیریت محتوای صفحات و بخش‌های مختلف سایت.</p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-pages')); ?>">
                    ورود به مدیریت صفحات
                </a>
            </div>

            <div style="background:#fff;padding:24px;border:1px solid #ddd;border-radius:12px;">
                <span class="dashicons dashicons-admin-appearance" style="font-size:32px;width:40px;height:40px;color:#142B49;"></span>
                <h2>تنظیمات عمومی</h2>
                <p>مدیریت لوگو، فونت‌ها و رنگ‌بندی سایت.</p>
                <a href="<?php echo esc_url(admin_url('admin.php?page=clinic-website-settings')); ?>">
                    ورود به تنظیمات
                </a>
            </div>

        </div>

    </div>

    <?php
}


/**
 * صفحه تنظیمات عمومی
 */
function clinic_website_render_settings() {
    clinic_website_render_general_settings();
}
