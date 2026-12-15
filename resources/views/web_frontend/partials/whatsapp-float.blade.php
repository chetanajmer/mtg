@php
  // Round WhatsApp button fixed at the bottom right; same number as the header (config company.whatsapp)
  $waDigits = preg_replace('/\D/', '', (string) config('company.whatsapp')) ?: '971527861109';
@endphp
<a class="mh-wa-float" href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Hello More Than Giftz, I would like to know more about your corporate gifts.') }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
  <span class="mh-wa-tip">Chat with us</span>
  <i class="bi bi-whatsapp" aria-hidden="true"></i>
</a>
