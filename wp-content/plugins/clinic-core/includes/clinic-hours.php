
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * روزهای هفته
 */
function clinic_core_hours_days() {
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
 * ساخت منوی کشویی ساعت و دقیقه
 */
function clinic_core_hours_time_select($name, $selected, $type) {

    $selected = (string) $selected;

    $max = ($type === 'hour') ? 23 : 59;
    $placeholder = ($type === 'hour') ? 'ساعت' : 'دقیقه';

    echo '<select name="' . esc_attr($name) . '" class="clinic-hours-time-select" required>';

    echo '<option value="">' . esc_html($placeholder) . '</option>';

    for ($i = 0; $i <= $max; $i++) {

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
 * نمایش فیلدهای ساعت شروع یا پایان
 */
function clinic_core_hours_render_time_fields($day, $index, $type, $time = '') {

    $hour = '';
    $minute = '';

    if (
        is_string($time) &&
        preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', $time, $matches)
    ) {
        $hour = $matches[1];
        $minute = $matches[2];
    }

    echo '<div class="clinic-hours-time-fields">';

    clinic_core_hours_time_select(
        "clinic_hours[{$day}][intervals][{$index}][{$type}_hour]",
        $hour,
        'hour'
    );

    clinic_core_hours_time_select(
        "clinic_hours[{$day}][intervals][{$index}][{$type}_minute]",
        $minute,
        'minute'
    );

    echo '</div>';
}

/**
 * اعتبارسنجی ساعت
 */
function clinic_core_hours_is_valid_time($time) {

    return is_string($time) &&
        preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time);
}

/**
 * صفحه مدیریت ساعات فعالیت درمانگاه
 */
function clinic_core_hours_page() {

    if (!current_user_can('manage_options')) {
        wp_die('شما اجازه دسترسی به این صفحه را ندارید.');
    }

    $days = clinic_core_hours_days();

    /*
     * دریافت اطلاعات ذخیره‌شده
     */
    $saved_hours = get_option('clinic_core_clinic_hours', []);

    if (!is_array($saved_hours)) {
        $saved_hours = [];
    }

    $hours = [];

    foreach ($days as $day_key => $day_label) {

        $saved_day = $saved_hours[$day_key] ?? [];

        $hours[$day_key] = [
            'closed' => !empty($saved_day['closed']),
            'intervals' => (
                isset($saved_day['intervals']) &&
                is_array($saved_day['intervals'])
            ) ? $saved_day['intervals'] : [],
        ];

        if (empty($hours[$day_key]['intervals'])) {
            $hours[$day_key]['intervals'] = [
                [
                    'start' => '',
                    'end'   => '',
                ],
            ];
        }
    }

    $message = '';
    $error = '';

    /*
     * پردازش فرم ذخیره
     */
    if (
        isset($_POST['clinic_save_hours']) &&
        isset($_POST['clinic_hours_nonce']) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['clinic_hours_nonce'])),
            'clinic_core_save_hours'
        )
    ) {

        $submitted = (
            isset($_POST['clinic_hours']) &&
            is_array($_POST['clinic_hours'])
        ) ? wp_unslash($_POST['clinic_hours']) : [];

        $clean_hours = [];

        /*
         * بررسی روزهای هفته
         */
        foreach ($days as $day_key => $day_label) {

            $day_data = (
                isset($submitted[$day_key]) &&
                is_array($submitted[$day_key])
            ) ? $submitted[$day_key] : [];

            $is_closed = !empty($day_data['closed']);

            $clean_hours[$day_key] = [
                'closed' => $is_closed,
                'intervals' => [],
            ];

            /*
             * روز تعطیل نیازی به بازه زمانی ندارد.
             */
            if ($is_closed) {
                continue;
            }

            $intervals = (
                isset($day_data['intervals']) &&
                is_array($day_data['intervals'])
            ) ? $day_data['intervals'] : [];

            foreach ($intervals as $interval) {

                if (!is_array($interval)) {
                    continue;
                }

                $start_hour = isset($interval['start_hour'])
                    ? sanitize_text_field($interval['start_hour'])
                    : '';

                $start_minute = isset($interval['start_minute'])
                    ? sanitize_text_field($interval['start_minute'])
                    : '';

                $end_hour = isset($interval['end_hour'])
                    ? sanitize_text_field($interval['end_hour'])
                    : '';

                $end_minute = isset($interval['end_minute'])
                    ? sanitize_text_field($interval['end_minute'])
                    : '';

                /*
                 * ردیف کاملاً خالی نادیده گرفته می‌شود.
                 */
                if (
                    $start_hour === '' &&
                    $start_minute === '' &&
                    $end_hour === '' &&
                    $end_minute === ''
                ) {
                    continue;
                }

                $start = $start_hour . ':' . $start_minute;
                $end = $end_hour . ':' . $end_minute;

                /*
                 * بررسی کامل بودن ساعت
                 */
                if (
                    !clinic_core_hours_is_valid_time($start) ||
                    !clinic_core_hours_is_valid_time($end)
                ) {
                    $error = 'در روز «' . $day_label . '» یکی از بازه‌ها ناقص است. ساعت و دقیقه شروع و پایان را کامل انتخاب کنید.';
                    break 2;
                }

                /*
                 * ساعت پایان باید بعد از ساعت شروع باشد.
                 */
                if ($start >= $end) {
                    $error = 'در روز «' . $day_label . '» ساعت پایان باید بعد از ساعت شروع باشد.';
                    break 2;
                }

                $clean_hours[$day_key]['intervals'][] = [
                    'start' => $start,
                    'end' => $end,
                ];
            }

            /*
             * روز فعال باید حداقل یک بازه معتبر داشته باشد.
             */
            if (empty($clean_hours[$day_key]['intervals'])) {
                $error = 'برای روز «' . $day_label . '» حداقل یک بازه زمانی ثبت کنید یا آن روز را تعطیل اعلام کنید.';
                break;
            }

            /*
             * مرتب‌سازی بازه‌ها بر اساس ساعت شروع
             */
            usort(
                $clean_hours[$day_key]['intervals'],
                function ($a, $b) {
                    return strcmp($a['start'], $b['start']);
                }
            );

            /*
             * بررسی تداخل بازه‌ها
             */
            $previous_end = null;

            foreach ($clean_hours[$day_key]['intervals'] as $interval) {

                if (
                    $previous_end !== null &&
                    $interval['start'] < $previous_end
                ) {
                    $error = 'بازه‌های زمانی روز «' . $day_label . '» با یکدیگر تداخل دارند.';
                    break 2;
                }

                $previous_end = $interval['end'];
            }
        }

        /*
         * ذخیره اطلاعات
         */
        if (!$error) {

            update_option(
                'clinic_core_clinic_hours',
                $clean_hours
            );

            $hours = $clean_hours;

            /*
             * اطمینان از نمایش یک ردیف خالی برای افزودن بازه جدید
             */
            foreach ($hours as $day_key => $day_data) {

                if (
                    !$day_data['closed'] &&
                    empty($day_data['intervals'])
                ) {
                    $hours[$day_key]['intervals'] = [
                        [
                            'start' => '',
                            'end' => '',
                        ],
                    ];
                }
            }

            $message = 'ساعات فعالیت درمانگاه با موفقیت ذخیره شد.';
        } else {

            /*
             * در صورت خطا، اطلاعات واردشده در فرم حفظ شود.
             */
            foreach ($days as $day_key => $day_label) {

                $day_data = (
                    isset($submitted[$day_key]) &&
                    is_array($submitted[$day_key])
                ) ? $submitted[$day_key] : [];

                $hours[$day_key]['closed'] = !empty($day_data['closed']);
                $hours[$day_key]['intervals'] = [];

                $intervals = (
                    isset($day_data['intervals']) &&
                    is_array($day_data['intervals'])
                ) ? $day_data['intervals'] : [];

                foreach ($intervals as $interval) {

                    if (!is_array($interval)) {
                        continue;
                    }

                    $start = (
                        $interval['start_hour'] ?? ''
                    ) . ':' . (
                        $interval['start_minute'] ?? ''
                    );

                    $end = (
                        $interval['end_hour'] ?? ''
                    ) . ':' . (
                        $interval['end_minute'] ?? ''
                    );

                    $hours[$day_key]['intervals'][] = [
                        'start' => $start,
                        'end' => $end,
                    ];
                }

                if (empty($hours[$day_key]['intervals'])) {
                    $hours[$day_key]['intervals'] = [
                        [
                            'start' => '',
                            'end' => '',
                        ],
                    ];
                }
            }
        }
    }

    ?>

    <div class="wrap clinic-hours-wrap">

        <h1>ساعات فعالیت درمانگاه</h1>

        <p class="description">
            ساعات کاری درمانگاه را برای هر روز هفته مشخص کنید.
            برای هر روز امکان ثبت چند بازه زمانی وجود دارد.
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

        <form method="post" id="clinic-hours-form">

            <?php
            wp_nonce_field(
                'clinic_core_save_hours',
                'clinic_hours_nonce'
            );
            ?>

            <?php foreach ($days as $day_key => $day_label): ?>

                <?php
                $day_data = $hours[$day_key];
                $is_closed = !empty($day_data['closed']);
                ?>

                <div
                    class="clinic-hours-day-card"
                    data-day="<?php echo esc_attr($day_key); ?>"
                >

                    <div class="clinic-hours-day-header">

                        <h2><?php echo esc_html($day_label); ?></h2>

                        <label class="clinic-hours-closed-label">

                            <input
                                type="checkbox"
                                class="clinic-hours-closed"
                                name="clinic_hours[<?php echo esc_attr($day_key); ?>][closed]"
                                value="1"
                                <?php checked($is_closed); ?>
                            >

                            تعطیل است

                        </label>

                    </div>

                    <div
                        class="clinic-hours-interval-area"
                        <?php echo $is_closed ? 'style="display:none;"' : ''; ?>
                    >

                        <table class="widefat striped clinic-hours-table">

                            <thead>
                                <tr>
                                    <th>ساعت شروع</th>
                                    <th>ساعت پایان</th>
                                    <th>عملیات</th>
                                </tr>
                            </thead>

                            <tbody class="clinic-hours-rows">

                                <?php foreach ($day_data['intervals'] as $index => $interval): ?>

                                    <tr class="clinic-hours-row">

                                        <td>
                                            <?php
                                            clinic_core_hours_render_time_fields(
                                                $day_key,
                                                $index,
                                                'start',
                                                $interval['start'] ?? ''
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            clinic_core_hours_render_time_fields(
                                                $day_key,
                                                $index,
                                                'end',
                                                $interval['end'] ?? ''
                                            );
                                            ?>
                                        </td>

                                        <td>
                                            <button
                                                type="button"
                                                class="button clinic-hours-remove-row"
                                            >
                                                حذف بازه
                                            </button>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                        <p>
                            <button
                                type="button"
                                class="button clinic-hours-add-row"
                            >
                                + افزودن بازه زمانی
                            </button>
                        </p>

                    </div>

                    <div class="clinic-hours-closed-message" <?php echo !$is_closed ? 'style="display:none;"' : ''; ?>>
                        <span class="dashicons dashicons-calendar-alt"></span>
                        این روز به‌عنوان روز تعطیل ثبت خواهد شد.
                    </div>

                </div>

            <?php endforeach; ?>

            <div class="clinic-hours-save-area">

                <button
                    type="submit"
                    name="clinic_save_hours"
                    value="1"
                    class="button button-primary button-large"
                >
                    ذخیره ساعات فعالیت
                </button>

            </div>

        </form>

    </div>

    <style>
        .clinic-hours-wrap {
            max-width: 1050px;
        }

        .clinic-hours-day-card {
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 8px;
            padding: 20px;
            margin-top: 18px;
        }

        .clinic-hours-day-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .clinic-hours-day-header h2 {
            margin: 0;
            font-size: 17px;
        }

        .clinic-hours-closed-label {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #b32d2e;
            font-weight: 600;
        }

        .clinic-hours-table th,
        .clinic-hours-table td {
            padding: 12px;
            vertical-align: middle;
        }

        .clinic-hours-time-fields {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 180px;
        }

        .clinic-hours-time-select {
            width: 82px;
            min-width: 70px;
            text-align: center;
            direction: ltr;
            font-size: 14px;
        }

        .clinic-hours-remove-row {
            color: #b32d2e !important;
        }

        .clinic-hours-closed-message {
            padding: 12px;
            background: #f6f7f7;
            border-radius: 5px;
            color: #646970;
        }

        .clinic-hours-closed-message .dashicons {
            vertical-align: middle;
            margin-left: 5px;
        }

        .clinic-hours-save-area {
            margin-top: 25px;
            padding: 20px;
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 8px;
        }

        @media screen and (max-width: 782px) {
            .clinic-hours-day-card {
                padding: 12px;
            }

            .clinic-hours-day-header {
                flex-wrap: wrap;
            }

            .clinic-hours-time-fields {
                min-width: 155px;
            }

            .clinic-hours-time-select {
                width: 70px;
            }
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const dayCards = document.querySelectorAll('.clinic-hours-day-card');

        /*
         * ساخت منوی کشویی ساعت و دقیقه
         */
        function createTimeSelect(name, type, placeholder) {

            const select = document.createElement('select');

            select.name = name;
            select.className = 'clinic-hours-time-select';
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
         * پیدا کردن شماره بازه بعدی
         */
        function getNextIndex(rowsContainer) {

            let maxIndex = -1;

            rowsContainer.querySelectorAll('select[name]').forEach(function (select) {

                const match = select.name.match(/\[intervals\]\[(\d+)\]/);

                if (match) {
                    maxIndex = Math.max(
                        maxIndex,
                        parseInt(match[1], 10)
                    );
                }
            });

            return maxIndex + 1;
        }

        /*
         * افزودن بازه جدید به یک روز
         */
        function addIntervalRow(card) {

            const day = card.dataset.day;
            const rowsContainer = card.querySelector('.clinic-hours-rows');

            const index = getNextIndex(rowsContainer);

            const row = document.createElement('tr');
            row.className = 'clinic-hours-row';

            /*
             * ساعت شروع
             */
            const startCell = document.createElement('td');
            const startFields = document.createElement('div');

            startFields.className = 'clinic-hours-time-fields';

            startFields.appendChild(
                createTimeSelect(
                    'clinic_hours[' + day + '][intervals][' + index + '][start_hour]',
                    'hour',
                    'ساعت'
                )
            );

            startFields.appendChild(
                createTimeSelect(
                    'clinic_hours[' + day + '][intervals][' + index + '][start_minute]',
                    'minute',
                    'دقیقه'
                )
            );

            startCell.appendChild(startFields);

            /*
             * ساعت پایان
             */
            const endCell = document.createElement('td');
            const endFields = document.createElement('div');

            endFields.className = 'clinic-hours-time-fields';

            endFields.appendChild(
                createTimeSelect(
                    'clinic_hours[' + day + '][intervals][' + index + '][end_hour]',
                    'hour',
                    'ساعت'
                )
            );

            endFields.appendChild(
                createTimeSelect(
                    'clinic_hours[' + day + '][intervals][' + index + '][end_minute]',
                    'minute',
                    'دقیقه'
                )
            );

            endCell.appendChild(endFields);

            /*
             * دکمه حذف
             */
            const actionCell = document.createElement('td');

            const removeButton = document.createElement('button');

            removeButton.type = 'button';
            removeButton.className = 'button clinic-hours-remove-row';
            removeButton.textContent = 'حذف بازه';

            actionCell.appendChild(removeButton);

            row.appendChild(startCell);
            row.appendChild(endCell);
            row.appendChild(actionCell);

            rowsContainer.appendChild(row);
        }

        /*
         * رویدادهای هر روز
         */
        dayCards.forEach(function (card) {

            const addButton = card.querySelector('.clinic-hours-add-row');
            const closedCheckbox = card.querySelector('.clinic-hours-closed');
            const intervalArea = card.querySelector('.clinic-hours-interval-area');
            const closedMessage = card.querySelector('.clinic-hours-closed-message');
            const rowsContainer = card.querySelector('.clinic-hours-rows');

            /*
             * افزودن بازه
             */
            addButton.addEventListener('click', function () {
                addIntervalRow(card);
            });

            /*
             * حذف بازه
             */
            rowsContainer.addEventListener('click', function (event) {

                const button = event.target.closest('.clinic-hours-remove-row');

                if (!button) {
                    return;
                }

                const row = button.closest('.clinic-hours-row');

                if (row) {
                    row.remove();
                }

                /*
                 * اگر همه بازه‌ها حذف شدند،
                 * یک ردیف خالی ایجاد شود.
                 */
                if (!rowsContainer.querySelector('.clinic-hours-row')) {
                    addIntervalRow(card);
                }
            });

            /*
             * تغییر وضعیت تعطیلی روز
             */
            closedCheckbox.addEventListener('change', function () {

                if (this.checked) {

                    intervalArea.style.display = 'none';
                    closedMessage.style.display = 'block';

                } else {

                    intervalArea.style.display = 'block';
                    closedMessage.style.display = 'none';

                    if (!rowsContainer.querySelector('.clinic-hours-row')) {
                        addIntervalRow(card);
                    }
                }
            });

        });

    });
    </script>

    <?php
}
