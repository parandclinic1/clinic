
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * دریافت تغییرات ثبت‌شده
 */
function clinic_core_get_doctor_changes() {
    $changes = get_option('clinic_core_doctor_changes', []);
    return is_array($changes) ? $changes : [];
}

/**
 * اعتبارسنجی تاریخ میلادی ذخیره‌شده
 */
function clinic_core_validate_change_date($date) {

    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    $date_object = DateTime::createFromFormat('!Y-m-d', $date);

    return $date_object && $date_object->format('Y-m-d') === $date;
}

/**
 * تبدیل تاریخ میلادی معتبر به شمسی برای نمایش در پنل
 */
function clinic_core_gregorian_to_jalali($gy, $gm, $gd) {
    $g_days_in_month = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy)
        + (int) floor(($gy2 + 3) / 4)
        - (int) floor(($gy2 + 99) / 100)
        + (int) floor(($gy2 + 399) / 400)
        + $gd + $g_days_in_month[$gm - 1];

    $jy = -1595 + (33 * (int) floor($days / 12053));
    $days %= 12053;
    $jy += 4 * (int) floor($days / 1461);
    $days %= 1461;

    if ($days > 365) {
        $jy += (int) floor(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }

    if ($days < 186) {
        $jm = 1 + (int) floor($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int) floor(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }

    return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
}

function clinic_core_format_jalali_date($date) {
    if (!clinic_core_validate_change_date($date)) {
        return '—';
    }

    $parts = explode('-', $date);
    $jalali = clinic_core_gregorian_to_jalali((int) $parts[0], (int) $parts[1], (int) $parts[2]);

    return strtr($jalali, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

/**
 * تبدیل بازه‌های زمانی متنی به آرایه
 * نمونه:
 * 09:00-13:00
 * 14:00-18:00
 */
function clinic_core_parse_change_intervals($value) {

    $lines = preg_split('/\r\n|\r|\n/', trim((string) $value));
    $intervals = [];

    foreach ($lines as $line) {

        $line = trim($line);

        if ($line === '') {
            continue;
        }

        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)\s*-\s*([01]\d|2[0-3]):([0-5]\d)$/', $line, $matches)) {
            return new WP_Error(
                'invalid_interval',
                'فرمت یکی از بازه‌های زمانی صحیح نیست. نمونه صحیح: 09:00-13:00'
            );
        }

        $start = $matches[1] . ':' . $matches[2];
        $end   = $matches[3] . ':' . $matches[4];

        if ($start >= $end) {
            return new WP_Error(
                'invalid_interval_order',
                'ساعت پایان هر بازه باید بعد از ساعت شروع باشد.'
            );
        }

        $intervals[] = [
            'start' => $start,
            'end'   => $end,
        ];
    }

    if (empty($intervals)) {
        return new WP_Error(
            'empty_intervals',
            'حداقل یک بازه حضور وارد کنید.'
        );
    }

    usort($intervals, function ($a, $b) {
        return strcmp($a['start'], $b['start']);
    });

    for ($i = 1; $i < count($intervals); $i++) {

        if ($intervals[$i]['start'] < $intervals[$i - 1]['end']) {
            return new WP_Error(
                'overlapping_intervals',
                'بازه‌های زمانی واردشده با یکدیگر تداخل دارند.'
            );
        }
    }

    return $intervals;
}

/**
 * تاریخ‌هایی که هر تغییر روی آن‌ها اثر می‌گذارد
 */
function clinic_core_change_affected_dates($change) {

    $dates = [];

    if (!empty($change['source_date'])) {
        $dates[] = $change['source_date'];
    }

    if (
        ($change['type'] ?? '') === 'move' &&
        !empty($change['target_date'])
    ) {
        $dates[] = $change['target_date'];
    }

    return array_unique($dates);
}

/**
 * بررسی تداخل تغییرات یک پزشک
 */
function clinic_core_check_change_conflict($new_change, $changes, $exclude_id = '') {

    $new_dates = clinic_core_change_affected_dates($new_change);

    foreach ($changes as $existing) {

        if (!empty($exclude_id) && ($existing['id'] ?? '') === $exclude_id) {
            continue;
        }

        if (
            (int) ($existing['doctor_id'] ?? 0) !==
            (int) $new_change['doctor_id']
        ) {
            continue;
        }

        $existing_dates = clinic_core_change_affected_dates($existing);

        if (array_intersect($new_dates, $existing_dates)) {
            return new WP_Error(
                'change_conflict',
                'برای این پزشک در یکی از تاریخ‌های انتخاب‌شده، تغییر دیگری ثبت شده است.'
            );
        }
    }

    return true;
}

/**
 * دریافت تغییر مؤثر یک پزشک در یک تاریخ
 *
 * خروجی:
 * cancel   = لغو حضور
 * override = جایگزینی بازه‌های حضور
 * null     = بدون تغییر
 */
function clinic_core_get_doctor_change_for_date($doctor_id, $date) {

    if (!clinic_core_validate_change_date($date)) {
        return null;
    }

    $changes = clinic_core_get_doctor_changes();

    foreach ($changes as $change) {

        if ((int) ($change['doctor_id'] ?? 0) !== (int) $doctor_id) {
            continue;
        }

        $type = $change['type'] ?? '';

        if (($change['source_date'] ?? '') === $date) {

            if ($type === 'cancel' || $type === 'move') {
                return [
                    'action' => 'cancel',
                    'change' => $change,
                ];
            }

            if ($type === 'time') {
                return [
                    'action' => 'override',
                    'intervals' => $change['intervals'] ?? [],
                    'change' => $change,
                ];
            }
        }

        if (
            $type === 'move' &&
            ($change['target_date'] ?? '') === $date
        ) {
            return [
                'action' => 'override',
                'intervals' => $change['intervals'] ?? [],
                'change' => $change,
            ];
        }
    }

    return null;
}

/**
 * دریافت بازه‌های حضور مؤثر پزشک در یک تاریخ؛
 * برنامه هفتگی و تمام تغییرات ثبت‌شده قبلی در نظر گرفته می‌شوند.
 */
function clinic_core_get_doctor_effective_intervals($doctor_id, $date, $exclude_change_id = '') {

    if (!clinic_core_validate_change_date($date)) {
        return [];
    }

    $weekday_map = [
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
        7 => 'sunday',
    ];

    $date_object = new DateTimeImmutable($date, wp_timezone());
    $weekday = $weekday_map[(int) $date_object->format('N')];

    $weekly_schedule = get_post_meta(
        $doctor_id,
        '_clinic_doctor_weekly_schedule',
        true
    );

    $intervals = [];

    if (is_array($weekly_schedule)) {
        foreach ($weekly_schedule as $row) {
            if (($row['day'] ?? '') === $weekday) {
                $intervals[] = [
                    'start' => $row['start'] ?? '',
                    'end'   => $row['end'] ?? '',
                ];
            }
        }
    }

    foreach (clinic_core_get_doctor_changes() as $change) {

        if (
            $exclude_change_id !== '' &&
            ($change['id'] ?? '') === $exclude_change_id
        ) {
            continue;
        }

        if ((int) ($change['doctor_id'] ?? 0) !== (int) $doctor_id) {
            continue;
        }

        $type = $change['type'] ?? '';

        if (($change['source_date'] ?? '') === $date) {

            if ($type === 'cancel' || $type === 'move') {
                $intervals = [];
            } elseif ($type === 'time') {
                $intervals = is_array($change['intervals'] ?? null)
                    ? $change['intervals']
                    : [];
            }
        }

        if (
            $type === 'move' &&
            ($change['target_date'] ?? '') === $date
        ) {
            $intervals = is_array($change['intervals'] ?? null)
                ? $change['intervals']
                : [];
        }
    }

    return $intervals;
}

/**
 * ساخت فهرست تاریخ‌های مجاز برای تاریخ مبدأ تقویم شمسی.
 */
function clinic_core_get_doctor_source_available_dates($doctor_id, $exclude_change_id = '') {

    $available = [];
    $start = new DateTimeImmutable(
        (wp_date('Y') - 1) . '-01-01',
        wp_timezone()
    );
    $end = new DateTimeImmutable(
        (wp_date('Y') + 5) . '-12-31',
        wp_timezone()
    );

    $period = new DatePeriod(
        $start,
        new DateInterval('P1D'),
        $end->modify('+1 day')
    );

    foreach ($period as $date) {
        $iso_date = $date->format('Y-m-d');

        if (!empty(clinic_core_get_doctor_effective_intervals(
            $doctor_id,
            $iso_date,
            $exclude_change_id
        ))) {
            $parts = explode('-', $iso_date);
            $available[] = clinic_core_gregorian_to_jalali(
                (int) $parts[0],
                (int) $parts[1],
                (int) $parts[2]
            );
        }
    }

    return $available;
}

/**
 * صفحه مدیریت تغییرات برنامه پزشکان
 */
function clinic_core_doctor_changes_page() {

    if (!current_user_can('manage_options')) {
        return;
    }

    $changes = clinic_core_get_doctor_changes();
    $message = '';
    $message_type = 'success';

    /*
     * حذف تغییر
     */
    if (
        isset($_POST['clinic_core_delete_change']) &&
        check_admin_referer('clinic_core_delete_change_action')
    ) {

        $delete_id = sanitize_text_field(
            wp_unslash($_POST['change_id'] ?? '')
        );

        $changes = array_values(array_filter($changes, function ($item) use ($delete_id) {
            return ($item['id'] ?? '') !== $delete_id;
        }));

        update_option('clinic_core_doctor_changes', $changes);

        $message = 'تغییر برنامه با موفقیت حذف شد.';
    }

    /*
     * ثبت یا ویرایش تغییر
     */
    if (
        isset($_POST['clinic_core_save_change']) &&
        check_admin_referer('clinic_core_save_change_action')
    ) {

        $edit_id = sanitize_text_field(
            wp_unslash($_POST['change_id'] ?? '')
        );

        $type = sanitize_key(
            wp_unslash($_POST['change_type'] ?? '')
        );

        $doctor_id = absint($_POST['doctor_id'] ?? 0);

        $source_date = sanitize_text_field(
            wp_unslash($_POST['source_date'] ?? '')
        );

        $target_date = sanitize_text_field(
            wp_unslash($_POST['target_date'] ?? '')
        );

        $description = sanitize_textarea_field(
            wp_unslash($_POST['description'] ?? '')
        );

        $allowed_types = ['cancel', 'time', 'move'];

        $error = '';

        if (!in_array($type, $allowed_types, true)) {
            $error = 'نوع تغییر انتخاب‌شده معتبر نیست.';
        } elseif (get_post_type($doctor_id) !== 'clinic_doctor') {
            $error = 'پزشک انتخاب‌شده معتبر نیست.';
        } elseif (!clinic_core_validate_change_date($source_date)) {
            $error = 'تاریخ اصلی معتبر نیست.';
        }

        if (!$error && $type === 'move') {

            if (!clinic_core_validate_change_date($target_date)) {
                $error = 'تاریخ مقصد معتبر نیست.';
            } elseif ($source_date === $target_date) {
                $error = 'تاریخ مبدأ و مقصد نمی‌توانند یکسان باشند.';
            }
        }

        if (!$error && !empty($doctor_id)) {
            $effective_source = clinic_core_get_doctor_effective_intervals(
                $doctor_id,
                $source_date,
                $edit_id
            );

            if (empty($effective_source)) {
                $error = 'این پزشک در تاریخ مبدأ برنامه حضوری ندارد؛ فقط تاریخ‌های دارای برنامه قابل انتخاب هستند.';
            }
        }

        if (!$error && $type === 'move') {
            $effective_target = clinic_core_get_doctor_effective_intervals(
                $doctor_id,
                $target_date,
                $edit_id
            );

            if (!empty($effective_target)) {
                $error = 'پزشک در تاریخ مقصد از قبل برنامه حضور دارد. ابتدا تداخل برنامه را برطرف کنید.';
            }
        }

        $intervals = [];

        if (!$error && in_array($type, ['time', 'move'], true)) {

            $interval_text = wp_unslash(
                $_POST['intervals'] ?? ''
            );

            $parsed = clinic_core_parse_change_intervals($interval_text);

            if (is_wp_error($parsed)) {
                $error = $parsed->get_error_message();
            } else {
                $intervals = $parsed;
            }
        }

        if (!$error) {

            $new_change = [
                'id'          => $edit_id ?: wp_generate_uuid4(),
                'type'        => $type,
                'doctor_id'   => $doctor_id,
                'source_date' => $source_date,
                'target_date' => $type === 'move' ? $target_date : '',
                'intervals'   => $intervals,
                'description' => $description,
                'created_at'  => current_time('mysql'),
            ];

            $conflict = clinic_core_check_change_conflict(
                $new_change,
                $changes,
                $edit_id
            );

            if (is_wp_error($conflict)) {
                $error = $conflict->get_error_message();
            }
        }

        if ($error) {

            $message = $error;
            $message_type = 'error';

        } else {

            $found = false;

            foreach ($changes as $index => $item) {

                if (($item['id'] ?? '') === $edit_id && $edit_id !== '') {

                    $new_change['created_at'] = $item['created_at'] ?? current_time('mysql');

                    $changes[$index] = $new_change;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $changes[] = $new_change;
            }

            update_option('clinic_core_doctor_changes', array_values($changes));

            $changes = clinic_core_get_doctor_changes();

            $message = $found
                ? 'تغییر برنامه با موفقیت ویرایش شد.'
                : 'تغییر برنامه با موفقیت ثبت شد.';
        }
    }

    /*
     * دریافت اطلاعات رکورد برای ویرایش
     */
    $edit_id = sanitize_text_field(
        wp_unslash($_GET['edit'] ?? '')
    );

    $editing = null;

    if ($edit_id) {
        foreach ($changes as $item) {
            if (($item['id'] ?? '') === $edit_id) {
                $editing = $item;
                break;
            }
        }
    }

    $selected_type = $editing['type'] ?? 'cancel';
    $selected_doctor = $editing
        ? (int) ($editing['doctor_id'] ?? 0)
        : absint($_GET['doctor_id'] ?? 0);

    $selected_source = $editing['source_date'] ?? '';
    $selected_target = $editing['target_date'] ?? '';

    $selected_description = $editing['description'] ?? '';

    $selected_intervals = !empty($editing['intervals']) && is_array($editing['intervals'])
        ? array_values($editing['intervals'])
        : [];

    $doctors = get_posts([
        'post_type' => 'clinic_doctor',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    ?>

    <div class="wrap" dir="rtl">

        <h1>مدیریت تغییرات برنامه پزشکان</h1>

        <p>
            در این بخش می‌توانید لغو حضور، تغییر ساعت یا جابه‌جایی برنامه پزشکان را ثبت کنید.
        </p>

        <?php if ($message) : ?>

            <div class="notice notice-<?php echo esc_attr($message_type); ?> is-dismissible">
                <p><?php echo esc_html($message); ?></p>
            </div>

        <?php endif; ?>

        <style>
            .clinic-change-box {
                background: #fff;
                border: 1px solid #dcdcde;
                border-radius: 8px;
                padding: 22px;
                margin: 20px 0;
                max-width: 900px;
            }

            .clinic-change-box h2 {
                margin-top: 0;
            }

            .clinic-change-field {
                margin-bottom: 18px;
            }

            .clinic-change-field label {
                display: block;
                font-weight: 600;
                margin-bottom: 7px;
            }

            .clinic-change-field input,
            .clinic-change-field select,
            .clinic-change-field textarea {
                width: 100%;
                max-width: 500px;
            }

            .clinic-change-field textarea {
                min-height: 90px;
            }

            .clinic-interval-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
                max-width: 700px;
                padding: 12px;
                margin: 10px 0;
                background: #f6f7f7;
                border: 1px solid #dcdcde;
                border-radius: 6px;
            }

            .clinic-interval-row select {
                width: 78px;
                max-width: 78px;
                direction: ltr;
            }

            .clinic-interval-row .clinic-time-group {
                display: flex;
                align-items: center;
                gap: 5px;
            }

            .clinic-interval-row .clinic-time-label {
                font-size: 12px;
                color: #50575e;
                min-width: 35px;
            }

            .clinic-interval-row .clinic-remove-interval {
                margin-right: auto;
            }

            .clinic-change-help {
                color: #646970;
                font-size: 12px;
                margin-top: 5px;
            }

            .clinic-change-table {
                background: #fff;
                border: 1px solid #dcdcde;
                margin-top: 20px;
            }

            .clinic-change-table td,
            .clinic-change-table th {
                vertical-align: middle;
            }

            .clinic-change-type {
                display: inline-block;
                padding: 4px 9px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 600;
            }

            .clinic-change-cancel {
                background: #fce8e6;
                color: #b42318;
            }

            .clinic-change-time {
                background: #e8f1fc;
                color: #175ea8;
            }

            .clinic-change-move {
                background: #e6f4ea;
                color: #137333;
            }

            .clinic-change-actions {
                display: flex;
                gap: 8px;
                align-items: center;
            }
        </style>

        <div class="clinic-change-box">

            <h2>
                <?php echo $editing ? 'ویرایش تغییر برنامه' : 'ثبت تغییر جدید'; ?>
            </h2>

            <form method="post">

                <?php wp_nonce_field('clinic_core_save_change_action'); ?>

                <input
                    type="hidden"
                    name="change_id"
                    value="<?php echo esc_attr($editing['id'] ?? ''); ?>"
                >

                <div class="clinic-change-field">

                    <label for="change_type">نوع تغییر</label>

                    <select name="change_type" id="change_type">

                        <option value="cancel" <?php selected($selected_type, 'cancel'); ?>>
                            لغو حضور پزشک
                        </option>

                        <option value="time" <?php selected($selected_type, 'time'); ?>>
                            تغییر ساعت حضور
                        </option>

                        <option value="move" <?php selected($selected_type, 'move'); ?>>
                            جابه‌جایی روز حضور
                        </option>

                    </select>

                </div>

                <div class="clinic-change-field">

                    <label for="doctor_id">انتخاب پزشک</label>

                    <select name="doctor_id" id="doctor_id" required>

                        <option value="">انتخاب پزشک</option>

                        <?php foreach ($doctors as $doctor) : ?>

                            <option
                                value="<?php echo esc_attr($doctor->ID); ?>"
                                <?php selected($selected_doctor, $doctor->ID); ?>
                            >
                                <?php echo esc_html($doctor->post_title); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="clinic-change-field">

                    <label for="source_date" id="source_date_label">
                        تاریخ موردنظر
                    </label>

                    <input type="hidden" name="source_date" id="source_date"
                        value="<?php echo esc_attr($selected_source); ?>">
                    <input type="text" id="source_date_display" class="regular-text"
                        value="" placeholder="انتخاب تاریخ شمسی" autocomplete="off" required>

                </div>

                <div
                    class="clinic-change-field"
                    id="target_date_field"
                    style="display:none;"
                >

                    <label for="target_date">تاریخ جایگزین</label>

                    <input type="hidden" name="target_date" id="target_date"
                        value="<?php echo esc_attr($selected_target); ?>">
                    <input type="text" id="target_date_display" class="regular-text"
                        value="" placeholder="انتخاب تاریخ شمسی" autocomplete="off">

                </div>

                <div
                    class="clinic-change-field"
                    id="intervals_field"
                    style="display:none;"
                >

                    <label>بازه‌های حضور جدید</label>

                    <div id="clinic-intervals-list"></div>

                    <button type="button" class="button" id="clinic-add-interval">
                        افزودن بازه زمانی
                    </button>

                    <textarea name="intervals" id="intervals" hidden></textarea>

                    <p class="clinic-change-help">
                        برای هر بازه، ساعت و دقیقه شروع و پایان را جداگانه انتخاب کنید.
                    </p>

                </div>

                <div class="clinic-change-field">

                    <label for="description">
                        توضیحات و متن اطلاعیه
                    </label>

                    <textarea
                        name="description"
                        id="description"
                        placeholder="مثلاً به دلیل برنامه کاری پزشک..."
                    ><?php echo esc_textarea($selected_description); ?></textarea>

                    <p class="clinic-change-help">
                        این توضیح می‌تواند برای اطلاع‌رسانی به مراجعه‌کنندگان استفاده شود.
                    </p>

                </div>

                <button
                    type="submit"
                    name="clinic_core_save_change"
                    class="button button-primary"
                >
                    <?php echo $editing ? 'ذخیره تغییرات' : 'ثبت تغییر برنامه'; ?>
                </button>

                <?php if ($editing) : ?>

                    <a
                        href="<?php echo esc_url(admin_url('admin.php?page=clinic-core-doctor-changes')); ?>"
                        class="button"
                    >
                        انصراف از ویرایش
                    </a>

                <?php endif; ?>

            </form>

        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const allowedSourceDates = <?php
                echo wp_json_encode(
                    clinic_core_get_doctor_source_available_dates(
                        $selected_doctor,
                        $editing['id'] ?? ''
                    )
                );
            ?>;

            // تقویم شمسی فعلی حفظ می‌شود؛ روزهای فاقد برنامه پزشک در تاریخ مبدأ غیرفعال می‌شوند.
            if (
                window.AzarDatepicker &&
                window.AzarDatepicker.prototype &&
                !window.AzarDatepicker.prototype._clinicSourceDateFilter
            ) {
                const originalRenderDaysGrid = window.AzarDatepicker.prototype._renderDaysGrid;
                window.AzarDatepicker.prototype._renderDaysGrid = function () {
                    originalRenderDaysGrid.call(this);

                    if (!this.inputEl || this.inputEl.id !== 'source_date_display') {
                        return;
                    }

                    const allowed = new Set(allowedSourceDates);
                    this._containerEl.querySelectorAll('.azar-day-cell:not(.azar-outside)').forEach(function (cell) {
                        const year = String(cell.getAttribute('data-year')).padStart(4, '0');
                        const month = String(cell.getAttribute('data-month')).padStart(2, '0');
                        const day = String(cell.getAttribute('data-day')).padStart(2, '0');
                        const key = year + '/' + month + '/' + day;

                        if (!allowed.has(key)) {
                            cell.classList.add('azar-disabled');
                            cell.setAttribute('aria-disabled', 'true');
                            cell.setAttribute('tabindex', '-1');
                        }
                    });
                };
                window.AzarDatepicker.prototype._clinicSourceDateFilter = true;
            }

            const type = document.getElementById('change_type');
            const target = document.getElementById('target_date_field');
            const intervals = document.getElementById('intervals_field');
            const sourceLabel = document.getElementById('source_date_label');
            const sourceInput = document.getElementById('source_date');
            const targetInput = document.getElementById('target_date');
            const sourceDisplay = document.getElementById('source_date_display');
            const targetDisplay = document.getElementById('target_date_display');
            const intervalsInput = document.getElementById('intervals');
            const intervalsList = document.getElementById('clinic-intervals-list');
            const addIntervalButton = document.getElementById('clinic-add-interval');
            const initialIntervals = <?php echo wp_json_encode($selected_intervals); ?>;

            function updateChangeFields() {
                const value = type.value;
                target.style.display = value === 'move' ? 'block' : 'none';
                intervals.style.display = (value === 'time' || value === 'move') ? 'block' : 'none';
                sourceLabel.textContent = value === 'move' ? 'تاریخ اصلی حضور' : 'تاریخ موردنظر';
                targetDisplay.required = value === 'move';
            }

            function makeTimeSelect(kind, max, selected) {
                const select = document.createElement('select');
                select.className = 'clinic-time-select';
                select.dataset.kind = kind;
                select.setAttribute('aria-label', kind);

                for (let i = 0; i <= max; i++) {
                    const option = document.createElement('option');
                    const value = String(i).padStart(2, '0');
                    option.value = value;
                    option.textContent = value;
                    if (value === selected) option.selected = true;
                    select.appendChild(option);
                }
                return select;
            }

            function addIntervalRow(start = '09:00', end = '13:00') {
                const row = document.createElement('div');
                row.className = 'clinic-interval-row';

                const startParts = start.split(':');
                const endParts = end.split(':');

                const startGroup = document.createElement('div');
                startGroup.className = 'clinic-time-group';
                const startLabel = document.createElement('span');
                startLabel.className = 'clinic-time-label';
                startLabel.textContent = 'شروع';
                startGroup.appendChild(startLabel);
                startGroup.appendChild(makeTimeSelect('ساعت شروع', 23, startParts[0] || '09'));
                startGroup.appendChild(document.createTextNode(':'));
                startGroup.appendChild(makeTimeSelect('دقیقه شروع', 59, startParts[1] || '00'));

                const endGroup = document.createElement('div');
                endGroup.className = 'clinic-time-group';
                const endLabel = document.createElement('span');
                endLabel.className = 'clinic-time-label';
                endLabel.textContent = 'پایان';
                endGroup.appendChild(endLabel);
                endGroup.appendChild(makeTimeSelect('ساعت پایان', 23, endParts[0] || '13'));
                endGroup.appendChild(document.createTextNode(':'));
                endGroup.appendChild(makeTimeSelect('دقیقه پایان', 59, endParts[1] || '00'));

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'button clinic-remove-interval';
                removeButton.textContent = 'حذف بازه';
                removeButton.addEventListener('click', function () {
                    row.remove();
                    if (!intervalsList.children.length) addIntervalRow();
                    syncIntervals();
                });

                row.appendChild(startGroup);
                row.appendChild(endGroup);
                row.appendChild(removeButton);
                intervalsList.appendChild(row);
                row.querySelectorAll('select').forEach(function (select) {
                    select.addEventListener('change', syncIntervals);
                });
                syncIntervals();
            }

            function syncIntervals() {
                const lines = [];
                intervalsList.querySelectorAll('.clinic-interval-row').forEach(function (row) {
                    const values = {};
                    row.querySelectorAll('select').forEach(function (select) {
                        values[select.dataset.kind] = select.value;
                    });
                    lines.push(
                        values['ساعت شروع'] + ':' + values['دقیقه شروع'] + '-' +
                        values['ساعت پایان'] + ':' + values['دقیقه پایان']
                    );
                });
                intervalsInput.value = lines.join('\n');
            }

            if (addIntervalButton) {
                addIntervalButton.addEventListener('click', function () {
                    addIntervalRow('09:00', '13:00');
                });
            }

            if (Array.isArray(initialIntervals) && initialIntervals.length) {
                initialIntervals.forEach(function (item) {
                    addIntervalRow(item.start || '09:00', item.end || '13:00');
                });
            } else {
                addIntervalRow();
            }

            function toPersianDigits(value) {
                return String(value).replace(/[0-9]/g, function (digit) {
                    return '۰۱۲۳۴۵۶۷۸۹'[Number(digit)];
                });
            }

            function toGregorianISO(date) {
                return date.getFullYear() + '-' +
                    String(date.getMonth() + 1).padStart(2, '0') + '-' +
                    String(date.getDate()).padStart(2, '0');
            }

            function initializeExistingDate(picker, isoDate, displayInput) {
                if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return;

                const parts = isoDate.split('-').map(Number);
                const date = new Date(parts[0], parts[1] - 1, parts[2], 12, 0, 0);

                try {
                    const formatter = new Intl.DateTimeFormat(
                        'en-US-u-ca-persian-nu-latn',
                        { year: 'numeric', month: '2-digit', day: '2-digit' }
                    );
                    const dateParts = {};
                    formatter.formatToParts(date).forEach(function (part) {
                        if (part.type !== 'literal') dateParts[part.type] = part.value;
                    });

                    const jalaliDate = dateParts.year + '/' +
                        String(dateParts.month).padStart(2, '0') + '/' +
                        String(dateParts.day).padStart(2, '0');

                    picker.setValueFromString(jalaliDate);
                    displayInput.value = toPersianDigits(displayInput.value);
                } catch (error) {
                    console.error('خطا در تبدیل تاریخ برای نمایش شمسی:', error);
                }
            }

            function createPersianPicker(displayInput, hiddenInput) {
                if (!displayInput || !hiddenInput || typeof window.AzarDatepicker !== 'function') {
                    return null;
                }

                return new window.AzarDatepicker({
                    selector: displayInput,
                    calendar: 'jalali',
                    mode: 'date',
                    inputFormat: 'YYYY/MM/DD',
                    outputFormat: 'YYYY/MM/DD',
                    placeholder: 'انتخاب تاریخ شمسی',
                    rtl: true,
                    showCalendarToggle: false,
                    onSelect: function (data) {
                        hiddenInput.value = toGregorianISO(data.nativeDate);
                        displayInput.value = toPersianDigits(displayInput.value);
                    },
                    onClear: function () {
                        hiddenInput.value = '';
                        displayInput.value = '';
                    }
                });
            }

            type.addEventListener('change', updateChangeFields);
            updateChangeFields();

            const doctorSelect = document.getElementById('doctor_id');
            if (doctorSelect && !<?php echo $editing ? 'true' : 'false'; ?>) {
                doctorSelect.addEventListener('change', function () {
                    const url = new URL(window.location.href);
                    if (doctorSelect.value) {
                        url.searchParams.set('doctor_id', doctorSelect.value);
                    } else {
                        url.searchParams.delete('doctor_id');
                    }
                    window.location.href = url.toString();
                });
            }

            const sourcePicker = createPersianPicker(sourceDisplay, sourceInput);
            const targetPicker = createPersianPicker(targetDisplay, targetInput);

            if (sourcePicker) initializeExistingDate(sourcePicker, sourceInput.value, sourceDisplay);
            if (targetPicker) initializeExistingDate(targetPicker, targetInput.value, targetDisplay);

            const form = sourceInput.closest('form');
            if (form) {
                form.addEventListener('submit', function (event) {
                    syncIntervals();
                    if (
                        !sourceInput.value ||
                        (type.value === 'move' && !targetInput.value)
                    ) {
                        event.preventDefault();
                        alert('لطفاً تاریخ موردنظر را از تقویم شمسی انتخاب کنید.');
                        return;
                    }

                    const sourceParts = sourceInput.value.split('-');
                    const sourceDate = new Date(
                        Number(sourceParts[0]),
                        Number(sourceParts[1]) - 1,
                        Number(sourceParts[2]),
                        12
                    );
                    const sourceFormatter = new Intl.DateTimeFormat(
                        'en-US-u-ca-persian-nu-latn',
                        { year: 'numeric', month: '2-digit', day: '2-digit' }
                    );
                    const sourceValues = {};
                    sourceFormatter.formatToParts(sourceDate).forEach(function (part) {
                        if (part.type !== 'literal') sourceValues[part.type] = part.value;
                    });
                    const sourceKey = sourceValues.year + '/' +
                        String(sourceValues.month).padStart(2, '0') + '/' +
                        String(sourceValues.day).padStart(2, '0');

                    if (!allowedSourceDates.includes(sourceKey)) {
                        event.preventDefault();
                        alert('این پزشک در تاریخ انتخاب‌شده برنامه حضور ندارد. لطفاً یکی از روزهای فعال تقویم را انتخاب کنید.');
                    }
                });
            }
        });
        </script>

        <h2>فهرست تغییرات ثبت‌شده</h2>

        <table class="widefat striped clinic-change-table">

            <thead>
                <tr>
                    <th>پزشک</th>
                    <th>نوع تغییر</th>
                    <th>تاریخ</th>
                    <th>توضیحات</th>
                    <th>عملیات</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($changes)) : ?>

                <tr>
                    <td colspan="5">
                        هنوز تغییری ثبت نشده است.
                    </td>
                </tr>

            <?php else : ?>

                <?php
                usort($changes, function ($a, $b) {
                    return strcmp(
                        $a['source_date'] ?? '',
                        $b['source_date'] ?? ''
                    );
                });
                ?>

                <?php foreach ($changes as $change) : ?>

                    <?php
                    $doctor_title = get_the_title(
                        (int) ($change['doctor_id'] ?? 0)
                    );

                    $type_labels = [
                        'cancel' => 'لغو حضور',
                        'time'   => 'تغییر ساعت',
                        'move'   => 'جابه‌جایی روز',
                    ];

                    $type_classes = [
                        'cancel' => 'clinic-change-cancel',
                        'time'   => 'clinic-change-time',
                        'move'   => 'clinic-change-move',
                    ];

                    $change_type = $change['type'] ?? 'cancel';
                    ?>

                    <tr>

                        <td>
                            <?php echo esc_html($doctor_title ?: 'پزشک حذف‌شده'); ?>
                        </td>

                        <td>
                            <span class="clinic-change-type <?php
                                echo esc_attr($type_classes[$change_type] ?? '');
                            ?>">
                                <?php echo esc_html($type_labels[$change_type] ?? 'نامشخص'); ?>
                            </span>
                        </td>

                        <td>

                            <?php echo esc_html(clinic_core_format_jalali_date($change['source_date'] ?? '')); ?>

                            <?php if ($change_type === 'move') : ?>

                                <br>
                                <strong>مقصد:</strong>
                                <?php echo esc_html(clinic_core_format_jalali_date($change['target_date'] ?? '')); ?>

                            <?php endif; ?>

                        </td>

                        <td>
                            <?php echo esc_html($change['description'] ?? '—'); ?>
                        </td>

                        <td>

                            <div class="clinic-change-actions">

                                <a
                                    class="button button-small"
                                    href="<?php echo esc_url(
                                        add_query_arg(
                                            [
                                                'page' => 'clinic-core-doctor-changes',
                                                'edit' => $change['id'],
                                            ],
                                            admin_url('admin.php')
                                        )
                                    ); ?>"
                                >
                                    ویرایش
                                </a>

                                <form method="post" onsubmit="return confirm('از حذف این تغییر مطمئن هستید؟');">

                                    <?php wp_nonce_field('clinic_core_delete_change_action'); ?>

                                    <input
                                        type="hidden"
                                        name="change_id"
                                        value="<?php echo esc_attr($change['id']); ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="clinic_core_delete_change"
                                        class="button button-small"
                                    >
                                        حذف
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

    <?php
}
