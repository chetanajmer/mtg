<?php

/*
|--------------------------------------------------------------------------
| Policy and help pages linked in the footer
|--------------------------------------------------------------------------
|
| One page per key, which is also its address (InfoPageController::policy, view info/policy.blade.php).
| Same facts as the FAQs page (info/faqs.blade.php): change both when a rule changes.
| Section text is HTML; links start with "@/" (the site's own address).
|
*/

return [
    'terms-and-conditions' => [
        'title' => 'Terms & Conditions',
        'eyebrow' => 'Legal',
        'icon' => 'bi-file-earmark-text',
        'intro' => 'The terms that apply when you use our website, request a quotation or place a corporate gifting order.',
        'description' => 'Terms for using the More Than Giftz website, requesting quotations and placing corporate gift orders in the UAE & GCC.',
        'effective' => 'December 2026',
        'sections' => [
            ['about', 'About These Terms', '<p>These Terms &amp; Conditions apply to your use of morethangiftz.com and to quotations and orders placed with More Than Giftz (“we,” “our,” or “us”). By using the website or approving a quotation, you agree to them. If your signed quotation or contract says something different, that document takes priority.</p>'],
            ['account', 'Your Account', '<ul><li>Give accurate company and contact details, and keep them up to date.</li><li>Keep your password private. Tell us straight away if you think someone else has used your account.</li><li>Colleagues you invite to your company account can see its orders, quotes and collections.</li></ul>'],
            ['quotations', 'Prices & Quotations', '<ul><li>Prices on the website are per piece in AED and exclude 5% UAE VAT and custom logo branding unless stated otherwise.</li><li>Sending an enquiry is a request for a quotation, not a confirmed order. Your formal quotation confirms the unit prices, branding, packaging and delivery.</li><li>All products are subject to stock availability, which we confirm before processing your order.</li></ul>'],
            ['artwork', 'Artwork & Approval', '<ul><li>You confirm that you own, or have permission to use, every logo and design you send us.</li><li>We share a digital mockup for your approval before production. Please check spelling, colors, size and position carefully, because production follows the version you approve.</li><li>Colors on a screen can look slightly different from the finished product.</li></ul>'],
            ['payment', 'Payment', '<p>We accept corporate bank transfers and Visa / debit &amp; credit cards. Payment terms are shown on your official quotation and tax invoice. Custom branded production starts after mockup approval and the advance payment.</p>'],
            ['delivery', 'Delivery', '<p>Delivery times are estimates that depend on quantity, branding method and destination. See our <a href="@/shipping-policy">Shipping &amp; Delivery</a> page.</p>'],
            ['returns', 'Returns & Replacements', '<p>Custom branded products can only be returned for a manufacturing defect, transit damage or a branding error on our part, reported within 48 hours of delivery. See our <a href="@/return-policy">Returns &amp; Replacements</a> page.</p>'],
            ['website', 'Use of the Website', '<p>Please do not misuse the website, try to access areas you are not allowed to, or copy our content for commercial use without our written permission. Product brand names and logos belong to their respective owners.</p>'],
            ['law', 'Governing Law', '<p>These terms are governed by the laws of the United Arab Emirates as applied in the Emirate of Dubai.</p>'],
            ['changes', 'Changes to These Terms', '<p>We may update these terms from time to time. The latest version is always on this page with its effective date.</p>'],
        ],
    ],

    'cookie-policy' => [
        'title' => 'Cookie Policy',
        'eyebrow' => 'Legal',
        'icon' => 'bi-shield-check',
        'intro' => 'What cookies and browser storage our website uses, why it needs them, and how you can control them.',
        'description' => 'How the More Than Giftz website uses cookies and browser storage, and how you can control them.',
        'effective' => 'December 2026',
        'sections' => [
            ['what', 'What Are Cookies?', '<p>Cookies are small text files that a website saves in your browser. Browser storage works in a similar way. They let a website remember you from one page to the next.</p>'],
            ['essential', 'Essential Cookies', '<p>These are needed for the website to work:</p><ul><li><strong>Session cookie:</strong> keeps you logged in and keeps the products in your cart while you browse.</li><li><strong>Security cookie:</strong> protects the forms you submit from misuse.</li></ul>'],
            ['preferences', 'Convenience Cookies & Browser Storage', '<p>These make repeat visits smoother:</p><ul><li>Remembering that you have already seen the loading screen or an event announcement, so it is not shown again on every page.</li><li>Keeping the details you started typing in the quotation form, and the membership plan you selected.</li></ul>'],
            ['third-party', 'Third-Party Services', '<p>Some pages use services from other companies, such as Google Maps on our contact and location pages, and Google sign-in if you choose it. These services may set their own cookies under their own privacy policies.</p>'],
            ['control', 'How to Control Cookies', '<p>You can delete or block cookies in your browser settings. If you block essential cookies, logging in, the cart and the quotation forms will not work properly.</p>'],
            ['more', 'More Information', '<p>Our <a href="@/privacy-policy">Privacy Policy</a> explains how we collect, use and protect your information.</p>'],
        ],
    ],

    'how-to-order' => [
        'title' => 'How to Order',
        'eyebrow' => 'Support',
        'icon' => 'bi-bag-check',
        'intro' => 'From choosing your gifts to delivery at your door: how a corporate gift order works with us, step by step.',
        'description' => 'How to order branded corporate gifts from More Than Giftz: choose products, request a quote, approve your mockup, and track production and delivery.',
        'sections' => [
            ['choose', 'Choose Your Gifts', '<p><a href="@/search?list=all">Browse our products</a>, or use the <a href="@/corporate-gifting-budget-planner">Budget Planner</a> to find gifts that fit your budget. Each product page shows its minimum quantity, tier prices, colors and branding options.</p>'],
            ['quote', 'Request Your Quote', '<p>Select the color, branding option and quantity, add the products to your quote and send it to us. You can also email your brief with product codes, quantity, logo file and delivery date.</p>'],
            ['confirm', 'We Confirm the Details', '<p>Our team checks stock, prices and branding, then sends you a formal quotation.</p>'],
            ['mockup', 'Approve Your Mockup', '<p>You receive a free digital mockup showing your logo’s size, position and colors. Approve it, or ask for changes. For the sharpest result, send your logo as an AI, EPS, SVG or vector PDF file.</p>'],
            ['payment', 'Make the Advance Payment', '<p>Production starts after mockup approval and the advance payment, by bank transfer or card. If you need a physical sample first, we can arrange one before full production.</p>'],
            ['production', 'Production & Quality Check', '<p>We brand your gifts, check their quality and pack them. Standard production takes 3–7 business days, depending on quantity and branding method.</p>'],
            ['delivery', 'Delivery & Tracking', '<p>Follow every step on the <a href="@/track-order">Track Your Order</a> page. The balance is settled as shown on your quotation, and your gifts are delivered to your office, event venue or several addresses.</p>'],
        ],
    ],

    'shipping-policy' => [
        'title' => 'Shipping & Delivery',
        'eyebrow' => 'Support',
        'icon' => 'bi-truck',
        'intro' => 'Production times, delivery areas and tracking for orders across the UAE, the GCC and beyond.',
        'description' => 'Production and delivery times, delivery areas and order tracking for corporate gifts from More Than Giftz across the UAE & GCC.',
        'effective' => 'December 2026',
        'sections' => [
            ['times', 'Production & Dispatch Times', '<ul><li><strong>Ready-stock unbranded items:</strong> typically dispatched within 1–2 business days.</li><li><strong>Custom branded orders:</strong> standard production takes 3–7 business days after mockup approval and advance payment, depending on quantity and branding method.</li><li><strong>Urgent event deadlines:</strong> tell us your event date. Express production is available on select ready-stock items.</li></ul>'],
            ['areas', 'Where We Deliver', '<ul><li><strong>UAE:</strong> all seven Emirates.</li><li><strong>GCC:</strong> Saudi Arabia, Oman, Kuwait, Qatar and Bahrain.</li><li><strong>International:</strong> destinations including India and the United States.</li></ul>'],
            ['cost', 'Delivery Charges', '<p>Delivery charges depend on the size of your order and its destination. They are confirmed in your quotation before you place the order.</p>'],
            ['venues', 'Several Addresses & Event Venues', '<p>We can deliver everything to your office, directly to exhibition halls and hotels across the UAE, or to several locations on request.</p>'],
            ['tracking', 'Track Your Order', '<p>Follow your order’s status anytime on the <a href="@/track-order">Track Your Order</a> page, or in your Customer Portal.</p>'],
            ['check', 'When Your Order Arrives', '<p>Please check the cartons and products on delivery. Report any damage or missing items within 48 hours with photos, as described on our <a href="@/return-policy">Returns &amp; Replacements</a> page.</p>'],
        ],
    ],

    'return-policy' => [
        'title' => 'Returns & Replacements',
        'eyebrow' => 'Support',
        'icon' => 'bi-arrow-repeat',
        'intro' => 'When branded gifts can be returned or replaced, and how to report a problem with your order.',
        'description' => 'When custom branded corporate gifts can be returned or replaced, and how to report a problem within 48 hours of delivery.',
        'effective' => 'December 2026',
        'sections' => [
            ['branded', 'Custom Branded Products', '<p>Products branded with your logo or with recipient names are made specially for you, so they cannot be returned unless there is a problem listed below.</p>'],
            ['covered', 'What We Replace or Rectify', '<ul><li>A manufacturing defect.</li><li>Damage in transit.</li><li>A branding error on our part, meaning the product does not match the mockup you approved.</li></ul>'],
            ['report', 'How to Report a Problem', '<p>Contact us <strong>within 48 hours of delivery</strong> and send:</p><ul><li>Your order or invoice number.</li><li>Clear photos of the products and the packaging.</li><li>The number of pieces affected.</li></ul><p>Please keep the affected products and their packaging until we have reviewed your claim.</p>'],
            ['next', 'What Happens Next', '<p>Our team reviews the photos and, once the claim is confirmed, promptly replaces or rectifies the affected units.</p>'],
            ['not-covered', 'What Is Not Covered', '<ul><li>Spelling, color, size or position that matches the mockup you approved.</li><li>Slight differences between colors on a screen and the finished product.</li><li>Damage caused by use after delivery.</li></ul>'],
        ],
    ],
];
