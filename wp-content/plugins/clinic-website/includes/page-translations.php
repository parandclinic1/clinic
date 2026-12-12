
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * تشخیص صفحه ریشه زبان انگلیسی
 */
function clinic_website_is_language_root_page($page_id) {

    return get_post_field('post_name', $page_id) === 'en';
}

/**
 * تشخیص زبان یک صفحه
 */
function clinic_website_get_page_language($page_id) {

    $page_ids = array_merge(
        [(int) $page_id],
        get_post_ancestors($page_id)
    );

    foreach ($page_ids as $current_page_id) {

        if (clinic_website_is_language_root_page($current_page_id)) {
            return 'en';
        }
    }

    return 'fa';
}

/**
 * افزودن کادر ارتباط ترجمه
 */
add_action('add_meta_boxes_page', 'clinic_website_add_translation_metabox');

function clinic_website_add_translation_metabox() {

    add_meta_box(
        'cw-page-translation',
        'ارتباط با صفحه ترجمه‌شده',
        'clinic_website_render_translation_metabox',
        'page',
        'side',
        'default'
    );
}

/**
 * نمایش کادر انتخاب ترجمه
 */
function clinic_website_render_translation_metabox($post) {

    $current_language = clinic_website_get_page_language($post->ID);

    // صفحه English فقط والد صفحات انگلیسی است.
    if (clinic_website_is_language_root_page($post->ID)) {
        echo '<p>این برگه، والد صفحات انگلیسی است و نیازی به اتصال ترجمه ندارد.</p>';
        return;
    }

    wp_nonce_field(
        'cw_save_page_translation',
        'cw_translation_nonce'
    );

    $translated_page_id = absint(
        get_post_meta(
            $post->ID,
            '_cw_translated_page_id',
            true
        )
    );

    $target_language = ($current_language === 'fa') ? 'en' : 'fa';

    $pages = get_pages([
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'sort_column' => 'post_title',
        'sort_order'  => 'ASC',
    ]);

    ?>
    <p>
        زبان این برگه:
        <strong>
            <?php echo esc_html($current_language === 'fa' ? 'فارسی' : 'English'); ?>
        </strong>
    </p>

    <p>
        انتخاب صفحه معادل:
        <strong>
            <?php echo esc_html($target_language === 'fa' ? 'فارسی' : 'English'); ?>
        </strong>
    </p>

    <select
        name="cw_translated_page_id"
        id="cw_translated_page_id"
        style="width:100%;"
    >
        <option value="0">بدون صفحه ترجمه‌شده</option>

        <?php foreach ($pages as $page) : ?>

            <?php
            // جلوگیری از انتخاب خود صفحه
            if ((int) $page->ID === (int) $post->ID) {
                continue;
            }

            // صفحه ریشه English هرگز ترجمه محسوب نمی‌شود.
            if (clinic_website_is_language_root_page($page->ID)) {
                continue;
            }

            $page_language = clinic_website_get_page_language($page->ID);

            // فقط صفحات زبان مقابل نمایش داده شوند.
            if ($page_language !== $target_language) {
                continue;
            }
            ?>

            <option
                value="<?php echo esc_attr($page->ID); ?>"
                <?php selected($translated_page_id, $page->ID); ?>
            >
                <?php echo esc_html($page->post_title); ?>
            </option>

        <?php endforeach; ?>
    </select>

    <p class="description">
        هر صفحه فقط می‌تواند یک ترجمه متناظر داشته باشد.
    </p>
    <?php
}

/**
 * حذف ارتباط دوطرفه قبلی
 */
function clinic_website_remove_translation_link($page_id) {

    $old_translation_id = absint(
        get_post_meta(
            $page_id,
            '_cw_translated_page_id',
            true
        )
    );

    if (!$old_translation_id) {
        delete_post_meta($page_id, '_cw_translated_page_id');
        return;
    }

    $back_link = absint(
        get_post_meta(
            $old_translation_id,
            '_cw_translated_page_id',
            true
        )
    );

    if ($back_link === (int) $page_id) {
        delete_post_meta(
            $old_translation_id,
            '_cw_translated_page_id'
        );
    }

    delete_post_meta($page_id, '_cw_translated_page_id');
}

/**
 * ذخیره ارتباط دوطرفه ترجمه‌ها
 */
add_action('save_post_page', 'clinic_website_save_page_translation');

function clinic_website_save_page_translation($post_id) {

    // جلوگیری از ذخیره خودکار
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // جلوگیری از اجرای درخواست‌های غیرمجاز
    if (!current_user_can('edit_page', $post_id)) {
        return;
    }

    // صفحه والد English نباید ترجمه داشته باشد.
    if (clinic_website_is_language_root_page($post_id)) {
        clinic_website_remove_translation_link($post_id);
        return;
    }

    // بررسی nonce
    if (
        !isset($_POST['cw_translation_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(
                wp_unslash($_POST['cw_translation_nonce'])
            ),
            'cw_save_page_translation'
        )
    ) {
        return;
    }

    $new_translation_id = isset($_POST['cw_translated_page_id'])
        ? absint($_POST['cw_translated_page_id'])
        : 0;

    // حذف ارتباط قبلی همین صفحه
    clinic_website_remove_translation_link($post_id);

    // اگر صفحه ترجمه انتخاب نشده است
    if (!$new_translation_id) {
        return;
    }

    // جلوگیری از اتصال صفحه به خودش
    if ($new_translation_id === (int) $post_id) {
        return;
    }

    $target_page = get_post($new_translation_id);

    // بررسی اعتبار صفحه مقصد
    if (
        !$target_page ||
        $target_page->post_type !== 'page' ||
        $target_page->post_status === 'trash'
    ) {
        return;
    }

    // جلوگیری از انتخاب صفحه ریشه English
    if (clinic_website_is_language_root_page($new_translation_id)) {
        return;
    }

    // زبان دو صفحه باید متفاوت باشد
    $current_language = clinic_website_get_page_language($post_id);
    $target_language  = clinic_website_get_page_language($new_translation_id);

    if ($current_language === $target_language) {
        return;
    }

    // حذف ارتباط قبلی صفحه مقصد
    clinic_website_remove_translation_link($new_translation_id);

    // ثبت ارتباط دوطرفه
    update_post_meta(
        $post_id,
        '_cw_translated_page_id',
        $new_translation_id
    );

    update_post_meta(
        $new_translation_id,
        '_cw_translated_page_id',
        $post_id
    );
}
