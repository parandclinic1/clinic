
<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * بارگذاری تنظیمات ظاهری در سایت
 */
add_action('wp_enqueue_scripts', 'clinic_website_enqueue_theme_settings');

function clinic_website_enqueue_theme_settings() {

    // One-time palette refresh: preserve fonts, logos, footer and all other settings.
    $palette_version = 'clinic-medical-palette-2026-12-v1';
    if (get_option('clinic_website_palette_version') !== $palette_version) {
        $saved_settings = get_option('clinic_website_settings', []);
        $saved_settings = is_array($saved_settings) ? $saved_settings : [];
        $saved_settings = array_merge($saved_settings, [
            'primary_color' => '#164A68',
            'gold_color' => '#C5A46D',
            'background_color' => '#F4F8FA',
            'surface_color' => '#FFFFFF',
            'text_color' => '#263B4A',
            'muted_color' => '#718391',
        ]);
        update_option('clinic_website_settings', $saved_settings);
        update_option('clinic_website_palette_version', $palette_version);
    }

    $settings = wp_parse_args(
        get_option('clinic_website_settings', []),
        [
            'primary_color' => '#164A68',
            'gold_color' => '#C5A46D',
            'background_color' => '#F4F8FA',
            'surface_color' => '#FFFFFF',
            'text_color' => '#263B4A',
            'muted_color' => '#718391',
            'persian_font' => 'vazirmatn',
            'english_font' => 'inter'
        ]
    );

    $fonts = [
        'persian_font' => [
            'vazirmatn' => '"Vazirmatn"',
            'iransans' => '"IRANSans"',
            'estedad' => '"Estedad"',
            'yekan' => '"Yekan Bakh"'
        ],
        'english_font' => [
            'inter' => '"Inter"',
            'roboto' => '"Roboto"',
            'poppins' => '"Poppins"'
        ]
    ];

    // Load only the selected Persian font, with its available local weights.
    $font_faces = [
        'iransans' => [
            'family' => 'IRANSans',
            'folder' => 'Iransans',
            'weights' => [
                100 => 'IRANSansXFaNum-Thin.ttf',
                200 => 'IRANSansXFaNum-UltraLight.ttf',
                300 => 'IRANSansXFaNum-Light.ttf',
                400 => 'IRANSansXFaNum-Regular.ttf',
                500 => 'IRANSansXFaNum-Medium.ttf',
                600 => 'IRANSansXFaNum-DemiBold.ttf',
                700 => 'IRANSansXFaNum-Bold.ttf',
                800 => 'IRANSansXFaNum-ExtraBold.ttf',
                900 => 'IRANSansXFaNum-Black.ttf',
            ],
        ],
        'estedad' => [
            'family' => 'Estedad',
            'folder' => 'Estedad',
            'weights' => [
                100 => 'Estedad-Thin.ttf',
                200 => 'Estedad-ExtraLight.ttf',
                300 => 'Estedad-Light.ttf',
                400 => 'Estedad-Regular.ttf',
                500 => 'Estedad-Medium.ttf',
                600 => 'Estedad-SemiBold.ttf',
                700 => 'Estedad-Bold.ttf',
                800 => 'Estedad-ExtraBold.ttf',
                900 => 'Estedad-Black.ttf',
            ],
        ],
        'yekan' => [
            'family' => 'Yekan Bakh',
            'folder' => 'yekan',
            'weights' => [
                100 => 'YekanBakh-Thin.ttf',
                300 => 'YekanBakh-Light.ttf',
                400 => 'YekanBakh-Regular.ttf',
                600 => 'YekanBakh-SemiBold.ttf',
                700 => 'YekanBakh-Bold.ttf',
                800 => 'YekanBakh-ExtraBold.ttf',
                900 => 'YekanBakh-Black.ttf',
            ],
        ],
    ];

    $selected_persian_font = $settings['persian_font'] ?? 'vazirmatn';
    $font_face_css = '';
    if (isset($font_faces[$selected_persian_font])) {
        $font_config = $font_faces[$selected_persian_font];
        foreach ($font_config['weights'] as $weight => $filename) {
            $font_url = CLINIC_WEBSITE_URL . 'assets/fonts/' . $font_config['folder'] . '/' . $filename;
            $font_face_css .= "@font-face{font-family:'" . $font_config['family'] . "';src:url('" . esc_url($font_url) . "') format('truetype');font-style:normal;font-weight:" . (int) $weight . ";font-display:swap;}\\n";
        }
    }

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

    $custom_css = $font_face_css . "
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
            --cw-border: rgba(22, 74, 104, 0.10);
            --cw-glass: rgba(255, 255, 255, 0.84);
            --cw-glass-dark: rgba(22, 74, 104, 0.82);

            --cw-shadow: 0 8px 30px rgba(22, 74, 104, 0.08);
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
