{{--
  An icon of the black and white emails (orders and Contact Us): @include('mail.partials.icon', ['glyph' => '&#9993;', 'size' => 18, 'white' => bool])
  Emoji are always coloured, so those emails ($mono) use small pictures sent inside the email; the other emails keep the emoji.
--}}
@php
  $iconFiles = [
    '&#128100;' => 'person-fill', '&#9993;' => 'envelope', '&#128222;' => 'telephone-fill', '&#9742;' => 'telephone-fill', '&#128197;' => 'calendar3',
    '&#128172;' => 'chat-dots-fill', '&#10004;' => 'check-lg', '&#127873;' => 'gift-fill', '&#128203;' => 'clipboard-check', '&#127970;' => 'building',
    '&#128205;' => 'geo-alt-fill', '&#128196;' => 'file-earmark-text', '&#127914;' => 'calendar-event', '&#128666;' => 'truck', '&#128101;' => 'people-fill',
    '&#127912;' => 'palette-fill', '&#128230;' => 'box-seam', '&#127760;' => 'globe',
  ];
  $iconFile = empty($mono) || !isset($iconFiles[$glyph]) ? null : 'web_frontend/assets/images/mail/' . $iconFiles[$glyph] . (!empty($white) ? '-white' : '') . '.png';
  // The admin preview (Email Templates) has no message to put the picture in, so it links to it
  $iconSrc = !$iconFile ? null : (($message ?? null) instanceof \Illuminate\Mail\Message ? $message->embed(public_path($iconFile)) : asset($iconFile));
@endphp
@if($iconSrc)<img src="{{ $iconSrc }}" alt="" width="{{ $size }}" height="{{ $size }}" style="display:inline-block;width:{{ $size }}px;height:{{ $size }}px;border:0;vertical-align:middle;">@else{!! $glyph !!}@endif
