<?php

/*
|--------------------------------------------------------------------------
| Admin panel permissions
|--------------------------------------------------------------------------
| One entry per section of the admin panel. A role holds "section.level"
| permissions, e.g. "orders.view". The level of a page (view, edit, delete)
| is worked out by App\Services\AdminAccess.
|
| paths    request paths of the section (Str::is patterns). The FIRST section
|          that matches wins, so keep the narrower ones on top.
| legacy   the old on/off column on the admins table that opened the section.
|          Used for accounts that have no role yet.
| needs    section that must be viewable too for this one to be of any use.
|
| "Users" and "Roles & Permissions" are for the Super Admin only and cannot
| be given to a role: whoever can edit roles could give themselves anything.
*/

return [

    'superadmin_paths' => [
        'adminusers', 'add-adminuser', 'find-adminuser', 'update-adminuser', 'delete-adminuser',
        'superadmin-settings', 'superadmin-update', 'admin/roles', 'admin/roles/*',
    ],

    'levels' => ['view' => 'View', 'edit' => 'Add / Edit', 'delete' => 'Delete'],

    'sections' => [

        // Orders and customers
        'order_payments' => [
            'group' => 'Orders & customers', 'label' => 'Payments & invoices', 'hint' => 'Record a payment, issue an invoice',
            'legacy' => 'order_status', 'needs' => 'orders',
            'paths' => ['admin/orders/*/steps/*/record', 'admin/orders/*/invoices/advance', 'admin/orders/*/invoices/balance'],
        ],
        'order_edit' => [
            'group' => 'Orders & customers', 'label' => 'Edit Order', 'hint' => 'Change the products, quantity, discount, details and confirmed total of an order',
            'legacy' => 'order_status', 'needs' => 'orders',
            'paths' => ['admin/orders/*/edit', 'admin/orders/edit-products', 'admin/orders/*/steps/*/total'],
        ],
        'orders' => [
            'group' => 'Orders & customers', 'label' => 'Orders & tracking', 'hint' => 'Store Enquiries, order steps, notes',
            'legacy' => 'order_status',
            'paths' => ['admin/orders', 'admin/orders/*', 'printinvoice/*', 'deleteorder/*', 'orderdetails/*', 'update_orderstatus',
                'order-tracking', 'order-tracking/*', 'orderprocessing', 'orderprocessing/*'],
        ],
        'abandoned' => [
            'group' => 'Orders & customers', 'label' => 'Abandoned orders', 'hint' => 'Edit = send the reminder email',
            'legacy' => 'order_status',
            'paths' => ['abandoned_order', 'abandoned_orderdetails/*', 'send_abandoned_mail'],
        ],
        'customers' => [
            'group' => 'Orders & customers', 'label' => 'Customers', 'hint' => 'Store Users, B2B Enquiry, Instock Notifier; View includes the Excel export',
            'legacy' => 'order_status',
            'paths' => ['store-user', 'exportstoreuser', 'b2b-enquiry', 'exportb2benquiry', 'instock-notifier'],
        ],
        'reports' => [
            'group' => 'Orders & customers', 'label' => 'Reports', 'hint' => 'Sales reports and customer searches',
            'legacy' => 'order_status',
            'paths' => ['admin/reports', 'admin/reports/*', 'date_report', 'user_report', 'product_report', 'search_monthly', 'search_yearly'],
        ],
        'planner' => [
            'group' => 'Orders & customers', 'label' => 'Budget Planner', 'hint' => 'Log, saved bundles, pictures',
            'legacy' => 'order_status',
            'paths' => ['admin/planner-*'],
        ],

        // Catalogue
        'tier_pricing' => [
            'group' => 'Catalogue', 'label' => 'Tier pricing', 'legacy' => 'product_status',
            'paths' => ['*tier-pricing*'],
        ],
        'events' => [
            'group' => 'Catalogue', 'label' => 'Exhibition events', 'hint' => 'Events and calendar', 'legacy' => 'product_status',
            'paths' => ['*exhibition-event*', '*exhibition-calendar*'],
        ],
        'product_options' => [
            'group' => 'Catalogue', 'label' => 'Product options', 'hint' => 'Colours, branding, occasions, preferences',
            'legacy' => 'product_status',
            'paths' => ['*color*', '*branding-option*', '*occasion*', '*preference*'],
        ],
        'products' => [
            'group' => 'Catalogue', 'label' => 'Products', 'hint' => 'Products, prices, import and export',
            'legacy' => 'product_status',
            'paths' => ['add-products', 'addproducts', 'edit-products/*', 'updateproduct', 'deletemyproduct', 'listproduct',
                'deleteimage*', 'deletebulkimage', 'newarrival', 'sale', 'active', 'add_product', 'single_product_add',
                'sku_combination*', 'most_selling', 'featured', 'delete_installation', 'appliances', 'accessories',
                'delete_variation_image', 'products', 'deleteproduct_filter', 'exportproduct', 'importproduct',
                'exportappliances', 'exportaccessories', 'bulkdeleteproducts', 'dobulkdeleteproducts', 'crop-image-upload'],
        ],
        'parentcategories' => [
            'group' => 'Catalogue', 'label' => 'Parent categories', 'legacy' => 'parentcategory_status',
            'paths' => ['add-parentcategories', 'edit-parentcategories/*', 'addparentcategory', 'findparentcat', 'updateparentcat',
                'deleteparentcategory/*', 'listparentcategory', 'catparentfeatured', 'catparentactive', 'delete_parentcat_*'],
        ],
        'categories' => [
            'group' => 'Catalogue', 'label' => 'Categories', 'hint' => 'Categories and subcategories', 'legacy' => 'category_status',
            'paths' => ['add-categories', 'edit-categories/*', 'addcategory', 'updatecat', 'deletecategory/*', 'listcategory',
                'catfeatured', 'cathomesection', 'catactive', 'delete_category_*', 'transfer_category', 'dotransfer*',
                'add-subcategories', 'edit-subcategories/*', 'addsubcategory', 'updatesubcat', 'deletesubcat/*',
                'listsubcat', 'deletefilter', 'subcatactive', 'delete_subcategory_*',
                'add-childsubcategories', 'edit-childsubcategories/*', 'addchildsubcategory', 'updatechildsubcat',
                'deletechildsubcat/*', 'listchildsubcat', 'childsubcatactive', 'delete_childsubcategory_*',
                'exportcategory', 'importcategory', 'exportsubcategory', 'importsubcategory'],
        ],
        'brands' => [
            'group' => 'Catalogue', 'label' => 'Brands & suppliers', 'legacy' => 'brand_status',
            'paths' => ['add-brands', 'edit-brands/*', 'addbrand', 'updatebrand', 'deletebrand/*', 'listbrand',
                'brandfeatured', 'brandactive', 'delete_brand_*', 'newbrand', 'newbrand/*'],
        ],

        // Marketing and content
        'coupons' => [
            'group' => 'Marketing & content', 'label' => 'Coupons', 'legacy' => 'config_status',
            'paths' => ['add-coupon', 'add', 'list-coupon', 'edit-coupon/*', 'updatecoupon', 'deletecoupon/*'],
        ],
        'sliders' => [
            'group' => 'Marketing & content', 'label' => 'Sliders', 'legacy' => 'slider_status',
            'paths' => ['show-slider', 'add-slider', 'list-slider', 'edit-slider/*', 'updateslider', 'deleteslider/*'],
        ],
        'home_sections' => [
            'group' => 'Marketing & content', 'label' => 'Homepage sections', 'hint' => 'Display category, meta tags, homepage content',
            'legacy' => 'banner_status',
            'paths' => ['category-section', 'categorysettingupdate', 'tag-section', 'tagsettingupdate', 'content-section', 'contentupdate'],
        ],
        'banners' => [
            'group' => 'Marketing & content', 'label' => 'Banners', 'legacy' => 'banner_status',
            'paths' => ['banners', 'updatebanner', '*small_banners_section*', 'page-banners', 'page-banners/*'],
        ],
        'home_content' => [
            'group' => 'Marketing & content', 'label' => 'Logos & category cards', 'hint' => 'Brands & Clients, Home Category Cards, Header Top Bar',
            'legacy' => 'config_status',
            'paths' => ['home-logos', 'home-logos/*', 'home-category-cards', 'home-category-cards/*', 'header-topbar', 'header-topbar/*'],
        ],
        'subscribers' => [
            'group' => 'Marketing & content', 'label' => 'Subscribers', 'legacy' => 'subscriber_status',
            'paths' => ['subscribers', 'deletesubscribers/*'],
        ],
        'reviews' => [
            'group' => 'Marketing & content', 'label' => 'Reviews', 'legacy' => 'config_status',
            'paths' => ['reviews'],
        ],
        'membership' => [
            'group' => 'Marketing & content', 'label' => 'Annual Membership', 'legacy' => 'config_status',
            'paths' => ['admin/annual-membership', 'admin/annual-membership/*'],
        ],
        'portfolio' => [
            'group' => 'Marketing & content', 'label' => 'Portfolio & flipbook', 'legacy' => 'config_status',
            'paths' => ['*flipbook*', '*portfolio*', '*division*'],
        ],
        'analytics' => [
            'group' => 'Marketing & content', 'label' => 'Visitor analytics', 'hint' => 'Google Analytics pages', 'legacy' => 'config_status',
            'paths' => ['visited_page', 'mostvisitedpage', 'usersbydate'],
        ],

        // Settings
        'pages' => [
            'group' => 'Settings', 'label' => 'Pages', 'hint' => 'About us, contact, privacy, return and shipment policy',
            'legacy' => 'config_status',
            'paths' => ['addprivacy', 'updateprivacy', 'addreturn', 'updatereturn', 'addshippment', 'updateshippment',
                'storeaboutus', 'updateaboutus', 'storecontactus', 'updatecontactus'],
        ],
        'shipping' => [
            'group' => 'Settings', 'label' => 'Shipping charges', 'legacy' => 'config_status',
            'paths' => ['*shipping*'],
        ],
        'settings' => [
            'group' => 'Settings', 'label' => 'Setup & Config', 'hint' => 'CMS, SEO, header, footer, filters, email templates',
            'legacy' => 'config_status',
            'paths' => ['filter-settings', 'admin/email-templates', 'admin/email-templates/*', 'supply-countries', 'supply-countries/*',
                'cms-settings', 'update-cms-settings', 'seo-settings', 'updateseo-settings', 'header-settings', 'updateheader-settings',
                'footerlevel1', 'updatefooterlevel1', 'footer-section*', 'footer-updatesection*', 'homepage-settings', 'homepage-update'],
        ],
    ],

    /*
    | Roles created by the migration. They can be changed or deleted afterwards
    | in Users & Roles; this list is only the starting point.
    | "*" = every section; "view" / "edit" / "all" = up to that level.
    */
    'default_roles' => [
        ['name' => 'Manager', 'description' => 'Everything except users, roles and permissions', 'access' => ['*' => 'all']],
        ['name' => 'Sales', 'description' => 'Handles enquiries, quotes, order changes and customers', 'access' => [
            'orders' => 'edit', 'order_edit' => 'edit', 'abandoned' => 'edit', 'customers' => 'view', 'reports' => 'view',
            'planner' => 'view', 'products' => 'view', 'tier_pricing' => 'view', 'events' => 'view']],
        ['name' => 'Accounts', 'description' => 'Records payments, issues invoices and sees reports', 'access' => [
            'orders' => 'view', 'order_payments' => 'edit', 'customers' => 'view', 'reports' => 'view', 'coupons' => 'view']],
        ['name' => 'Production & Delivery', 'description' => 'Mockups, production, quality check and delivery steps', 'access' => [
            'orders' => 'edit', 'products' => 'view']],
        ['name' => 'Product Manager', 'description' => 'Products, prices, categories, brands and events', 'access' => [
            'products' => 'all', 'product_options' => 'all', 'tier_pricing' => 'all', 'categories' => 'all', 'parentcategories' => 'all',
            'brands' => 'all', 'events' => 'all']],
        ['name' => 'Marketing', 'description' => 'Banners, homepage, coupons, subscribers and events', 'access' => [
            'coupons' => 'all', 'sliders' => 'all', 'banners' => 'all', 'home_sections' => 'all', 'home_content' => 'all', 'subscribers' => 'view',
            'reviews' => 'all', 'membership' => 'edit', 'portfolio' => 'all', 'events' => 'all', 'analytics' => 'view', 'products' => 'view']],
        ['name' => 'Customer Support', 'description' => 'Looks up orders, customers and reviews; changes nothing', 'access' => [
            'orders' => 'view', 'customers' => 'view', 'abandoned' => 'view', 'products' => 'view', 'reviews' => 'view', 'subscribers' => 'view']],
        ['name' => 'Viewer', 'description' => 'Can open every section but cannot change anything', 'access' => ['*' => 'view']],
    ],
];
