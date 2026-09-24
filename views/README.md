# Views Directory – Parijat Resort Bolpur

> **Architecture**: Front Controller + MVC-style View Layer  
> **Pattern**: All HTML output lives here. PHP logic lives in `includes/`, `admin/`, or root-level processors.

---

## Directory Structure

```
views/
├── layouts/                  ← Shared layout partials (user-facing site)
│   ├── header.php            ← Full HTML <head>, nav, site-wide CSS/JS links
│   └── footer.php            ← Footer HTML, scripts, AOS init
│
├── partials/                 ← Reusable UI components (user-facing)
│   ├── flash.php             ← Session flash messages (success/error/warning/info)
│   └── breadcrumb.php        ← Dynamic breadcrumb navigation
│
├── user/                     ← Public-facing pages (guest / visitor)
│   ├── home/
│   │   └── index.php         ← Homepage (hero, rooms, dining, gallery teaser)
│   ├── about/
│   │   └── index.php         ← About page – resort story, team
│   ├── accommodation/
│   │   └── index.php         ← Room listings (pulls from room_categories table)
│   ├── banquet/
│   │   └── index.php         ← Banquet hall page (capacity, features, gallery)
│   ├── dining/
│   │   └── index.php         ← Restaurant / dining page (menu, timings)
│   ├── gallery/
│   │   └── index.php         ← Photo gallery with lightbox
│   ├── contact/
│   │   └── index.php         ← Contact form (banquet + general inquiry)
│   ├── booking/
│   │   ├── index.php         ← Booking / enquiry form
│   │   └── confirmation.php  ← Booking confirmation page
│   ├── rules/
│   │   └── index.php         ← House rules & policies page
│   └── errors/
│       └── 404.php           ← 404 Not Found error page
│
└── admin/                    ← Admin panel pages (authenticated)
    ├── layouts/              ← Admin-specific layout partials
    │   ├── header.php        ← Admin HTML head, Bootstrap, sidebar, topbar
    │   ├── footer.php        ← Admin closing scripts, Bootstrap JS
    │   └── sidebar.php       ← Admin sidebar navigation
    │
    ├── auth/
    │   └── login.php         ← Admin login page
    │
    ├── dashboard/
    │   └── index.php         ← Dashboard with KPI cards & charts
    │
    ├── bookings/
    │   ├── index.php         ← Bookings list (filterable, searchable)
    │   └── edit.php          ← Edit / update a booking record
    │
    ├── rooms/
    │   ├── categories.php    ← Manage room categories (CRUD)
    │   ├── rates.php         ← Manage room pricing & rate plans
    │   ├── images.php        ← Manage room photo gallery uploads
    │   └── amenities.php     ← Manage room amenities list
    │
    ├── banquet/
    │   └── index.php         ← Manage banquet hall info & bookings
    │
    ├── restaurant/
    │   ├── index.php         ← Manage restaurant/dining info & menu
    │   └── timings.php       ← Manage opening/closing timings
    │
    ├── gallery/
    │   └── index.php         ← Manage photo gallery uploads
    │
    ├── contacts/
    │   └── index.php         ← View & manage contact/inquiry submissions
    │
    ├── guests/
    │   └── index.php         ← View guest records from bookings
    │
    ├── reports/
    │   └── index.php         ← Revenue, occupancy & summary reports
    │
    └── settings/
        ├── site.php          ← General site settings (name, logo, phone, etc.)
        ├── seo.php           ← Per-page SEO meta tags (title, description, OG)
        ├── policies.php      ← Manage hotel policies & rules content
        └── profile.php       ← Admin profile & password management
```

---

## How Views Are Loaded

The **Front Controller** (`index.php`) calls `Router::dispatch()` from `includes/router.php`,
which maps clean URLs to the correct view file:

| URL               | View File                              |
|-------------------|----------------------------------------|
| `/`               | `views/user/home/index.php`            |
| `/about`          | `views/user/about/index.php`           |
| `/accommodation`  | `views/user/accommodation/index.php`   |
| `/dining`         | `views/user/dining/index.php`          |
| `/banquet`        | `views/user/banquet/index.php`         |
| `/gallery`        | `views/user/gallery/index.php`         |
| `/contact`        | `views/user/contact/index.php`         |
| `/booking`        | `views/user/booking/index.php`         |
| `/confirmation`   | `views/user/booking/confirmation.php`  |
| `/rules`          | `views/user/rules/index.php`           |
| *(anything else)* | `views/user/errors/404.php`            |

Admin routes are handled separately via `admin/index.php`.

---

## Layout Usage Pattern

Every user-facing page view follows this structure:

```php
<?php
$current_page = 'about';  // Drives active nav link & SEO lookup
require_once ROOT_PATH . '/includes/config.php';
?>
<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<!-- Page-specific HTML here -->

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
```

Every admin page view follows:

```php
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>

<!-- Page-specific admin content -->

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
```

---

## Partials

### Flash Messages (`views/partials/flash.php`)

Reads `$_SESSION['flash']` and renders Bootstrap dismissible alerts.
Auto-dismisses after 5 seconds.

```php
// In a controller/processor, set a flash:
$_SESSION['flash']['success'] = 'Booking submitted successfully!';

// In a view, render it:
include ROOT_PATH . '/views/partials/flash.php';
```

### Breadcrumb (`views/partials/breadcrumb.php`)

```php
$breadcrumbs = [
    ['label' => 'Home', 'url' => '/'],
    ['label' => 'Booking', 'url' => '/booking'],
    ['label' => 'Confirmation'],  // Last item has no url (active)
];
include ROOT_PATH . '/views/partials/breadcrumb.php';
```

---

## Production Notes

When deploying to **Hostinger** (or any shared host with `public_html`):

- The `views/` folder stays **outside** `public_html/`
- Only `index.php`, `.htaccess`, `assets/`, `css/`, `js/`, `image/`, and `vendors/` go into `public_html/`
- The `ROOT_PATH` constant in `index.php` must point one level **above** `public_html/`

See `docs/DEPLOYMENT_AND_PUBLIC_HTML_GUIDE.md` for the full deployment guide.
