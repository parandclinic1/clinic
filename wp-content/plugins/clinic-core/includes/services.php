
<?php
if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Register Services Post Type
|--------------------------------------------------------------------------
*/

function clinic_core_register_services() {

    $labels = [
        'name'                  => 'خدمات درمانگاه',
        'singular_name'         => 'خدمت',
        'menu_name'             => 'خدمات درمانگاه',
        'add_new'               => 'افزودن خدمت',
        'add_new_item'          => 'افزودن خدمت جدید',
        'edit_item'             => 'ویرایش خدمت',
        'new_item'              => 'خدمت جدید',
        'view_item'             => 'مشاهده خدمت',
        'all_items'             => 'همه خدمات',
        'search_items'          => 'جستجوی خدمات',
        'not_found'             => 'خدمتی یافت نشد',
        'featured_image'        => 'تصویر خدمت',
        'set_featured_image'    => 'انتخاب تصویر خدمت',
        'remove_featured_image' => 'حذف تصویر خدمت',
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'show_ui'            => true,
        'show_in_menu'       => false,
        'show_in_rest'       => true,
        'menu_icon'          => 'dashicons-heart',
        'publicly_queryable' => true,
        'has_archive'        => true,
        'rewrite'            => [
            'slug' => 'clinic-services',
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

    register_post_type('clinic_service', $args);
}

add_action('init', 'clinic_core_register_services', 5);


/*
|--------------------------------------------------------------------------
| Register Service Categories
|--------------------------------------------------------------------------
*/

function clinic_core_register_service_categories() {

    $labels = [
        'name'              => 'دسته‌بندی خدمات',
        'singular_name'     => 'دسته خدمات',
        'search_items'      => 'جستجوی دسته‌ها',
        'all_items'         => 'همه دسته‌ها',
        'parent_item'       => 'دسته والد',
        'parent_item_colon' => 'دسته والد:',
        'edit_item'         => 'ویرایش دسته',
        'update_item'       => 'به‌روزرسانی دسته',
        'add_new_item'      => 'افزودن دسته جدید',
        'new_item_name'     => 'نام دسته جدید',
        'menu_name'         => 'دسته‌بندی خدمات',
    ];

    $args = [
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => [
            'slug' => 'service-category',
        ],
    ];

    register_taxonomy(
        'clinic_service_category',
        ['clinic_service'],
        $args
    );
}

add_action(
    'init',
    'clinic_core_register_service_categories',
    6
);



/*
|--------------------------------------------------------------------------
| English Service Fields
|--------------------------------------------------------------------------
*/
function clinic_core_service_english_metabox() {
    add_meta_box('clinic_service_english','اطلاعات انگلیسی خدمت','clinic_core_service_english_metabox_html','clinic_service','normal','high');
}
add_action('add_meta_boxes_clinic_service','clinic_core_service_english_metabox');

function clinic_core_service_english_metabox_html($post) {
    wp_nonce_field('clinic_service_english_save','clinic_service_english_nonce');
    $title=get_post_meta($post->ID,'_clinic_service_title_en',true);
    $excerpt=get_post_meta($post->ID,'_clinic_service_excerpt_en',true);
    $content=get_post_meta($post->ID,'_clinic_service_content_en',true);
    ?>
    <p><label for="clinic_service_title_en"><strong>عنوان انگلیسی خدمت</strong></label>
    <input type="text" id="clinic_service_title_en" name="clinic_service_title_en" value="<?php echo esc_attr($title); ?>" class="widefat" dir="ltr"></p>
    <p><label for="clinic_service_excerpt_en"><strong>توضیحات کوتاه انگلیسی</strong></label>
    <textarea id="clinic_service_excerpt_en" name="clinic_service_excerpt_en" rows="3" class="widefat" dir="ltr"><?php echo esc_textarea($excerpt); ?></textarea></p>
    <p><label for="clinic_service_content_en"><strong>توضیحات کامل انگلیسی</strong></label>
    <textarea id="clinic_service_content_en" name="clinic_service_content_en" rows="10" class="widefat" dir="ltr"><?php echo esc_textarea($content); ?></textarea>
    <span class="description">برای قالب‌بندی متن می‌توانی از تگ‌های HTML مجاز استفاده کنی.</span></p>
    <?php
}
function clinic_core_save_service_english_fields($post_id) {
    if (!isset($_POST['clinic_service_english_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['clinic_service_english_nonce'])),'clinic_service_english_save')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post',$post_id)) return;

    foreach ([
        'clinic_service_title_en'=>'_clinic_service_title_en',
        'clinic_service_excerpt_en'=>'_clinic_service_excerpt_en'
    ] as $input=>$meta_key) {
        if (isset($_POST[$input])) update_post_meta($post_id,$meta_key,sanitize_text_field(wp_unslash($_POST[$input])));
    }
    if (isset($_POST['clinic_service_content_en'])) {
        update_post_meta($post_id,'_clinic_service_content_en',wp_kses_post(wp_unslash($_POST['clinic_service_content_en'])));
    }
}
add_action('save_post_clinic_service','clinic_core_save_service_english_fields');

/*
|--------------------------------------------------------------------------
| English Service Category Fields
|--------------------------------------------------------------------------
*/
function clinic_core_service_category_add_english_fields() {
    ?>
    <div class="form-field"><label for="clinic_service_category_name_en">نام انگلیسی دسته‌بندی</label>
    <input type="text" name="clinic_service_category_name_en" id="clinic_service_category_name_en" value="" dir="ltr"></div>
    <div class="form-field"><label for="clinic_service_category_description_en">توضیحات انگلیسی دسته‌بندی</label>
    <textarea name="clinic_service_category_description_en" id="clinic_service_category_description_en" rows="4" dir="ltr"></textarea></div>
    <?php
}
add_action('clinic_service_category_add_form_fields','clinic_core_service_category_add_english_fields');

function clinic_core_service_category_edit_english_fields($term) {
    $name=get_term_meta($term->term_id,'_clinic_service_category_name_en',true);
    $description=get_term_meta($term->term_id,'_clinic_service_category_description_en',true);
    ?>
    <tr class="form-field"><th scope="row"><label for="clinic_service_category_name_en">نام انگلیسی دسته‌بندی</label></th>
    <td><input type="text" name="clinic_service_category_name_en" id="clinic_service_category_name_en" value="<?php echo esc_attr($name); ?>" dir="ltr"></td></tr>
    <tr class="form-field"><th scope="row"><label for="clinic_service_category_description_en">توضیحات انگلیسی دسته‌بندی</label></th>
    <td><textarea name="clinic_service_category_description_en" id="clinic_service_category_description_en" rows="4" dir="ltr"><?php echo esc_textarea($description); ?></textarea></td></tr>
    <?php
}
add_action('clinic_service_category_edit_form_fields','clinic_core_service_category_edit_english_fields');

function clinic_core_save_service_category_english_fields($term_id) {
    if (isset($_POST['clinic_service_category_name_en'])) {
        update_term_meta($term_id,'_clinic_service_category_name_en',sanitize_text_field(wp_unslash($_POST['clinic_service_category_name_en'])));
    }
    if (isset($_POST['clinic_service_category_description_en'])) {
        update_term_meta($term_id,'_clinic_service_category_description_en',sanitize_textarea_field(wp_unslash($_POST['clinic_service_category_description_en'])));
    }
}
add_action('created_clinic_service_category','clinic_core_save_service_category_english_fields');
add_action('edited_clinic_service_category','clinic_core_save_service_category_english_fields');

/*
|--------------------------------------------------------------------------
| Doctor Relationship Meta Box in Service
|--------------------------------------------------------------------------
*/

function clinic_core_service_doctors_metabox() {

    add_meta_box(
        'clinic_service_doctors',
        'پزشکان مرتبط با این خدمت',
        'clinic_core_service_doctors_html',
        'clinic_service',
        'normal',
        'default'
    );
}

add_action(
    'add_meta_boxes',
    'clinic_core_service_doctors_metabox'
);


/*
|--------------------------------------------------------------------------
| Service Doctors HTML
|--------------------------------------------------------------------------
*/

function clinic_core_service_doctors_html($post) {

    wp_nonce_field(
        'clinic_service_doctors_save',
        'clinic_service_doctors_nonce'
    );

    $selected_doctors = get_post_meta(
        $post->ID,
        '_clinic_service_doctors',
        true
    );

    if (!is_array($selected_doctors)) {
        $selected_doctors = [];
    }

    $doctors = get_posts([
        'post_type'      => 'clinic_doctor',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    if (empty($doctors)) {
        echo '<p>هنوز پزشکی ثبت نشده است.</p>';
        return;
    }

    echo '<div style="max-height:250px;overflow-y:auto;padding:10px;border:1px solid #ddd;background:#fff;">';

    foreach ($doctors as $doctor) {

        $checked = in_array(
            $doctor->ID,
            array_map('intval', $selected_doctors),
            true
        );

        ?>

        <label style="display:block;padding:7px 0;border-bottom:1px solid #eee;">

            <input
                type="checkbox"
                name="clinic_service_doctors[]"
                value="<?php echo esc_attr($doctor->ID); ?>"
                <?php checked($checked); ?>
            >

            <?php echo esc_html($doctor->post_title); ?>

        </label>

        <?php
    }

    echo '</div>';

    echo '<p class="description">می‌توانی چند پزشک را برای این خدمت انتخاب کنی.</p>';
}


/*
|--------------------------------------------------------------------------
| Save Service Doctors
|--------------------------------------------------------------------------
*/

function clinic_core_save_service_doctors($post_id) {

    if (
        !isset($_POST['clinic_service_doctors_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['clinic_service_doctors_nonce'])),
            'clinic_service_doctors_save'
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

    $doctors = [];

    if (isset($_POST['clinic_service_doctors'])) {
        $doctors = array_map('absint', (array) wp_unslash($_POST['clinic_service_doctors']));
    }

    clinic_core_sync_doctor_service_relationships('service', $post_id, $doctors);
}

add_action(
    'save_post_clinic_service',
    'clinic_core_save_service_doctors'
);


/*
|--------------------------------------------------------------------------
| Service Admin Columns
|--------------------------------------------------------------------------
*/

function clinic_core_service_columns($columns) {

    $new_columns = [];

    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = 'عنوان خدمت';
    $new_columns['thumbnail'] = 'تصویر';
    $new_columns['taxonomy-clinic_service_category'] = 'دسته‌بندی';
    $new_columns['service_doctors'] = 'تعداد پزشکان';
    $new_columns['date'] = 'تاریخ ثبت';

    return $new_columns;
}

add_filter(
    'manage_clinic_service_posts_columns',
    'clinic_core_service_columns'
);


/*
|--------------------------------------------------------------------------
| Service Admin Column Content
|--------------------------------------------------------------------------
*/

function clinic_core_service_column_content($column, $post_id) {

    if ($column === 'service_doctors') {

        $doctors = get_post_meta(
            $post_id,
            '_clinic_service_doctors',
            true
        );

        echo esc_html(
            is_array($doctors) ? count($doctors) : 0
        );
    }

}

add_action(
    'manage_clinic_service_posts_custom_column',
    'clinic_core_service_column_content',
    10,
    2
);
