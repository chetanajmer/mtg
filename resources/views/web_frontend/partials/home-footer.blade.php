@php
  // Footer from the client's design (19 Nov). Text and links: config/home_page.php 'footer'; contacts: config/company.php
  $settings = rescue(function () { return \App\Models\General_setting::find(1); }, null, false);
  $footer = config('home_page.footer');
  $socials = [
    // Each icon sits in the same white circle, so all are one size (Facebook and LinkedIn: only the letters)
    ['Facebook', '<svg viewBox="0 0 320 512"><path d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg>', optional($settings)->facebook],
    ['Instagram', '<i class="bi bi-instagram"></i>', optional($settings)->instagram],
    ['LinkedIn', '<svg viewBox="0 0 448 448"><path d="M100.28 448H7.4V148.9h92.88zM53.79 108.1C24.09 108.1 0 83.5 0 53.8a53.79 53.79 0 0 1 107.58 0c0 29.7-24.1 54.3-53.79 54.3zM447.9 448h-92.68V302.4c0-34.7-.7-79.2-48.29-79.2-48.29 0-55.69 37.7-55.69 76.7V448h-92.78V148.9h89.08v40.8h1.3c12.4-23.5 42.69-48.3 87.88-48.3 94 0 111.28 61.9 111.28 142.3V448z"/></svg>', optional($settings)->linkedin],
    ['YouTube', '<i class="bi bi-youtube"></i>', optional($settings)->youtube],
    ['TikTok', '<i class="bi bi-tiktok"></i>', config('company.tiktok')],
  ];
  $email = config('company.email');
  $landline = config('company.landline');
  $whatsapp = config('company.whatsapp');
@endphp
<footer class="mh-footer">
  <div class="mh-footer-about">
    <h3>{{ $footer['title'] }}</h3>
    <ul class="mh-footer-points">
      @foreach($footer['points'] as [$point, $detail])
        <li>{{ $point }} – {{ $detail }}</li>
      @endforeach
    </ul>
    <div class="mh-footer-row">
      <span class="mh-footer-label">Follow us on :</span>
      <div class="mh-socials">
        @foreach($socials as [$name, $icon, $link])
          @if($link)
            <a href="{{ $link }}" target="_blank" rel="noopener" aria-label="{{ $name }}">{!! $icon !!}</a>
          @else
            <span aria-hidden="true">{!! $icon !!}</span>
          @endif
        @endforeach
      </div>
    </div>
    <div class="mh-footer-row">
      <span class="mh-footer-label">We Accept :</span>
      <div class="mh-pay" aria-label="Visa, Mastercard, bank transfer and cash">
        <svg viewBox="0 0 44 26" aria-hidden="true"><rect x="1" y="1" width="42" height="24" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><text x="22" y="18" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" font-weight="900" font-style="italic" fill="currentColor">VISA</text></svg>
        <svg viewBox="0 0 44 26" aria-hidden="true"><rect x="1" y="1" width="42" height="24" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="18" cy="13" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="26" cy="13" r="6.5" fill="currentColor"/></svg>
        <span class="mh-pay-bank"><i class="bi bi-bank"></i><span>BANK<small>TRANSFER</small></span></span>
        <img class="mh-pay-cash" src="{{ asset('web_frontend/assets/images/pay-cash.png') }}" alt="Cash" width="227" height="104">
      </div>
    </div>
  </div>

  <div class="mh-footer-side">
    <div class="mh-footer-cols">
      @foreach($footer['columns'] as $heading => $links)
        <div class="mh-footer-col">
          <h4>{{ $heading }}</h4>
          @foreach($links as [$label, $url])
            <a href="{{ url($url) }}">{{ $label }}</a>
          @endforeach
        </div>
      @endforeach
    </div>
    <ul class="mh-footer-contact">
      <li><i class="bi bi-envelope"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>
      <li><i class="bi bi-telephone"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $landline) }}">{{ $landline }}</a></li>
      <li><i class="bi bi-phone"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $whatsapp) }}">{{ $whatsapp }}</a> <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener" class="mh-footer-wa" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a></li>
    </ul>
    <div class="mh-footer-news">
      <h4>Subscribe for the latest News and Offers !</h4>
      <form id="newsletterForm" data-url="{{ route('addsubscriber') }}" novalidate>
        <input type="email" name="email" placeholder="Your email..." aria-label="Your email address" maxlength="191" required>
        <button type="submit">Subscribe</button>
      </form>
      <p class="mh-news-msg" id="newsletterMsg" role="status" hidden></p>
    </div>
  </div>

  <p class="mh-footer-copy">&copy; {{ date('Y') }} More Than Giftz. All Rights Reserved.</p>
</footer>
