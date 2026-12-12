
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
