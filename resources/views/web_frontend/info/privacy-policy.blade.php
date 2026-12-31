@extends('web_frontend.layouts.app')

@section('title', 'Privacy Policy | More Than Giftz')
@section('meta')
  <meta name="description" content="How More Than Giftz collects, uses, stores, shares and protects your personal and corporate information.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@php
  $sections = [
    'introduction' => 'Introduction',
    'information' => 'Information We Collect',
    'use' => 'How We Use Your Information',
    'artwork' => 'Confidentiality of Client Logos & Artwork',
    'sharing' => 'Sharing & Disclosure of Information',
    'cookies' => 'Cookies & Tracking Technologies',
    'retention' => 'Data Retention & Security',
    'rights' => 'Your Privacy Rights',
    'links' => 'Third-Party Links',
    'updates' => 'Updates to This Policy',
    'contact' => 'Contact Us',
  ];
  $n = 0;
  // With a banner (admin: Banners > Page Banners) the title and text are on it; without one they are in the black box
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
  $hero = [
    'icon' => 'bi-shield-lock',
    'eyebrow' => 'Legal',
    'title' => 'Privacy Policy',
    'intro' => 'How we collect, use, store, disclose, and safeguard the personal and corporate information you share with us.',
    'effective' => 'December 2026',
  ];
@endphp

@if($pageBanner)
@section('banner_text')
  @include('web_frontend.info._hero-text', $hero)
@endsection
@endif

@section('content')
<main class="ip-page">
  @if(!$pageBanner)
  <section class="ip-hero">
    @include('web_frontend.info._hero-text', $hero)
  </section>
  @endif

  <section class="ip-section">
    <div class="ip-policy-layout">
      <aside class="ip-policy-toc" aria-label="On this page">
        <strong>On this page</strong>
        <ol>
          @foreach($sections as $id => $title)<li><a href="#{{ $id }}">{{ $title }}</a></li>@endforeach
        </ol>
      </aside>

      <div class="ip-policy">
        <section id="introduction">
          <h2>{{ ++$n }}. Introduction</h2>
          <p>More Than Giftz (“we,” “our,” or “us”) respects your privacy and is committed to protecting the personal and corporate information you share with us. This Privacy Policy explains how we collect, use, store, disclose, and safeguard your information when you browse our website, use our AI Gift Assistant, request quotations, create a Customer Portal account, or place corporate gifting orders in the United Arab Emirates and internationally.</p>
          <p>By accessing or using our website and services, you acknowledge the practices described in this Privacy Policy.</p>
        </section>

        <section id="information">
          <h2>{{ ++$n }}. Information We Collect</h2>
          <p>We collect information necessary to provide accurate B2B quotations, customize products with your branding, and fulfill deliveries:</p>
          <ul>
            <li><strong>Business &amp; Contact Information:</strong> Your full name, job title, company name, work email address, telephone/WhatsApp number, billing address, and UAE/GCC shipping addresses.</li>
            <li><strong>Order, Quotation &amp; Artwork Data:</strong> Product selections, order quantities, budget preferences, saved collections, custom branding specifications, company logos, vector artwork files, recipient personalization lists (such as names for engraved gifts), and invoice/order history.</li>
            <li><strong>Account &amp; Portal Credentials:</strong> Login details and preferences when you register for a Customer Portal or Annual Contract account.</li>
            <li><strong>AI Gift Assistant &amp; Search Inputs:</strong> Text prompts, budget parameters, and product reference images uploaded to our AI search tools to generate gift recommendations.</li>
            <li><strong>Payment &amp; Billing Details:</strong> Transaction references, bank transfer confirmations, and billing records. (Note: Card payments are processed through secure, PCI-DSS compliant payment gateways; we do not store full credit or debit card numbers on our servers.)</li>
            <li><strong>Technical &amp; Usage Data:</strong> IP address, browser type, device information, operating system, referring URLs, pages viewed, and session timestamps collected via cookies and analytics tools.</li>
          </ul>
        </section>

        <section id="use">
          <h2>{{ ++$n }}. How We Use Your Information</h2>
          <p>We process your information strictly for legitimate business purposes, including:</p>
          <ul>
            <li>Preparing customized quotations, digital branding mockups, and proforma/tax invoices.</li>
            <li>Manufacturing, branding, quality-checking, and delivering your corporate gift orders across the UAE, GCC, and international destinations.</li>
            <li>Providing order tracking updates, customer support, and account management via email, phone, or WhatsApp Business.</li>
            <li>Powering website features such as the AI Gift Assistant, Budget Planner, Product Comparison, and Saved Collections.</li>
            <li>Administering Annual Contract memberships and corporate loyalty benefits.</li>
            <li>Improving website performance, catalog relevance, and user experience.</li>
            <li>Sending promotional offers, e-catalogues, and seasonal corporate gifting updates (where you have opted in or where permitted for B2B communications; you may unsubscribe at any time).</li>
            <li>Complying with applicable UAE tax, accounting, customs, and legal obligations.</li>
          </ul>
        </section>

        <section id="artwork">
          <h2>{{ ++$n }}. Confidentiality of Client Logos &amp; Artwork</h2>
          <p>We treat all client logos, brand guidelines, unreleased product designs, and recipient personalization lists submitted to us as strictly confidential. Your artwork files are used solely to produce digital mockups and fulfill your approved orders, and are never sold, licensed, or shared with unauthorized third parties.</p>
        </section>

        <section id="sharing">
          <h2>{{ ++$n }}. Sharing &amp; Disclosure of Information</h2>
          <p>We do not sell or rent your personal or corporate data to third parties. We share information only with trusted operational partners strictly as needed to fulfill your requests:</p>
          <ul>
            <li><strong>Logistics &amp; Courier Partners:</strong> Freight forwarders, air cargo carriers, and local UAE/GCC delivery providers to deliver your shipments.</li>
            <li><strong>Production &amp; Branding Specialists:</strong> Vetted workshops and brand principals assisting with specialized engraving, printing, embroidery, or packaging under confidentiality obligations.</li>
            <li><strong>Technology &amp; Payment Providers:</strong> Website hosting, cloud storage, analytics, email/WhatsApp communication platforms, and licensed payment processors.</li>
            <li><strong>Legal &amp; Regulatory Authorities:</strong> Government bodies, customs authorities, or law enforcement agencies in the UAE when required by applicable law.</li>
          </ul>
        </section>

        <section id="cookies">
          <h2>{{ ++$n }}. Cookies &amp; Tracking Technologies</h2>
          <p>Our website uses cookies and similar technologies to keep your shopping cart and saved collections active, remember currency and language preferences (AED / English), analyze site traffic, and improve search performance. You can control or disable cookies through your browser settings; however, disabling essential cookies may affect certain portal or cart functions.</p>
        </section>

        <section id="retention">
          <h2>{{ ++$n }}. Data Retention &amp; Security</h2>
          <p>We retain personal, quotation, and invoice records only for as long as necessary to fulfill ongoing orders, support repeat branding reorders, and meet statutory UAE commercial and tax retention requirements. We implement appropriate technical and organizational safeguards—including SSL encryption, restricted access controls, and secure file storage—to protect your data against unauthorized access, alteration, or loss.</p>
        </section>

        <section id="rights">
          <h2>{{ ++$n }}. Your Privacy Rights</h2>
          <p>Subject to applicable UAE data protection laws (including UAE Federal Decree-Law No. 45 of 2021 on the Protection of Personal Data), you have the right to:</p>
          <ul>
            <li>Request access to the personal information we hold about you.</li>
            <li>Request correction or updating of inaccurate or incomplete business contact details.</li>
            <li>Request deletion of your account or personal data, subject to legal and accounting record-keeping obligations.</li>
            <li>Opt out of marketing newsletters and promotional communications at any time by clicking "Unsubscribe" or contacting us directly.</li>
          </ul>
        </section>

        <section id="links">
          <h2>{{ ++$n }}. Third-Party Links</h2>
          <p>Our website may include links to external websites, partner brand catalogues, or social media platforms. We are not responsible for the privacy practices or content of third-party websites and encourage you to review their respective privacy policies.</p>
        </section>

        <section id="updates">
          <h2>{{ ++$n }}. Updates to This Policy</h2>
          <p>We may update this Privacy Policy periodically to reflect changes in our services, website features, or regulatory requirements. Any updates will be posted on this page with a revised Effective Date.</p>
        </section>

        <section id="contact">
          <h2>{{ ++$n }}. Contact Us</h2>
          <p>If you have any questions, data access requests, or privacy concerns, please contact our team:</p>
          <p><strong>More Than Giftz</strong><br>Dubai, United Arab Emirates</p>
          @include('web_frontend.info._contact')
        </section>
      </div>
    </div>
  </section>
</main>
@endsection
