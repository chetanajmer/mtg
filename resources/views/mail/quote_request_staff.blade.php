@php
  $mono = true; // black, white and light grey
  $itemCount = collect($items)->count();
  $qty = collect($items)->sum('quantity');
  $productNames = collect($items)->pluck('name')->filter()->take(3)->implode(', ') . ($itemCount > 3 ? ' +' . ($itemCount - 3) . ' more' : '');
@endphp
@extends('mail.layouts.brand', ['hero' => [
  'variant' => 'dark',
  'title' => 'New Quote',
  'accent' => 'Request Received!',
  'text' => 'A customer has requested a quote for your products. Here are the details:',
  'icon' => '&#127873;',
]])

@section('title', 'New quote request #' . $enquiry->orderid)
@section('preheader', $enquiry->name . ($enquiry->company ? ' (' . $enquiry->company . ')' : '') . ' sent a quote request.')
@section('reason', 'Staff notification from the ' . config('company.name') . ' website.')
@section('signoff')@endsection
@section('closing', 'Please get back to the customer shortly.')

@section('content')
  @include('mail.partials.details', ['rows' => [
    ['&#128203;', 'Request ID', '#' . $enquiry->orderid],
    ['&#128100;', 'Name', $enquiry->name],
    ['&#127970;', 'Company', $enquiry->company],
    ['&#128205;', 'Address', trim($enquiry->address . ($enquiry->address && $enquiry->country_city ? ', ' : '') . $enquiry->country_city)],
    ['&#128196;', 'VAT No.', $enquiry->vat_no],
    ['&#127914;', 'Event / Exhibition', trim($enquiry->event_name . ($enquiry->event_date ? ' (' . \Carbon\Carbon::parse($enquiry->event_date)->format('d M Y') . ')' : ''))],
    ['&#128666;', 'Expected Delivery', $enquiry->delivery_date ? \Carbon\Carbon::parse($enquiry->delivery_date)->format('d M Y') : null],
    ['&#128101;', 'Attn', $enquiry->attn],
    ['&#127912;', 'Logo', $enquiry->logo_path ? 'Attached (download it from the order page)' : null],
    ['&#9993;', 'Email', $enquiry->email],
    ['&#128222;', 'Phone', $enquiry->phone],
    ['&#127873;', 'Products', $productNames],
    ['&#128230;', 'Quantity', $qty . ' pcs' . ($itemCount > 1 ? ' (' . $itemCount . ' products)' : '')],
    ['&#128197;', 'Submitted On', optional($enquiry->created_at)->format('d M Y, h:i A')],
    ['&#128172;', 'Message', $enquiry->message],
  ]])

  @include('mail.partials.quote_items')

  @include('mail.partials.button', ['url' => route('orders.index'), 'label' => 'View Request'])
@endsection
