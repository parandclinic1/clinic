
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
    'saturday'  => ['fa' => 'شنبه',     'en' => 'Saturday'],
    'sunday'    => ['fa' => 'یکشنبه',  'en' => 'Sunday'],
    'monday'    => ['fa' => 'دوشنبه',  'en' => 'Monday'],
    'tuesday'   => ['fa' => 'سه‌شنبه', 'en' => 'Tuesday'],
    'wednesday' => ['fa' => 'چهارشنبه','en' => 'Wednesday'],
    'thursday'  => ['fa' => 'پنجشنبه', 'en' => 'Thursday'],
    'friday'    => ['fa' => 'جمعه',    'en' => 'Friday'],
];

$grouped_schedule = [];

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

        if (!is_array($schedule) || empty($schedule)) {
            continue;
        }

        $specialties = get_the_terms(
            $doctor_id,
            'doctor_specialty'
        );

        $specialty_names = [];

        if ($specialties && !is_wp_error($specialties)) {
            foreach ($specialties as $specialty) {
                $specialty_names[] = function_exists('clinic_website_get_specialty_name')
                    ? clinic_website_get_specialty_name($specialty, $lang)
                    : $specialty->name;
            }
        }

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

            $grouped_schedule[$day][$doctor_id]['id'] = $doctor_id;
            $grouped_schedule[$day][$doctor_id]['name'] = function_exists('clinic_website_get_doctor_name')
                ? clinic_website_get_doctor_name($doctor_id, $lang)
                : get_the_title();
            $grouped_schedule[$day][$doctor_id]['url'] = get_permalink();
            $grouped_schedule[$day][$doctor_id]['image'] = get_the_post_thumbnail_url(
                $doctor_id,
                'thumbnail'
            );
            $grouped_schedule[$day][$doctor_id]['specialties'] = $specialty_names;

            $grouped_schedule[$day][$doctor_id]['times'][] = [
                'start' => $start,
                'end'   => $end,
            ];
        }
    }
}

wp_reset_postdata();

?>

<main class="cw-schedules-page" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">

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
                    ? 'View the weekly working hours of our doctors.'
                    : 'برنامه حضور هفتگی پزشکان درمانگاه را مشاهده کنید.';
                ?>
            </p>

        </div>
    </section>

    <section class="cw-schedules-content">
        <div class="cw-schedules-container">

            <?php if (!empty($grouped_schedule)) : ?>

                <div class="cw-schedules-day-list">

                    <?php foreach ($days as $day_key => $day_labels) : ?>

                        <?php if (empty($grouped_schedule[$day_key])) {
                            continue;
                        } ?>

                        <section class="cw-schedules-day">

                            <div class="cw-schedules-day-heading">
                                <span class="cw-schedules-day-icon">▦</span>

                                <h2>
                                    <?php echo esc_html($day_labels[$lang]); ?>
                                </h2>

                                <span class="cw-schedules-doctor-count">
                                    <?php
                                    $count = count($grouped_schedule[$day_key]);

                                    echo esc_html(
                                        $lang === 'en'
                                            ? $count . ' doctors'
                                            : $count . ' پزشک'
                                    );
                                    ?>
                                </span>
                            </div>

                            <div class="cw-schedules-doctors">

                                <?php foreach ($grouped_schedule[$day_key] as $doctor) : ?>

                                    <article class="cw-schedule-doctor">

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

                                                            <span>
                                                                <?php echo esc_html($specialty); ?>
                                                            </span>

                                                        <?php endforeach; ?>

                                                    </div>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <div class="cw-schedule-times">

                                            <?php foreach ($doctor['times'] as $time) : ?>

                                                <div class="cw-schedule-time">
                                                    <span class="cw-schedule-time-icon">◷</span>

                                                    <span dir="ltr">
                                                        <?php echo esc_html($time['start']); ?>
                                                    </span>

                                                    <span class="cw-schedule-time-separator">—</span>

                                                    <span dir="ltr">
                                                        <?php echo esc_html($time['end']); ?>
                                                    </span>
                                                </div>

                                            <?php endforeach; ?>

                                        </div>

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

                        </section>

                    <?php endforeach; ?>

                </div>

            <?php else : ?>

                <div class="cw-schedules-empty">

                    <span>▦</span>

                    <h2>
                        <?php echo $lang === 'en' ? 'No schedules available' : 'برنامه‌ای ثبت نشده است'; ?>
                    </h2>

                    <p>
                        <?php
                        echo $lang === 'en'
                            ? 'Doctors schedules will be displayed here once registered.'
                            : 'پس از ثبت برنامه حضور پزشکان، اطلاعات در این بخش نمایش داده می‌شود.';
                        ?>
                    </p>

                </div>

            <?php endif; ?>

        </div>
    </section>

</main>

<?php get_footer(); ?>
