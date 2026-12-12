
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

        <div class="clinic-schedule-card">

            <form method="get" action="">

                <input type="hidden" name="page" value="clinic-core-schedules">

                <label for="clinic-doctor-select">
                    <strong>انتخاب پزشک:</strong>
                </label>

                <select
                    name="doctor_id"
                    id="clinic-doctor-select"
                    required
                    onchange="this.form.submit()"
                >
                    <option value="">انتخاب پزشک</option>

                    <?php foreach ($doctors as $doctor): ?>

                        <option
                            value="<?php echo esc_attr($doctor->ID); ?>"
                            <?php selected($doctor_id, $doctor->ID); ?>
                        >
                            <?php echo esc_html($doctor->post_title); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <noscript>
                    <button type="submit" class="button">نمایش برنامه</button>
                </noscript>

            </form>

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

        #clinic-doctor-select {
            min-width: 280px;
            margin-right: 10px;
        }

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
