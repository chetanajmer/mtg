<?php

// The banner strip under the header (every page with the site header except the home page).
// Admin: Banners > Page Banners. Each page can have several banners; a different one shows on every visit.
// A page with no banners of its own uses the Default banners; with none at all, no strip is shown.
// 'paths' are matched with request()->is(), first match wins.
return [
    // Pages that never show the strip, whatever banners exist (category and subcategory pages)
    'no_banner' => ['category/*', 'subcategory/*', 'listview/category/*', 'listview/subcategory/*'],

    'pages' => [
        'default' => ['label' => 'Default (pages without their own banners)', 'paths' => []],
        // Not a page strip: the banner between the category product sections on the home page (home.blade.php)
        'home-categories' => ['label' => 'Home: Banner between category sections', 'paths' => []],
        'product' => ['label' => 'Product pages', 'paths' => ['product/*']],
        'search' => ['label' => 'Search results', 'paths' => ['search']],
        'compare' => ['label' => 'Compare Gifts', 'paths' => ['compare-products']],
        'planner' => ['label' => 'Budget Planner', 'paths' => ['corporate-gifting-budget-planner']],
        'membership' => ['label' => 'Annual Contract', 'paths' => ['annual-corporate-membership']],
        'about' => ['label' => 'About Us', 'paths' => ['aboutus']],
        'sustainability' => ['label' => 'Sustainability', 'paths' => ['sustainability']],
        'contact' => ['label' => 'Contact Us', 'paths' => ['contactus']],
        'events' => ['label' => 'Exhibition Events', 'paths' => ['events']],
        'branding-methods' => ['label' => 'Branding Methods', 'paths' => ['branding-methods']],
        'policies' => ['label' => 'Policy pages', 'paths' => ['privacy-policy', 'terms-and-conditions', 'cookie-policy', 'return-policy', 'shipping-policy']],
        'track-order' => ['label' => 'Track Order', 'paths' => ['track-order', 'track-order/*']],
        'cart' => ['label' => 'Cart and quote sent', 'paths' => ['cart', 'enquiry/success/*']],
        'request-quote' => ['label' => 'Request a Quote', 'paths' => ['request-quote']],
        'dashboard' => ['label' => 'Portal: Dashboard', 'paths' => ['corporate-portal']],
        'orders' => ['label' => 'Portal: Orders and order details', 'paths' => ['orders', 'orders/*']],
        'addresses' => ['label' => 'Portal: Addresses', 'paths' => ['corporate-addresses']],
        'branding-assets' => ['label' => 'Portal: Branding Assets', 'paths' => ['branding-assets', 'branding-assets/*']],
        'collections' => ['label' => 'Portal: Saved Collections', 'paths' => ['collections-all', 'collections/*']],
        'employees' => ['label' => 'Portal: Employees', 'paths' => ['corporate-employees', 'corporate-employees/*']],
        'reports' => ['label' => 'Portal: Reports', 'paths' => ['corporate-reports', 'corporate-reports/*']],
        'account-settings' => ['label' => 'Portal: Account Settings', 'paths' => ['corporate-account-settings']],
    ],

    // Shown to the admin: every page's strip has this shape on a desktop screen (home.css: .mh-page-banner)
    'recommended_size' => '1920 x 300 px',
    'recommended_mobile_size' => '900 x 300 px', // optional picture for phones (3:1); a taller one is trimmed top and bottom
    // Pages whose banners must be exactly this size (width, height in px), checked in the admin form and on the server
    'exact_sizes' => [
        'home-categories' => ['desktop' => [1920, 250], 'mobile' => [900, 300]],
    ],
];
