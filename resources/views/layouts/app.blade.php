<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نظام إدارة مراكز التخاطب والتأهيل') | {{ $centerSettings['center_name'] ?? 'مركز الأمل' }}</title>

    <!-- Google Fonts: Baloo Bhaijaan 2 (Primary) + Cairo (Fallback) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@400;500;600;700;800&family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    @php
        if (!function_exists('hexToRgb')) {
            function hexToRgb($hex) {
                $hex = ltrim($hex, '#');
                if (strlen($hex) == 3) {
                    $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
                }
                $r = hexdec(substr($hex, 0, 2));
                $g = hexdec(substr($hex, 2, 2));
                $b = hexdec(substr($hex, 4, 2));
                return ["r" => $r, "g" => $g, "b" => $b];
            }
        }
        if (!function_exists('mixColors')) {
            function mixColors($color1, $color2, $weight) {
                $w = $weight / 100;
                $r = round($color1['r'] * $w + $color2['r'] * (1 - $w));
                $g = round($color1['g'] * $w + $color2['g'] * (1 - $w));
                $b = round($color1['b'] * $w + $color2['b'] * (1 - $w));
                return "$r $g $b";
            }
        }
        if (!function_exists('generatePalette')) {
            function generatePalette($hex) {
                $base = hexToRgb($hex);
                $white = ["r" => 255, "g" => 255, "b" => 255];
                $black = ["r" => 0, "g" => 0, "b" => 0];
                return [
                    50 => mixColors($base, $white, 10),
                    100 => mixColors($base, $white, 20),
                    200 => mixColors($base, $white, 40),
                    300 => mixColors($base, $white, 60),
                    400 => mixColors($base, $white, 80),
                    500 => mixColors($base, $white, 100),
                    600 => mixColors($base, $black, 80),
                    700 => mixColors($base, $black, 60),
                    800 => mixColors($base, $black, 40),
                    900 => mixColors($base, $black, 20),
                    950 => mixColors($base, $black, 10),
                ];
            }
        }

        $primaryColor = $centerSettings['primary_color'] ?? '#6C43E0';
        $secondaryColor = $centerSettings['secondary_color'] ?? '#2E1A73';
        $accentColor = $centerSettings['accent_color'] ?? '#FFD166';
        $serverThemeMode = ($centerSettings['theme_mode'] ?? 'light') === 'dark' ? 'dark' : 'light';
        $serverThemeTs = (int) ($centerSettings['theme_updated_at'] ?? 0);

        $primaryPalette = generatePalette($primaryColor);
        $secondaryPalette = generatePalette($secondaryColor);
        $accentPalette = generatePalette($accentColor);

        $primaryRgb = $primaryPalette[500];
        $secondaryRgb = $secondaryPalette[500];
        $accentRgb = $accentPalette[500];
    @endphp

    <!-- Synchronous Theme Init (prevents flash of wrong theme on page load) -->
    <script>
        (function() {
            try {
                var srvMode = @json($serverThemeMode);
                var srvTs = Number(@json($serverThemeTs)) || 0;
                var storedMode = localStorage.getItem('tk_theme_mode');
                var storedTs = Number(localStorage.getItem('tk_theme_ts') || '0');
                var mode = srvMode;
                if (srvTs > storedTs) {
                    mode = srvMode;
                    localStorage.setItem('tk_theme_mode', mode);
                    localStorage.setItem('tk_theme_ts', String(srvTs));
                } else if (storedMode === 'dark' || storedMode === 'light') {
                    mode = storedMode;
                }
                document.documentElement.setAttribute('data-theme', mode);
                document.documentElement.classList.toggle('dark', mode === 'dark');
            } catch (e) {
                document.documentElement.setAttribute('data-theme', @json($serverThemeMode));
            }
        })();
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Baloo Bhaijaan 2"', 'Cairo', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            primary: 'rgb(var(--brand-primary) / <alpha-value>)',
                            secondary: 'rgb(var(--brand-secondary) / <alpha-value>)',
                            accent: 'rgb(var(--brand-accent) / <alpha-value>)',
                            50: 'rgb(var(--brand-primary-50) / <alpha-value>)',
                            100: 'rgb(var(--brand-primary-100) / <alpha-value>)',
                            200: 'rgb(var(--brand-primary-200) / <alpha-value>)',
                            300: 'rgb(var(--brand-primary-300) / <alpha-value>)',
                            400: 'rgb(var(--brand-primary-400) / <alpha-value>)',
                            500: 'rgb(var(--brand-primary) / <alpha-value>)',
                            600: 'rgb(var(--brand-primary-600) / <alpha-value>)',
                            700: 'rgb(var(--brand-primary-700) / <alpha-value>)',
                            800: 'rgb(var(--brand-primary-800) / <alpha-value>)',
                            900: 'rgb(var(--brand-primary-900) / <alpha-value>)',
                            950: 'rgb(var(--brand-primary-950) / <alpha-value>)',
                        },
                        teal: {
                            50: 'rgb(var(--brand-primary-50) / <alpha-value>)',
                            100: 'rgb(var(--brand-primary-100) / <alpha-value>)',
                            200: 'rgb(var(--brand-primary-200) / <alpha-value>)',
                            300: 'rgb(var(--brand-primary-300) / <alpha-value>)',
                            400: 'rgb(var(--brand-primary-400) / <alpha-value>)',
                            500: 'rgb(var(--brand-primary) / <alpha-value>)',
                            600: 'rgb(var(--brand-primary-600) / <alpha-value>)',
                            700: 'rgb(var(--brand-primary-700) / <alpha-value>)',
                            800: 'rgb(var(--brand-primary-800) / <alpha-value>)',
                            900: 'rgb(var(--brand-primary-900) / <alpha-value>)',
                            950: 'rgb(var(--brand-primary-950) / <alpha-value>)',
                        },
                        indigo: {
                            50: 'rgb(var(--brand-secondary-50) / <alpha-value>)',
                            100: 'rgb(var(--brand-secondary-100) / <alpha-value>)',
                            200: 'rgb(var(--brand-secondary-200) / <alpha-value>)',
                            300: 'rgb(var(--brand-secondary-300) / <alpha-value>)',
                            400: 'rgb(var(--brand-secondary-400) / <alpha-value>)',
                            500: 'rgb(var(--brand-secondary) / <alpha-value>)',
                            600: 'rgb(var(--brand-secondary-600) / <alpha-value>)',
                            700: 'rgb(var(--brand-secondary-700) / <alpha-value>)',
                            800: 'rgb(var(--brand-secondary-800) / <alpha-value>)',
                            900: 'rgb(var(--brand-secondary-900) / <alpha-value>)',
                            950: 'rgb(var(--brand-secondary-950) / <alpha-value>)',
                        },
                        amber: {
                            50: 'rgb(var(--brand-accent-50) / <alpha-value>)',
                            100: 'rgb(var(--brand-accent-100) / <alpha-value>)',
                            200: 'rgb(var(--brand-accent-200) / <alpha-value>)',
                            300: 'rgb(var(--brand-accent-300) / <alpha-value>)',
                            400: 'rgb(var(--brand-accent-400) / <alpha-value>)',
                            500: 'rgb(var(--brand-accent) / <alpha-value>)',
                            600: 'rgb(var(--brand-accent-600) / <alpha-value>)',
                            700: 'rgb(var(--brand-accent-700) / <alpha-value>)',
                            800: 'rgb(var(--brand-accent-800) / <alpha-value>)',
                            900: 'rgb(var(--brand-accent-900) / <alpha-value>)',
                            950: 'rgb(var(--brand-accent-950) / <alpha-value>)',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome Free 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.5/dist/cdn.min.js"></script>

    <!-- New Design Theme Styles + Dynamic White-Label Branding + Animated Dark Mode -->
    <style>
        :root {
            --brand-primary: {{ $primaryRgb }};
            --brand-secondary: {{ $secondaryRgb }};
            --brand-accent: {{ $accentRgb }};

            @foreach([50, 100, 200, 300, 400, 600, 700, 800, 900, 950] as $s)
            --brand-primary-{{ $s }}: {{ $primaryPalette[$s] }};
            --brand-secondary-{{ $s }}: {{ $secondaryPalette[$s] }};
            --brand-accent-{{ $s }}: {{ $accentPalette[$s] }};
            @endforeach

            --brand-primary-hex: {{ $primaryColor }};
            --brand-secondary-hex: {{ $secondaryColor }};
            --brand-accent-hex: {{ $accentColor }};

            /* Dynamic White-Label Brand Tokens */
            --tk-primary: var(--brand-primary-hex);
            --tk-deep: var(--brand-secondary-hex);
            --tk-accent: var(--brand-accent-hex);
            --tk-primary-soft: color-mix(in srgb, var(--tk-primary) 13%, #FFFFFF);
            --tk-primary-soft-hover: color-mix(in srgb, var(--tk-primary) 21%, #FFFFFF);
            --tk-primary-border: color-mix(in srgb, var(--tk-primary) 24%, #FFFFFF);
            --tk-primary-ink: color-mix(in srgb, var(--tk-primary) 72%, #13082E);
            --tk-sidebar-bg: var(--tk-deep);
            --tk-sidebar-hover: color-mix(in srgb, var(--tk-deep) 78%, #FFFFFF);
            --tk-sidebar-thumb: color-mix(in srgb, var(--tk-primary) 75%, #FFFFFF);

            /* Light Mode Surfaces */
            --surface-cream: #FFF6EA;
            --tk-bg: #FFF6EA;
            --tk-card: #FFFFFF;
            --tk-card-alt: #FAF7FF;
            --tk-ink: #221A45;
            --tk-muted: #55507A;
            --tk-row-line: color-mix(in srgb, var(--tk-primary) 10%, #FFFFFF);
            --tk-input-bg: #FFFFFF;
            --ink-plum: var(--tk-ink);
            --sidebar-purple: var(--tk-sidebar-bg);
            --sidebar-hover: var(--tk-sidebar-hover);
        }

        /* ===== Smooth Animated Theme Transition ===== */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }
        ::view-transition-old(root) { z-index: 1; }
        ::view-transition-new(root) { z-index: 9999; }

        html.tk-theme-transitioning,
        html.tk-theme-transitioning *,
        html.tk-theme-transitioning *::before,
        html.tk-theme-transitioning *::after {
            transition: background-color 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                        color 0.32s ease,
                        border-color 0.35s ease,
                        box-shadow 0.35s ease,
                        fill 0.32s ease,
                        stroke 0.32s ease !important;
        }

        body {
            font-family: 'Baloo Bhaijaan 2', 'Cairo', sans-serif;
            background-color: var(--tk-bg);
            color: var(--tk-ink);
        }

        [x-cloak] { display: none !important; }

        /* Dynamic Brand Color Bridges for Arbitrary Tailwind Classes Across All Views */
        .bg-\[\#6C43E0\] { background-color: var(--tk-primary) !important; }
        .hover\:bg-\[\#6C43E0\]:hover { background-color: var(--tk-primary) !important; }
        .text-\[\#6C43E0\] { color: var(--tk-primary) !important; }
        .border-\[\#6C43E0\], .focus\:border-\[\#6C43E0\]:focus { border-color: var(--tk-primary) !important; }
        .bg-\[\#2E1A73\] { background-color: var(--tk-deep) !important; }
        .text-\[\#2E1A73\] { color: var(--tk-deep) !important; }
        .bg-\[\#43299A\] { background-color: var(--tk-sidebar-hover) !important; }
        .bg-\[\#EEE8FF\] { background-color: var(--tk-primary-soft) !important; }
        .hover\:bg-\[\#EEE8FF\]:hover { background-color: var(--tk-primary-soft) !important; }
        .text-\[\#3C1F94\] { color: var(--tk-primary-ink) !important; }
        .border-\[\#E4D9FF\] { border-color: var(--tk-primary-border) !important; }
        .bg-\[\#FFD166\] { background-color: var(--tk-accent) !important; }
        .text-\[\#FFD166\] { color: var(--tk-accent) !important; }

        /* Dynamic Playful Sidebar */
        .new-sidebar {
            background: var(--tk-sidebar-bg);
            color: #FFFFFF;
        }

        .new-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 38px;
            padding: 4px 8px;
            border-radius: 14px;
            color: rgba(255, 255, 255, 0.88);
            font-size: 15px;
            font-weight: 500;
            transition: background-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
        }

        .new-nav a:hover {
            background: var(--tk-sidebar-hover);
            color: #FFFFFF;
        }

        .new-nav a.on {
            background: #FFFFFF;
            color: var(--tk-deep);
            font-weight: 700;
        }

        .new-nav .nav-ic {
            width: 28px;
            height: 28px;
            flex: none;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #231455;
        }

        .ic, .new-nav svg {
            width: 18px;
            height: 18px;
            flex: none;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* New Table Style */
        .t {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            overflow: clip;
            border-radius: 14px;
        }

        .t th {
            text-align: right;
            font-weight: 700;
            font-size: 14px;
            color: var(--tk-primary-ink);
            background: var(--tk-primary-soft);
            padding: 12px 14px;
        }

        .t td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--tk-row-line);
        }

        /* ===== Takhatob Shared Design System ===== */
        .tk-head {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: center;
            justify-content: space-between;
            background: var(--tk-primary);
            color: #FFFFFF;
            border-radius: 28px;
            padding: 20px 26px;
        }
        .tk-head h1, .tk-head h2 {
            font-size: 26px;
            font-weight: 800;
            color: #FFFFFF;
            margin: 0;
        }
        .tk-head p {
            font-size: 14.5px;
            color: rgba(255, 255, 255, 0.88);
            margin: 2px 0 0;
        }
        .tk-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }
        .tk-stat {
            border-radius: 24px;
            padding: 16px 22px;
            font-weight: 700;
            background: var(--tk-accent);
            color: #3A2500;
        }
        .tk-stat b {
            display: block;
            font-size: 38px;
            font-weight: 800;
            line-height: 1.35;
        }
        .tk-stat:nth-child(2) { background: #FF8F82; color: #3D0A05; }
        .tk-stat:nth-child(3) { background: #7CD4FF; color: #052F47; }
        .tk-stat:nth-child(4) { background: #5EE0B5; color: #043526; }

        .tk-card {
            background: var(--tk-card);
            border-radius: 26px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .tk-card h2, .tk-card h3 {
            font-weight: 800;
            color: var(--tk-ink);
        }

        .tk-btn {
            min-height: 44px;
            padding: 0 20px;
            border: 0;
            border-radius: 99px;
            font-size: 14.5px;
            font-weight: 700;
            background: var(--tk-primary);
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: filter 0.15s ease, transform 0.12s ease;
            cursor: pointer;
        }
        .tk-btn:hover { filter: brightness(.94); }
        .tk-btn:active { transform: scale(.98); }
        .tk-btn.sun { background: var(--tk-accent); color: #2E1A00; }
        .tk-btn.white { background: #FFFFFF; color: var(--tk-primary-ink); }
        .tk-btn.soft { background: var(--tk-primary-soft); color: var(--tk-primary-ink); }
        .tk-btn.green { background: #0F7A58; color: #FFFFFF; }
        .tk-btn.red { background: #FFE0DC; color: #8F1F14; }
        .tk-btn.sm { min-height: 36px; padding: 0 14px; font-size: 13px; }

        .tk-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 99px;
            padding: 3px 12px;
            font-size: 13px;
            font-weight: 700;
            background: var(--tk-primary-soft);
            color: var(--tk-primary-ink);
        }
        .tk-tag.ok { background: #D5F7EA; color: #075A41; }
        .tk-tag.bad { background: #FFE0DC; color: #8F1F14; }
        .tk-tag.warn { background: #FFE9B0; color: #4A3000; }

        .tk-ava {
            display: inline-flex;
            width: 42px;
            height: 42px;
            flex: none;
            border-radius: 50%;
            background: #FF9BC4;
            color: #45061F;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
        }

        .tk-field {
            min-height: 44px;
            border: 2px solid var(--tk-primary-border);
            border-radius: 16px;
            padding: 8px 14px;
            font-size: 14px;
            font-weight: 600;
            background: var(--tk-input-bg);
            color: var(--tk-ink);
            outline: none;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .tk-field:focus { border-color: var(--tk-primary); }

        .tk-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 16px;
            overflow: clip;
        }
        .tk-table th {
            text-align: right;
            background: var(--tk-primary-soft);
            color: var(--tk-primary-ink);
            padding: 12px 14px;
            font-size: 14px;
            font-weight: 700;
        }
        .tk-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--tk-row-line);
            font-size: 14px;
        }
        .tk-table tbody tr:hover {
            background: color-mix(in srgb, var(--tk-primary) 5%, transparent);
        }

        .tk-bubble {
            background: #FFF0C9;
            border-radius: 22px 6px 22px 22px;
            padding: 14px 16px;
            color: #221A45;
        }
        .tk-reply {
            background: #E4F6FF;
            border-radius: 6px 22px 22px 22px;
            padding: 12px 16px;
            color: #052F47;
        }
        .tk-modal-head {
            background: var(--tk-primary);
            color: #FFFFFF;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Open Tabs Bar (Multi-Tab Navigation) */
        .tk-tabs-wrap {
            padding: 6px 16px 0;
        }
        @media (min-width: 768px) {
            .tk-tabs-wrap { padding: 8px 28px 0; }
        }
        .tk-tabs {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            border-bottom: 3px solid var(--tk-primary);
            scrollbar-width: thin;
        }
        .tk-tab {
            display: flex;
            flex: none;
            align-items: center;
            background: var(--tk-primary-soft);
            border-radius: 16px 16px 0 0;
            transition: background-color 0.15s ease;
        }
        .tk-tab:hover {
            background: var(--tk-primary-soft-hover);
        }
        .tk-tab a,
        .tk-tab button {
            border: 0;
            background: none;
            color: var(--tk-primary-ink);
            font-weight: 700;
            font-size: 14px;
            min-height: 42px;
            padding: 0 14px;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }
        .tk-tab .x {
            padding: 0 10px 0 12px;
            font-size: 18px;
            line-height: 1;
            opacity: 0.78;
        }
        .tk-tab .x:hover { opacity: 1; }
        .tk-tab.on {
            background: var(--tk-primary);
        }
        .tk-tab.on a,
        .tk-tab.on button {
            color: #FFFFFF;
        }

        /* Theme Toggle Button in Header */
        .tk-theme-btn {
            height: 46px;
            padding: 0 14px;
            border-radius: 999px;
            border: 2px solid var(--tk-primary-border);
            background: var(--tk-card);
            color: var(--tk-primary-ink);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.18s ease, background-color 0.25s ease, border-color 0.25s ease, color 0.25s ease;
        }
        .tk-theme-btn:hover { transform: translateY(-1px); background: var(--tk-primary-soft); }
        .tk-theme-btn:active { transform: scale(0.95); }
        .tk-theme-btn .tk-sun-icon { display: none; color: #FFD166; }
        .tk-theme-btn .tk-moon-icon { display: inline-flex; color: var(--tk-primary); }
        html[data-theme="dark"] .tk-theme-btn .tk-sun-icon { display: inline-flex; }
        html[data-theme="dark"] .tk-theme-btn .tk-moon-icon { display: none; }

        /* ==================== DARK MODE (Global Across All Pages) ==================== */
        html[data-theme="dark"] {
            color-scheme: dark;
            --tk-bg: #110E22;
            --tk-card: #1B1633;
            --tk-card-alt: #241E44;
            --tk-ink: #F4F1FF;
            --tk-muted: #B6ADD6;
            --tk-input-bg: #221C3E;
            --tk-primary-soft: color-mix(in srgb, var(--tk-primary) 24%, #1B1633);
            --tk-primary-soft-hover: color-mix(in srgb, var(--tk-primary) 34%, #1B1633);
            --tk-primary-border: color-mix(in srgb, var(--tk-primary) 38%, #2C244E);
            --tk-primary-ink: color-mix(in srgb, var(--tk-primary) 32%, #FFFFFF);
            --tk-row-line: #2C254D;
            --tk-sidebar-bg: color-mix(in srgb, var(--tk-deep) 62%, #070512);
            --tk-sidebar-hover: color-mix(in srgb, var(--tk-deep) 74%, #2B2252);
        }

        html[data-theme="dark"] body {
            background-color: var(--tk-bg) !important;
            color: var(--tk-ink) !important;
        }

        html[data-theme="dark"] .new-sidebar {
            border-left: 1px solid #2B244C;
        }
        html[data-theme="dark"] .new-nav a.on {
            background: var(--tk-primary);
            color: #FFFFFF;
        }

        /* Surfaces & Cards */
        html[data-theme="dark"] .bg-\[\#FFF6EA\],
        html[data-theme="dark"] .bg-slate-50,
        html[data-theme="dark"] .bg-slate-100,
        html[data-theme="dark"] .bg-gray-50,
        html[data-theme="dark"] .bg-gray-100 {
            background-color: #211B3D !important;
        }
        html[data-theme="dark"] .bg-white,
        html[data-theme="dark"] .bg-white\/95,
        html[data-theme="dark"] .bg-white\/90,
        html[data-theme="dark"] .bg-white\/80,
        html[data-theme="dark"] .tk-card {
            background-color: var(--tk-card) !important;
            color: var(--tk-ink);
        }
        html[data-theme="dark"] .tk-card,
        html[data-theme="dark"] .bg-white.rounded-3xl,
        html[data-theme="dark"] .bg-white.rounded-2xl {
            border-color: #2E2652 !important;
        }
        html[data-theme="dark"] .hover\:bg-slate-50:hover,
        html[data-theme="dark"] .hover\:bg-slate-100:hover,
        html[data-theme="dark"] .hover\:bg-gray-50:hover {
            background-color: #2A234B !important;
        }

        /* Borders & Dividers */
        html[data-theme="dark"] .border-slate-100,
        html[data-theme="dark"] .border-slate-200,
        html[data-theme="dark"] .border-slate-200\/80,
        html[data-theme="dark"] .border-slate-300,
        html[data-theme="dark"] .border-gray-100,
        html[data-theme="dark"] .border-gray-200,
        html[data-theme="dark"] .border-\[\#EEE8FF\],
        html[data-theme="dark"] .border-\[\#F3EEFF\],
        html[data-theme="dark"] .border-\[\#F0EBFA\] {
            border-color: #302854 !important;
        }
        html[data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html[data-theme="dark"] .divide-slate-200 > :not([hidden]) ~ :not([hidden]),
        html[data-theme="dark"] .divide-gray-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #2C254D !important;
        }

        /* Text Contrast */
        html[data-theme="dark"] .text-slate-900,
        html[data-theme="dark"] .text-slate-800,
        html[data-theme="dark"] .text-gray-900,
        html[data-theme="dark"] .text-gray-800,
        html[data-theme="dark"] .text-\[\#221A45\] {
            color: #F4F1FF !important;
        }
        html[data-theme="dark"] .text-slate-700,
        html[data-theme="dark"] .text-slate-600,
        html[data-theme="dark"] .text-gray-700,
        html[data-theme="dark"] .text-gray-600,
        html[data-theme="dark"] .text-\[\#55507A\] {
            color: #CBC3E6 !important;
        }
        html[data-theme="dark"] .text-slate-500,
        html[data-theme="dark"] .text-slate-400,
        html[data-theme="dark"] .text-gray-500,
        html[data-theme="dark"] .text-gray-400 {
            color: #9D93BF !important;
        }

        /* Form Controls */
        html[data-theme="dark"] input:not([type="color"]):not([type="checkbox"]):not([type="radio"]):not([type="range"]),
        html[data-theme="dark"] select,
        html[data-theme="dark"] textarea {
            background-color: var(--tk-input-bg) !important;
            color: #F4F1FF !important;
            border-color: #3A3166 !important;
        }
        html[data-theme="dark"] input::placeholder,
        html[data-theme="dark"] textarea::placeholder {
            color: #8D83B3 !important;
        }
        html[data-theme="dark"] .ts-control,
        html[data-theme="dark"] .ts-dropdown {
            background-color: var(--tk-input-bg) !important;
            color: #F4F1FF !important;
            border-color: #3A3166 !important;
        }
        html[data-theme="dark"] .ts-control input,
        html[data-theme="dark"] .ts-dropdown .option {
            color: #F4F1FF !important;
        }
        html[data-theme="dark"] .ts-dropdown .active {
            background-color: var(--tk-primary-soft) !important;
            color: #FFFFFF !important;
        }

        /* Soft Badges & Bubbles in Dark Mode */
        html[data-theme="dark"] .tk-btn.white {
            background: #28214A;
            color: #FFFFFF;
            border: 1px solid #3C326B;
        }
        html[data-theme="dark"] .tk-tag.ok { background: #0E3E31; color: #7AF2CA; }
        html[data-theme="dark"] .tk-tag.bad { background: #4A191C; color: #FFA8A1; }
        html[data-theme="dark"] .tk-tag.warn { background: #473610; color: #FFE08A; }
        html[data-theme="dark"] .tk-bubble { background: #3B2E17; color: #FFF3D1; }
        html[data-theme="dark"] .tk-reply { background: #13314A; color: #D4F0FF; }

        /* SweetAlert2 & FullCalendar Dark Support */
        html[data-theme="dark"] .swal2-popup {
            background: #1B1633 !important;
            color: #F4F1FF !important;
            border: 1px solid #342B5E;
        }
        html[data-theme="dark"] .swal2-title,
        html[data-theme="dark"] .swal2-html-container {
            color: #F4F1FF !important;
        }
        html[data-theme="dark"] .fc {
            --fc-border-color: #2F2754;
            --fc-page-bg-color: #1B1633;
            --fc-neutral-bg-color: #241E44;
            --fc-today-bg-color: rgba(108, 67, 224, 0.16);
            color: #F4F1FF;
        }
        html[data-theme="dark"] .fc .fc-col-header-cell,
        html[data-theme="dark"] .fc .fc-daygrid-day-number,
        html[data-theme="dark"] .fc .fc-list-day-cushion {
            color: #E8E2FF;
            background-color: #221C3E;
        }

        /* Keep vivid stat/accent text readable in Dark Mode */
        html[data-theme="dark"] .tk-stat,
        html[data-theme="dark"] .tk-stat * {
            color: #241500 !important;
        }
        html[data-theme="dark"] .tk-stat:nth-child(2),
        html[data-theme="dark"] .tk-stat:nth-child(2) * { color: #3D0A05 !important; }
        html[data-theme="dark"] .tk-stat:nth-child(3),
        html[data-theme="dark"] .tk-stat:nth-child(3) * { color: #052F47 !important; }
        html[data-theme="dark"] .tk-stat:nth-child(4),
        html[data-theme="dark"] .tk-stat:nth-child(4) * { color: #043526 !important; }

        /* Print cleanup */
        @media print {
            aside.new-sidebar, header, footer, .tk-tabs-wrap, .tk-di-stage { display: none !important; }
            body { background: #FFFFFF !important; color: #000000 !important; }
        }

        /* ==================== Dynamic Island (iPhone-Style Live Notification Center) ==================== */
        .tk-di-stage {
            position: fixed;
            top: 12px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9990;
            pointer-events: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: min(460px, calc(100vw - 24px));
        }

        .tk-di {
            pointer-events: auto;
            background: linear-gradient(180deg, #16112B 0%, #0C0918 100%);
            color: #F6F3FF;
            border: 1.5px solid rgba(255, 255, 255, 0.13);
            box-shadow: 0 20px 50px rgba(8, 5, 20, 0.55), 0 0 0 1px rgba(108, 67, 224, 0.28) inset;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            overflow: hidden;
            transform-origin: top center;
            transition:
                width 0.48s cubic-bezier(0.22, 1.28, 0.36, 1),
                border-radius 0.44s cubic-bezier(0.22, 1.2, 0.36, 1),
                transform 0.44s cubic-bezier(0.22, 1.28, 0.36, 1),
                opacity 0.28s ease,
                box-shadow 0.35s ease;
        }

        .tk-di.is-hidden {
            opacity: 0;
            transform: translateY(-135%) scale(0.74);
            pointer-events: none;
            width: 140px;
            border-radius: 999px;
        }

        .tk-di.is-compact {
            opacity: 1;
            transform: translateY(0) scale(1);
            width: min(370px, calc(100vw - 28px));
            border-radius: 999px;
            cursor: pointer;
        }
        .tk-di.is-compact:hover {
            transform: translateY(1px) scale(1.02);
            box-shadow: 0 24px 55px rgba(8, 5, 20, 0.65), 0 0 0 1.5px rgba(255, 255, 255, 0.22) inset;
        }

        .tk-di.is-expanded {
            opacity: 1;
            transform: translateY(0) scale(1);
            width: min(460px, calc(100vw - 24px));
            border-radius: 30px;
            cursor: default;
        }

        /* Tone Ambient Glows */
        .tk-di[data-tone="coral"] { box-shadow: 0 20px 50px rgba(255, 111, 97, 0.28), 0 0 0 1.5px rgba(255, 143, 130, 0.38) inset; }
        .tk-di[data-tone="mint"]  { box-shadow: 0 20px 50px rgba(94, 224, 181, 0.26), 0 0 0 1.5px rgba(94, 224, 181, 0.38) inset; }
        .tk-di[data-tone="purple"]{ box-shadow: 0 20px 50px rgba(108, 67, 224, 0.34), 0 0 0 1.5px rgba(167, 139, 250, 0.42) inset; }
        .tk-di[data-tone="amber"] { box-shadow: 0 20px 50px rgba(255, 209, 102, 0.25), 0 0 0 1.5px rgba(255, 209, 102, 0.38) inset; }
        .tk-di[data-tone="sky"]   { box-shadow: 0 20px 50px rgba(124, 212, 255, 0.25), 0 0 0 1.5px rgba(124, 212, 255, 0.38) inset; }

        .tk-di-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px 8px 14px;
            min-height: 50px;
        }
        .tk-di.is-expanded .tk-di-pill { display: none; }

        .tk-di-ic {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            flex: none;
            font-size: 15px;
            position: relative;
        }
        .tk-di[data-tone="coral"] .tk-di-ic  { background: rgba(255, 111, 97, 0.22); color: #FF8F82; }
        .tk-di[data-tone="mint"] .tk-di-ic   { background: rgba(94, 224, 181, 0.22); color: #5EE0B5; }
        .tk-di[data-tone="purple"] .tk-di-ic { background: rgba(167, 139, 250, 0.22); color: #C4B5FD; }
        .tk-di[data-tone="amber"] .tk-di-ic  { background: rgba(255, 209, 102, 0.22); color: #FFD166; }
        .tk-di[data-tone="sky"] .tk-di-ic    { background: rgba(124, 212, 255, 0.22); color: #7CD4FF; }

        .tk-di-wave {
            display: flex;
            align-items: center;
            gap: 2.5px;
            height: 18px;
            margin-right: auto;
            flex: none;
        }
        .tk-di-wave i {
            display: block;
            width: 3px;
            height: 6px;
            border-radius: 99px;
            background: currentColor;
            opacity: 0.85;
            animation: tkDiBar 1.1s ease-in-out infinite;
        }
        .tk-di-wave i:nth-child(2) { animation-delay: 0.16s; }
        .tk-di-wave i:nth-child(3) { animation-delay: 0.32s; }
        .tk-di-wave i:nth-child(4) { animation-delay: 0.48s; }
        @keyframes tkDiBar {
            0%, 100% { height: 5px; opacity: 0.55; }
            50% { height: 16px; opacity: 1; }
        }

        .tk-di-card {
            display: none;
            padding: 16px 18px 14px;
            flex-direction: column;
            gap: 12px;
        }
        .tk-di.is-expanded .tk-di-card { display: flex; }

        .tk-di-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            color: #FFFFFF;
        }
        .tk-di[data-tone="coral"] .tk-di-badge  { background: rgba(255, 111, 97, 0.22); color: #FFA89E; }
        .tk-di[data-tone="mint"] .tk-di-badge   { background: rgba(94, 224, 181, 0.22); color: #8EF5D2; }
        .tk-di[data-tone="purple"] .tk-di-badge { background: rgba(167, 139, 250, 0.24); color: #DDD6FE; }
        .tk-di[data-tone="amber"] .tk-di-badge  { background: rgba(255, 209, 102, 0.22); color: #FFE394; }
        .tk-di[data-tone="sky"] .tk-di-badge    { background: rgba(124, 212, 255, 0.22); color: #BAE6FD; }

        .tk-di-body {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 18px;
            padding: 11px 14px;
            font-size: 13.5px;
            line-height: 1.65;
            color: #EAE4FF;
        }

        .tk-di-btn {
            border: 0;
            border-radius: 999px;
            min-height: 36px;
            padding: 0 14px;
            font-size: 12.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.14s ease, filter 0.15s ease;
        }
        .tk-di-btn:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .tk-di-btn.primary { background: var(--tk-primary); color: #FFFFFF; }
        .tk-di-btn.amber   { background: #FFD166; color: #2E1A00; }
        .tk-di-btn.green   { background: #12B886; color: #FFFFFF; }
        .tk-di-btn.ghost   { background: rgba(255, 255, 255, 0.11); color: #E8E2FF; }
        .tk-di-btn.icon    { width: 32px; min-height: 32px; padding: 0; background: rgba(255, 255, 255, 0.1); color: #DDD6FE; }

        .tk-mute-btn {
            height: 46px;
            width: 46px;
            border-radius: 999px;
            border: 2px solid var(--tk-primary-border);
            background: var(--tk-card);
            color: var(--tk-primary-ink);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.16s ease, background-color 0.2s ease;
        }
        .tk-mute-btn:hover { background: var(--tk-primary-soft); transform: translateY(-1px); }
        .tk-mute-btn.is-muted { color: #E11D48; border-color: #FDA4AF; }

        /* Subtle Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: var(--tk-bg);
        }
        ::-webkit-scrollbar-thumb {
            background: var(--tk-primary-border);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--tk-primary);
        }
        .new-sidebar::-webkit-scrollbar-track {
            background: var(--tk-sidebar-bg);
        }
        .new-sidebar::-webkit-scrollbar-thumb {
            background: var(--tk-sidebar-thumb);
        }

        /* ==================== Snappy & Crisp Screen-to-Screen Transitions ==================== */
        @view-transition {
            navigation: auto;
        }
        html:not(.tk-theme-ripple) main.tk-page-stage {
            view-transition-name: tk-page-stage;
        }
        html:not(.tk-theme-ripple) aside.new-sidebar {
            view-transition-name: tk-sidebar;
        }
        ::view-transition-old(tk-sidebar),
        ::view-transition-new(tk-sidebar) {
            animation: none;
        }
        ::view-transition-old(tk-page-stage) {
            animation: 120ms cubic-bezier(0.4, 0, 1, 1) both tkVtOut;
        }
        ::view-transition-new(tk-page-stage) {
            animation: 210ms cubic-bezier(0.16, 1, 0.3, 1) both tkVtIn;
        }
        @keyframes tkVtOut {
            from { opacity: 1; transform: translate3d(0, 0, 0); }
            to   { opacity: 0; transform: translate3d(-26px, 0, 0); }
        }
        @keyframes tkVtIn {
            from { opacity: 0; transform: translate3d(28px, 0, 0); }
            to   { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        /* Fallback crisp entrance for browsers without native View Transitions */
        @supports not (view-transition-name: tk-page-stage) {
            main.tk-page-stage {
                animation: tkPageEnter 200ms cubic-bezier(0.16, 1, 0.3, 1) both;
                will-change: opacity, transform;
            }
        }
        @keyframes tkPageEnter {
            from { opacity: 0; transform: translate3d(22px, 0, 0); }
            to   { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        /* Fast Top Navigation Progress Bar */
        #tk-nav-progress {
            position: fixed;
            top: 0;
            right: 0;
            left: 0;
            height: 3px;
            z-index: 99999;
            pointer-events: none;
            opacity: 0;
            transition: opacity 120ms ease;
        }
        #tk-nav-progress .tk-np-bar {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--tk-primary, #6C43E0), var(--tk-accent, #FFD166), var(--tk-primary, #6C43E0));
            box-shadow: 0 0 10px color-mix(in srgb, var(--tk-primary, #6C43E0) 65%, transparent);
            transition: width 180ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        #tk-nav-progress.is-active {
            opacity: 1;
        }

        @media (prefers-reduced-motion: reduce) {
            main.tk-page-stage,
            ::view-transition-old(tk-page-stage),
            ::view-transition-new(tk-page-stage) {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>

    <!-- TomSelect for Searchable Selects -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <style>
        .ts-control {
            border: 2px solid var(--tk-primary-border);
            border-radius: 1rem;
            padding: 0.75rem 1rem;
            background-color: var(--tk-input-bg);
            color: var(--tk-ink);
            font-family: 'Baloo Bhaijaan 2', 'Cairo', sans-serif;
            font-weight: 700;
            box-shadow: none !important;
            transition: all 0.2s;
        }
        .ts-control.focus {
            background-color: var(--tk-input-bg);
            border-color: var(--tk-primary);
        }
        .ts-wrapper.single .ts-control {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: left 1rem center;
            background-size: 16px 12px;
        }
    </style>

    @stack('styles')
</head>
<body class="bg-[#FFF6EA] text-[#221A45] antialiased min-h-screen flex flex-col" x-data="{ sidebarOpen: false }">

    <!-- شريط تقدم الانتقال بين الشاشات -->
    <div id="tk-nav-progress" aria-hidden="true"><div class="tk-np-bar"></div></div>

    @php
        $globalRealParentNotesQuery = \App\Models\ParentMessage::where('sender_role', 'parent')
            ->where(function ($q) {
                $q->whereNull('subject')
                  ->orWhere('subject', 'not like', 'اعتذار عاجل - الطفل:%');
            })
            ->whereNull('doctor_reply');
        $globalNewParentNotesCount = (clone $globalRealParentNotesQuery)->count();
        $globalNewParentNotes = (clone $globalRealParentNotesQuery)->with(['child', 'specialist'])->latest()->take(5)->get();

        $globalSpecialistsCount = \App\Models\Specialist::count();
        $globalPendingBookingsCount = \App\Models\ConsultationBooking::where('status', 'pending')->count();
        $globalTodaySessionsCount = \App\Models\SessionSchedule::whereDate('session_date', \Carbon\Carbon::today())->count();
    @endphp

    <div class="flex flex-1 min-h-screen">

        <!-- Mobile Backdrop -->
        <div x-show="sidebarOpen"
             x-transition.opacity
             @click="sidebarOpen = false"
             class="fixed inset-0 bg-[#221A45]/50 backdrop-blur-xs z-40 lg:hidden"
             x-cloak></div>

        <!-- ==================== القائمة الجانبية (Sidebar) ==================== -->
        <aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 right-0 z-50 w-[268px] new-sidebar px-3.5 py-[22px] flex flex-col gap-[18px] shrink-0 transition-transform duration-300 lg:static lg:sticky lg:top-0 lg:h-screen overflow-y-auto shadow-2xl lg:shadow-none">

            <!-- الشعار وهوية المركز -->
            <div class="flex items-center justify-between gap-2 px-1.5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group min-w-0">
                    <div class="w-[50px] h-[50px] shrink-0 rounded-[18px_18px_4px_18px] bg-[#FF6F61] text-[#231455] flex items-center justify-center transition-transform group-hover:scale-105 shadow-md" style="background: var(--tk-accent); color: var(--tk-deep);">
                        <i class="fa-solid {{ $centerSettings['logo_icon'] ?? 'fa-hands-holding-child' }} text-[22px]" aria-hidden="true"></i>
                    </div>
                    <div class="overflow-hidden">
                        <h1 class="font-extrabold text-[18px] text-white leading-snug truncate">{{ $centerSettings['center_name'] ?? 'مركز التخاطب' }}</h1>
                        <p class="text-[12.5px] font-medium truncate" style="color: var(--tk-accent);">{{ $centerSettings['center_slogan'] ?? 'للتخاطب وتنمية المهارات' }}</p>
                    </div>
                </a>

                <button type="button" @click="sidebarOpen = false" class="lg:hidden w-8 h-8 rounded-xl bg-[#43299A] text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- قائمة الروابط -->
            <nav aria-label="القائمة الرئيسية" class="new-nav flex flex-col gap-3.5">

                @if(Auth::check() && Auth::user()->role === 'parent')
                    @php
                        $newVideosCount = 0;
                        $newMediaCount = 0;
                        $parentChild = \App\Models\Child::where('user_id', Auth::id())->first();
                        if(!$parentChild) {
                            $parentChild = \App\Models\Child::where('national_id', Auth::user()->username)->first();
                        }
                        if($parentChild) {
                            $newVideosCount = \App\Models\TherapySession::where('child_id', $parentChild->id)
                                ->whereNotNull('video_path')
                                ->where('created_at', '>=', now()->subDays(3))
                                ->count();
                            $newMediaCount = \App\Models\ChildMedia::where('child_id', $parentChild->id)
                                ->where('created_at', '>=', now()->subDays(3))
                                ->count();
                        }
                        $parentNewHomeworksCount = 0;
                        if(isset($parentChild)) {
                            $parentNewHomeworksCount = \App\Models\Homework::where('child_id', $parentChild->id)
                                ->where(function($query) {
                                    $query->whereHas('messages', function($q) {
                                        $q->where('sender_type', 'specialist')->whereNull('read_at');
                                    })->orWhere(function($q) {
                                        $q->doesntHave('messages')->where('status', 'pending');
                                    });
                                })->count();
                        }
                    @endphp
                    <div class="flex flex-col gap-1">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">بوابة ولي الأمر</div>
                        <a href="{{ route('parent.portal') }}?tab=calendar" class="{{ request('tab', 'calendar') === 'calendar' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFD166"><i class="fa-solid fa-calendar-days text-xs"></i></i>
                            <span>مواعيد الجلسات</span>
                        </a>
                        <a href="{{ route('parent.portal') }}?tab=videos" class="{{ request('tab') === 'videos' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #7CD4FF"><i class="fa-solid fa-video text-xs"></i></i>
                            <span>فيديوهات وتقارير</span>
                            @if($newVideosCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $newVideosCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('parent.portal') }}?tab=goals" class="{{ request('tab') === 'goals' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF8F82"><i class="fa-solid fa-bullseye text-xs"></i></i>
                            <span>الأهداف العلاجية</span>
                        </a>
                        <a href="{{ route('parent.portal') }}?tab=messages" class="{{ request('tab') === 'messages' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #C7B2FF"><i class="fa-solid fa-envelope text-xs"></i></i>
                            <span>مراسلة الأخصائي</span>
                        </a>
                        <a href="{{ route('parent.portal') }}?tab=rating" class="{{ request('tab') === 'rating' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFB03A"><i class="fa-solid fa-star text-xs"></i></i>
                            <span>تقييم الجلسات</span>
                        </a>
                        <a href="{{ isset($parentChild) ? route('parent.homeworks.index', $parentChild->code) : '#' }}" class="{{ request()->routeIs('parent.homeworks.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><i class="fa-solid fa-microphone-lines text-xs"></i></i>
                            <span>التمارين المنزلية</span>
                            @if($parentNewHomeworksCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $parentNewHomeworksCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('parent.portal') }}?tab=media" class="{{ request('tab') === 'media' ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF9BC4"><i class="fa-solid fa-photo-film text-xs"></i></i>
                            <span>مكتبة الملفات</span>
                            @if($newMediaCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $newMediaCount }}</span>
                            @endif
                        </a>
                    </div>

                @elseif(Auth::check() && Auth::user()->role === 'specialist')
                    @php
                        $specialistNewHomeworksCount = \App\Models\Homework::where('specialist_id', Auth::id())
                            ->whereHas('messages', function($q) {
                                $q->where('sender_type', 'parent')->whereNull('read_at');
                            })->count();
                    @endphp
                    <div class="flex flex-col gap-1">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">بوابة الأخصائي</div>
                        <a href="{{ route('doctor.portal') }}" class="{{ request()->routeIs('doctor.portal') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #7CD4FF"><i class="fa-solid fa-user-doctor text-xs"></i></i>
                            <span>بوابة الأخصائي (تسجيل)</span>
                        </a>
                        <a href="{{ route('doctor.timetable') }}" class="{{ request()->routeIs('doctor.timetable') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFD166"><i class="fa-solid fa-calendar-check text-xs"></i></i>
                            <span>جدول مواعيدي اليوم</span>
                        </a>
                        <a href="{{ route('children.index') }}" class="{{ request()->routeIs('children.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF9BC4"><i class="fa-solid fa-child-reaching text-xs"></i></i>
                            <span>ملفات الأطفال</span>
                        </a>
                        <a href="{{ route('doctor.homeworks.index') }}" class="{{ request()->routeIs('doctor.homeworks.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><i class="fa-solid fa-microphone-lines text-xs"></i></i>
                            <span>التمارين المنزلية</span>
                            @if($specialistNewHomeworksCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $specialistNewHomeworksCount }}</span>
                            @endif
                        </a>

                        <button type="button" onclick="window.notifyAdminReady()" class="mt-3 flex w-full items-center gap-2.5 px-3 py-2.5 rounded-[14px] transition bg-[#5EE0B5] hover:opacity-90 text-[#043526] font-extrabold text-[13px] shadow-md">
                            <i class="fa-solid fa-bell-concierge text-sm"></i>
                            <span>أنا جاهز (إبلاغ الإدارة)</span>
                        </button>
                    </div>

                @elseif(Auth::check() && in_array(Auth::user()->role, ['admin', 'user']))
                    <!-- 1. التشغيل اليومي -->
                    <div class="flex flex-col gap-[3px]">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">التشغيل اليومي</div>
                        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFD166"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"></path></svg></i>
                            <span>لوحة التحكم</span>
                        </a>
                        <a href="{{ route('calendar.index') }}" class="{{ request()->routeIs('calendar.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #7CD4FF"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 5h14v15H5zM5 10h14M8 3v4M16 3v4"></path></svg></i>
                            <span>الكالندر والجلسات</span>
                        </a>
                        <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"></path></svg></i>
                            <span>طلبات الحجز</span>
                            @if($globalPendingBookingsCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $globalPendingBookingsCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('waitlists.index') }}" class="{{ request()->routeIs('waitlists.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFB03A"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 3h10M7 21h10M8 3c0 5 8 7 8 9s-8 4-8 9M16 3c0 5-8 7-8 9s8 4 8 9"></path></svg></i>
                            <span>قائمة الانتظار</span>
                        </a>
                    </div>

                    <!-- 2. الأطفال والفريق -->
                    <div class="flex flex-col gap-[3px]">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">الأطفال والفريق</div>
                        <a href="{{ route('children.index') }}" class="{{ request()->routeIs('children.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF9BC4"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M5 21c0-4 3-6 7-6s7 2 7 6"></path></svg></i>
                            <span>ملفات الأطفال</span>
                        </a>
                        <a href="{{ route('specialists.index') }}" class="{{ request()->routeIs('specialists.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #7CD4FF"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"></circle><path d="M3 20c0-4 2.5-5.5 6-5.5s6 1.5 6 5.5M16 5a3 3 0 0 1 0 6M18 15c2 .7 3 2.3 3 5"></path></svg></i>
                            <span>فريق الأخصائيين</span>
                        </a>
                        <a href="{{ route('doctor.timetable') }}" class="{{ request()->routeIs('doctor.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #C7B2FF"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16v11H4zM9 20h6M12 16v4"></path></svg></i>
                            <span>بوابة الأخصائي</span>
                        </a>
                        <a href="{{ route('admin.parent-notes.index') }}" class="{{ request()->routeIs('admin.parent-notes.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF8F82"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"></path></svg></i>
                            <span>ملاحظات وشكاوى الأهل</span>
                            @if($globalNewParentNotesCount > 0)
                                <span class="mr-auto px-2 py-0.5 rounded-full bg-[#FF6F61] text-white text-[10px] font-extrabold">{{ $globalNewParentNotesCount }}</span>
                            @endif
                        </a>
                    </div>

                    <!-- 3. الحسابات -->
                    <div class="flex flex-col gap-[3px]">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">الحسابات</div>
                        <a href="{{ route('finances.index') }}" class="{{ request()->routeIs('finances.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"></path></svg></i>
                            <span>الماليات والفواتير</span>
                        </a>
                        <a href="{{ route('debts.index') }}" class="{{ request()->routeIs('debts.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFD166"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v6M12 17h.01"></path></svg></i>
                            <span>ديون أولياء الأمور</span>
                        </a>
                        <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF9BC4"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 6h16v13H4zM4 10h16M15 15h2"></path></svg></i>
                            <span>المصروفات</span>
                        </a>
                        <a href="{{ route('payroll.index') }}" class="{{ request()->routeIs('payroll.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #7CD4FF"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h18v10H3z"></path><circle cx="12" cy="12" r="2.5"></circle></svg></i>
                            <span>المرتبات والموظفين</span>
                        </a>
                    </div>

                    <!-- 4. الإدارة -->
                    @if(in_array(auth()->user()->role, ['admin', 'viewer']))
                    <div class="flex flex-col gap-[3px]">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">الإدارة</div>
                        <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h16M7 16v-5M12 16V5M17 16v-8"></path></svg></i>
                            <span>التقارير والإحصائيات</span>
                        </a>
                        @if(auth()->user()->role === 'admin')
                        <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #C7B2FF"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 3l8 3v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"></path></svg></i>
                            <span>مستخدمي النظام</span>
                        </a>
                        <a href="{{ route('logs.index') }}" class="{{ request()->routeIs('logs.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FFB03A"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"></path></svg></i>
                            <span>سجل الأنشطة</span>
                        </a>
                        <a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #FF9BC4"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"></path><circle cx="16" cy="7" r="2"></circle><circle cx="10" cy="17" r="2"></circle></svg></i>
                            <span>إعدادات وهوية المركز</span>
                        </a>
                        @endif
                    </div>
                    @endif

                @elseif(Auth::check() && Auth::user()->role === 'viewer')
                    <div class="flex flex-col gap-[3px]">
                        <div class="text-[13px] text-[#B9A8F5] px-2 mb-0.5">الإدارة</div>
                        <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'on' : '' }}">
                            <i class="nav-ic" style="background: #5EE0B5"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 20h16M7 16v-5M12 16V5M17 16v-8"></path></svg></i>
                            <span>التقارير والإحصائيات</span>
                        </a>
                    </div>
                @endif
            </nav>

            <!-- ملف المستخدم في الأسفل -->
            @if(auth()->guard()->check())
            <div class="mt-auto flex items-center justify-between gap-2.5 bg-[#43299A] rounded-[18px] px-3 py-2.5">
                <div class="min-w-0">
                    <div class="font-bold text-[15px] text-white truncate">{{ Auth::user()->name }}</div>
                    <div class="text-[11px] font-bold text-[#FFD166] truncate">
                        {{ Auth::user()->role === 'admin' ? 'مدير النظام' : (Auth::user()->role === 'specialist' ? 'أخصائي' : (Auth::user()->role === 'viewer' ? 'مشاهد' : 'ولي أمر')) }}
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" aria-label="تسجيل الخروج" title="تسجيل الخروج" class="w-11 h-11 rounded-[14px] border-0 bg-[#FF6F61] text-[#231455] flex items-center justify-center hover:opacity-90 transition cursor-pointer">
                        <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M14 4h5v16h-5M10 8l-4 4 4 4M6 12h10"></path></svg>
                    </button>
                </form>
            </div>
            @endif
        </aside>

        <!-- ==================== المحتوى الرئيسي (Main Content) ==================== -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- الشريط العلوي (Top Header) -->
            <header class="px-4 md:px-7 pt-5 pb-2 flex flex-wrap gap-2.5 items-center">

                <!-- زر القائمة في الموبايل -->
                <button type="button" class="lg:hidden w-12 h-12 rounded-full bg-white border-2 border-[#E4D9FF] text-[#2E1A73] flex items-center justify-center hover:bg-[#EEE8FF] transition shrink-0" @click="sidebarOpen = !sidebarOpen" aria-label="فتح القائمة">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>

                <!-- البحث السريع -->
                @if(Auth::check() && in_array(Auth::user()->role, ['admin', 'user']))
                <form action="{{ route('children.index') }}" method="GET" class="flex-1 min-w-[220px] max-w-[520px]">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           aria-label="بحث سريع"
                           placeholder="ابحث بكود الطفل (CH-1001) أو اسمه أو هاتف ولي الأمر"
                           class="w-full h-12 border-2 border-[#E4D9FF] rounded-full px-5 text-[15px] bg-white text-[#221A45] placeholder:text-[#55507A]/70 focus:border-[#6C43E0] outline-none transition">
                </form>
                @endif

                <!-- أزرار الإجراءات السريعة والإشعارات -->
                <div class="mr-auto flex flex-wrap items-center gap-2">
                    <!-- زر التبديل السريع للوضع الليلي / النهاري -->
                    <button type="button"
                            id="tkThemeToggleBtn"
                            onclick="window.tkToggleTheme(null, this, true)"
                            class="tk-theme-btn"
                            title="تبديل الوضع الليلي / النهاري"
                            aria-label="تبديل الوضع الليلي / النهاري">
                        <span class="tk-moon-icon"><i class="fa-solid fa-moon text-sm"></i></span>
                        <span class="tk-sun-icon"><i class="fa-solid fa-sun text-sm"></i></span>
                        <span class="hidden md:inline" data-theme-label>الوضع الليلي</span>
                    </button>

                    <!-- زر كتم / تفعيل صوت الإشعارات -->
                    @if(Auth::check())
                    <button type="button"
                            id="tkMuteToggleBtn"
                            onclick="window.TkSoundEngine && window.TkSoundEngine.toggleMute()"
                            class="tk-mute-btn"
                            title="تفعيل أو كتم أصوات الإشعارات"
                            aria-label="تفعيل أو كتم أصوات الإشعارات">
                        <i class="fa-solid fa-volume-high text-sm" data-mute-icon></i>
                    </button>
                    @endif

                    @if(Auth::check() && in_array(Auth::user()->role, ['admin', 'user']))

                    <!-- جدول اليوم السريع -->
                    <a href="{{ route('calendar.index') }}" class="hidden xl:inline-flex items-center gap-1.5 h-[46px] px-[18px] rounded-full bg-[#FFF0C9] text-[#6A4B0A] text-[14px] font-bold hover:opacity-90 transition">
                        <span>جدول اليوم ({{ $globalTodaySessionsCount }})</span>
                    </a>

                    <!-- شاشة المركز -->
                    <a href="{{ route('center.screen') }}" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 h-[46px] px-[18px] rounded-full bg-[#D8F3FF] text-[#0A4A6E] text-[14px] font-bold hover:opacity-90 transition">
                        <span>شاشة المركز</span>
                    </a>

                    <!-- الموقع العام -->
                    <a href="{{ route('website') }}" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 h-[46px] px-[18px] rounded-full bg-[#D5F7EA] text-[#075A41] text-[14px] font-bold hover:opacity-90 transition">
                        <span>الموقع العام</span>
                    </a>

                    <!-- طلبات الحجز الجديدة -->
                    @if($globalPendingBookingsCount > 0)
                    <a href="{{ route('bookings.index') }}" class="inline-flex items-center gap-1.5 h-[46px] px-4 rounded-full bg-[#EEE8FF] text-[#3C1F94] text-[14px] font-extrabold hover:opacity-90 transition">
                        <i class="fa-solid fa-calendar-check text-xs"></i>
                        <span>{{ $globalPendingBookingsCount }} حجز</span>
                    </a>
                    @endif

                    <!-- جرس الإشعارات (أدمن) -->
                    <div x-data="{ open: false }" class="relative">
                        <button type="button"
                                @click="open = !open"
                                @click.away="open = false"
                                aria-label="الإشعارات: {{ $globalNewParentNotesCount }} ملاحظة جديدة"
                                class="h-[46px] px-4 rounded-full bg-[#FFE0DC] text-[#8F1F14] flex items-center gap-2 text-[14px] font-extrabold hover:opacity-90 transition cursor-pointer">
                            <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"></path></svg>
                            <span>{{ $globalNewParentNotesCount }}</span>
                        </button>

                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                             class="absolute left-0 mt-3 w-80 bg-white rounded-[26px] shadow-xl border-2 border-[#E4D9FF] overflow-hidden z-50 origin-top-left"
                             x-cloak>

                            <div class="px-5 py-4 border-b border-[#EEE8FF] flex justify-between items-center bg-[#FFF6EA]/60">
                                <h3 class="font-extrabold text-[#221A45]">الإشعارات</h3>
                                @if($globalNewParentNotesCount > 0)
                                    <span class="bg-[#FF6F61] text-[#2B0602] text-[11px] px-2.5 py-0.5 rounded-full font-extrabold">{{ $globalNewParentNotesCount }} جديد</span>
                                @endif
                            </div>

                            <div class="max-h-[320px] overflow-y-auto overscroll-contain">
                                @forelse($globalNewParentNotes as $note)
                                    <a href="{{ route('admin.parent-notes.index') }}" class="block p-4 border-b border-[#F3EEFF] hover:bg-[#FFF6EA]/70 transition relative">
                                        @if($note->is_urgent)
                                            <div class="absolute left-4 top-4 w-2 h-2 rounded-full bg-[#FF6F61] animate-ping"></div>
                                            <div class="absolute left-4 top-4 w-2 h-2 rounded-full bg-[#FF6F61]"></div>
                                        @else
                                            <div class="absolute left-4 top-4 w-2 h-2 rounded-full bg-[#C7B2FF]"></div>
                                        @endif
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-2xl bg-[#FFE0DC] text-[#8F1F14] flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-envelope-open-text text-sm"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-xs font-bold text-[#221A45] mb-1 truncate">{{ $note->subject ?? 'ملاحظة من ولي الأمر' }}</h4>
                                                <p class="text-[11px] text-[#55507A] truncate mb-1">من: {{ $note->parent_name }}</p>
                                                <span class="text-[10px] text-[#55507A]/70"><i class="fa-regular fa-clock ml-1"></i>{{ $note->created_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="p-8 text-center flex flex-col items-center justify-center">
                                        <i class="fa-solid fa-bell-slash text-3xl text-[#E4D9FF] mb-3"></i>
                                        <p class="text-xs font-bold text-[#55507A]">لا توجد إشعارات جديدة</p>
                                    </div>
                                @endforelse
                            </div>

                            <a href="{{ route('admin.parent-notes.index') }}" class="block p-3 text-center text-xs font-extrabold text-[#5B34C9] hover:bg-[#EEE8FF] transition bg-white border-t border-[#EEE8FF]">
                                عرض كل الملاحظات ←
                            </a>
                        </div>
                    </div>

                    @elseif(Auth::check() && Auth::user()->role === 'parent')
                    @php
                        $parentChild = \App\Models\Child::where('user_id', Auth::id())->first();
                        if(!$parentChild) $parentChild = \App\Models\Child::where('national_id', Auth::user()->username)->first();
                        $parentUrgentMessagesCount = 0;
                        $parentUrgentMessages = collect();
                        if ($parentChild) {
                            $parentUrgentMessages = \App\Models\ParentMessage::where('child_id', $parentChild->id)
                                ->whereIn('sender_role', ['specialist', 'system'])
                                ->whereNull('read_at')
                                ->latest()->take(5)->get();
                            $parentUrgentMessagesCount = $parentUrgentMessages->count();
                        }
                    @endphp
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" @click.away="open = false" class="h-[46px] px-4 rounded-full bg-[#FFE0DC] text-[#8F1F14] flex items-center gap-2 text-[14px] font-extrabold hover:opacity-90 transition cursor-pointer">
                            <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"></path></svg>
                            <span>{{ $parentUrgentMessagesCount }}</span>
                        </button>
                        <div x-show="open" x-cloak class="absolute left-0 mt-3 w-80 bg-white rounded-[26px] shadow-xl border-2 border-[#E4D9FF] overflow-hidden z-50 origin-top-left">
                            <div class="px-5 py-4 border-b border-[#EEE8FF] flex justify-between items-center bg-[#FFF6EA]/60">
                                <h3 class="font-extrabold text-[#221A45]">إشعارات المركز</h3>
                                @if($parentUrgentMessagesCount > 0)
                                    <span class="bg-[#FF6F61] text-[#2B0602] text-[11px] px-2.5 py-0.5 rounded-full font-extrabold">{{ $parentUrgentMessagesCount }} جديد</span>
                                @endif
                            </div>
                            <div class="max-h-[320px] overflow-y-auto overscroll-contain">
                                @forelse($parentUrgentMessages as $msg)
                                    <div class="block p-4 border-b border-[#F3EEFF] hover:bg-[#FFF6EA]/70 transition relative cursor-pointer" onclick="window.location.href='{{ route('parent.portal') }}?tab=messages'">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-2xl bg-[#FFE0DC] text-[#8F1F14] flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-xs font-bold text-[#221A45] mb-1 truncate">{{ $msg->subject }}</h4>
                                                <p class="text-[11px] text-[#55507A] truncate mb-1">{{ \Illuminate\Support\Str::limit($msg->message, 30) }}</p>
                                                <span class="text-[10px] text-[#55507A]/70"><i class="fa-regular fa-clock ml-1"></i>{{ $msg->created_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-8 text-center flex flex-col items-center justify-center">
                                        <i class="fa-solid fa-bell-slash text-3xl text-[#E4D9FF] mb-3"></i>
                                        <p class="text-xs font-bold text-[#55507A]">لا توجد إشعارات جديدة</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    @if(isset($parentChild))
                    @php
                        $parentBellNotes = \App\Models\Homework::where('child_id', $parentChild->id)
                            ->where(function($query) {
                                $query->whereHas('messages', function($q) {
                                    $q->where('sender_type', 'specialist')->whereNull('read_at');
                                })->orWhere(function($q) {
                                    $q->doesntHave('messages')->where('status', 'pending');
                                });
                            })->latest()->take(5)->get();
                        $parentBellCount = $parentBellNotes->count();
                    @endphp
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" @click.away="open = false" class="h-[46px] px-4 rounded-full bg-[#D5F7EA] text-[#075A41] flex items-center gap-2 text-[14px] font-extrabold hover:opacity-90 transition cursor-pointer">
                            <i class="fa-solid fa-microphone-lines"></i>
                            <span>{{ $parentBellCount }}</span>
                        </button>
                        <div x-show="open" x-cloak class="absolute left-0 mt-3 w-80 bg-white rounded-[26px] shadow-xl border-2 border-[#E4D9FF] overflow-hidden z-50 origin-top-left">
                            <div class="px-5 py-4 border-b border-[#EEE8FF] flex justify-between items-center bg-[#FFF6EA]/60">
                                <h3 class="font-extrabold text-[#221A45]">إشعارات التمارين</h3>
                                @if($parentBellCount > 0)
                                    <span class="bg-[#5EE0B5] text-[#043526] text-[11px] px-2.5 py-0.5 rounded-full font-extrabold">{{ $parentBellCount }} جديد</span>
                                @endif
                            </div>
                            <div class="max-h-[320px] overflow-y-auto">
                                @forelse($parentBellNotes as $note)
                                    <a href="{{ route('parent.homeworks.show', ['code' => $parentChild->code, 'homework' => $note->id]) }}" class="block p-4 border-b border-[#F3EEFF] hover:bg-[#FFF6EA]/70 transition relative">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-2xl bg-[#D5F7EA] text-[#075A41] flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-microphone-lines"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-xs font-bold text-[#221A45] mb-1 truncate">{{ $note->title }}</h4>
                                                <p class="text-[11px] text-[#55507A] truncate mb-1">يوجد تمرين أو رد جديد بانتظارك!</p>
                                                <span class="text-[10px] text-[#55507A]/70">{{ $note->created_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="p-8 text-center"><p class="text-xs font-bold text-[#55507A]">لا توجد إشعارات جديدة</p></div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    @endif

                    @elseif(Auth::check() && Auth::user()->role === 'specialist')
                    @php
                        $currentSpecRow = \App\Models\Specialist::where('user_id', Auth::id())->first();
                        $currentSpecId = $currentSpecRow?->id;
                        $currentSpecName = $currentSpecRow?->name ?? Auth::user()->name;

                        $specBellNotes = \App\Models\Homework::where('specialist_id', Auth::id())
                            ->whereHas('messages', function($q) {
                                $q->where('sender_type', 'parent')->whereNull('read_at');
                            })->latest()->take(3)->get();
                        $specBellMsgs = \App\Models\ParentMessage::where('recipient_type', 'specialist')
                            ->where('sender_role', 'parent')
                            ->whereNull('doctor_reply')
                            ->where(function ($q) use ($currentSpecId, $currentSpecName) {
                                if ($currentSpecId) {
                                    $q->where('specialist_id', $currentSpecId)
                                      ->orWhere(function ($sub) use ($currentSpecName) {
                                          $sub->whereNull('specialist_id')
                                              ->whereHas('child', function ($qc) use ($currentSpecName) {
                                                  $qc->where('main_specialist', $currentSpecName);
                                              });
                                      });
                                } else {
                                    $q->whereNull('specialist_id')
                                      ->whereHas('child', function ($qc) use ($currentSpecName) {
                                          $qc->where('main_specialist', $currentSpecName);
                                      });
                                }
                            })
                            ->latest()->take(3)->get();
                        $specBellCount = $specBellNotes->count() + $specBellMsgs->count();
                    @endphp
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" @click.away="open = false" class="h-[46px] px-4 rounded-full bg-[#FFE0DC] text-[#8F1F14] flex items-center gap-2 text-[14px] font-extrabold hover:opacity-90 transition cursor-pointer">
                            <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"></path></svg>
                            <span>{{ $specBellCount }}</span>
                        </button>
                        <div x-show="open" x-cloak class="absolute left-0 mt-3 w-80 bg-white rounded-[26px] shadow-xl border-2 border-[#E4D9FF] overflow-hidden z-50 origin-top-left">
                            <div class="px-5 py-4 border-b border-[#EEE8FF] flex justify-between items-center bg-[#FFF6EA]/60">
                                <h3 class="font-extrabold text-[#221A45]">الإشعارات الجديدة</h3>
                                @if($specBellCount > 0)
                                    <span class="bg-[#FF6F61] text-[#2B0602] text-[11px] px-2.5 py-0.5 rounded-full font-extrabold">{{ $specBellCount }} جديد</span>
                                @endif
                            </div>
                            <div class="max-h-[320px] overflow-y-auto">
                                @foreach($specBellMsgs as $msg)
                                    <a href="{{ route('doctor.portal') }}" class="block p-4 border-b border-[#F3EEFF] hover:bg-[#FFF6EA]/70 transition">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-2xl bg-[#D8F3FF] text-[#0A4A6E] flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-envelope"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-xs font-bold text-[#221A45] mb-1 truncate">{{ $msg->subject ?? 'رسالة جديدة' }}</h4>
                                                <p class="text-[11px] text-[#55507A] truncate mb-1">من: {{ $msg->parent_name }}</p>
                                                <span class="text-[10px] text-[#55507A]/70">{{ $msg->created_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                                @foreach($specBellNotes as $note)
                                    <a href="{{ route('doctor.homeworks.show', $note->id) }}" class="block p-4 border-b border-[#F3EEFF] hover:bg-[#FFF6EA]/70 transition">
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-2xl bg-[#D5F7EA] text-[#075A41] flex items-center justify-center shrink-0">
                                                <i class="fa-solid fa-headphones"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <h4 class="text-xs font-bold text-[#221A45] mb-1 truncate">{{ $note->title }}</h4>
                                                <p class="text-[11px] text-[#55507A] truncate mb-1">تسجيل جديد للواجب</p>
                                                <span class="text-[10px] text-[#55507A]/70">{{ $note->created_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                                @if($specBellCount === 0)
                                    <div class="p-8 text-center"><p class="text-xs font-bold text-[#55507A]">لا توجد إشعارات جديدة</p></div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </header>

            <!-- شريط التابات المفتوحة -->
            @if(Auth::check())
            <div class="tk-tabs-wrap">
                <div class="tk-tabs" id="tkTabsBar" aria-label="التابات المفتوحة"></div>
            </div>
            @endif

            <!-- جسم الصفحة الرئيسي -->
            <main id="top" class="tk-page-stage px-4 md:px-7 py-4 pb-8 space-y-6 flex-1">
                @yield('content')
            </main>

            <!-- التذييل (Footer) -->
            <footer class="border-t border-[#E4D9FF]/60 bg-white/50 px-7 py-3.5 text-center text-xs text-[#55507A] font-medium">
                {{ $centerSettings['center_name'] ?? 'مركز الأمل للتخاطب والتأهيل' }} — مدعوم بنظام نبض التأهيل © {{ date('Y') }}.
            </footer>

        </div>

    </div>

    <!-- Apple-Style Dynamic Island & Context-Aware Notification Sounds -->
    @include('components.dynamic-island')

    @if(Auth::check())
    <script>
    (function() {
        const bar = document.getElementById('tkTabsBar');
        if (!bar) return;

        const storageKey = 'tk_open_tabs_{{ Auth::id() }}_{{ Auth::user()->role }}';
        const role = '{{ Auth::user()->role }}';
        const homeTab = role === 'specialist'
            ? { key: new URL('{{ route("doctor.portal") }}', location.origin).pathname, url: '{{ route("doctor.portal") }}', title: 'بوابة الأخصائي', pinned: true }
            : role === 'parent'
            ? { key: new URL('{{ route("parent.portal") }}', location.origin).pathname, url: '{{ route("parent.portal") }}', title: 'بوابة ولي الأمر', pinned: true }
            : role === 'viewer'
            ? { key: new URL('{{ route("reports.index") }}', location.origin).pathname, url: '{{ route("reports.index") }}', title: 'التقارير والإحصائيات', pinned: true }
            : { key: new URL('{{ route("dashboard") }}', location.origin).pathname, url: '{{ route("dashboard") }}', title: 'لوحة التحكم', pinned: true };

        // Map known sidebar routes to concise Arabic titles
        const navTitleMap = {};
        document.querySelectorAll('aside.new-sidebar nav a[href]').forEach(a => {
            try {
                const u = new URL(a.href, location.origin);
                const labelEl = a.querySelector('span');
                const txt = (labelEl ? labelEl.textContent : a.textContent).trim();
                if (txt && u.origin === location.origin) {
                    const key = u.pathname + (u.searchParams.get('tab') ? '?tab=' + u.searchParams.get('tab') : '');
                    navTitleMap[key] = txt;
                }
            } catch (e) {}
        });

        const currentUrl = location.pathname + location.search;
        const tabParam = new URLSearchParams(location.search).get('tab');
        const currentKey = location.pathname + (tabParam ? '?tab=' + tabParam : '');
        const rawPageTitle = @json(trim($__env->yieldContent('title', 'لوحة التحكم')));
        const currentTitle = navTitleMap[currentKey] || navTitleMap[location.pathname] || rawPageTitle || 'الصفحة';

        let tabs = [];
        try {
            tabs = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
            if (!Array.isArray(tabs)) tabs = [];
        } catch (e) { tabs = []; }

        // Always ensure homeTab is first and pinned
        const existingHomeIdx = tabs.findIndex(t => t.key === homeTab.key);
        if (existingHomeIdx === -1) {
            tabs.unshift(homeTab);
        } else {
            tabs[existingHomeIdx].pinned = true;
            if (existingHomeIdx > 0) {
                const [h] = tabs.splice(existingHomeIdx, 1);
                tabs.unshift(h);
            }
        }

        // Add or update current page tab
        const curIdx = tabs.findIndex(t => t.key === currentKey);
        if (curIdx === -1) {
            tabs.push({ key: currentKey, url: currentUrl, title: currentTitle, pinned: currentKey === homeTab.key });
        } else {
            tabs[curIdx].url = currentUrl;
            tabs[curIdx].title = currentTitle;
        }

        // Keep max 12 tabs to avoid clutter (drop oldest non-pinned non-active tab)
        while (tabs.length > 12) {
            const dropIdx = tabs.findIndex(t => !t.pinned && t.key !== currentKey);
            if (dropIdx === -1) break;
            tabs.splice(dropIdx, 1);
        }

        function save() {
            try { sessionStorage.setItem(storageKey, JSON.stringify(tabs)); } catch (e) {}
        }

        function render() {
            bar.textContent = '';
            tabs.forEach((t, idx) => {
                const isActive = t.key === currentKey;
                const wrap = document.createElement('div');
                wrap.className = 'tk-tab' + (isActive ? ' on' : '');

                const link = document.createElement('a');
                link.href = t.url;
                link.textContent = t.title;
                if (isActive) link.setAttribute('aria-current', 'page');
                wrap.appendChild(link);

                if (!t.pinned) {
                    const x = document.createElement('button');
                    x.type = 'button';
                    x.className = 'x';
                    x.textContent = '×';
                    x.setAttribute('aria-label', 'إغلاق تاب ' + t.title);
                    x.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        tabs.splice(idx, 1);
                        save();
                        if (isActive) {
                            const fallback = tabs[Math.max(0, idx - 1)] || homeTab;
                            window.location.href = fallback.url;
                        } else {
                            render();
                        }
                    });
                    wrap.appendChild(x);
                }

                bar.appendChild(wrap);
            });
            // Scroll active tab into view
            const activeEl = bar.querySelector('.tk-tab.on');
            if (activeEl) activeEl.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'nearest' });
        }

        save();
        render();
    })();
    </script>
    @endif

    <script>
    (function() {
        const csrfToken = @json(csrf_token());
        const canPersistServer = @json(Auth::check() && Auth::user()->role === 'admin');
        const themeUrl = @json(route('settings.theme-mode'));

        function syncLabels(mode) {
            const isDark = mode === 'dark';
            document.querySelectorAll('[data-theme-label]').forEach(el => {
                el.textContent = isDark ? 'الوضع النهاري' : 'الوضع الليلي';
            });
            const btn = document.getElementById('tkThemeToggleBtn');
            if (btn) {
                btn.setAttribute('aria-pressed', String(isDark));
            }
        }

        function applyModeImmediate(mode) {
            const isDark = mode === 'dark';
            document.documentElement.setAttribute('data-theme', mode);
            document.documentElement.classList.toggle('dark', isDark);
            try {
                localStorage.setItem('tk_theme_mode', mode);
                localStorage.setItem('tk_theme_ts', String(Math.floor(Date.now() / 1000)));
            } catch (e) {}
            syncLabels(mode);
            window.dispatchEvent(new CustomEvent('tk-theme-changed', { detail: { mode } }));
        }

        window.tkToggleTheme = function(targetMode, originEl, persistServer) {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = (targetMode === 'dark' || targetMode === 'light') ? targetMode : (current === 'dark' ? 'light' : 'dark');
            if (next === current) return;

            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!reducedMotion && typeof document.startViewTransition === 'function') {
                let x = window.innerWidth / 2;
                let y = 40;
                if (originEl && typeof originEl.getBoundingClientRect === 'function') {
                    const rect = originEl.getBoundingClientRect();
                    x = rect.left + rect.width / 2;
                    y = rect.top + rect.height / 2;
                }
                const endRadius = Math.hypot(
                    Math.max(x, window.innerWidth - x),
                    Math.max(y, window.innerHeight - y)
                );

                document.documentElement.classList.add('tk-theme-ripple');
                const transition = document.startViewTransition(() => {
                    applyModeImmediate(next);
                });
                transition.finished.finally(() => {
                    document.documentElement.classList.remove('tk-theme-ripple');
                });

                transition.ready.then(() => {
                    document.documentElement.animate(
                        {
                            clipPath: [
                                `circle(0px at ${x}px ${y}px)`,
                                `circle(${endRadius}px at ${x}px ${y}px)`
                            ]
                        },
                        {
                            duration: 540,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                            pseudoElement: '::view-transition-new(root)'
                        }
                    );
                }).catch(() => {});
            } else {
                document.documentElement.classList.add('tk-theme-transitioning');
                applyModeImmediate(next);
                window.setTimeout(() => {
                    document.documentElement.classList.remove('tk-theme-transitioning');
                }, 460);
            }

            if (persistServer && canPersistServer) {
                fetch(themeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ theme_mode: next })
                }).then(r => r.json()).then(data => {
                    if (data && data.theme_updated_at) {
                        try { localStorage.setItem('tk_theme_ts', String(data.theme_updated_at)); } catch (e) {}
                    }
                }).catch(() => {});
            }
        };

        // Live preview helper for Settings page (updates CSS variables immediately before saving)
        window.tkApplyLivePalette = function(primary, secondary, accent) {
            const root = document.documentElement.style;
            if (primary) {
                root.setProperty('--brand-primary-hex', primary);
                root.setProperty('--tk-primary', primary);
            }
            if (secondary) {
                root.setProperty('--brand-secondary-hex', secondary);
                root.setProperty('--tk-deep', secondary);
            }
            if (accent) {
                root.setProperty('--brand-accent-hex', accent);
                root.setProperty('--tk-accent', accent);
            }
        };

        syncLabels(document.documentElement.getAttribute('data-theme') || 'light');
    })();
    </script>

    <!-- ==================== Fast Zero-Delay Navigation Progress + Hover Prefetch ==================== -->
    <script>
    (function() {
        const progressWrap = document.getElementById('tk-nav-progress');
        const progressBar = progressWrap ? progressWrap.querySelector('.tk-np-bar') : null;
        let navTimer = null;
        const prefetched = new Set();

        function startProgress() {
            if (!progressWrap || !progressBar) return;
            progressWrap.classList.add('is-active');
            progressBar.style.width = '38%';
            clearTimeout(navTimer);
            navTimer = setTimeout(() => { progressBar.style.width = '82%'; }, 90);
        }

        function resetTransitionState() {
            clearTimeout(navTimer);
            if (progressWrap && progressBar) {
                progressBar.style.width = '100%';
                setTimeout(() => {
                    progressWrap.classList.remove('is-active');
                    progressBar.style.width = '0%';
                }, 110);
            }
        }

        window.addEventListener('pageshow', resetTransitionState);

        // Prefetch safe sidebar & tab links on hover so clicks open near-instantly!
        document.addEventListener('pointerenter', function(e) {
            const link = e.target && e.target.closest ? e.target.closest('aside.new-sidebar a[href], #tkTabsBar a[href]') : null;
            if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
            try {
                const u = new URL(link.href, window.location.origin);
                if (u.origin !== window.location.origin) return;
                if (u.pathname === window.location.pathname && u.search === window.location.search) return;
                if (u.pathname.includes('logout') || u.pathname.includes('scan') || u.pathname.startsWith('/api/')) return;
                if (prefetched.has(u.href)) return;
                prefetched.add(u.href);
                const pf = document.createElement('link');
                pf.rel = 'prefetch';
                pf.href = u.href;
                document.head.appendChild(pf);
            } catch (err) {}
        }, true);

        // Zero-delay navigation — never blocks or delays the browser!
        document.addEventListener('click', function(e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const link = e.target.closest && e.target.closest('a[href]');
            if (!link || link.hasAttribute('download') || link.getAttribute('target') === '_blank') return;

            const rawHref = (link.getAttribute('href') || '').trim();
            if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return;

            try {
                const targetUrl = new URL(link.href, window.location.origin);
                if (targetUrl.origin !== window.location.origin) return;
                if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) return;
                startProgress();
            } catch (err) {}
        });

        document.addEventListener('submit', function(e) {
            if (e.defaultPrevented) return;
            const form = e.target;
            if (form && form.getAttribute('target') === '_blank') return;
            startProgress();
        });
    })();
    </script>

    @auth
        @include('components.ai-copilot')
    @endauth

    @stack('modals')
    @stack('scripts')
</body>
</html>
