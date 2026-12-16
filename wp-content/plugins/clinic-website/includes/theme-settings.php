
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * بارگذاری تنظیمات ظاهری در سایت
 */
add_action('wp_enqueue_scripts', 'clinic_website_enqueue_theme_settings');

function clinic_website_enqueue_theme_settings() {

    $settings = wp_parse_args(
        get_option('clinic_website_settings', []),
        [
            'primary_color' => '#142B49',
            'gold_color' => '#C6A15B',
            'background_color' => '#F5F7FA',
            'surface_color' => '#FFFFFF',
            'text_color' => '#263447',
            'muted_color' => '#718096',
            'persian_font' => 'vazirmatn',
            'english_font' => 'inter'
        ]
    );

    $fonts = [
        'persian_font' => [
            'vazirmatn' => '"Vazirmatn"',
            'iransans' => '"IRANSans"',
            'estedad' => '"Estedad"'
        ],
        'english_font' => [
            'inter' => '"Inter"',
            'roboto' => '"Roboto"',
            'poppins' => '"Poppins"'
        ]
    ];

    $persian_font = $fonts['persian_font'][$settings['persian_font']]
        ?? '"Vazirmatn"';

    $english_font = $fonts['english_font'][$settings['english_font']]
        ?? '"Inter"';

    $primary = sanitize_hex_color($settings['primary_color'])
        ?: '#142B49';

    $gold = sanitize_hex_color($settings['gold_color'])
        ?: '#C6A15B';

    $background = sanitize_hex_color($settings['background_color'])
        ?: '#F5F7FA';

    $surface = sanitize_hex_color($settings['surface_color'] ?? '')
        ?: '#FFFFFF';

    $text = sanitize_hex_color($settings['text_color'] ?? '')
        ?: '#263447';

    $muted = sanitize_hex_color($settings['muted_color'] ?? '')
        ?: '#718096';

    wp_enqueue_style(
        'clinic-website-variables',
        CLINIC_WEBSITE_URL . 'frontend/css/variables.css',
        [],
        CLINIC_WEBSITE_VERSION
    );

    $custom_css = "
        :root {
            --cw-primary: {$primary};
            --cw-gold: {$gold};
            --cw-background: {$background};
            --cw-surface: {$surface};
            --cw-card-bg: {$surface};
            --cw-input-bg: {$surface};
            --cw-text: {$text};
            --cw-muted: {$muted};

            --cw-white: #ffffff;
            --cw-border: rgba(20, 43, 73, 0.10);
            --cw-glass: rgba(255, 255, 255, 0.78);
            --cw-glass-dark: rgba(20, 43, 73, 0.82);

            --cw-shadow: 0 8px 30px rgba(20, 43, 73, 0.08);
            --cw-radius: 16px;
            --cw-radius-small: 10px;

            --cw-font-fa: {$persian_font}, Tahoma, sans-serif;
            --cw-font-en: {$english_font}, Arial, sans-serif;
        }

        html[lang^='fa'] body,
        html[dir='rtl'] body {
            font-family: var(--cw-font-fa);
        }

        html[lang^='en'] body,
        html[dir='ltr'] body {
            font-family: var(--cw-font-en);
        }

        body {
            background-color: var(--cw-background);
            color: var(--cw-text);
        }
    ";

    wp_add_inline_style(
        'clinic-website-variables',
        $custom_css
    );

    wp_enqueue_script(
        'clinic-website-theme',
        CLINIC_WEBSITE_URL . 'frontend/js/theme.js',
        [],
        CLINIC_WEBSITE_VERSION,
        false
    );
}

/**
 * بارگذاری استایل‌های حالت تاریک پس از استایل تمام صفحات.
 */
add_action('wp_enqueue_scripts', 'clinic_website_enqueue_theme_mode_styles', 99);

function clinic_website_enqueue_theme_mode_styles()
{
    wp_enqueue_style(
        'clinic-website-theme-modes',
        CLINIC_WEBSITE_URL . 'frontend/css/theme-modes.css',
        ['clinic-website-variables'],
        CLINIC_WEBSITE_VERSION
    );
}
