<?php
// views/layouts/header.php – User-facing layout header
// Config is already loaded by bootstrap.php via the front controller.
// This guard ensures it also works if the file is ever included directly.
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__, 2));
if (!isset($pdo)) {
    require_once ROOT_PATH . '/includes/config.php';
}

// Default page names
if (!isset($current_page)) {
    $current_page = "home";
}

// Fetch site settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$site_settings = [];
while ($row = $stmt->fetch()) {
    $site_settings[$row['setting_key']] = $row['setting_value'];
}
$resort_name = $site_settings['resort_name'] ?? RESORT_NAME;

// Fetch SEO settings for the current page
$seoStmt = $pdo->prepare("SELECT * FROM seo_settings WHERE page_name = :page");
$seoStmt->execute([':page' => $current_page]);
$seo = $seoStmt->fetch();

$page_title = $seo['meta_title'] ?? ($resort_name . ' - ' . ucfirst($current_page));
$meta_description = $seo['meta_description'] ?? 'Welcome to ' . $resort_name;
$meta_keywords = $seo['meta_keywords'] ?? '';
$canonical_url = $seo['canonical_url'] ?? rtrim(APP_URL, '/') . '/';
$og_title = $seo['og_title'] ?? $page_title;
$og_description = $seo['og_description'] ?? $meta_description;
$og_image_raw = $seo['og_image'] ?? 'image/logo-parijat.png';
$og_image = preg_match('#^https?://#i', $og_image_raw) ? $og_image_raw : base_url($og_image_raw);
?>
<!doctype html>
<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" href="<?php echo base_url('image/favicon.png'); ?>" type="image/png">

    <title><?php echo htmlspecialchars($page_title); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <?php if (!empty($meta_keywords)): ?>
        <meta name="keywords" content="<?php echo htmlspecialchars($meta_keywords); ?>">
    <?php endif; ?>

    <meta property="og:title" content="<?php echo htmlspecialchars($og_title); ?>" />
    <meta property="og:description" content="<?php echo htmlspecialchars($og_description); ?>" />
    <meta property="og:image" content="<?php echo htmlspecialchars($og_image); ?>" />
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo base_url('css/bootstrap.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo base_url('vendors/linericon/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('css/font-awesome.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('vendors/bootstrap-icons/bootstrap-icons.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo base_url('vendors/owl-carousel/owl.carousel.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('vendors/bootstrap-datepicker/bootstrap-datetimepicker.min.css'); ?>">
    <!-- Flatpickr Modern Calendar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
    <link rel="stylesheet" href="<?php echo base_url('vendors/nice-select/css/nice-select.css'); ?>">

    <!-- Frontend Overrides & Dark Mode -->
    <style>
        /* Modern Premium Font */
        body,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        p,
        a,
        div,
        span,
        li,
        button,
        input {
            font-family: 'Outfit', 'Poppins', sans-serif !important;
        }

        /* Ensure icon fonts are never overridden by global font rules */
        .bi,
        i.bi,
        [class^="bi-"],
        [class*=" bi-"] {
            font-family: 'bootstrap-icons' !important;
        }

        .fa,
        i.fa {
            font-family: 'FontAwesome' !important;
        }

        /* Convert Blue Theme to Resort Green Theme */
        .text-primary,
        .text-info {
            color: #2e7d32 !important;
            /* Premium Emerald Green */
        }

        .bg-primary,
        .bg-info {
            background-color: #2e7d32 !important;
        }

        .border-primary,
        .border-info {
            border-color: #2e7d32 !important;
        }

        .btn-primary,
        .btn-info {
            background-color: #2e7d32 !important;
            border-color: #2e7d32 !important;
            color: #fff !important;
        }

        .btn-outline-primary,
        .btn-outline-info {
            color: #2e7d32 !important;
            border-color: #2e7d32 !important;
        }

        .btn-outline-primary:hover,
        .btn-outline-info:hover {
            background-color: #2e7d32 !important;
            color: #fff !important;
        }

        /* Increase text size for better readability */
        body,
        p,
        ul li,
        ol li,
        .form-control,
        label {
            font-size: 16px !important;
            line-height: 1.8 !important;
        }

        .small,
        small,
        .text-muted {
            font-size: 15px !important;
            line-height: 1.7 !important;
        }

        /* Global Mobile Responsiveness Fixes */
        html,
        body {
            overflow-x: hidden !important;

            html {
                overflow-x: clip !important;
                background-color: #0b140e !important;
                width: 100%;
                max-width: 100vw;
            }

            body {
                overflow-x: clip !important;
                background: transparent !important;
                position: relative;
                min-height: 100vh;
                width: 100%;
                max-width: 100vw;
            }

            /* Footer Glassmorphism & Text Visibility */
            .footer-area {
                position: relative;
                background: url('<?php echo base_url('image/pool3.jpg'); ?>') no-repeat center center / cover !important;
                color: #fff !important;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }

            .footer-area::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(6, 78, 59, 0.85);
                /* Dark Emerald Green Overlay */
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                z-index: 0;
            }

            .footer-area .container {
                position: relative;
                z-index: 1;
            }

            .footer-area h6,
            .footer-area p,
            .footer-area a,
            .footer-area i,
            .footer-area li {
                color: rgba(255, 255, 255, 0.95) !important;
            }

            .footer-area .footer_title {
                color: #fff !important;
                font-weight: 700;
                border-bottom: 2px solid rgba(16, 185, 129, 0.5);
                padding-bottom: 10px;
                margin-bottom: 20px;
                display: inline-block;
            }

            .footer-area a:hover {
                color: #2e7d32 !important;
                /* Premium Emerald Hover */
            }

            .footer-area .border_line {
                background: rgba(255, 255, 255, 0.15) !important;
                margin-top: 35px !important;
                margin-bottom: 25px !important;
                height: 1px !important;
                width: 100% !important;
            }

            .footer-bottom {
                padding-top: 0 !important;
            }

            .footer-bottom .footer-social a {
                color: #ffffff !important;
                font-size: 16px !important;
                margin-left: 20px !important;
                transition: 0.2s ease !important;
            }

            .footer-bottom .footer-social a:hover {
                color: #4ade80 !important;
            }

            .single-footer-widget ul.list_style li a {
                color: rgba(255, 255, 255, 0.85) !important;
                margin-bottom: 10px !important;
                line-height: 24px !important;
                font-size: 15px !important;
                transition: color 0.2s ease !important;
            }

            .single-footer-widget ul.list_style li a:hover {
                color: #4ade80 !important;
            }

            /* Mobile Menu Hamburger & Drawer Visibility Fix */
            .navbar-light .navbar-toggler,
            .navbar-toggler {
                border: 1px solid #2e7d32 !important;
                background-color: #2e7d32 !important;
                padding: 8px 12px !important;
                border-radius: 6px !important;
                cursor: pointer !important;
                outline: none !important;
                box-shadow: 0 2px 8px rgba(46, 125, 50, 0.3) !important;
            }

            .navbar-toggler .icon-bar,
            .navbar-toggler span {
                display: block !important;
                width: 24px !important;
                height: 3px !important;
                background-color: #ffffff !important;
                border-radius: 2px !important;
                margin: 4px 0 !important;
                opacity: 1 !important;
                transform: none !important;
                transition: all 0.3s ease !important;
            }

            @media (max-width: 991px) {
                .navbar-collapse {
                    background: #ffffff !important;
                    padding: 15px 20px !important;
                    border-radius: 12px !important;
                    box-shadow: 0 12px 36px rgba(0, 0, 0, 0.18) !important;
                    margin-top: 12px !important;
                    max-height: 80vh !important;
                    overflow-y: auto !important;
                    z-index: 9999 !important;
                    border: 1px solid rgba(0, 0, 0, 0.08) !important;
                }

                .navbar .menu_nav .nav-item {
                    border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
                }

                .navbar .menu_nav .nav-item:last-child {
                    border-bottom: none !important;
                }

                .navbar .menu_nav .nav-item .nav-link {
                    line-height: 42px !important;
                    color: #222222 !important;
                    font-size: 15px !important;
                    font-weight: 600 !important;
                    padding: 0 5px !important;
                }

                .navbar .menu_nav .nav-item.active .nav-link,
                .navbar .menu_nav .nav-item:hover .nav-link {
                    color: #2e7d32 !important;
                }
            }

            /* High Clarity Hero Banner Styling */
            .banner_area {
                background: #111 !important;
            }

            .banner_area .bg-parallax {
                background: url('<?php echo base_url('image/banner_bg.jpg'); ?>') no-repeat center center / cover !important;
                opacity: 0.90 !important;
                background-attachment: scroll !important;
                transform: none !important;
            }

            .banner_content h2 {
                text-shadow: 0 3px 18px rgba(0, 0, 0, 0.85), 0 1px 4px rgba(0, 0, 0, 0.95) !important;
            }

            .banner_content h6,
            .banner_content p {
                text-shadow: 0 2px 12px rgba(0, 0, 0, 0.9) !important;
            }

            @media (max-width: 768px) {

                h1,
                .h1 {
                    font-size: 32px !important;
                    line-height: 1.3 !important;
                }

                h2,
                .h2,
                .banner_content h2 {
                    font-size: 28px !important;
                    line-height: 1.3 !important;
                }

                h3,
                .h3 {
                    font-size: 24px !important;
                }

                h4,
                .h4 {
                    font-size: 20px !important;
                }

                /* Fix banner overlapping and scrolling */
                .banner_content {
                    padding: 0 15px;
                    word-wrap: break-word;
                }

                /* Fix banner background showing wrong image and zooming bug on mobile */
                .banner_area .bg-parallax {
                    background: url('<?php echo base_url('image/banner_bg.jpg?v=2'); ?>') no-repeat center center / cover !important;
                    background-attachment: scroll !important;
                    transform: none !important;
                }

                /* Fix booking form overlapping on mobile */
                .hotel_booking_area {
                    position: relative !important;
                    margin-top: 20px !important;
                    padding-bottom: 20px !important;
                }

                /* Make text smaller on mobile if it was bumped up too much */
                body,
                p,
                ul li,
                ol li,
                .form-control,
                label {
                    font-size: 15px !important;
                }

                /* Ensure images don't break grid */
                img {
                    max-width: 100%;
                    height: auto;
                }
            }

            /* ==================================================
           GLOBAL GLASSMORPHISM THEME
           ================================================== */
            <?php
            // Dynamic background image selection according to the current page
            $bg_image = 'image/gallery/01.jpg'; // Default: Resort/Room
            $page_key = strtolower($current_page ?? 'home');

            switch ($page_key) {
                case 'restaurant':
                case 'dining':
                case 'food':
                    $bg_image = 'image/food2.jpg'; // Authentic Food / Bengali Dining Feast
                    break;
                case 'banquet':
                case 'events':
                case 'hall':
                    $bg_image = 'image/hall1.jpg'; // Grand Banquet Hall Interior
                    break;
                case 'accomodation':
                case 'accommodation':
                case 'rooms':
                case 'booking':
                case 'book':
                    $bg_image = 'image/gallery/01.jpg'; // Luxury Room & Bed
                    break;
                case 'about':
                case 'about-us':
                    $bg_image = 'image/gallery/08.jpg'; // Resort Courtyard & Architecture
                    break;
                case 'gallery':
                    $bg_image = 'image/gallery/09.jpg'; // Evening Resort Ambience
                    break;
                case 'rules':
                case 'policies':
                    $bg_image = 'image/gallery/07.jpg'; // Resort Cottages
                    break;
                case 'contact':
                case 'contact-us':
                    $bg_image = 'image/reception1.jpg'; // Resort Reception & Front Desk
                    break;
                default:
                    $bg_image = 'image/gallery/01.jpg';
                    break;
            }
            ?>body {
                background: url('<?php echo htmlspecialchars(base_url($bg_image)); ?>') no-repeat center center fixed !important;
                background-size: cover !important;
                background: transparent !important;
            }

            /* Add a dark overlay over the background image but behind the content */
            /* Full-viewport fixed background image + dark overlay (never clips on scroll) */
            body::before {
                content: '';
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.75);
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: linear-gradient(rgba(0, 0, 0, 0.76), rgba(0, 0, 0, 0.78)), url('<?php echo htmlspecialchars(base_url($bg_image)); ?>') no-repeat center center / cover;
                z-index: -1;
                pointer-events: none;
            }

            /* Make all section backgrounds transparent so the body background shows through */
            .section_gap,
            .bg-light,
            .bg-white,
            .bg-dark,
            .accomodation_area,
            .about_history_area,
            .facilities_area,
            .gallery_area,
            .testimonial_area,
            .glass_section,
            .contact-area,
            .breadcrumb_area,
            #restaurant {

                /* Make all section backgrounds transparent so the fixed background shows through */
                section:not(.header_area):not(.footer-area),
                .section_gap,
                .bg-light,
                .bg-white,
                .bg-dark,
                .accomodation_area,
                .about_history_area,
                .facilities_area,
                .gallery_area,
                .testimonial_area,
                .glass_section,
                .contact-area,
                .breadcrumb_area,
                #restaurant {
                    background: transparent !important;
                    background-color: transparent !important;
                }

                .breadcrumb_area {
                    display: none !important;
                }

                /* Convert all white cards and containers to glass cards */
                /* Convert all white cards and containers to dark frosted glass cards */
                .card,
                .facilities_item,
                .about_content,
                .contact_info {
                    background: rgba(255, 255, 255, 0.08) !important;
                    background: rgba(15, 23, 18, 0.78) !important;
                    backdrop-filter: blur(15px) !important;
                    -webkit-backdrop-filter: blur(15px) !important;
                    border: 1px solid rgba(255, 255, 255, 0.15) !important;
                    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2) !important;
                    border: 1px solid rgba(255, 255, 255, 0.16) !important;
                    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.28) !important;
                    border-radius: 16px !important;
                    transition: transform 0.3s ease, background 0.3s ease;
                    height: auto !important;
                    overflow: visible !important;
                    padding: 30px !important;
                }

                /* Ensure floats are cleared inside glass containers */
                .card::after,
                .about_content::after,
                .contact_info::after {
                    content: "";
                    display: table;
                    clear: both;
                }

                .card:hover,
                .facilities_item:hover {
                    background: rgba(255, 255, 255, 0.12) !important;
                    background: rgba(20, 32, 24, 0.86) !important;
                }

                /* Convert text colors to white for readability on dark background */
                h1,
                h2,
                h3,
                h4,
                h5,
                h6,
                p,
                span,
                div,
                label,
                .text-dark,
                .text-muted,
                .title_color,
                .sec_h4 {
                    color: #ffffff !important;
                    text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
                    text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.45);
                }

                /* Preserve specific colors and keep buttons looking normal */
                /* Preserve specific colors and keep buttons high-contrast */
                .btn,
                .btn span,
                .btn i,
                .badge,
                .badge span,
                .badge i,
                i.fa,
                i.bi {
                    text-shadow: none !important;
                }

                .btn.btn-dark {
                    background-color: rgba(0, 0, 0, 0.7) !important;

                    .btn.btn-dark,
                    .btn-dark,
                    .btn-dark i {
                        background-color: rgba(0, 0, 0, 0.75) !important;
                        border-color: rgba(255, 255, 255, 0.3) !important;
                        color: #fff !important;
                        color: #ffffff !important;
                    }

                    .btn.btn-success {

                        .btn.btn-success,
                        .btn-success,
                        .btn-success i,
                        .btn.btn-primary,
                        .btn-primary,
                        .btn-primary i,
                        .book_now_btn,
                        .theme_btn {
                            background-color: #2e7d32 !important;
                            border-color: #2e7d32 !important;
                            color: #fff !important;
                        }

                        color: #ffffff !important;
                    }

                    .book_now_btn:hover,
                    .theme_btn:hover,
                    .btn-success:hover,
                    .btn-primary:hover {
                        background-color: #1b5e20 !important;
                        border-color: #1b5e20 !important;
                        color: #ffffff !important;
                    }

                    .btn-outline-warning {
                        color: #fbbf24 !important;
                        border-color: #fbbf24 !important;
                        background: transparent !important;
                    }

                    .btn-outline-warning:hover {
                        background-color: #fbbf24 !important;
                        border-color: #fbbf24 !important;
                        color: #111827 !important;
                    }

                    .btn-outline-success,
                    .btn-outline-primary,
                    .btn-outline-info {
                        color: #4ade80 !important;
                        border-color: #4ade80 !important;
                        background: transparent !important;
                    }

                    .btn-outline-success:hover,
                    .btn-outline-primary:hover,
                    .btn-outline-info:hover {
                        background-color: #2e7d32 !important;
                        border-color: #2e7d32 !important;
                        color: #ffffff !important;
                    }

                    .text-warning,
                    .fa-star,
                    .fa-tag {
                        color: #2e7d32 !important;
                        color: #fbbf24 !important;
                    }

                    .text-success,
                    .fa-leaf,
                    .fa-whatsapp,
                    .fa-check {
                        color: #2e7d32 !important;
                        color: #4ade80 !important;
                    }

                    .btn-success .fa-whatsapp,
                    .btn-success .fa-check,
                    .badge-success .fa-check,
                    .badge-success i,
                    .btn-whatsapp-pill,
                    .btn-whatsapp-pill i,
                    .whatsapp-cta a,
                    .whatsapp-cta i {
                        color: #ffffff !important;
                    }

                    /* Fix tags, badges, alerts, and inputs to match glass theme */
                    .badge-warning {
                        background-color: rgba(243, 195, 0, 0.9) !important;
                        color: #000 !important;
                        border: none !important;
                    }

                    .badge-light,
                    .badge-white,
                    .alert-warning {
                        background-color: rgba(255, 255, 255, 0.15) !important;
                        color: #fff !important;
                        border: 1px solid rgba(255, 255, 255, 0.2) !important;
                        text-shadow: none !important;
                    }

                    .badge-dark {
                        background-color: rgba(0, 0, 0, 0.6) !important;
                        color: #fff !important;
                    }

                    .badge-success {
                        background-color: rgba(16, 185, 129, 0.8) !important;
                        color: #fff !important;
                    }

                    .form-control,
                    input,
                    textarea,
                    select {
                        background: rgba(255, 255, 255, 0.1) !important;
                        border: 1px solid rgba(255, 255, 255, 0.3) !important;
                        color: #fff !important;
                        border-radius: 8px !important;
                    }

                    .form-control::placeholder {
                        color: rgba(255, 255, 255, 0.6) !important;
                    }

                    .form-control:focus {
                        background: rgba(255, 255, 255, 0.15) !important;
                        border-color: #2e7d32 !important;
                    }

                    .bg-light,
                    .bg-white {
                        background-color: rgba(255, 255, 255, 0.05) !important;
                    }

                    /* Ensure Header remains completely solid and readable */
                    .header_area {
                        background: #ffffff !important;
                    }

                    .header_area h1,
                    .header_area h2,
                    .header_area h3,
                    .header_area h4,
                    .header_area h5,
                    .header_area h6,
                    .header_area p,
                    .header_area span,
                    .header_area div,
                    .header_area a,
                    .header_area .nav-link {
                        text-shadow: none !important;
                    }

                    .header_area .nav-link,
                    .header_area .logo_h {
                        color: #222222 !important;
                    }

                    .header_area .nav-item.active .nav-link,
                    .header_area .nav-link:hover {
                        color: #2e7d32 !important;
                    }

                    /* Stop glassmorphism on the footer since it has its own beautiful design now */
                    .footer-area h1,
                    .footer-area h2,
                    .footer-area h3,
                    .footer-area h4,
                    .footer-area h5,
                    .footer-area h6,
                    .footer-area p,
                    .footer-area span,
                    .footer-area div,
                    .footer-area a {
                        text-shadow: none !important;
                    }

                    /* ================================================== */

                    html[data-theme="dark"] {
                        filter: invert(1) hue-rotate(180deg);
                        background-color: #111;
                        /* Ensures smooth background color flip */
                    }

                    /* Re-invert images, videos, backgrounds, and icons so they look normal in dark mode */
                    html[data-theme="dark"] img,
                    html[data-theme="dark"] video,
                    html[data-theme="dark"] .bg-parallax,
                    html[data-theme="dark"] .gallery_img,
                    html[data-theme="dark"] .card-img-top,
                    html[data-theme="dark"] i.fa,
                    html[data-theme="dark"] i.bi,
                    html[data-theme="dark"] .logo_h {
                        filter: invert(1) hue-rotate(180deg);
                    }

                    /* Adjust some theme colors that get washed out */
                    html[data-theme="dark"] .btn-warning,
                    html[data-theme="dark"] .badge-warning,
                    html[data-theme="dark"] .text-warning {
                        filter: invert(1) hue-rotate(180deg) brightness(1.2);
                    }

                    /* Ensure navbar doesn't glitch */
                    html[data-theme="dark"] .header_area {
                        background: #fff;
                        /* will be inverted to dark */
                    }
    </style>

    <!-- JSON-LD Structured Data for LocalBusiness / Hotel (Accurate data without invented ratings) -->
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": ["Hotel", "Resort"],
            "name": "<?php echo addslashes($resort_name); ?>",
            "url": "<?php echo e(APP_URL); ?>/",
            "logo": "<?php echo e(APP_URL); ?>/image/logo-parijat.png",
            "image": [
                "<?php echo e(APP_URL); ?>/image/room1.jpg",
                "<?php echo e(APP_URL); ?>/image/room2.jpg"
            ],
            "description": "<?php echo addslashes($meta_description); ?>",
            "address": {
                "@type": "PostalAddress",
                "streetAddress": "Near Shantiniketan",
                "addressLocality": "Bolpur",
                "addressRegion": "West Bengal",
                "postalCode": "731204",
                "addressCountry": "IN"
            },
            "geo": {
                "@type": "GeoCoordinates",
                "latitude": 23.6708,
                "longitude": 87.7197
            },
            "telephone": "<?php echo e($site_settings['phone_primary'] ?? PRIMARY_PHONE); ?>",
            "checkinTime": "<?php echo CHECK_IN_TIME; ?>",
            "checkoutTime": "<?php echo CHECK_OUT_TIME; ?>",
            "numberOfRooms": 19,
            "amenityFeature": [{
                    "@type": "LocationFeatureSpecification",
                    "name": "Swimming Pool",
                    "value": true
                },
                {
                    "@type": "LocationFeatureSpecification",
                    "name": "Restaurant - Labanya's Heshel Ghar",
                    "value": true
                },
                {
                    "@type": "LocationFeatureSpecification",
                    "name": "Private Balconies",
                    "value": true
                },
                {
                    "@type": "LocationFeatureSpecification",
                    "name": "Banquet and Conference Hall",
                    "value": true
                },
                {
                    "@type": "LocationFeatureSpecification",
                    "name": "Convertible AC and Non-AC Rooms",
                    "value": true
                }
            ]
        }
    </script>

    <!-- AOS Animation CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- Main CSS -->
    <link rel="stylesheet" href="<?php echo base_url('css/style.css?v=' . time()); ?>">
    <link rel="stylesheet" href="<?php echo base_url('css/responsive.css?v=' . time()); ?>">
    <style>
        /* Force Absolute Green Theme (Overriding all Bootstrap Blues/Cyans/Yellows) */
        .text-primary,
        .text-info,
        .text-warning {
            color: #2e7d32 !important;
        }

        /* Force Absolute Green Theme (Overriding Bootstrap Blues/Cyans while keeping bright contrast) */
        .text-primary,
        .text-info {
            color: #4ade80 !important;
        }

        .text-warning {
            color: #fbbf24 !important;
        }

        .bg-primary,
        .bg-info,
        .bg-warning {
            background-color: #2e7d32 !important;
            color: #fff !important;
        }

        .badge-primary,
        .badge-info,
        .badge-warning {
            background-color: #2e7d32 !important;
            color: #fff !important;
            border-color: #2e7d32 !important;
        }

        .badge-primary,
        .badge-info {
            background-color: #2e7d32 !important;
            color: #fff !important;
            border-color: #2e7d32 !important;
        }

        .badge-warning {
            background-color: rgba(251, 191, 36, 0.95) !important;
            color: #111827 !important;
            border-color: #fbbf24 !important;
        }

        .badge-warning i {
            color: #111827 !important;
        }

        .btn-primary,
        .btn-info {
            background-color: #2e7d32 !important;
            border-color: #2e7d32 !important;
            color: #fff !important;
        }

        .border-primary,
        .border-info,
        .border-warning {
            border-color: #2e7d32 !important;
        }

        /* Fix tag styling in accommodation and banquet */
        .badge.border,
        .badge-secondary,
        span[style*="#e9ecef"] {
            background-color: rgba(255, 255, 255, 0.1) !important;
            background-color: rgba(255, 255, 255, 0.12) !important;
            backdrop-filter: blur(5px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
        }

        .accomodation_area i.fa,
        .dining_area i.fa,
        .rules_area i.fa {
            color: #2e7d32 !important;
        }

        .accomodation_area i.fa,
        .dining_area i.fa,
        .rules_area i.fa {
            color: #4ade80 !important;
        }

        /* Improve Contact Form Glass Input Design */
        .form-control,
        input.form-control,
        textarea.form-control {
            background: rgba(0, 0, 0, 0.2) !important;
            backdrop-filter: blur(10px) !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1) !important;
            color: #ffffff !important;
        }

        /* Fix Active and Hover Menu Links (Override style.css cyan) */
        .navbar .menu_nav .nav-item:hover .nav-link,
        .navbar .menu_nav .nav-item.active .nav-link,
        .header_area .navbar .nav .nav-item.active .nav-link {
            color: #2e7d32 !important;
        }

        /* Fix any stray anchor tags that are blue */
        a:hover,
        a:focus {
            color: #2e7d32;
        }

        /* Exemptions */
        .badge-danger {
            background-color: rgba(220, 53, 69, 0.8) !important;
            color: #fff !important;
        }

        .text-danger,
        i.fa-ban {
            color: #dc3545 !important;
        }

        /* Professional Luxury Flatpickr Calendar Styling */
        .flatpickr-calendar {
            background: #111d13 !important;
            border: 1px solid rgba(46, 125, 50, 0.4) !important;
            border-radius: 14px !important;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.05) !important;
            font-family: 'Outfit', 'Poppins', sans-serif !important;
            padding: 10px !important;
            width: 320px !important;
            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;
        }

        .flatpickr-calendar::before,
        .flatpickr-calendar::after {
            border-bottom-color: #111d13 !important;
        }

        .flatpickr-months {
            padding: 6px 0 !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
            margin-bottom: 8px !important;
        }

        .flatpickr-months .flatpickr-month {
            color: #ffffff !important;
            fill: #ffffff !important;
            height: 38px !important;
        }

        .flatpickr-current-month {
            font-size: 110% !important;
            font-weight: 600 !important;
            padding-top: 4px !important;
        }

        .flatpickr-current-month .cur-month {
            font-weight: 600 !important;
            color: #ffffff !important;
        }

        .flatpickr-current-month input.cur-year {
            font-weight: 600 !important;
            color: #2e7d32 !important;
        }

        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            color: #ffffff !important;
            fill: #ffffff !important;
            padding: 8px !important;
            border-radius: 8px !important;
            transition: all 0.2s ease !important;
        }

        .flatpickr-months .flatpickr-prev-month:hover,
        .flatpickr-months .flatpickr-next-month:hover {
            background: rgba(46, 125, 50, 0.25) !important;
            color: #4caf50 !important;
            fill: #4caf50 !important;
        }

        span.flatpickr-weekday {
            color: #81c784 !important;
            font-weight: 600 !important;
            font-size: 13px !important;
        }

        .flatpickr-day {
            color: #e0e0e0 !important;
            border-radius: 8px !important;
            font-weight: 500 !important;
            height: 38px !important;
            line-height: 38px !important;
            border: 1px solid transparent !important;
            transition: all 0.18s ease-in-out !important;
        }

        .flatpickr-day:hover {
            background: rgba(46, 125, 50, 0.25) !important;
            border-color: rgba(76, 175, 80, 0.4) !important;
            color: #ffffff !important;
        }

        .flatpickr-day.today {
            border-color: #2e7d32 !important;
            color: #81c784 !important;
            font-weight: 700 !important;
        }

        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange {
            background: linear-gradient(135deg, #2e7d32, #1b5e20) !important;
            border-color: #4caf50 !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.5) !important;
        }

        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.flatpickr-disabled:hover {
            color: rgba(255, 255, 255, 0.2) !important;
            cursor: not-allowed !important;
        }

        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay {
            color: rgba(255, 255, 255, 0.22) !important;
        }

        /* Booking input styling for calendar */
        .hotel_booking_table .input-group {
            cursor: pointer;
        }

        .hotel_booking_table .input-group input.form-control {
            cursor: pointer !important;
            background: rgba(255, 255, 255, 0.12) !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            border-right: none !important;
            color: #ffffff !important;
            font-weight: 500 !important;
            letter-spacing: 0.3px;
        }

        .hotel_booking_table .input-group .input-group-addon {
            background: rgba(46, 125, 50, 0.35) !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            border-left: none !important;
            color: #81c784 !important;
            padding: 0 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .hotel_booking_table .input-group:hover .input-group-addon {
            background: #2e7d32 !important;
            color: #ffffff !important;
        }
    </style>
</head>

<body>
    <!--================Header Area =================-->
    <header class="header_area">
        <div class="container-fluid" style="padding: 0;">
            <nav class="navbar navbar-expand-lg navbar-light">
                <!-- Brand -->
                <a class="navbar-brand logo_h" href="<?php echo base_url(); ?>/">
                    <img src="<?php echo base_url('image/logo-parijat.png?v=3'); ?>" alt="<?php echo htmlspecialchars($resort_name); ?>" style="max-height: 80px; width: auto; max-width: 100%; transform: scale(1.25); transform-origin: left center; margin-left: 10px;">
                </a>

                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>

                <!-- Navbar Links -->
                <div class="collapse navbar-collapse offset" id="navbarSupportedContent">
                    <ul class="nav navbar-nav menu_nav ml-auto">
                        <li class="nav-item <?php echo in_array($current_page, ['home', 'index']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url(); ?>/">Home</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['accomodation', 'accommodation', 'rooms']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('accommodation'); ?>">Rooms</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['dining', 'restaurant']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('dining'); ?>">Dining</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['banquet', 'events', 'hall']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('banquet'); ?>">Banquet &amp; Conference</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['rules', 'policies', 'terms']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('rules'); ?>">Rules &amp; Policies</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['gallery', 'photos']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('gallery'); ?>">Gallery</a></li>
                        <li class="nav-item <?php echo in_array($current_page, ['contact', 'contact-us']) ? 'active' : ''; ?>"><a class="nav-link" href="<?php echo base_url('contact'); ?>">Contact</a></li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>
    <script>
        // Bulletproof Vanilla JS Header Toggler (Immediate execution)
        (function() {
            function initNavToggle() {
                var toggler = document.querySelector('.navbar-toggler');
                var menu = document.getElementById('navbarSupportedContent');
                if (!toggler || !menu) return;

                // Avoid double registration
                if (toggler.dataset.navBound === 'true') return;
                toggler.dataset.navBound = 'true';

                toggler.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var isOpen = menu.classList.contains('show');
                    if (isOpen) {
                        menu.classList.remove('show');
                        toggler.setAttribute('aria-expanded', 'false');
                        menu.style.display = '';
                    } else {
                        menu.classList.add('show');
                        toggler.setAttribute('aria-expanded', 'true');
                        menu.style.display = 'block';
                    }
                });

                document.addEventListener('click', function(e) {
                    if (window.innerWidth < 992 && menu.classList.contains('show')) {
                        if (!menu.contains(e.target) && !toggler.contains(e.target)) {
                            menu.classList.remove('show');
                            toggler.setAttribute('aria-expanded', 'false');
                            menu.style.display = '';
                        }
                    }
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initNavToggle);
            } else {
                initNavToggle();
            }
        })();
    </script>
    <!--================Header Area =================-->