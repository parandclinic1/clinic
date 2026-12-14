
<?php
if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Doctor Specialties
|--------------------------------------------------------------------------
*/

function clinic_core_register_doctor_specialties() {

    $labels = [
        'name'              => 'تخصص‌های پزشکی',
        'singular_name'     => 'تخصص پزشکی',
        'search_items'      => 'جستجوی تخصص‌ها',
        'all_items'         => 'همه تخصص‌ها',
        'parent_item'       => 'تخصص والد',
        'parent_item_colon' => 'تخصص والد:',
        'edit_item'         => 'ویرایش تخصص',
        'update_item'       => 'به‌روزرسانی تخصص',
        'add_new_item'      => 'افزودن تخصص جدید',
        'new_item_name'     => 'نام تخصص جدید',
        'menu_name'         => 'تخصص‌ها',
    ];

    $args = [
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'rewrite'           => [
            'slug' => 'doctor-specialty',
        ],
    ];

    register_taxonomy(
        'doctor_specialty',
        ['clinic_doctor'],
        $args
    );

}

add_action(
    'init',
    'clinic_core_register_doctor_specialties',
    6
);

/*
|--------------------------------------------------------------------------
| English Specialty Name
|--------------------------------------------------------------------------
*/

function clinic_core_specialty_add_english_field() {
    ?>
    <div class="form-field">
        <label for="clinic_specialty_name_en">عنوان انگلیسی تخصص</label>
        <input
            type="text"
            name="clinic_specialty_name_en"
            id="clinic_specialty_name_en"
            value=""
            dir="ltr"
        >
        <p>در نسخه انگلیسی سایت نمایش داده می‌شود.</p>
    </div>
    <?php
}
add_action('doctor_specialty_add_form_fields', 'clinic_core_specialty_add_english_field');

function clinic_core_specialty_edit_english_field($term) {
    $name_en = get_term_meta($term->term_id, '_clinic_specialty_name_en', true);
    ?>
    <tr class="form-field">
        <th scope="row">
            <label for="clinic_specialty_name_en">عنوان انگلیسی تخصص</label>
        </th>
        <td>
            <input
                type="text"
                name="clinic_specialty_name_en"
                id="clinic_specialty_name_en"
                value="<?php echo esc_attr($name_en); ?>"
                dir="ltr"
            >
            <p class="description">در نسخه انگلیسی سایت نمایش داده می‌شود.</p>
        </td>
    </tr>
    <?php
}
add_action('doctor_specialty_edit_form_fields', 'clinic_core_specialty_edit_english_field');

function clinic_core_save_specialty_english_name($term_id) {
    if (!isset($_POST['clinic_specialty_name_en'])) {
        return;
    }

    $name_en = sanitize_text_field(wp_unslash($_POST['clinic_specialty_name_en']));
    update_term_meta($term_id, '_clinic_specialty_name_en', $name_en);
}
add_action('created_doctor_specialty', 'clinic_core_save_specialty_english_name');
add_action('edited_doctor_specialty', 'clinic_core_save_specialty_english_name');

