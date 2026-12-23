{{-- Contact boxes shared by the information pages --}}
@php $wa = preg_replace('/\D/', '', (string) config('company.whatsapp')); @endphp
<div class="ip-contact">
  <a href="mailto:{{ config('company.contact_email') }}"><i class="bi bi-envelope" aria-hidden="true"></i><span><small>Email</small><span>{{ config('company.contact_email') }}</span></span></a>
  <a href="tel:+97143983465"><i class="bi bi-telephone" aria-hidden="true"></i><span><small>Phone</small><span>+971 4 398 3465</span></span></a>
  <a href="https://wa.me/{{ $wa ?: '971527861109' }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i><span><small>WhatsApp</small><span>+971 52 786 1109</span></span></a>
</div>
