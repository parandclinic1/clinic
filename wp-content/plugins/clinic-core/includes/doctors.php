
<?php
if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Register Doctor Post Type
|--------------------------------------------------------------------------
*/

function clinic_core_register_doctors() {

    $labels = [
        'name'                  => 'پزشکان',
        'singular_name'         => 'پزشک',
        'menu_name'             => 'پزشکان',
        'name_admin_bar'        => 'پزشک',
        'add_new'               => 'افزودن پزشک',
        'add_new_item'          => 'افزودن پزشک جدید',
        'new_item'              => 'پزشک جدید',
        'edit_item'             => 'ویرایش پزشک',
        'view_item'             => 'مشاهده پزشک',
        'all_items'             => 'همه پزشکان',
        'search_items'          => 'جستجوی پزشکان',
        'not_found'             => 'پزشکی یافت نشد',
        'not_found_in_trash'    => 'پزشکی در زباله‌دان نیست',
        'featured_image'        => 'تصویر پزشک',
        'set_featured_image'    => 'انتخاب تصویر پزشک',
        'remove_featured_image' => 'حذف تصویر پزشک',
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'show_ui'            => true,
        'show_in_menu'       => false,
        'show_in_rest'       => true,
        'menu_icon'          => 'dashicons-id-alt',
        'publicly_queryable' => true,
        'has_archive'        => true,
        'rewrite'            => [
            'slug' => 'doctors',
            'with_front' => false,
        ],
        'supports' => [
            'title',
            'editor',
            'excerpt',
            'thumbnail',
            'revisions',
        ],
    ];

    register_post_type('clinic_doctor', $args);
}

add_action('init', 'clinic_core_register_doctors', 5);


/*
|--------------------------------------------------------------------------
| Doctor Meta Box
|--------------------------------------------------------------------------
*/

function clinic_core_add_doctor_meta_box() {

    add_meta_box(
        'clinic_doctor_information',
        'اطلاعات اختصاصی پزشک',
        'clinic_core_doctor_meta_box_html',
        'clinic_doctor',
        'normal',
        'high'
    );

}

add_action('add_meta_boxes', 'clinic_core_add_doctor_meta_box');


/*
|--------------------------------------------------------------------------
| Meta Box HTML
|--------------------------------------------------------------------------
*/

function clinic_core_doctor_meta_box_html($post) {

    wp_nonce_field(
        'clinic_doctor_save',
        'clinic_doctor_nonce'
    );

    $license = get_post_meta(
        $post->ID,
        '_clinic_doctor_license',
        true
    );

    $phone = get_post_meta(
        $post->ID,
        '_clinic_doctor_phone',
        true
    );

    $name_en = get_post_meta(
        $post->ID,
        '_clinic_doctor_name_en',
        true
    );

    $status = get_post_meta(
        $post->ID,
        '_clinic_doctor_status',
        true
    );

    if (!$status) {
        $status = 'active';
    }

    ?>

    <table class="form-table">

        <tr>
            <th>
                <label for="clinic_doctor_license">
                    شماره نظام پزشکی
                </label>
            </th>

            <td>
                <input
                    type="text"
                    id="clinic_doctor_license"
                    name="clinic_doctor_license"
                    value="<?php echo esc_attr($license); ?>"
                    class="regular-text"
                >
            </td>
        </tr>

        <tr>
            <th>
                <label for="clinic_doctor_phone">
                    شماره تماس
                </label>
            </th>

            <td>
                <input
                    type="text"
                    id="clinic_doctor_phone"
                    name="clinic_doctor_phone"
                    value="<?php echo esc_attr($phone); ?>"
                    class="regular-text"
                    dir="ltr"
                >
            </td>
        </tr>

        <tr>
            <th>
                <label for="clinic_doctor_name_en">
                    نام انگلیسی پزشک
                </label>
            </th>
            <td>
                <input
                    type="text"
                    id="clinic_doctor_name_en"
                    name="clinic_doctor_name_en"
                    value="<?php echo esc_attr($name_en); ?>"
                    class="regular-text"
                    dir="ltr"
                    placeholder="Dr. John Smith"
                >
                <p class="description">
                    در نسخه انگلیسی سایت نمایش داده می‌شود.
                </p>
            </td>
        </tr>

        <tr>
            <th>
                <label for="clinic_doctor_status">
                    وضعیت پزشک
                </label>
            </th>

            <td>
                <select
                    id="clinic_doctor_status"
                    name="clinic_doctor_status"
                >
                    <option
                        value="active"
                        <?php selected($status, 'active'); ?>
                    >
                        فعال
                    </option>

                    <option
                        value="inactive"
                        <?php selected($status, 'inactive'); ?>
                    >
                        غیرفعال
                    </option>
                </select>
            </td>
        </tr>

    </table>

    <p class="description">
        تصویر پزشک از قسمت تصویر شاخص تنظیم می‌شود.
        معرفی و توضیحات پزشک نیز در ویرایشگر اصلی نوشته می‌شود.
    </p>

    <?php
}


/*
|--------------------------------------------------------------------------
| Save Doctor Meta
|--------------------------------------------------------------------------
*/

function clinic_core_save_doctor_meta($post_id) {

    if (
        !isset($_POST['clinic_doctor_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['clinic_doctor_nonce'])
            ),
            'clinic_doctor_save'
        )
    ) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (
        !current_user_can('edit_post', $post_id)
    ) {
        return;
    }

    $fields = [
        'clinic_doctor_license'  => '_clinic_doctor_license',
        'clinic_doctor_phone'    => '_clinic_doctor_phone',
        'clinic_doctor_name_en'  => '_clinic_doctor_name_en',
    ];

    foreach ($fields as $input => $meta_key) {

        if (!isset($_POST[$input])) {
            continue;
        }

        $value = sanitize_text_field(
            wp_unslash($_POST[$input])
        );

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

    if (isset($_POST['clinic_doctor_status'])) {

        $status = sanitize_key(
            wp_unslash($_POST['clinic_doctor_status'])
        );

        if (in_array($status, ['active', 'inactive'], true)) {

            update_post_meta(
                $post_id,
                '_clinic_doctor_status',
                $status
            );

        }
    }

}

add_action(
    'save_post_clinic_doctor',
    'clinic_core_save_doctor_meta'
);


/*
|--------------------------------------------------------------------------
| Doctor Admin Columns
|--------------------------------------------------------------------------
*/

function clinic_core_doctor_columns($columns) {

    $new_columns = [];

    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = 'نام پزشک';
    $new_columns['thumbnail'] = 'تصویر';
    $new_columns['taxonomy-doctor_specialty'] = 'تخصص';
    $new_columns['doctor_license'] = 'نظام پزشکی';
    $new_columns['doctor_phone'] = 'شماره تماس';
    $new_columns['doctor_status'] = 'وضعیت';
    $new_columns['date'] = 'تاریخ ثبت';

    return $new_columns;
}

add_filter(
    'manage_clinic_doctor_posts_columns',
    'clinic_core_doctor_columns'
);


/*
|--------------------------------------------------------------------------
| Doctor Admin Column Content
|--------------------------------------------------------------------------
*/

function clinic_core_doctor_column_content($column, $post_id) {

    switch ($column) {

        case 'doctor_license':

            echo esc_html(
                get_post_meta(
                    $post_id,
                    '_clinic_doctor_license',
                    true
                ) ?: '—'
            );

            break;

        case 'doctor_phone':

            echo esc_html(
                get_post_meta(
                    $post_id,
                    '_clinic_doctor_phone',
                    true
                ) ?: '—'
            );

            break;

        case 'doctor_status':

            $status = get_post_meta(
                $post_id,
                '_clinic_doctor_status',
                true
            );

            if (!$status) {
                $status = 'active';
            }

            if ($status === 'active') {
                echo '<span style="color:#16834A;font-weight:600;">فعال</span>';
            } else {
                echo '<span style="color:#CC3333;font-weight:600;">غیرفعال</span>';
            }

            break;
    }

}

add_action(
    'manage_clinic_doctor_posts_custom_column',
    'clinic_core_doctor_column_content',
    10,
    2
);



/*
|--------------------------------------------------------------------------
| Doctor <-> Service Relationship Helpers
|--------------------------------------------------------------------------
*/

/**
 * ذخیره ارتباط به‌صورت دوطرفه؛ متای هر دو سمت همیشه همگام می‌ماند.
 */
function clinic_core_sync_doctor_service_relationships($source_type, $source_id, $selected_ids) {

    $source_id = absint($source_id);

    if (!$source_id || !in_array($source_type, ['doctor', 'service'], true)) {
        return;
    }

    $expected_type = ($source_type === 'doctor') ? 'clinic_doctor' : 'clinic_service';

    if (get_post_type($source_id) !== $expected_type) {
        return;
    }

    $selected_ids = array_values(array_unique(array_filter(array_map('absint', (array) $selected_ids))));

    if ($source_type === 'doctor') {

        $selected_ids = array_values(array_filter($selected_ids, function ($id) {
            return get_post_type($id) === 'clinic_service';
        }));

        update_post_meta($source_id, '_clinic_doctor_services', $selected_ids);

        $all_services = get_posts([
            'post_type'      => 'clinic_service',
            'post_status'    => ['publish', 'draft', 'private'],
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ]);

        foreach ($all_services as $service_id) {
            $doctors = get_post_meta($service_id, '_clinic_service_doctors', true);
            $doctors = is_array($doctors) ? array_values(array_unique(array_map('absint', $doctors))) : [];

            if (in_array((int) $service_id, $selected_ids, true)) {
                $doctors[] = $source_id;
            } else {
                $doctors = array_values(array_diff($doctors, [$source_id]));
            }

            update_post_meta($service_id, '_clinic_service_doctors', array_values(array_unique($doctors)));
        }

    } else {

        $selected_ids = array_values(array_filter($selected_ids, function ($id) {
            return get_post_type($id) === 'clinic_doctor';
        }));

        update_post_meta($source_id, '_clinic_service_doctors', $selected_ids);

        $all_doctors = get_posts([
            'post_type'      => 'clinic_doctor',
            'post_status'    => ['publish', 'draft', 'private'],
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ]);

        foreach ($all_doctors as $doctor_id) {
            $services = get_post_meta($doctor_id, '_clinic_doctor_services', true);
            $services = is_array($services) ? array_values(array_unique(array_map('absint', $services))) : [];

            if (in_array((int) $doctor_id, $selected_ids, true)) {
                $services[] = $source_id;
            } else {
                $services = array_values(array_diff($services, [$source_id]));
            }

            update_post_meta($doctor_id, '_clinic_doctor_services', array_values(array_unique($services)));
        }
    }
}

/**
 * یک‌بار اطلاعات قبلی دو سمت را ادغام می‌کند تا ارتباط‌های ثبت‌شده از بین نروند.
 */
function clinic_core_migrate_doctor_service_relationships() {

    if (get_option('clinic_core_doctor_service_relationships_migrated')) {
        return;
    }

    $doctor_ids = get_posts([
        'post_type'      => 'clinic_doctor',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    $service_ids = get_posts([
        'post_type'      => 'clinic_service',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ]);

    $doctor_services = [];
    $service_doctors = [];

    foreach ($doctor_ids as $doctor_id) {
        $items = get_post_meta($doctor_id, '_clinic_doctor_services', true);
        $doctor_services[$doctor_id] = is_array($items) ? array_values(array_unique(array_map('absint', $items))) : [];
    }

    foreach ($service_ids as $service_id) {
        $items = get_post_meta($service_id, '_clinic_service_doctors', true);
        $service_doctors[$service_id] = is_array($items) ? array_values(array_unique(array_map('absint', $items))) : [];
    }

    // ارتباط‌هایی که فقط در متای پزشک وجود دارند.
    foreach ($doctor_services as $doctor_id => $related_services) {
        foreach ($related_services as $service_id) {
            if (isset($service_doctors[$service_id])) {
                $service_doctors[$service_id][] = (int) $doctor_id;
            }
        }
    }

    // ارتباط‌هایی که فقط در متای خدمت وجود دارند.
    foreach ($service_doctors as $service_id => $related_doctors) {
        foreach ($related_doctors as $doctor_id) {
            if (isset($doctor_services[$doctor_id])) {
                $doctor_services[$doctor_id][] = (int) $service_id;
            }
        }
    }

    foreach ($doctor_services as $doctor_id => $related_services) {
        $valid = array_values(array_unique(array_filter(array_map('absint', $related_services), function ($id) use ($service_ids) {
            return in_array($id, $service_ids, true);
        })));
        update_post_meta($doctor_id, '_clinic_doctor_services', $valid);
    }

    foreach ($service_doctors as $service_id => $related_doctors) {
        $valid = array_values(array_unique(array_filter(array_map('absint', $related_doctors), function ($id) use ($doctor_ids) {
            return in_array($id, $doctor_ids, true);
        })));
        update_post_meta($service_id, '_clinic_service_doctors', $valid);
    }

    update_option('clinic_core_doctor_service_relationships_migrated', 1, false);
}

add_action('admin_init', 'clinic_core_migrate_doctor_service_relationships', 20);


/*
|--------------------------------------------------------------------------
| Doctor Services Meta Box
|--------------------------------------------------------------------------
*/

function clinic_core_doctor_services_metabox() {

    add_meta_box(
        'clinic_doctor_services',
        'خدمات قابل ارائه توسط پزشک',
        'clinic_core_doctor_services_html',
        'clinic_doctor',
        'normal',
        'default'
    );
}

add_action(
    'add_meta_boxes',
    'clinic_core_doctor_services_metabox'
);


/*
|--------------------------------------------------------------------------
| Doctor Services HTML
|--------------------------------------------------------------------------
*/

function clinic_core_doctor_services_html($post) {

    wp_nonce_field(
        'clinic_doctor_services_save',
        'clinic_doctor_services_nonce'
    );

    $selected_services = get_post_meta(
        $post->ID,
        '_clinic_doctor_services',
        true
    );

    if (!is_array($selected_services)) {
        $selected_services = [];
    }

    $services = get_posts([
        'post_type'      => 'clinic_service',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    if (empty($services)) {
        echo '<p>هنوز خدمتی ثبت نشده است.</p>';
        return;
    }

    echo '<div style="max-height:250px;overflow-y:auto;padding:10px;border:1px solid #ddd;background:#fff;">';

    foreach ($services as $service) {

        $checked = in_array(
            $service->ID,
            array_map('intval', $selected_services),
            true
        );

        ?>

        <label style="display:block;padding:7px 0;border-bottom:1px solid #eee;">

            <input
                type="checkbox"
                name="clinic_doctor_services[]"
                value="<?php echo esc_attr($service->ID); ?>"
                <?php checked($checked); ?>
            >

            <?php echo esc_html($service->post_title); ?>

        </label>

        <?php
    }

    echo '</div>';

    echo '<p class="description">خدمات مرتبط با این پزشک را انتخاب کن.</p>';
}


/*
|--------------------------------------------------------------------------
| Save Doctor Services
|--------------------------------------------------------------------------
*/

function clinic_core_save_doctor_services($post_id) {

    if (
        !isset($_POST['clinic_doctor_services_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['clinic_doctor_services_nonce'])),
            'clinic_doctor_services_save'
        )
    ) {
        return;
    }

    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id)) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $services = [];

    if (isset($_POST['clinic_doctor_services'])) {
        $services = array_map('absint', (array) wp_unslash($_POST['clinic_doctor_services']));
    }

    clinic_core_sync_doctor_service_relationships('doctor', $post_id, $services);
}

add_action(
    'save_post_clinic_doctor',
    'clinic_core_save_doctor_services'
);


/* Import doctor names, specialties and attendance days from the clinic spreadsheet. */
function clinic_core_seed_spreadsheet_doctors() {
    if (!current_user_can('manage_options') || get_option('clinic_core_spreadsheet_doctors_imported')) return;

    $doctors = [
        ['name'=>'خانم دکتر ابراهیمی','specialty'=>'فوق تخصص خون','days'=>['sunday']],
        ['name'=>'آقای دکتر حسین‌پور','specialty'=>'متخصص ارتوپدی','days'=>['monday','wednesday']],
        ['name'=>'آقای دکتر اندامی','specialty'=>'متخصص داخلی مغز و اعصاب','days'=>['tuesday']],
        ['name'=>'خانم دکتر الهامی‌نژاد','specialty'=>'متخصص قلب و عروق','days'=>['saturday','monday','wednesday']],
        ['name'=>'آقای دکتر کیانی‌فر','specialty'=>'متخصص قلب و عروق','days'=>['thursday']],
        ['name'=>'خانم خندان','specialty'=>'کارشناس‌ارشد روانشناسی','days'=>['sunday','monday']],
        ['name'=>'خانم معصومی','specialty'=>'کارشناس‌ارشد روانشناسی','days'=>['wednesday','thursday']],
        ['name'=>'آقای دکتر میرزایی','specialty'=>'دکتری روانشناسی','days'=>['sunday','monday','tuesday','wednesday','friday']],
        ['name'=>'خانم علیشاه‌نژاد','specialty'=>'کارشناس‌ارشد شنوایی‌سنجی','days'=>['wednesday']],
        ['name'=>'آقای پیراسته','specialty'=>'کارشناس‌ارشد بینایی‌سنجی','days'=>['sunday','tuesday','thursday']],
        ['name'=>'خانم فیضعلی','specialty'=>'کارشناس علوم تغذیه','days'=>['monday']],
        ['name'=>'آقای دکتر حاج‌منوچهری','specialty'=>'متخصص داخلی مغز و اعصاب','days'=>['sunday']],
        ['name'=>'آقای دکتر اشراقی','specialty'=>'متخصص گوش، حلق و بینی','days'=>['tuesday']],
        ['name'=>'آقای دکتر حسنی','specialty'=>'متخصص چشم پزشکی','days'=>['sunday','tuesday']],
        ['name'=>'آقای دکتر گنجعلی','specialty'=>'متخصص و جراح اورولوژی','days'=>['tuesday']],
        ['name'=>'خانم دکتر بختیاری','specialty'=>'متخصص زنان و زایمان','days'=>['monday']],
        ['name'=>'آقای دکتر هرسج ثانی','specialty'=>'متخصص داخلی','days'=>['monday','wednesday']],
        ['name'=>'آقای دکتر قیطاسی','specialty'=>'متخصص اطفال','days'=>['saturday','sunday','monday','tuesday','wednesday']],
        ['name'=>'خانم کرمی','specialty'=>'کارشناس شنوایی سنجی','days'=>['monday']],
        ['name'=>'خانم دکتر رئیسی','specialty'=>'متخصص گوش، حلق و بینی','days'=>['monday','wednesday']],
        ['name'=>'آقای دکتر اسفندیار','specialty'=>'متخصص داخلی','days'=>['tuesday']],
        ['name'=>'آقای دکتر علیان‌کیا','specialty'=>'متخصص پزشکی ورزشی','days'=>['thursday']],
        ['name'=>'خانم دکتر مکنونی‌نژاد','specialty'=>'متخصص جراحی عمومی','days'=>['sunday']],
        ['name'=>'خانم مروت','specialty'=>'کارشناس مامایی','days'=>['saturday','wednesday']],
        ['name'=>'آقای دکتر تهوری','specialty'=>'متخصص چشم پزشکی','days'=>['thursday']],
        ['name'=>'خانم دکتر میرزایی','specialty'=>'متخصص رادیوآنکولوژی','days'=>['tuesday']],
        ['name'=>'آقای دکتر حیدری','specialty'=>'متخصص ارتوپدی','days'=>['saturday']],
        ['name'=>'خانم دکتر روحی‌پور','specialty'=>'متخصص زنان و زایمان','days'=>['tuesday']],
        ['name'=>'آقای دکتر نصراله‌زاده','specialty'=>'متخصص قلب و عروق','days'=>['sunday']]
    ];
    $created = 0; $matched = 0; $failed = 0;

    $existing_ids = get_posts([
        'post_type' => 'clinic_doctor',
        'post_status' => ['publish','draft','pending','private'],
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);
    $existing_by_title = [];
    foreach ($existing_ids as $id) {
        $key = str_replace([" ", "\t", "‌"], "", trim(get_the_title($id)));
        $existing_by_title[$key] = (int) $id;
    }

    foreach ($doctors as $doctor) {
        $key = str_replace([" ", "\t", "‌"], "", trim($doctor['name']));
        $doctor_id = $existing_by_title[$key] ?? 0;

        if ($doctor_id) {
            $matched++;
        } else {
            $doctor_id = wp_insert_post([
                'post_type' => 'clinic_doctor',
                'post_status' => 'publish',
                'post_title' => $doctor['name'],
                'post_content' => '',
                'post_excerpt' => '',
                'comment_status' => 'closed',
            ], true);
            if (is_wp_error($doctor_id) || !$doctor_id) { $failed++; continue; }
            $created++;
            $existing_by_title[$key] = (int) $doctor_id;
        }

        update_post_meta($doctor_id, '_clinic_doctor_status', 'active');

        $weekly = get_post_meta($doctor_id, '_clinic_doctor_weekly_schedule', true);
        $imported = get_post_meta($doctor_id, '_clinic_doctor_imported_attendance_days', true);
        if (empty($weekly) && empty($imported)) {
            update_post_meta($doctor_id, '_clinic_doctor_imported_attendance_days', $doctor['days']);
        }

        update_post_meta($doctor_id, '_clinic_core_spreadsheet_doctor_seed', '2026-12');

        $term = term_exists($doctor['specialty'], 'doctor_specialty');
        if (!$term) $term = wp_insert_term($doctor['specialty'], 'doctor_specialty');
        if (!is_wp_error($term)) {
            $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
            if ($term_id) wp_set_object_terms($doctor_id, [$term_id], 'doctor_specialty', false);
        }
    }

    if ($failed === 0) update_option('clinic_core_spreadsheet_doctors_imported', '1', false);
    set_transient('clinic_core_spreadsheet_doctors_import_notice', ['created'=>$created,'matched'=>$matched,'failed'=>$failed], MINUTE_IN_SECONDS);
}
add_action('admin_init', 'clinic_core_seed_spreadsheet_doctors');

function clinic_core_spreadsheet_doctors_import_notice() {
    if (!current_user_can('manage_options')) return;
    $result = get_transient('clinic_core_spreadsheet_doctors_import_notice');
    if ($result === false) return;
    delete_transient('clinic_core_spreadsheet_doctors_import_notice');
    printf('<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html(sprintf(
        'ورود از اکسل انجام شد: %d پزشک جدید، %d پزشک موجود تطبیق داده شد، %d خطا.',
        (int)$result['created'], (int)$result['matched'], (int)$result['failed']
    )));
    echo '<div class="notice notice-info"><p>فایل اکسل ساعت حضور را مشخص نکرده بود؛ روزها در برنامه هفتگی پیش‌انتخاب شده‌اند و باید ساعت شروع و پایان تکمیل شود.</p></div>';
}
add_action('admin_notices', 'clinic_core_spreadsheet_doctors_import_notice');
