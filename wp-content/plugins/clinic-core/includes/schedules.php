
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * روزهای هفته
 */
function clinic_core_schedule_days() {
    return [
        'saturday'  => 'شنبه',
        'sunday'    => 'یکشنبه',
        'monday'    => 'دوشنبه',
        'tuesday'   => 'سه‌شنبه',
        'wednesday' => 'چهارشنبه',
        'thursday'  => 'پنجشنبه',
        'friday'    => 'جمعه',
    ];
}

/**
 * ساخت منوی کشویی ساعت یا دقیقه
 */
function clinic_core_schedule_time_part_select($name, $selected, $type) {
    $selected = (string) $selected;

    if ($type === 'hour') {
        $start = 0;
        $end   = 23;
        $label = 'ساعت';
    } else {
        $start = 0;
        $end   = 59;
        $label = 'دقیقه';
    }

    echo '<select name="' . esc_attr($name) . '" class="clinic-time-select" required>';
    echo '<option value=""> ' . esc_html($label) . ' </option>';

    for ($i = $start; $i <= $end; $i++) {
        $value = sprintf('%02d', $i);

        printf(
            '<option value="%1$s" %2$s>%1$s</option>',
            esc_attr($value),
            selected($selected, $value, false)
        );
    }

    echo '</select>';
}

/**
 * نمایش ساعت با دو منوی جداگانه
 */
function clinic_core_schedule_render_time_fields($index, $type, $time = '') {
    $hour   = '';
    $minute = '';

    if (is_string($time) && preg_match('/^([0-2][0-9]):([0-5][0-9])$/', $time, $matches)) {
        $hour   = $matches[1];
        $minute = $matches[2];
    }

    echo '<div class="clinic-time-fields">';

    clinic_core_schedule_time_part_select(
        "schedule[{$index}][{$type}_hour]",
        $hour,
        'hour'
    );

    clinic_core_schedule_time_part_select(
        "schedule[{$index}][{$type}_minute]",
        $minute,
        'minute'
    );

    echo '</div>';
}

/**
 * بررسی صحت فرمت ساعت
 */
function clinic_core_is_valid_time($time) {
    return is_string($time) &&
        preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
}

/**
 * صفحه برنامه هفتگی پزشکان
 */
function clinic_core_schedules_page() {

    if (!current_user_can('edit_posts')) {
        wp_die('شما اجازه دسترسی به این صفحه را ندارید.');
    }

    $days = clinic_core_schedule_days();

    $doctors = get_posts([
        'post_type'      => 'clinic_doctor',
        'post_status'    => ['publish', 'draft', 'pending', 'private'],
        'numberposts'    => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);

    $doctor_id = isset($_REQUEST['doctor_id'])
        ? absint($_REQUEST['doctor_id'])
        : 0;

    $message = '';
    $error   = '';

    /*
     * حذف تمام برنامه هفتگی پزشک
     */
    if (
        isset($_POST['clinic_delete_schedule']) &&
        isset($_POST['clinic_delete_nonce']) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['clinic_delete_nonce'])),
            'clinic_core_delete_schedule'
        )
    ) {
        $delete_doctor_id = isset($_POST['doctor_id'])
            ? absint($_POST['doctor_id'])
            : 0;

        if (
            $delete_doctor_id &&
            get_post_type($delete_doctor_id) === 'clinic_doctor' &&
            current_user_can('edit_post', $delete_doctor_id)
        ) {
            delete_post_meta(
                $delete_doctor_id,
                '_clinic_doctor_weekly_schedule'
            );

            $doctor_id = $delete_doctor_id;
            $message = 'تمام برنامه هفتگی این پزشک حذف شد.';
        } else {
            $error = 'امکان حذف برنامه وجود ندارد.';
        }
    }

    /*
     * ذخیره برنامه هفتگی
     */
    if (
        isset($_POST['clinic_save_schedule']) &&
        isset($_POST['clinic_schedule_nonce']) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['clinic_schedule_nonce'])),
            'clinic_core_save_schedule'
        )
    ) {
        $doctor_id = isset($_POST['doctor_id'])
            ? absint($_POST['doctor_id'])
            : 0;

        if (
            !$doctor_id ||
            get_post_type($doctor_id) !== 'clinic_doctor' ||
            !current_user_can('edit_post', $doctor_id)
        ) {
            $error = 'پزشک انتخاب‌شده معتبر نیست.';
        } else {

            $submitted_rows = isset($_POST['schedule']) && is_array($_POST['schedule'])
                ? wp_unslash($_POST['schedule'])
                : [];

            $clean_rows = [];
            $display_rows = [];
            $day_order = array_flip(array_keys($days));

            foreach ($submitted_rows as $row) {

                if (!is_array($row)) {
                    continue;
                }

                $day = isset($row['day'])
                    ? sanitize_key($row['day'])
                    : '';

                $start_hour = isset($row['start_hour'])
                    ? sanitize_text_field($row['start_hour'])
                    : '';

                $start_minute = isset($row['start_minute'])
                    ? sanitize_text_field($row['start_minute'])
                    : '';

                $end_hour = isset($row['end_hour'])
                    ? sanitize_text_field($row['end_hour'])
                    : '';

                $end_minute = isset($row['end_minute'])
                    ? sanitize_text_field($row['end_minute'])
                    : '';

                /*
                 * ردیف کاملاً خالی نادیده گرفته می‌شود.
                 */
                if (
                    $day === '' &&
                    $start_hour === '' &&
                    $start_minute === '' &&
                    $end_hour === '' &&
                    $end_minute === ''
                ) {
                    continue;
                }

                /*
                 * ساخت ساعت شروع و پایان
                 */
                $start = $start_hour . ':' . $start_minute;
                $end   = $end_hour . ':' . $end_minute;

                $display_rows[] = [
                    'day'   => $day,
                    'start' => $start,
                    'end'   => $end,
                ];

                if (!isset($days[$day])) {
                    $error = 'یکی از روزهای انتخاب‌شده معتبر نیست.';
                    break;
                }

                if (
                    !clinic_core_is_valid_time($start) ||
                    !clinic_core_is_valid_time($end)
                ) {
                    $error = 'برای تمام بازه‌ها باید ساعت و دقیقه شروع و پایان را کامل انتخاب کنید.';
                    break;
                }

                if ($start >= $end) {
                    $error = 'ساعت پایان هر بازه باید بعد از ساعت شروع باشد.';
                    break;
                }

                $clean_rows[] = [
                    'day'   => $day,
                    'start' => $start,
                    'end'   => $end,
                ];
            }

            /*
             * مرتب‌سازی بر اساس روز و ساعت شروع
             */
            if (!$error && !empty($clean_rows)) {

                usort($clean_rows, function ($a, $b) use ($day_order) {

                    $day_a = $day_order[$a['day']];
                    $day_b = $day_order[$b['day']];

                    if ($day_a !== $day_b) {
                        return $day_a <=> $day_b;
                    }

                    return strcmp($a['start'], $b['start']);
                });

                /*
                 * بررسی تداخل بازه‌های یک روز
                 */
                $previous_end = [];

                foreach ($clean_rows as $row) {

                    $day = $row['day'];

                    if (
                        isset($previous_end[$day]) &&
                        $row['start'] < $previous_end[$day]
                    ) {
                        $error = 'بازه‌های زمانی یک روز با یکدیگر تداخل دارند. لطفاً ساعت‌ها را بررسی کنید.';
                        break;
                    }

                    $previous_end[$day] = $row['end'];
                }
            }

            /*
             * ذخیره نهایی
             */
            if (!$error) {

                update_post_meta(
                    $doctor_id,
                    '_clinic_doctor_weekly_schedule',
                    $clean_rows
                );

                $message = 'برنامه هفتگی پزشک با موفقیت ذخیره شد.';
            }
        }
    }

    /*
     * دریافت برنامه ذخیره‌شده
     */
    $schedule = [];

    if (
        $doctor_id &&
        get_post_type($doctor_id) === 'clinic_doctor'
    ) {
        $schedule = get_post_meta(
            $doctor_id,
            '_clinic_doctor_weekly_schedule',
            true
        );

        if (!is_array($schedule)) {
            $schedule = [];
        }

        // پیش‌انتخاب روزهای حضور استخراج‌شده از اکسل، تا زمان تکمیل ساعت‌ها.
        if (empty($schedule)) {
            $imported_days = get_post_meta($doctor_id, '_clinic_doctor_imported_attendance_days', true);
            if (is_array($imported_days)) {
                foreach ($imported_days as $day) {
                    $schedule[] = ['day' => sanitize_key($day), 'start' => '', 'end' => ''];
                }
            }
        }
    }

    /*
     * اگر ذخیره با خطا مواجه شده باشد،
     * اطلاعات واردشده دوباره در فرم نمایش داده شود.
     */
    if (!empty($error) && isset($display_rows)) {
        $schedule = $display_rows;
    }

    /*
     * اگر برنامه‌ای وجود نداشت، یک ردیف خالی بساز.
     */
    if (empty($schedule)) {
        $schedule = [
            [
                'day'   => '',
                'start' => '',
                'end'   => '',
            ],
        ];
    }

    ?>

    <div class="wrap clinic-schedules-wrap">

        <h1>برنامه هفتگی پزشکان</h1>

        <p class="description">
            برنامه حضور هفتگی هر پزشک را ثبت کنید. برای هر روز امکان تعریف چند بازه زمانی وجود دارد.
        </p>

        <?php if ($message): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html($message); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="notice notice-error">
                <p><?php echo esc_html($error); ?></p>
            </div>
        <?php endif; ?>

        <?php
        $doctor_specialties = [];
        foreach ($doctors as $doctor_item) {
            $doctor_terms = get_the_terms($doctor_item->ID, 'doctor_specialty');
            if (is_array($doctor_terms)) {
                foreach ($doctor_terms as $doctor_term) {
                    $doctor_specialties[$doctor_term->term_id] = $doctor_term->name;
                }
            }
        }
        asort($doctor_specialties, SORT_LOCALE_STRING);
        ?>

        <div class="clinic-schedule-card clinic-doctor-picker">
            <div class="clinic-doctor-picker-heading">
                <div>
                    <h2>انتخاب پزشک</h2>
                    <p>نام پزشک را جست‌وجو کنید یا فهرست را بر اساس تخصص محدود کنید.</p>
                </div>
                <span class="clinic-doctor-total"><?php echo esc_html(number_format_i18n(count($doctors))); ?> پزشک</span>
            </div>

            <div class="clinic-doctor-filters">
                <label class="clinic-doctor-search-wrap" for="clinic-doctor-search">
                    <span class="dashicons dashicons-search" aria-hidden="true"></span>
                    <input type="search" id="clinic-doctor-search" placeholder="جست‌وجوی نام پزشک..." autocomplete="off">
                </label>
                <select id="clinic-doctor-specialty">
                    <option value="">همه تخصص‌ها</option>
                    <?php foreach ($doctor_specialties as $specialty_id => $specialty_name): ?>
                        <option value="<?php echo esc_attr($specialty_id); ?>"><?php echo esc_html($specialty_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="clinic-doctor-results-meta">
                <span id="clinic-doctor-results-count"><?php echo esc_html(number_format_i18n(count($doctors))); ?> پزشک</span>
                <span>برای مشاهده برنامه، روی نام پزشک کلیک کنید.</span>
            </div>

            <div class="clinic-doctor-list" id="clinic-doctor-list">
                <?php foreach ($doctors as $doctor): ?>
                    <?php
                    $terms = get_the_terms($doctor->ID, 'doctor_specialty');
                    $term_ids = [];
                    $term_names = [];
                    if (is_array($terms)) {
                        foreach ($terms as $term) {
                            $term_ids[] = (string) $term->term_id;
                            $term_names[] = $term->name;
                        }
                    }
                    $has_schedule = (bool) get_post_meta($doctor->ID, '_clinic_doctor_weekly_schedule', true);
                    ?>
                    <a class="clinic-doctor-item<?php echo $doctor_id === (int) $doctor->ID ? ' is-selected' : ''; ?>"
                       href="<?php echo esc_url(add_query_arg(['page' => 'clinic-core-schedules', 'doctor_id' => $doctor->ID], admin_url('admin.php'))); ?>"
                       data-name="<?php echo esc_attr(strtolower($doctor->post_title)); ?>"
                       data-specialties="<?php echo esc_attr(implode(',', $term_ids)); ?>">
                        <span class="clinic-doctor-item-main">
                            <strong><?php echo esc_html($doctor->post_title); ?></strong>
                            <small><?php echo esc_html($term_names ? implode('، ', $term_names) : 'تخصص ثبت نشده'); ?></small>
                        </span>
                        <span class="clinic-doctor-item-status <?php echo $has_schedule ? 'has-schedule' : 'no-schedule'; ?>">
                            <?php echo $has_schedule ? 'برنامه ثبت شده' : 'بدون برنامه'; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="clinic-doctor-no-results" id="clinic-doctor-no-results" hidden>پزشکی با این مشخصات پیدا نشد.</div>
        </div>

        <?php if ($doctor_id && get_post_type($doctor_id) === 'clinic_doctor'): ?>

            <div class="clinic-schedule-card">

                <h2>
                    برنامه حضور:
                    <?php echo esc_html(get_the_title($doctor_id)); ?>
                </h2>

                <form method="post" id="clinic-schedule-form">

                    <input
                        type="hidden"
                        name="doctor_id"
                        value="<?php echo esc_attr($doctor_id); ?>"
                    >

                    <?php
                    wp_nonce_field(
                        'clinic_core_save_schedule',
                        'clinic_schedule_nonce'
                    );
                    ?>

                    <div class="clinic-schedule-table-wrap">

                        <table class="widefat striped clinic-schedule-table">

                            <thead>
                                <tr>
                                    <th>روز هفته</th>
                                    <th>ساعت شروع</th>
                                    <th>ساعت پایان</th>
                                    <th>عملیات</th>
                                </tr>
                            </thead>

                            <tbody id="clinic-schedule-rows">

                                <?php foreach ($schedule as $index => $row): ?>

                                    <tr class="clinic-schedule-row">

                                        <td>
                                            <select
                                                name="schedule[<?php echo esc_attr($index); ?>][day]"
                                                class="clinic-day-select"
                                                required
                                            >
                                                <option value="">انتخاب روز</option>

                                                <?php foreach ($days as $key => $label): ?>

                                                    <option
                                                        value="<?php echo esc_attr($key); ?>"
                                                        <?php selected($row['day'] ?? '', $key); ?>
                                                    >
                                                        <?php echo esc_html($label); ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>
                                        </td>

                                        <td>
                                            <?php
                                            clinic_core_schedule_render_time_fields(
                                                $index,
                                                'start',
                                                $row['start'] ?? ''
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            clinic_core_schedule_render_time_fields(
                                                $index,
                                                'end',
                                                $row['end'] ?? ''
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <button
                                                type="button"
                                                class="button clinic-remove-row"
                                            >
                                                حذف ردیف
                                            </button>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <p>
                        <button
                            type="button"
                            class="button"
                            id="clinic-add-schedule-row"
                        >
                            + افزودن بازه زمانی
                        </button>
                    </p>

                    <hr>

                    <p>
                        <button
                            type="submit"
                            name="clinic_save_schedule"
                            value="1"
                            class="button button-primary button-large"
                        >
                            ذخیره برنامه هفتگی
                        </button>
                    </p>

                </form>

                <form
                    method="post"
                    style="margin-top:20px;"
                    onsubmit="return confirm('تمام برنامه هفتگی این پزشک حذف شود؟');"
                >

                    <input
                        type="hidden"
                        name="doctor_id"
                        value="<?php echo esc_attr($doctor_id); ?>"
                    >

                    <?php
                    wp_nonce_field(
                        'clinic_core_delete_schedule',
                        'clinic_delete_nonce'
                    );
                    ?>

                    <button
                        type="submit"
                        name="clinic_delete_schedule"
                        value="1"
                        class="button button-link-delete"
                    >
                        پاک کردن تمام برنامه این پزشک
                    </button>

                </form>

            </div>

        <?php endif; ?>

    </div>

    <style>
        .clinic-schedules-wrap {
            max-width: 1150px;
        }

        .clinic-schedule-card {
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 8px;
            padding: 22px;
            margin-top: 20px;
        }

        .clinic-schedule-card h2 {
            margin-top: 0;
            margin-bottom: 20px;
        }

        .clinic-doctor-picker-heading{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:18px}
        .clinic-doctor-picker-heading h2{margin:0 0 6px}
        .clinic-doctor-picker-heading p{margin:0;color:#64748b}
        .clinic-doctor-total{padding:6px 12px;background:#eff6ff;color:#1d4ed8;border-radius:20px;font-size:12px;white-space:nowrap}
        .clinic-doctor-filters{display:flex;gap:10px;margin-bottom:14px}
        .clinic-doctor-search-wrap{position:relative;display:flex;align-items:center;flex:1}
        .clinic-doctor-search-wrap .dashicons{position:absolute;right:11px;color:#94a3b8}
        #clinic-doctor-search{width:100%;height:40px;padding:0 38px 0 12px;border:1px solid #cbd5e1;border-radius:7px}
        #clinic-doctor-specialty{min-width:210px;max-width:260px}
        .clinic-doctor-results-meta{display:flex;justify-content:space-between;gap:10px;margin:0 0 10px;color:#64748b;font-size:12px}
        .clinic-doctor-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;max-height:390px;overflow:auto;padding:2px}
        .clinic-doctor-item{display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;padding:12px 14px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;text-decoration:none;transition:border-color .15s,background .15s}
        .clinic-doctor-item:hover{border-color:#93c5fd;background:#f8fbff}
        .clinic-doctor-item.is-selected{border-color:#2271b1;background:#eff6ff;box-shadow:inset 0 0 0 1px #2271b1}
        .clinic-doctor-item-main{display:flex;flex-direction:column;gap:5px;min-width:0}
        .clinic-doctor-item-main strong{color:#1e293b;font-size:13px}
        .clinic-doctor-item-main small{color:#64748b;font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .clinic-doctor-item-status{flex-shrink:0;font-size:10px;white-space:nowrap}
        .clinic-doctor-item-status.has-schedule{color:#16856b}
        .clinic-doctor-item-status.no-schedule{color:#b7791f}
        .clinic-doctor-no-results{padding:22px;text-align:center;color:#64748b;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px}
        @media(max-width:782px){.clinic-doctor-filters{flex-direction:column}.clinic-doctor-filters select{max-width:none;width:100%}.clinic-doctor-list{grid-template-columns:1fr}.clinic-doctor-results-meta{flex-direction:column}.clinic-doctor-picker-heading{align-items:flex-start;flex-direction:column}}

        .clinic-schedule-table-wrap {
            overflow-x: auto;
        }

        .clinic-schedule-table th,
        .clinic-schedule-table td {
            padding: 14px 10px;
            vertical-align: middle;
        }

        .clinic-schedule-table th {
            font-weight: 600;
        }

        .clinic-day-select {
            min-width: 135px;
        }

        .clinic-time-fields {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 190px;
        }

        .clinic-time-select {
            width: 82px;
            min-width: 70px;
            text-align: center;
            direction: ltr;
            font-size: 14px;
        }

        .clinic-remove-row {
            color: #b32d2e !important;
        }

        @media screen and (max-width: 782px) {
            .clinic-schedule-card {
                padding: 12px;
            }

            .clinic-time-fields {
                min-width: 165px;
            }

            .clinic-time-select {
                width: 72px;
            }
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const doctorSearch = document.getElementById('clinic-doctor-search');
        const specialtyFilter = document.getElementById('clinic-doctor-specialty');
        const doctorItems = Array.from(document.querySelectorAll('.clinic-doctor-item'));
        const doctorResultsCount = document.getElementById('clinic-doctor-results-count');
        const doctorNoResults = document.getElementById('clinic-doctor-no-results');

        function filterDoctors() {
            if (!doctorSearch || !specialtyFilter) return;
            const query = doctorSearch.value.trim().toLocaleLowerCase();
            const specialty = specialtyFilter.value;
            let visible = 0;

            doctorItems.forEach(function (item) {
                const matchesName = (item.dataset.name || '').includes(query);
                const specialties = (item.dataset.specialties || '').split(',');
                const matchesSpecialty = !specialty || specialties.includes(specialty);
                const show = matchesName && matchesSpecialty;
                item.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (doctorResultsCount) doctorResultsCount.textContent = visible.toLocaleString('fa-IR') + ' پزشک';
            if (doctorNoResults) doctorNoResults.hidden = visible !== 0;
        }

        if (doctorSearch) doctorSearch.addEventListener('input', filterDoctors);
        if (specialtyFilter) specialtyFilter.addEventListener('change', filterDoctors);

        const rowsContainer = document.getElementById('clinic-schedule-rows');
        const addButton = document.getElementById('clinic-add-schedule-row');

        if (!rowsContainer || !addButton) {
            return;
        }

        /*
         * شماره ردیف بعدی
         */
        function getNextIndex() {
            let maxIndex = -1;

            rowsContainer.querySelectorAll('select[name]').forEach(function (select) {
                const match = select.name.match(/schedule\[(\d+)\]/);

                if (match) {
                    maxIndex = Math.max(maxIndex, parseInt(match[1], 10));
                }
            });

            return maxIndex + 1;
        }

        /*
         * ساخت گزینه‌های ساعت و دقیقه
         */
        function createTimeSelect(name, type, placeholder) {

            const select = document.createElement('select');

            select.name = name;
            select.className = 'clinic-time-select';
            select.required = true;

            const firstOption = document.createElement('option');
            firstOption.value = '';
            firstOption.textContent = placeholder;
            select.appendChild(firstOption);

            const max = type === 'hour' ? 23 : 59;

            for (let i = 0; i <= max; i++) {

                const value = String(i).padStart(2, '0');

                const option = document.createElement('option');
                option.value = value;
                option.textContent = value;

                select.appendChild(option);
            }

            return select;
        }

        /*
         * ایجاد ردیف جدید
         */
        function addScheduleRow() {

            const index = getNextIndex();

            const row = document.createElement('tr');
            row.className = 'clinic-schedule-row';

            /*
             * ستون روز
             */
            const dayCell = document.createElement('td');
            const daySelect = document.createElement('select');

            daySelect.name = 'schedule[' + index + '][day]';
            daySelect.className = 'clinic-day-select';
            daySelect.required = true;

            const days = {
                saturday: 'شنبه',
                sunday: 'یکشنبه',
                monday: 'دوشنبه',
                tuesday: 'سه‌شنبه',
                wednesday: 'چهارشنبه',
                thursday: 'پنجشنبه',
                friday: 'جمعه'
            };

            const dayPlaceholder = document.createElement('option');
            dayPlaceholder.value = '';
            dayPlaceholder.textContent = 'انتخاب روز';
            daySelect.appendChild(dayPlaceholder);

            Object.keys(days).forEach(function (key) {

                const option = document.createElement('option');
                option.value = key;
                option.textContent = days[key];

                daySelect.appendChild(option);
            });

            dayCell.appendChild(daySelect);

            /*
             * ستون ساعت شروع
             */
            const startCell = document.createElement('td');
            const startFields = document.createElement('div');
            startFields.className = 'clinic-time-fields';

            startFields.appendChild(
                createTimeSelect(
                    'schedule[' + index + '][start_hour]',
                    'hour',
                    'ساعت'
                )
            );

            startFields.appendChild(
                createTimeSelect(
                    'schedule[' + index + '][start_minute]',
                    'minute',
                    'دقیقه'
                )
            );

            startCell.appendChild(startFields);

            /*
             * ستون ساعت پایان
             */
            const endCell = document.createElement('td');
            const endFields = document.createElement('div');
            endFields.className = 'clinic-time-fields';

            endFields.appendChild(
                createTimeSelect(
                    'schedule[' + index + '][end_hour]',
                    'hour',
                    'ساعت'
                )
            );

            endFields.appendChild(
                createTimeSelect(
                    'schedule[' + index + '][end_minute]',
                    'minute',
                    'دقیقه'
                )
            );

            endCell.appendChild(endFields);

            /*
             * ستون حذف
             */
            const actionCell = document.createElement('td');

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'button clinic-remove-row';
            removeButton.textContent = 'حذف ردیف';

            actionCell.appendChild(removeButton);

            row.appendChild(dayCell);
            row.appendChild(startCell);
            row.appendChild(endCell);
            row.appendChild(actionCell);

            rowsContainer.appendChild(row);
        }

        /*
         * افزودن بازه
         */
        addButton.addEventListener('click', function () {
            addScheduleRow();
        });

        /*
         * حذف بازه
         */
        rowsContainer.addEventListener('click', function (event) {

            const button = event.target.closest('.clinic-remove-row');

            if (!button) {
                return;
            }

            const row = button.closest('.clinic-schedule-row');

            if (row) {
                row.remove();
            }

            /*
             * همیشه حداقل یک ردیف خالی باقی بماند.
             */
            if (!rowsContainer.querySelector('.clinic-schedule-row')) {
                addScheduleRow();
            }
        });

    });
    </script>

    <?php
}


/*
|--------------------------------------------------------------------------
| Import current clinic schedule from the approved weekly timetable image
|--------------------------------------------------------------------------
| This is a one-time import. It creates only missing doctors, matches existing
| records by normalized title, updates their specialty and weekly schedule,
| and leaves doctors not shown in the timetable untouched.
*/
function clinic_core_import_current_weekly_timetable() {
    if (!current_user_can('manage_options') || get_option('clinic_core_current_timetable_2026_12_imported')) {
        return;
    }

    $records = [
        [
            'title' => 'آقای دکتر حیدری',
            'specialty' => 'متخصص ارتوپدی',
            'schedule' => [
                'saturday' => [['09:00', '13:00'], ['14:00', '15:00']],
                'wednesday' => [['09:00', '13:00'], ['14:00', '15:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر اکبری',
            'specialty' => 'سونوگرافی',
            'schedule' => [
                'saturday' => [['08:00', '14:00']],
                'sunday' => [['08:00', '14:00']],
                'tuesday' => [['08:00', '14:00']],
                'wednesday' => [['08:00', '14:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر قیطاسی',
            'specialty' => 'متخصص اطفال',
            'schedule' => [
                'saturday' => [['13:00', '15:00']],
                'sunday' => [['13:00', '15:00']],
                'monday' => [['10:00', '12:00']],
                'tuesday' => [['13:00', '15:00']],
                'wednesday' => [['13:00', '15:00']],
            ],
        ],
        [
            'title' => 'خانم مروت',
            'specialty' => 'کارشناس مامایی',
            'schedule' => [
                'saturday' => [['13:00', '15:00']],
                'monday' => [['09:00', '14:00']],
                'tuesday' => [['09:00', '13:00']],
                'wednesday' => [['10:00', '12:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر الهامی‌نژاد',
            'specialty' => 'متخصص قلب و عروق',
            'schedule' => [
                'saturday' => [['11:00', '15:00']],
                'monday' => [['11:00', '15:00']],
                'wednesday' => [['15:00', '19:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر ابراهیمی',
            'specialty' => 'فوق تخصص خون و آنکولوژی',
            'schedule' => [
                'sunday' => [['15:00', '19:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر حاج‌منوچهری',
            'specialty' => 'متخصص داخلی مغز و اعصاب',
            'schedule' => [
                'sunday' => [['07:30', '13:30']],
            ],
        ],
        [
            'title' => 'خانم دکتر مکنونی‌نژاد',
            'specialty' => 'جراح عمومی',
            'schedule' => [
                'sunday' => [['14:30', '17:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر حسنی',
            'specialty' => 'متخصص چشم پزشکی',
            'schedule' => [
                'sunday' => [['16:30', '19:00']],
                'tuesday' => [['16:30', '19:00']],
            ],
        ],
        [
            'title' => 'آقای پیراسته',
            'specialty' => 'کارشناس بینایی‌سنجی',
            'schedule' => [
                'sunday' => [['15:00', '19:00']],
                'tuesday' => [['15:00', '19:00']],
                'thursday' => [['08:00', '10:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر میرزایی',
            'specialty' => 'متخصص رادیوآنکولوژی',
            'schedule' => [
                'tuesday' => [['14:30', '16:00']],
            ],
        ],
        [
            'title' => 'خانم خندان',
            'specialty' => 'کارشناس‌ارشد روانشناسی',
            'schedule' => [
                'sunday' => [['10:00', '17:00']],
                'monday' => [['10:00', '17:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر نصراله‌زاده',
            'specialty' => 'متخصص قلب و عروق',
            'schedule' => [
                'sunday' => [['11:00', '14:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر حسین‌پور',
            'specialty' => 'متخصص ارتوپدی',
            'schedule' => [
                'monday' => [['09:00', '13:00'], ['14:00', '15:00']],
                'wednesday' => [['09:00', '13:00'], ['14:00', '15:00']],
            ],
        ],
        [
            'title' => 'خانم فیضعلی',
            'specialty' => 'کارشناس علوم تغذیه',
            'schedule' => [
                'monday' => [['12:00', '14:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر موسوی',
            'specialty' => 'سونوگرافی',
            'schedule' => [
                'monday' => [['08:00', '14:00']],
                'thursday' => [['08:00', '14:00']],
            ],
        ],
        [
            'title' => 'خانم کرمی',
            'specialty' => 'کارشناس شنوایی‌سنجی',
            'schedule' => [
                'monday' => [['10:30', '13:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر رئیسی',
            'specialty' => 'متخصص گوش، حلق و بینی',
            'schedule' => [
                'monday' => [['09:30', '12:00'], ['13:00', '15:00']],
                'wednesday' => [['09:30', '12:00'], ['13:00', '15:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر میرزایی',
            'specialty' => 'دکتری روانشناسی',
            'schedule' => [
                'sunday' => [['08:30', '12:00']],
                'monday' => [['08:30', '12:00']],
                'tuesday' => [['08:30', '12:00']],
                'wednesday' => [['08:30', '12:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر بختیاری',
            'specialty' => 'متخصص زنان و زایمان',
            'schedule' => [
                'monday' => [['09:00', '14:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر هرسج ثانی',
            'specialty' => 'متخصص داخلی',
            'schedule' => [
                'monday' => [['09:00', '12:00']],
                'wednesday' => [['09:00', '14:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر گنجعلی',
            'specialty' => 'متخصص و جراح اورولوژی',
            'schedule' => [
                'tuesday' => [['08:00', '09:15']],
            ],
        ],
        [
            'title' => 'آقای دکتر اندامی',
            'specialty' => 'متخصص داخلی مغز و اعصاب',
            'schedule' => [
                'tuesday' => [['08:30', '12:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر اشراقی',
            'specialty' => 'متخصص گوش، حلق و بینی',
            'schedule' => [
                'tuesday' => [['15:00', '18:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر روحی‌پور',
            'specialty' => 'متخصص زنان و زایمان',
            'schedule' => [
                'tuesday' => [['09:00', '13:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر اسفندیار',
            'specialty' => 'متخصص داخلی',
            'schedule' => [
                'tuesday' => [['08:00', '14:00']],
            ],
        ],
        [
            'title' => 'خانم علیشاه‌نژاد',
            'specialty' => 'کارشناس‌ارشد شنوایی‌سنجی',
            'schedule' => [
                'wednesday' => [['10:00', '13:00']],
            ],
        ],
        [
            'title' => 'خانم دکتر معصومی',
            'specialty' => 'کارشناس‌ارشد روانشناسی',
            'schedule' => [
                'wednesday' => [['12:30', '17:30']],
                'thursday' => [['10:00', '17:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر علیان‌کیا',
            'specialty' => 'متخصص پزشکی ورزشی',
            'schedule' => [
                'thursday' => [['10:00', '13:30']],
            ],
        ],
        [
            'title' => 'آقای دکتر تهوری',
            'specialty' => 'متخصص چشم پزشکی',
            'schedule' => [
                'thursday' => [['08:00', '10:00']],
            ],
        ],
        [
            'title' => 'آقای دکتر کیانی‌فر',
            'specialty' => 'متخصص قلب و عروق',
            'schedule' => [
                'thursday' => [['09:00', '13:30']],
            ],
        ],
    ];

    $normalize = static function ($value) {
        $value = trim((string) $value);
        return str_replace([" ", "\t", "‌", "ي", "ك"], ["", "", "", "ی", "ک"], $value);
    };

    $existing_ids = get_posts([
        'post_type' => 'clinic_doctor',
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => -1,
        'fields' => 'ids',
    ]);

    $existing_by_title = [];
    foreach ($existing_ids as $existing_id) {
        $existing_by_title[$normalize(get_the_title($existing_id))] = (int) $existing_id;
    }

    $created = 0;
    $updated = 0;
    $failed = 0;

    foreach ($records as $record) {
        $key = $normalize($record['title']);
        $doctor_id = $existing_by_title[$key] ?? 0;

        if (!$doctor_id) {
            $doctor_id = wp_insert_post([
                'post_type' => 'clinic_doctor',
                'post_status' => 'publish',
                'post_title' => $record['title'],
                'post_content' => '',
                'post_excerpt' => '',
                'comment_status' => 'closed',
            ], true);

            if (is_wp_error($doctor_id) || !$doctor_id) {
                $failed++;
                continue;
            }

            $doctor_id = (int) $doctor_id;
            $existing_by_title[$key] = $doctor_id;
            $created++;
        } else {
            $updated++;
        }

        update_post_meta($doctor_id, '_clinic_doctor_status', 'active');

        $term = term_exists($record['specialty'], 'doctor_specialty');
        if (!$term) {
            $term = wp_insert_term($record['specialty'], 'doctor_specialty');
        }
        if (!is_wp_error($term)) {
            $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
            if ($term_id) {
                wp_set_object_terms($doctor_id, [$term_id], 'doctor_specialty', false);
            }
        }

        $weekly = [];
        foreach ($record['schedule'] as $day => $intervals) {
            foreach ($intervals as $interval) {
                $weekly[] = [
                    'day' => $day,
                    'start' => $interval[0],
                    'end' => $interval[1],
                ];
            }
        }

        update_post_meta($doctor_id, '_clinic_doctor_weekly_schedule', $weekly);
        update_post_meta($doctor_id, '_clinic_core_current_timetable_import', '2026-12');
    }

    if ($failed === 0) {
        update_option('clinic_core_current_timetable_2026_12_imported', '1', false);
    }

    set_transient('clinic_core_current_timetable_import_notice', [
        'created' => $created,
        'updated' => $updated,
        'failed' => $failed,
    ], MINUTE_IN_SECONDS);
}
add_action('admin_init', 'clinic_core_import_current_weekly_timetable', 30);

function clinic_core_current_timetable_import_notice() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $result = get_transient('clinic_core_current_timetable_import_notice');
    if ($result === false) {
        return;
    }

    delete_transient('clinic_core_current_timetable_import_notice');

    printf(
        '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
        esc_html(sprintf(
            'برنامه جدید ثبت شد: %d پزشک جدید ایجاد شد، برنامه %d پزشک به‌روزرسانی شد، %d خطا.',
            (int) $result['created'],
            (int) $result['updated'],
            (int) $result['failed']
        ))
    );
}
add_action('admin_notices', 'clinic_core_current_timetable_import_notice');
