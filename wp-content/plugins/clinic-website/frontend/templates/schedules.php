<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('clinic_website_get_current_language')
    ? clinic_website_get_current_language()
    : 'fa';

$is_rtl = ($lang !== 'en');

$days = [
    'saturday'  => ['fa' => 'شنبه',     'en' => 'Saturday',    'weekday' => 6],
    'sunday'    => ['fa' => 'یکشنبه',  'en' => 'Sunday',      'weekday' => 0],
    'monday'    => ['fa' => 'دوشنبه',  'en' => 'Monday',      'weekday' => 1],
    'tuesday'   => ['fa' => 'سه‌شنبه', 'en' => 'Tuesday',     'weekday' => 2],
    'wednesday' => ['fa' => 'چهارشنبه','en' => 'Wednesday',   'weekday' => 3],
    'thursday'  => ['fa' => 'پنجشنبه', 'en' => 'Thursday',    'weekday' => 4],
    'friday'    => ['fa' => 'جمعه',    'en' => 'Friday',      'weekday' => 5],
];

$weekday_keys = [];
foreach ($days as $key => $day_data) {
    $weekday_keys[(int) $day_data['weekday']] = $key;
}

/*
 * انتخاب هفته بر اساس هفته کاری ایران (شنبه تا جمعه).
 * پارامتر week فقط تعداد هفته جابه‌جایی نسبت به هفته جاری است.
 */
$week_offset = isset($_GET['week']) ? (int) wp_unslash($_GET['week']) : 0;
$week_offset = max(-52, min(52, $week_offset));

$timezone = wp_timezone();
$today = new DateTimeImmutable('today', $timezone);
$days_since_saturday = ((int) $today->format('N') + 1) % 7;
$week_start = $today->modify('-' . $days_since_saturday . ' days');

if ($week_offset !== 0) {
    $week_start = $week_start->modify(($week_offset > 0 ? '+' : '') . ($week_offset * 7) . ' days');
}

$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $date = $week_start->modify('+' . $i . ' days');
    $week_dates[$date->format('Y-m-d')] = $date;
}

$week_end = $week_start->modify('+6 days');

$format_date = function ($date) use ($lang) {
    if ($lang === 'en') {
        return $date->format('M j, Y');
    }

    $iso = $date->format('Y-m-d');

    if (function_exists('clinic_core_format_jalali_date')) {
        return clinic_core_format_jalali_date($iso);
    }

    return wp_date('Y/m/d', $date->getTimestamp(), wp_timezone());
};

$week_label = $lang === 'en'
    ? $week_start->format('M j') . ' – ' . $week_end->format('M j, Y')
    : $format_date($week_start) . ' تا ' . $format_date($week_end);

$grouped_schedule = [];

// ارتباط بخش و پزشک را از هر دو سمت رابطه می‌خوانیم تا داده‌های قدیمی هم پوشش داده شوند.
$service_ids_by_doctor = [];
$published_service_ids = get_posts([
    'post_type'      => 'clinic_service',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
]);
$published_doctor_ids = get_posts([
    'post_type'      => 'clinic_doctor',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'fields'         => 'ids',
]);
$published_doctor_lookup = array_fill_keys(array_map('intval', $published_doctor_ids), true);

foreach ($published_service_ids as $published_service_id) {
    $related_doctors = get_post_meta($published_service_id, '_clinic_service_doctors', true);
    if (!is_array($related_doctors)) {
        continue;
    }

    foreach ($related_doctors as $related_doctor_id) {
        $related_doctor_id = absint($related_doctor_id);
        if ($related_doctor_id && isset($published_doctor_lookup[$related_doctor_id])) {
            $service_ids_by_doctor[$related_doctor_id][] = (int) $published_service_id;
        }
    }
}

$doctors_query = new WP_Query([
    'post_type'      => 'clinic_doctor',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
    'meta_query'     => [
        'relation' => 'OR',
        [
            'key'     => '_clinic_doctor_status',
            'value'   => 'active',
            'compare' => '=',
        ],
        [
            'key'     => '_clinic_doctor_status',
            'compare' => 'NOT EXISTS',
        ],
        [
            'key'     => '_clinic_doctor_status',
            'value'   => '',
            'compare' => '=',
        ],
    ],
]);

if ($doctors_query->have_posts()) {

    while ($doctors_query->have_posts()) {

        $doctors_query->the_post();

        $doctor_id = get_the_ID();

        $schedule = get_post_meta(
            $doctor_id,
            '_clinic_doctor_weekly_schedule',
            true
        );

        $weekly_times = [];

        if (is_array($schedule)) {
            foreach ($schedule as $time) {
                $day = $time['day'] ?? '';
                $start = $time['start'] ?? '';
                $end = $time['end'] ?? '';

                if (
                    !isset($days[$day]) ||
                    !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $start) ||
                    !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $end)
                ) {
                    continue;
                }

                $weekly_times[$day][] = [
                    'start' => $start,
                    'end'   => $end,
                ];
            }
        }

        $specialties = get_the_terms($doctor_id, 'doctor_specialty');
        $specialty_names = [];
        $specialty_ids = [];

        if ($specialties && !is_wp_error($specialties)) {
            foreach ($specialties as $specialty) {
                $specialty_names[] = function_exists('clinic_website_get_specialty_name')
                    ? clinic_website_get_specialty_name($specialty, $lang)
                    : $specialty->name;
                $specialty_ids[] = (int) $specialty->term_id;
            }
        }

        $service_ids = get_post_meta($doctor_id, '_clinic_doctor_services', true);
        $service_ids = is_array($service_ids) ? array_values(array_unique(array_filter(array_map('absint', $service_ids)))) : [];
        $service_ids = array_values(array_unique(array_merge(
            $service_ids,
            $service_ids_by_doctor[$doctor_id] ?? []
        )));
        $service_ids = array_values(array_filter($service_ids, function ($service_id) {
            return get_post_type($service_id) === 'clinic_service' && get_post_status($service_id) === 'publish';
        }));

        $doctor_data = [
            'id'          => $doctor_id,
            'name'        => function_exists('clinic_website_get_doctor_name')
                ? clinic_website_get_doctor_name($doctor_id, $lang)
                : get_the_title(),
            'url'         => get_permalink(),
            'image'       => get_the_post_thumbnail_url($doctor_id, 'thumbnail'),
            'specialties' => $specialty_names,
            'specialty_ids' => $specialty_ids,
            'service_ids' => $service_ids,
        ];

        foreach ($week_dates as $iso_date => $date_object) {

            $weekday_number = (int) $date_object->format('w');
            $day_key = $weekday_keys[$weekday_number] ?? '';

            if (!$day_key) {
                continue;
            }

            $times = $weekly_times[$day_key] ?? [];
            $change = function_exists('clinic_core_get_doctor_change_for_date')
                ? clinic_core_get_doctor_change_for_date($doctor_id, $iso_date)
                : null;

            $status = '';
            $status_text = '';
            $status_detail = '';

            if ($change && ($change['action'] ?? '') === 'cancel') {

                // فقط پزشکانی که در برنامه عادی این روز حضور دارند، به‌عنوان لغو/جابجایی نشان داده می‌شوند.
                if (empty($times)) {
                    continue;
                }

                $change_record = $change['change'] ?? [];
                $change_type = $change_record['type'] ?? 'cancel';

                $status = 'cancelled';

                if ($change_type === 'move') {
                    $status_text = $lang === 'en' ? 'Rescheduled' : 'جابه‌جا شده';
                    $target_date = $change_record['target_date'] ?? '';

                    if ($target_date && function_exists('clinic_core_format_jalali_date')) {
                        $status_detail = $lang === 'en'
                            ? 'Moved to ' . $target_date
                            : 'انتقال به ' . clinic_core_format_jalali_date($target_date);
                    } elseif ($target_date) {
                        $status_detail = $lang === 'en' ? 'Moved to another date' : 'به تاریخ دیگری منتقل شده است';
                    }
                } else {
                    $status_text = $lang === 'en' ? 'Cancelled' : 'لغو حضور';
                }

                $times = [];

            } elseif ($change && ($change['action'] ?? '') === 'override') {

                $times = is_array($change['intervals'] ?? null) ? $change['intervals'] : [];
                $status = 'changed';
                $change_type = $change['change']['type'] ?? 'time';
                $status_text = $change_type === 'move'
                    ? ($lang === 'en' ? 'Rescheduled' : 'برنامه جایگزین')
                    : ($lang === 'en' ? 'Updated hours' : 'ساعت تغییر کرده');

            }

            if (empty($times) && $status !== 'cancelled') {
                continue;
            }

            $grouped_schedule[$day_key][$doctor_id] = array_merge($doctor_data, [
                'times'         => $times,
                'status'        => $status,
                'status_text'   => $status_text,
                'status_detail' => $status_detail,
            ]);
        }
    }
}

wp_reset_postdata();

$filter_specialties = [];
$filter_services = [];

// بخش‌ها از تمام خدمات منتشرشده‌ای ساخته می‌شوند که دست‌کم یک پزشک منتشرشده به آن‌ها متصل است.
foreach ($published_service_ids as $published_service_id) {
    $related_doctors = get_post_meta($published_service_id, '_clinic_service_doctors', true);
    $related_doctors = is_array($related_doctors) ? array_map('absint', $related_doctors) : [];
    $doctor_has_service = !empty($related_doctors);

    if (!$doctor_has_service) {
        foreach ($service_ids_by_doctor as $doctor_services) {
            if (in_array((int) $published_service_id, $doctor_services, true)) {
                $doctor_has_service = true;
                break;
            }
        }
    }

    if ($doctor_has_service) {
        $filter_services[(int) $published_service_id] = function_exists('clinic_website_get_service_title')
            ? clinic_website_get_service_title($published_service_id, $lang)
            : get_the_title($published_service_id);
    }
}

foreach ($grouped_schedule as $day_doctors) {
    foreach ($day_doctors as $doctor) {
        foreach (($doctor['specialty_ids'] ?? []) as $term_id) {
            $term = get_term((int) $term_id, 'doctor_specialty');
            if ($term && !is_wp_error($term)) {
                $filter_specialties[(int) $term_id] = function_exists('clinic_website_get_specialty_name')
                    ? clinic_website_get_specialty_name($term, $lang)
                    : $term->name;
            }
        }
    }
}
asort($filter_specialties);
asort($filter_services);

$previous_url = add_query_arg('week', $week_offset - 1, get_permalink());
$next_url = add_query_arg('week', $week_offset + 1, get_permalink());
$current_url = remove_query_arg('week', get_permalink());

?>

<main class="cw-schedules-page" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

    <style>
        .cw-schedules-week-nav {
            display:flex;
            align-items:center;
            justify-content:center;
            flex-wrap:wrap;
            gap:12px;
            margin:0 0 28px;
            padding:16px;
            background:#fff;
            border:1px solid #e4eaf1;
            border-radius:14px;
        }
        .cw-schedules-week-nav a {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-height:40px;
            padding:8px 15px;
            border:1px solid #d8e2ed;
            border-radius:9px;
            color:#174b78;
            text-decoration:none;
            font-weight:600;
            transition:background .2s ease,border-color .2s ease;
        }
        .cw-schedules-week-nav a:hover {
            background:#f0f6fc;
            border-color:#9bbbd8;
        }
        .cw-schedules-week-current {
            display:flex;
            flex-direction:column;
            align-items:center;
            gap:5px;
            min-width:190px;
            color:#193b5b;
            text-align:center;
        }
        .cw-schedules-week-current strong {font-size:15px}
        .cw-schedules-week-current span {font-size:12px;color:#718096}
        .cw-schedules-filters {display:grid;grid-template-columns:repeat(2,minmax(0,1fr)) auto;gap:12px;align-items:end;margin:0 0 24px;padding:18px;background:#fff;border:1px solid #e4eaf1;border-radius:14px}
        .cw-schedules-filter-field {display:flex;flex-direction:column;gap:7px;min-width:0}
        .cw-schedules-filter-field label {font-size:12px;font-weight:700;color:#40566b}
        .cw-schedules-filter-field input,.cw-schedules-filter-field select {width:100%;min-height:43px;padding:8px 11px;border:1px solid #d8e2ed;border-radius:9px;background:#fff;color:#263b4a;font:inherit;font-size:13px}
        .cw-schedules-filter-reset {min-height:43px;padding:8px 15px;border:1px solid #cbd8e4;border-radius:9px;background:#f5f8fb;color:#31516d;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
        .cw-schedules-filter-no-results {display:none;padding:22px;text-align:center;border:1px dashed #d8e2ed;border-radius:12px;background:#f8fafc;color:#718096}
        .cw-schedules-day-date {
            display:inline-block;
            margin-inline-start:8px;
            color:#718096;
            font-size:12px;
            font-weight:500;
        }
        .cw-schedule-status {
            display:inline-flex;
            align-items:center;
            width:max-content;
            margin-top:7px;
            padding:4px 9px;
            border-radius:20px;
            font-size:11px;
            font-weight:700;
        }
        .cw-schedule-status-cancelled {background:#fff0ef;color:#b42318}
        .cw-schedule-status-changed {background:#eaf3ff;color:#175ea8}
        .cw-schedule-status-detail {margin-top:5px;color:#8a4b16;font-size:12px}
        .cw-schedule-cancelled .cw-schedule-times {opacity:.55}
        .cw-schedules-empty-day {
            padding:18px;
            color:#8290a0;
            text-align:center;
            background:#f8fafc;
            border:1px dashed #dce5ee;
            border-radius:10px;
            font-size:13px;
        }
        @media(max-width:760px) {.cw-schedules-filters {grid-template-columns:repeat(2,minmax(0,1fr));padding:14px}}
        @media(max-width:480px) {.cw-schedules-filters {grid-template-columns:1fr}.cw-schedules-filter-reset {width:100%}}
        @media(max-width:600px) {
            .cw-schedules-week-nav {gap:8px;padding:12px}
            .cw-schedules-week-nav a {padding:7px 10px;font-size:12px}
            .cw-schedules-week-current {order:-1;width:100%;padding-bottom:5px}
            .cw-schedules-day-date {display:block;margin:4px 0 0}
        }

        /* Dark theme: week navigation and schedule filters */
        html[data-theme="dark"] .cw-schedules-week-nav,
        html[data-theme="dark"] .cw-schedules-filters {
            background: #192D3B;
            border-color: rgba(169,187,196,.18);
            color: #EAF1F4;
        }
        html[data-theme="dark"] .cw-schedules-week-current {
            color: #EAF1F4;
        }
        html[data-theme="dark"] .cw-schedules-week-current span,
        html[data-theme="dark"] .cw-schedules-day-date {
            color: #A9BBC4;
        }
        html[data-theme="dark"] .cw-schedules-week-nav a {
            color: #DCE8ED;
            background: #213A4B;
            border-color: #3A5668;
        }
        html[data-theme="dark"] .cw-schedules-week-nav a:hover {
            color: #FFFFFF;
            background: #2A485B;
            border-color: #78B8C6;
        }
        html[data-theme="dark"] .cw-schedules-filter-field label {
            color: #DCE8ED;
        }
        html[data-theme="dark"] .cw-schedules-filter-field input,
        html[data-theme="dark"] .cw-schedules-filter-field select {
            color: #EAF1F4;
            background: #152A38;
            border-color: #3A5668;
            color-scheme: dark;
        }
        html[data-theme="dark"] .cw-schedules-filter-field input::placeholder {
            color: #91A7B3;
        }
        html[data-theme="dark"] .cw-schedules-filter-reset {
            color: #EAF1F4;
            background: #2A4353;
            border-color: #486273;
        }
        html[data-theme="dark"] .cw-schedules-filter-no-results,
        html[data-theme="dark"] .cw-schedules-empty-day {
            color: #A9BBC4;
            background: #1D3443;
            border-color: #3A5668;
        }
        html[data-theme="dark"] .cw-schedule-status-detail {
            color: #E2BC83;
        }
    </style>

    <section class="cw-schedules-hero">
        <div class="cw-schedules-container">

            <span class="cw-schedules-eyebrow">
                <?php echo $lang === 'en' ? 'MEDICAL TEAM' : 'درمانگاه ۲۰ رمضان'; ?>
            </span>

            <h1>
                <?php echo $lang === 'en' ? 'Doctors Schedule' : 'برنامه پزشکان'; ?>
            </h1>

            <p>
                <?php
                echo $lang === 'en'
                    ? 'View the doctors’ schedule for the selected week.'
                    : 'برنامه حضور پزشکان را برای هفته موردنظر مشاهده کنید.';
                ?>
            </p>

        </div>
    </section>

    <section class="cw-schedules-content">
        <div class="cw-schedules-container">

            <nav class="cw-schedules-week-nav" aria-label="<?php echo esc_attr($lang === 'en' ? 'Week navigation' : 'انتخاب هفته'); ?>">

                <a href="<?php echo esc_url($previous_url); ?>">
                    <?php echo $lang === 'en' ? '← Previous week' : '← هفته قبل'; ?>
                </a>

                <div class="cw-schedules-week-current">
                    <strong><?php echo esc_html($week_label); ?></strong>
                    <span><?php echo $lang === 'en' ? 'Saturday to Friday' : 'از شنبه تا جمعه'; ?></span>
                </div>

                <a href="<?php echo esc_url($next_url); ?>">
                    <?php echo $lang === 'en' ? 'Next week →' : 'هفته بعد →'; ?>
                </a>

                <?php if ($week_offset !== 0) : ?>
                    <a href="<?php echo esc_url($current_url); ?>">
                        <?php echo $lang === 'en' ? 'Current week' : 'بازگشت به هفته جاری'; ?>
                    </a>
                <?php endif; ?>

            </nav>

            <div class="cw-schedules-filters" role="search" aria-label="<?php echo esc_attr($lang === 'en' ? 'Schedule filters' : 'فیلتر برنامه پزشکان'); ?>">
                <div class="cw-schedules-filter-field"><label for="cw-filter-specialty"><?php echo $lang === 'en' ? 'Specialty' : 'تخصص'; ?></label><select id="cw-filter-specialty"><option value=""><?php echo $lang === 'en' ? 'All specialties' : 'همه تخصص‌ها'; ?></option><?php foreach ($filter_specialties as $term_id => $specialty_name) : ?><option value="<?php echo esc_attr($term_id); ?>"><?php echo esc_html($specialty_name); ?></option><?php endforeach; ?></select></div>
                <div class="cw-schedules-filter-field"><label for="cw-filter-name"><?php echo $lang === 'en' ? 'Doctor name' : 'نام پزشک'; ?></label><input type="search" id="cw-filter-name" placeholder="<?php echo esc_attr($lang === 'en' ? 'Search doctor name...' : 'جست‌وجوی نام پزشک...'); ?>"></div>
                <button type="button" class="cw-schedules-filter-reset" id="cw-filter-reset"><?php echo $lang === 'en' ? 'Clear filters' : 'پاک‌کردن فیلترها'; ?></button>
            </div>
            <div class="cw-schedules-filter-no-results" id="cw-filter-no-results"><?php echo $lang === 'en' ? 'No matching doctors found.' : 'پزشکی با فیلترهای انتخاب‌شده یافت نشد.'; ?></div>

            <div class="cw-schedules-day-list">

                <?php foreach ($days as $day_key => $day_labels) : ?>

                    <?php
                    $day_date = null;
                    foreach ($week_dates as $date_object) {
                        if ((int) $date_object->format('w') === (int) $day_labels['weekday']) {
                            $day_date = $date_object;
                            break;
                        }
                    }

                    $day_doctors = $grouped_schedule[$day_key] ?? [];
                    ?>

                    <section class="cw-schedules-day" data-schedule-day>

                        <div class="cw-schedules-day-heading">
                            <span class="cw-schedules-day-icon">▦</span>

                            <h2>
                                <?php echo esc_html($day_labels[$lang]); ?>
                                <?php if ($day_date) : ?>
                                    <span class="cw-schedules-day-date">
                                        <?php echo esc_html($format_date($day_date)); ?>
                                    </span>
                                <?php endif; ?>
                            </h2>

                            <span class="cw-schedules-doctor-count" data-day-count>
                                <?php
                                $count = count($day_doctors);
                                echo esc_html(
                                    $lang === 'en'
                                        ? $count . ' doctors'
                                        : $count . ' پزشک'
                                );
                                ?>
                            </span>
                        </div>

                        <?php if (!empty($day_doctors)) : ?>

                            <div class="cw-schedules-doctors">

                                <?php foreach ($day_doctors as $doctor) : ?>

                                    <article class="cw-schedule-doctor <?php echo $doctor['status'] === 'cancelled' ? 'cw-schedule-cancelled' : ''; ?>" data-doctor-name="<?php echo esc_attr($doctor['name']); ?>" data-specialty-ids="<?php echo esc_attr(implode(',', $doctor['specialty_ids'] ?? [])); ?>" data-service-ids="<?php echo esc_attr(implode(',', $doctor['service_ids'] ?? [])); ?>">

                                        <div class="cw-schedule-doctor-info">

                                            <div class="cw-schedule-doctor-image">

                                                <?php if ($doctor['image']) : ?>
                                                    <img
                                                        src="<?php echo esc_url($doctor['image']); ?>"
                                                        alt="<?php echo esc_attr($doctor['name']); ?>"
                                                        loading="lazy"
                                                    >
                                                <?php else : ?>
                                                    <span>✚</span>
                                                <?php endif; ?>

                                            </div>

                                            <div class="cw-schedule-doctor-details">

                                                <h3>
                                                    <a href="<?php echo esc_url($doctor['url']); ?>">
                                                        <?php echo esc_html($doctor['name']); ?>
                                                    </a>
                                                </h3>

                                                <?php if (!empty($doctor['specialties'])) : ?>
                                                    <div class="cw-schedule-specialties">
                                                        <?php foreach ($doctor['specialties'] as $specialty) : ?>
                                                            <span><?php echo esc_html($specialty); ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if (!empty($doctor['status_text'])) : ?>
                                                    <span class="cw-schedule-status <?php echo $doctor['status'] === 'cancelled' ? 'cw-schedule-status-cancelled' : 'cw-schedule-status-changed'; ?>">
                                                        <?php echo esc_html($doctor['status_text']); ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if (!empty($doctor['status_detail'])) : ?>
                                                    <div class="cw-schedule-status-detail">
                                                        <?php echo esc_html($doctor['status_detail']); ?>
                                                    </div>
                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <?php if (!empty($doctor['times'])) : ?>

                                            <div class="cw-schedule-times">

                                                <?php foreach ($doctor['times'] as $time) : ?>
                                                    <div class="cw-schedule-time">
                                                        <span class="cw-schedule-time-icon">◷</span>
                                                        <span dir="ltr"><?php echo esc_html($time['start']); ?></span>
                                                        <span class="cw-schedule-time-separator">—</span>
                                                        <span dir="ltr"><?php echo esc_html($time['end']); ?></span>
                                                    </div>
                                                <?php endforeach; ?>

                                            </div>

                                        <?php endif; ?>

                                        <a
                                            class="cw-schedule-profile-link"
                                            href="<?php echo esc_url($doctor['url']); ?>"
                                        >
                                            <?php echo $lang === 'en' ? 'Profile' : 'پروفایل'; ?>
                                            <span aria-hidden="true">←</span>
                                        </a>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        <?php else : ?>

                            <div class="cw-schedules-empty-day">
                                <?php echo $lang === 'en' ? 'No doctor schedule registered for this day.' : 'برای این روز برنامه‌ای ثبت نشده است.'; ?>
                            </div>

                        <?php endif; ?>

                    </section>

                <?php endforeach; ?>

            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const specialty = document.getElementById('cw-filter-specialty');
                const name = document.getElementById('cw-filter-name');
                const reset = document.getElementById('cw-filter-reset');
                const empty = document.getElementById('cw-filter-no-results');
                if (!specialty || !name) return;
                const cards = Array.from(document.querySelectorAll('.cw-schedule-doctor'));
                const days = Array.from(document.querySelectorAll('[data-schedule-day]'));
                const links = Array.from(document.querySelectorAll('.cw-schedules-week-nav a'));
                const params = new URLSearchParams(window.location.search);
                specialty.value = params.get('specialty') || '';
                name.value = params.get('doctor') || '';
                function norm(v) {return String(v || '').toLocaleLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\u064B-\u065F\u0670]/g,'').replace(/\s+/g,' ').trim();}
                function apply() {
                    const q = norm(name.value); let total = 0;
                    cards.forEach(function(card) {
                        const tv = (card.dataset.specialtyIds || '').split(',').filter(Boolean);
                        const show = (!specialty.value || tv.includes(specialty.value)) && (!q || norm(card.dataset.doctorName).includes(q));
                        card.hidden = !show; if (show) total++;
                    });
                    days.forEach(function(day) {
                        const count = day.querySelectorAll('.cw-schedule-doctor:not([hidden])').length;
                        day.hidden = count === 0;
                        const label = day.querySelector('[data-day-count]');
                        if (label) label.textContent = count + ' ' + <?php echo wp_json_encode($lang === 'en' ? 'doctors' : 'پزشک'); ?>;
                    });
                    empty.style.display = total ? 'none' : 'block';
                    const state = new URLSearchParams(window.location.search);
                    [['specialty',specialty.value],['doctor',name.value]].forEach(function(pair){if(pair[1])state.set(pair[0],pair[1]);else state.delete(pair[0]);});
                    links.forEach(function(link){const u=new URL(link.href,window.location.origin);['specialty','doctor'].forEach(function(k){if(state.has(k))u.searchParams.set(k,state.get(k));else u.searchParams.delete(k);});link.href=u.toString();});
                }
                specialty.addEventListener('change',apply); name.addEventListener('input',apply);
                reset.addEventListener('click',function(){specialty.value='';name.value='';apply();});
                apply();
            });
            </script>
        </div>
    </section>

</main>

<?php get_footer(); ?>