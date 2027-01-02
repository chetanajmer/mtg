@extends('layouts.frontapp')
@section('content')


<section class="default_section breadcrumb_section">
  <div class="container">
     <ul class="default_row breadcrumb_menu">
       <li><a href="{{url('/')}}">Home</a></li>
       <li>Contact Us</li>
     </ul>
  </div>
</section>



<section class="default_section contact_section">
   <div class="container">
    <!--  <div class="default_div">
      <div class="default_div product-heading innerpage_heading">
           <h2 class="product_name">Contact us</h2>
        </div>
       
     </div>
     <div class="clearfix"></div> -->
     <div class="default_row contactform-row">
      <div class="w49">
         <div class="default_div address-row">
          <div class="addrow">
           <i class="fa fa-map-marker" aria-hidden="true"></i>
           <strong>Address</strong>
           </div>
           <strong class="company_name">MEEM 53 GENERAL TRADING LLC</strong>
           <p>Office 201, Al Safa Commercial Building <br>Opp Burjuman Mall, Bur Dubai - Dubai - UAE</p>
           <a href="https://maps.app.goo.gl/ukbPcsrStV4keWPz9" target="_blank" rel="noopener" style="text-decoration:underline">View on Google Maps</a>
         </div>
         <div class="default_div address-row">
          <div class="addrow">
           <i class="fa fa-phone" aria-hidden="true"></i>
           <strong>Phone numbers</strong>
         </div>
           <a href="tel:+971527861109">+971 52 786 1109</a>
         </div>
         <div class="default_div address-row">
          <div class="addrow">
           <i class="fa fa-envelope-o" aria-hidden="true"></i>
           <strong>Email</strong>
         </div>
           <a href="mailto:{{ config('company.contact_email') }}">{{ config('company.contact_email') }}</a>
         </div>
       </div>
       <div class="w49">

        @if(Session::has('success'))
         <div class="alert alert-success" id="msg" role="alert"> {{ Session::get('success') }}</div>
        @endif
        @if(Session::has('error'))
         <div class="alert alert-danger" role="alert"> {{ Session::get('error') }}</div>
        @endif
        @if($errors->any())
         <div class="alert alert-danger" role="alert">@foreach($errors->all() as $error){{ $error }}<br>@endforeach</div>
        @endif
         <form action="{{route('contactform')}}" method="post">
           {{ csrf_field() }}
           <input type="text" name="contact-name" placeholder="Name" class="mb-2" required="" maxlength="100" value="{{ old('contact-name') }}">
           <input type="email" name="contact-email" placeholder="Email" class="mb-2" required="" maxlength="150" value="{{ old('contact-email') }}">
           <input type="text" name="contact-phone" placeholder="Phone number" class="mb-2" required="" maxlength="30" value="{{ old('contact-phone') }}">
           <textarea rows="3" cols="3" placeholder="Message" class="mb-2" required="" maxlength="5000" name="message">{{ old('message') }}</textarea>
           <button type="submit" class="cart_btn">Send </button>
         </form>
       </div>
       <div class="default_div contact-map">
         <iframe title="Our office on Google Maps" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3608.5!2d55.3054033!3d25.2546162!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3e5f432ecbe5e58f%3A0x80cbb7ce073d0d6a!2sAl%20Safa%20Commercial%20Building!5e0!3m2!1sen!2sae" allowfullscreen="" loading="lazy"></iframe>
       </div>
     </div>
   </div>
</section>
    <!-- End Content -->

@endsection