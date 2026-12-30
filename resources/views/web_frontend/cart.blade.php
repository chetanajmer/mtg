@extends('web_frontend.layouts.app')

@section('title', 'Your Quote | More Than Giftz')
@section('meta')
  <meta name="description" content="View your shopping cart items and proceed to checkout.">
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/cart-auth.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/cart-auth.css')) }}">
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/cart-quote.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/cart-quote.css')) }}">
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/quote-print.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/quote-print.css')) }}">
@endsection

@section('content')
<!-- BREADCRUMB -->
<div class="container-fluid px-4 px-xl-5">
  <nav class="breadcrumb-row" aria-label="Breadcrumb">
    <a href="{{ url('/') }}">Home</a><i class="bi bi-chevron-right" aria-hidden="true"></i>
    <span aria-current="page">Cart</span>
  </nav>
</div>

<!-- QUOTATION CART -->
<section class="container-fluid px-4 px-xl-5 qc">
  <form id="quoteForm" class="qc-form" action="{{ route('cart.send-enquiry') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="qc-head mb-box">
      <h1>Your Order <small>( Total {{ $items->count() }} {{ $items->count() === 1 ? 'item' : 'items' }})</small></h1>
      @if($items->count() > 0)
        <div class="qc-head-actions">
          {{-- More products can be added to the same quote from the product list --}}
          <a href="{{ route('home.search', ['list' => 'all']) }}" class="qc-add"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Product</a>
          <button type="button" class="qc-clear" onclick="clearCart()"><i class="bi bi-trash" aria-hidden="true"></i> Clear Cart</button>
        </div>
      @endif
    </div>

    @if($errors->quote->any())
      <div class="qc-errors mb-box" role="alert">
        <strong>Please check your quote:</strong>
        <ul>
          @foreach($errors->quote->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
          @if(!$errors->quote->has('logo') && old('_had_logo'))<li>Please choose your logo file again.</li>@endif
        </ul>
      </div>
    @endif

    @if($items->count() > 0)
      <!-- Details box: filled in from the account where we have it, sent with the quote -->
      <div class="qc-details mb-box">
        <div class="qc-details-col">
          <label class="qc-field"><span>Company Name :</span><input type="text" name="company" maxlength="191" value="{{ old('company', $user->company ?? '') }}"></label>
          <label class="qc-field"><span>Address :</span><input type="text" name="address" maxlength="255" value="{{ old('address', $user->address ?? '') }}"></label>
          <label class="qc-field"><span>Country / City :</span><input type="text" name="country_city" maxlength="191" value="{{ old('country_city', trim(implode(', ', array_filter([$user->city ?? null, $user->country ?? null])))) }}"></label>
          {{-- Delivery is charged by emirate (Dubai free); the Shipping line and the total follow the choice --}}
          <label class="qc-field"><span>Delivery Emirate :</span><select name="delivery_emirate" id="deliveryEmirate" required>
            <option value="" @selected(!$emirate)>Choose emirate</option>
            @foreach($deliveryCharges as $name => $charge)
              <option value="{{ $name }}" data-charge="{{ $charge }}" @selected($emirate === $name)>{{ $name }} ({{ $charge > 0 ? 'AED ' . number_format($charge) : 'Free' }})</option>
            @endforeach
          </select></label>
          <label class="qc-field"><span>VAT no. :</span><input type="text" name="vat_no" maxlength="100" value="{{ old('vat_no') }}"></label>
        </div>
        <div class="qc-details-col">
          <label class="qc-field"><span>Event / Exhibition Name :</span><input type="text" name="event_name" maxlength="191" value="{{ old('event_name') }}"></label>
          <label class="qc-field"><span>Event / Exhibition Date :</span><input type="date" name="event_date" value="{{ old('event_date') }}"></label>
          <label class="qc-field"><span>Expected Date of Delivery :</span><input type="date" name="delivery_date" min="{{ now()->toDateString() }}" value="{{ old('delivery_date') }}"></label>
        </div>
        <div class="qc-details-col qc-details-ref">
          <p class="qc-field"><span>Ref No:</span><em>Given when the quote is sent</em></p>
          <p class="qc-field"><span>Date:</span>{{ now()->format('d/m/Y') }}</p>
          <label class="qc-field"><span>Attn:</span><input type="text" name="attn" maxlength="191" value="{{ old('attn', trim(($user->fname ?? '') . ' ' . ($user->lname ?? ''))) }}"></label>
        </div>
      </div>

      <!-- Lines -->
      <div class="qc-table">
        <div class="qc-row qc-row-head" aria-hidden="true">
          <div class="qc-cell">Project Description</div>
          <div class="qc-cell">Quantity</div>
          <div class="qc-cell">Unit Price</div>
          <div class="qc-cell">Total Price</div>
          <div class="qc-cell"></div>
        </div>

        @foreach($items as $item)
        <div class="qc-row" data-item="{{ $item->id }}">
          <div class="qc-cell qc-desc">
            {{-- Picture and name open the product page --}}
            @if($item->product_url)
            <a href="{{ $item->product_url }}" class="qc-img" tabindex="-1" aria-hidden="true">
            @else
            <div class="qc-img">
            @endif
              @if($item->image_url)
                <img src="{{ resized_image_url($item->image_url, 240) }}" alt="" onerror="this.remove()">
              @endif
              <i class="bi bi-gift" aria-hidden="true"></i>
            @if($item->product_url)</a>@else</div>@endif
            <div class="qc-info">
              <h3>@if($item->product_url)<a href="{{ $item->product_url }}">{{ $item->name }}</a>@else{{ $item->name }}@endif</h3>
              <span class="qc-sku">SKU: {{ $item->modelno ?? 'N/A' }}</span>
              <p class="qc-blurb">Premium quality corporate gift item with custom branding options available.</p>
              {{-- What the customer chose on the product page (shown, not editable here) --}}
              <dl class="qc-opts">
                @if(count($item->color_options))
                {{-- The customer can change the colour here: one of the product's own colours (changeColor below) --}}
                <div class="qc-opt"><dt>Product Color :</dt><dd class="qc-colors" role="radiogroup" aria-label="Colour of {{ $item->name }}">@foreach($item->color_options as $code => $name)<button type="button" class="qc-swatch qc-swatch-pick{{ $item->color === $code ? ' is-on' : '' }}" style="background: {{ $code }}" title="{{ ucfirst($name) }}" role="radio" aria-checked="{{ $item->color === $code ? 'true' : 'false' }}" aria-label="{{ ucfirst($name) }}" onclick="changeColor({{ $item->id }}, this, @js($code))"></button>@endforeach<span class="qc-color-name">{{ $item->color && isset($item->color_options[$item->color]) ? ucfirst($item->color_options[$item->color]) : 'Not chosen' }}</span></dd></div>
                @endif
                @if($item->has_techniques)
                <div class="qc-opt"><dt>Printing Technique :</dt><dd>{{ $item->printing_technique ?: 'Not chosen' }}</dd></div>
                @endif
                <div class="qc-opt"><dt>Request for Sample :</dt><dd>{{ $item->sample_requested ? 'Yes' : 'No' }}</dd></div>
                @if($item->discount_percent > 0)
                <div class="qc-opt"><dt>Discount :</dt><dd class="qc-free">{{ rtrim(rtrim(number_format($item->discount_percent, 2), '0'), '.') }}% off</dd></div>
                @endif
              </dl>
            </div>
          </div>
          <div class="qc-cell qc-qty" data-label="Quantity">
            <div class="qc-stepper">
              <button type="button" class="qty-btn minus" aria-label="Fewer" onclick="changeQuantity({{ $item->id }}, -1)">−</button>
              <input type="number" class="qty-input" value="{{ $item->quantity }}" min="{{ $item->min_quantity }}" aria-label="Quantity of {{ $item->name }}" onchange="setQuantity({{ $item->id }}, this.value)">
              <button type="button" class="qty-btn plus" aria-label="More" onclick="changeQuantity({{ $item->id }}, 1)">+</button>
            </div>
            <small class="qc-min">Minimum {{ $item->min_quantity }} pcs</small>
          </div>
          <div class="qc-cell qc-unit" data-label="Unit Price">AED {{ number_format($item->price, 2) }}</div>
          <div class="qc-cell qc-total" data-label="Total Price">AED {{ number_format($item->price * $item->quantity, 2) }}</div>
          <div class="qc-cell qc-del">
            <button type="button" class="qc-delete" onclick="removeItem({{ $item->id }}, @js($item->name))" aria-label="Remove {{ $item->name }}"><i class="bi bi-trash3"></i></button>
          </div>
        </div>
        @endforeach
      </div>

      <div class="qc-bottom">
        <!-- Logo and terms -->
        <div class="qc-notes mb-box">
          <div class="qc-logo">
            <span class="qc-logo-label">Upload your Logo (PDF / EPS / AI format)</span>
            <label class="qc-browse">
              <input type="file" name="logo" id="quoteLogo" accept=".pdf,.eps,.ai">
              <span>Browse your Logo</span>
            </label>
            <input type="hidden" name="_had_logo" id="hadLogo" value="">
            <span class="qc-logo-name" id="logoName"></span>
          </div>

          <div class="qc-terms">
            <p>Note:</p>
            <ul>
              <li>The above quote is based on the quantity mentioned; the price will vary if the quantity is changed.</li>
              <li>Proposal Validity 7 days from the Date of issue.</li>
              <li>Proposed items are available in Stock on the date of Order generated.</li>
              <li>Free Delivery in Dubai,<br>Delivery in Abu Dhabi, Alain, Fujhaira is AED 350,<br>Umm Quwain and Ras Al Khaimah is AED 200<br>Sharjah and Ajman is AED 150</li>
            </ul>
            <p>Payment Term:</p>
            <ul>
              <li>Payment in Favor of Silver Pixelz Events LLC .</li>
              <li>LPO with the name of Silver Pixelz Events LLC.</li>
              <li>100% Payment against Delivery</li>
            </ul>
            <p class="qc-thanks">Thank you<br>More Than Giftz Sales Team</p>
          </div>
        </div>

        <!-- Totals and actions -->
        <div class="qc-summary mb-box">
          <div class="qc-sum-row"><span>Sub Total</span><span data-cart="subtotal">AED {{ number_format($subtotal, 2) }}</span></div>
          {{-- The Discount % the admin set on each product, taken off before VAT --}}
          <div class="qc-sum-row"><span>Discount</span><span data-cart="discount" class="qc-free">{{ $discount > 0 ? '- AED ' . number_format($discount, 2) : 'Free' }}</span></div>
          <div class="qc-sum-row"><span>Shipping<small data-cart="emirate">{{ $emirate ? ' (' . $emirate . ')' : '' }}</small></span><span data-cart="shipping" class="{{ $emirate && $shipping <= 0 ? 'qc-free' : '' }}">{{ !$emirate ? 'Choose emirate' : ($shipping > 0 ? 'AED ' . number_format($shipping, 2) : 'Free') }}</span></div>
          <div class="qc-sum-row"><span>VAT {{ rtrim(rtrim(number_format(config('app.cart_tax_rate', 0.05) * 100, 2), '0'), '.') }}%</span><span data-cart="tax">AED {{ number_format($tax, 2) }}</span></div>
          <div class="qc-sum-total"><span>Total</span><strong data-cart="total">AED {{ number_format($total, 2) }}</strong></div>

          <div class="qc-actions">
            @if(session()->has('userid'))
              <button type="submit" class="qc-btn qc-btn-dark"><i class="bi bi-send" aria-hidden="true"></i> Send Quote</button>
            @else
              <button type="button" class="qc-btn qc-btn-dark" onclick="openAuthModal('login')"><i class="bi bi-send" aria-hidden="true"></i> Send Quote</button>
            @endif
            <button type="button" class="qc-btn qc-btn-dark" onclick="printQuote()"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Generate PDF</button>
            <a href="{{ url('/') }}" class="qc-btn qc-btn-line"><i class="bi bi-arrow-left" aria-hidden="true"></i> Continue Shopping</a>
          </div>

          <div class="qc-help">
            <i class="bi bi-question-circle" aria-hidden="true"></i>
            <div>
              <strong>Need help or have a question about these products?</strong>
              <p>Send us an enquiry and our team will get back to you soon.</p>
            </div>
          </div>
        </div>
      </div>
    @else
      <div class="qc-empty mb-box">
        <i class="bi bi-cart-x" aria-hidden="true"></i>
        <h3>Your cart is empty</h3>
        <p>Browse our products and add items to your quote.</p>
        <a href="{{ url('/') }}" class="qc-btn qc-btn-dark">Continue Shopping</a>
      </div>
    @endif
  </form>
  @if($items->count() > 0)
    @include('web_frontend.partials.quote-print')
  @endif
</section>

<!-- Empty Cart Toaster -->
<div class="toaster-notification" id="cartToast">
  <div class="toaster-icon warning">
    <i class="bi bi-exclamation-circle"></i>
  </div>
  <div class="toaster-message">
    <h4>{{ session('error') && $items->count() ? 'Please check your quote' : 'Cart is empty' }}</h4>
    <p>{{ session('error') ?: 'Your cart is empty. Please add a product to continue' }}</p>
  </div>
  <button class="toaster-close" onclick="hideCartToast()">
    <i class="bi bi-x"></i>
  </button>
</div>

<!-- LOGIN MODAL -->
<div class="auth-overlay" id="loginModal">
  <div class="auth-modal">
    <button type="button" class="auth-close" onclick="closeAuthModal()">&times;</button>
    <div class="auth-side">
      <h2>Welcome Back</h2>
      <p>Login to continue your corporate journey</p>
      <div class="auth-side-img">
        <img src="{{ asset('web_frontend/assets/images/auth-side.webp') }}" alt="More Than Giftz branded gift set: bottle, notebook, mug and gift box" width="1254" height="1254">
      </div>
    </div>
    <div class="auth-form-side">
      @if(session('error'))
        <div class="auth-alert auth-alert-error">{{ session('error') }}</div>
      @endif
      <form action="{{ route('corporate.login.submit') }}" method="POST">
        @csrf
        <input type="hidden" name="redirect" value="/cart">
        <input type="hidden" name="auth_modal" value="1">

        <div class="auth-field">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" placeholder="Email Address" required>
        </div>

        <div class="auth-field">
          <i class="bi bi-lock"></i>
          <input type="password" name="password" id="loginPassword" placeholder="Password" required>
          <i class="bi bi-eye-slash auth-eye" onclick="togglePassword('loginPassword', this)"></i>
        </div>

        <div class="auth-row">
          <label class="auth-check">
            <input type="checkbox" name="remember">
            <span>Remember me</span>
          </label>
          <a href="{{ route('corporate.forgot.password') }}" class="auth-link">Forgot Password?</a>
        </div>

        <button type="submit" class="auth-submit">Login <i class="bi bi-arrow-right"></i></button>

        <div class="auth-divider"><span>OR</span></div>

        <a href="{{ route('corporate.google', ['redirect' => '/cart']) }}" class="auth-google">
          <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.7-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.7-.4-3.9z"/></svg>
          Continue with Google
        </a>

        <p class="auth-switch">Don't have an account? <a href="javascript:void(0)" onclick="switchAuthModal('register')">Register Now</a></p>
      </form>
    </div>
  </div>
</div>

<!-- REGISTER MODAL -->
<div class="auth-overlay" id="registerModal">
  <div class="auth-modal">
    <button type="button" class="auth-close" onclick="closeAuthModal()">&times;</button>
    <div class="auth-side">
      <h2>Create Your <span class="auth-gold">Account</span></h2>
      <p>Register to unlock exclusive offers, save your favourite corporate gifts and explore more for your business needs.</p>
      <div class="auth-side-img">
        <img src="{{ asset('web_frontend/assets/images/auth-side.webp') }}" alt="More Than Giftz branded gift set: bottle, notebook, mug and gift box" width="1254" height="1254">
      </div>
    </div>
    <div class="auth-form-side">
      @if(session('auth_form') === 'register' && $errors->any())
        <div class="auth-alert auth-alert-error">
          @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
          @endforeach
        </div>
      @endif
      <form action="{{ route('cart.register') }}" method="POST">
        @csrf
        <input type="hidden" name="redirect" value="/cart">

        <div class="auth-field-row">
          <div class="auth-field">
            <i class="bi bi-person"></i>
            <input type="text" name="first_name" placeholder="First Name *" required>
          </div>
          <div class="auth-field">
            <i class="bi bi-person"></i>
            <input type="text" name="last_name" placeholder="Last Name *">
          </div>
        </div>

        <div class="auth-field">
          <i class="bi bi-building"></i>
          <input type="text" name="company" placeholder="Company Name *">
        </div>

        <div class="auth-field">
          <i class="bi bi-envelope"></i>
          <input type="email" name="email" placeholder="Email Address *" required>
        </div>

        <div class="auth-field">
          <i class="bi bi-geo-alt"></i>
          <input type="text" name="address" placeholder="Address">
        </div>

        <div class="auth-field-row">
          <div class="auth-field auth-field-code">
            <select name="country_code">
              <option value="+91" selected>&#x1F1EE;&#x1F1F3; +91</option>
              <option value="+971">&#x1F1E6;&#x1F1EA; +971</option>
              <option value="+1">&#x1F1FA;&#x1F1F8; +1</option>
              <option value="+44">&#x1F1EC;&#x1F1E7; +44</option>
            </select>
          </div>
          <div class="auth-field">
            <i class="bi bi-telephone"></i>
            <input type="tel" name="mobile" placeholder="Mobile Number *">
          </div>
        </div>

        <div class="auth-field-row">
          <div class="auth-field">
            <i class="bi bi-lock"></i>
            <input type="password" name="password" id="regPassword" placeholder="Password *" required>
            <i class="bi bi-eye-slash auth-eye" onclick="togglePassword('regPassword', this)"></i>
          </div>
          <div class="auth-field">
            <i class="bi bi-lock"></i>
            <input type="password" name="password_confirmation" id="regPasswordConfirm" placeholder="Confirm Password *" required>
            <i class="bi bi-eye-slash auth-eye" onclick="togglePassword('regPasswordConfirm', this)"></i>
          </div>
        </div>

        <label class="auth-check auth-terms">
          <input type="checkbox" required>
          <span>I agree to the <a href="{{ url('terms-and-conditions') }}" target="_blank" rel="noopener">Terms &amp; Conditions</a> and <a href="{{ url('privacy-policy') }}" target="_blank" rel="noopener">Privacy Policy</a></span>
        </label>

        <button type="submit" class="auth-submit">Create Account <i class="bi bi-arrow-right"></i></button>

        <div class="auth-divider"><span>OR</span></div>

        <a href="{{ route('corporate.google', ['redirect' => '/cart']) }}" class="auth-google">
          <svg width="20" height="20" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.7-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.7-.4-3.9z"/></svg>
          Continue with Google
        </a>

        <p class="auth-switch">Already have an account? <a href="javascript:void(0)" onclick="switchAuthModal('login')">Login</a></p>
      </form>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

// Generate PDF: the quotation gets the details typed into the form, then the browser's print / Save as PDF opens
function fillQuotePrint() {
  const form = document.getElementById('quoteForm');
  document.querySelectorAll('#quotePrint [data-qp]').forEach(function (cell) {
    const field = form && form.elements[cell.dataset.qp];
    let value = field ? field.value.trim() : '';
    if (value && field.type === 'date') {
      const parts = value.split('-');
      value = parts[2] + '/' + parts[1] + '/' + parts[0];
    }
    cell.textContent = value || '-';
  });
}

function printQuote() {
  fillQuotePrint();
  window.print();
}

window.addEventListener('beforeprint', fillQuotePrint);

// Quantity: saved in the background; the line price and the totals update in place (no page reload)
function aed(n) {
  return 'AED ' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Delivery charge by emirate: Shipping, VAT (on goods and delivery) and Total follow the choice
const deliverySelect = document.getElementById('deliveryEmirate');
const cartTaxRate = {{ (float) config('app.cart_tax_rate', 0.05) }};
let cartSubtotal = {{ (float) $subtotal }};
let cartDiscount = {{ (float) $discount }};
function renderTotals() {
  const opt = deliverySelect && deliverySelect.selectedOptions[0];
  const chosen = !!(opt && opt.value);
  const shipping = chosen ? parseFloat(opt.dataset.charge) || 0 : 0;
  // Same as CartController::cartTotals(): VAT on the goods after the discount, plus delivery
  const goods = cartSubtotal - cartDiscount;
  const tax = Math.round((goods + shipping) * cartTaxRate * 100) / 100;
  const set = function (key, text) { const el = document.querySelector('[data-cart="' + key + '"]'); if (el) el.textContent = text; };
  set('subtotal', aed(cartSubtotal));
  set('discount', cartDiscount > 0 ? '- ' + aed(cartDiscount) : 'Free');
  set('tax', aed(tax));
  set('total', aed(goods + shipping + tax));
  set('shipping', !chosen ? 'Choose emirate' : (shipping > 0 ? aed(shipping) : 'Free'));
  set('emirate', chosen ? ' (' + opt.value + ')' : '');
  const ship = document.querySelector('[data-cart="shipping"]');
  if (ship) ship.classList.toggle('qc-free', chosen && shipping <= 0);
}
if (deliverySelect) deliverySelect.addEventListener('change', renderTotals);

// Send Quote without an emirate: mark the field in red, bring it into view and say what is missing
if (deliverySelect) {
  const emirateField = deliverySelect.closest('.qc-field');
  const emirateHint = document.createElement('small');
  emirateHint.className = 'qc-field-hint';
  emirateHint.id = 'deliveryEmirateHint';
  emirateHint.textContent = 'Please choose the emirate for delivery.';
  deliverySelect.addEventListener('invalid', function (e) {
    e.preventDefault(); // our message instead of the browser bubble
    emirateField.classList.remove('qc-field-error');
    void emirateField.offsetWidth; // restart the shake on every try
    emirateField.classList.add('qc-field-error');
    if (!emirateHint.isConnected) emirateField.after(emirateHint);
    deliverySelect.setAttribute('aria-invalid', 'true');
    deliverySelect.setAttribute('aria-describedby', emirateHint.id);
    emirateField.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(function () { deliverySelect.focus({ preventScroll: true }); }, 300);
  });
  deliverySelect.addEventListener('change', function () {
    if (!deliverySelect.value) return;
    emirateField.classList.remove('qc-field-error');
    emirateHint.remove();
    deliverySelect.removeAttribute('aria-invalid');
  });
}

function changeQuantity(itemId, delta) {
  const input = document.querySelector('.qc-row[data-item="' + itemId + '"] .qty-input');
  const newQty = (parseInt(input && input.value) || 1) + delta;
  if (newQty < (parseInt(input && input.min) || 1)) return;
  if (input) input.value = newQty;
  setQuantity(itemId, newQty);
}

const qtyTimers = {};
const qtyRequests = {};
function setQuantity(itemId, quantity) {
  const row = document.querySelector('.qc-row[data-item="' + itemId + '"]');
  const input = row && row.querySelector('.qty-input');
  let qty = parseInt(quantity);
  const least = parseInt(input && input.min) || 1; // the product's minimum order quantity
  if (!qty || qty < least) { qty = least; if (input) input.value = least; }

  // Quick clicks on + or - send one request, a moment after the last click
  clearTimeout(qtyTimers[itemId]);
  qtyTimers[itemId] = setTimeout(function () {
    const ticket = (qtyRequests[itemId] || 0) + 1;
    qtyRequests[itemId] = ticket;
    if (row) row.classList.add('is-saving');
    fetch('/cart/item/' + itemId, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ quantity: qty, delivery_emirate: deliverySelect ? deliverySelect.value : '' })
    })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
      .then(function (data) {
        if (qtyRequests[itemId] !== ticket || !data.success) return; // a newer change is on its way
        if (row) {
          // The minimum order quantity may have raised it
          if (input && parseInt(input.value) !== data.quantity) input.value = data.quantity;
          const unit = row.querySelector('.qc-unit');
          const line = row.querySelector('.qc-total');
          if (unit) unit.textContent = aed(data.price);
          if (line) line.textContent = aed(data.line_total);
        }
        cartSubtotal = data.subtotal;
        cartDiscount = data.discount || 0;
        renderTotals();
      })
      .catch(function () { location.reload(); }) // something went wrong: show the saved state
      .finally(function () { if (row && qtyRequests[itemId] === ticket) row.classList.remove('is-saving'); });
  }, 350);
}

// The customer picks another colour on a cart line: saved at once, the ring and the name follow
function changeColor(itemId, button, code) {
  if (button.classList.contains('is-on')) return;
  const group = button.closest('.qc-colors');
  const token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('#quoteForm input[name="_token"]').value;
  group.classList.add('is-saving');
  fetch('/cart/item/' + itemId + '/color', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
    body: JSON.stringify({ color: code })
  })
    .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
    .then(function (res) {
      if (!res.ok || !res.data.success) { location.reload(); return; }
      group.querySelectorAll('.qc-swatch-pick').forEach(function (b) {
        const on = b === button;
        b.classList.toggle('is-on', on);
        b.setAttribute('aria-checked', on ? 'true' : 'false');
      });
      const name = group.querySelector('.qc-color-name');
      if (name) name.textContent = res.data.color_name;
    })
    .catch(function () { location.reload(); })
    .finally(function () { group.classList.remove('is-saving'); });
}

function removeItem(itemId, name) {
  mtgConfirm((name ? '"' + name + '"' : 'This product') + ' will be removed from your quote.', { title: 'Remove this product?', ok: 'Remove', danger: true })
    .then(function (yes) {
      if (!yes) return;
      fetch('/cart/item/' + itemId, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrfToken }
      }).then(() => location.reload());
    });
}

function clearCart() {
  mtgConfirm('All products will be removed from your quote. This cannot be undone.', { title: 'Clear your cart?', ok: 'Clear cart', danger: true })
    .then(function (yes) {
      if (!yes) return;
      fetch('/cart/clear', {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrfToken }
      }).then(() => location.reload());
    });
}

// The details box is kept in this browser, so removing a product (which reloads) or logging in doesn't lose it
const quoteForm = document.getElementById('quoteForm');
const detailsKey = 'mtgQuoteDetails';
const detailFields = quoteForm ? quoteForm.querySelectorAll('.qc-details input[name], .qc-details select[name]') : [];
try {
  const saved = JSON.parse(localStorage.getItem(detailsKey) || '{}');
  @if(!$errors->quote->any())
  detailFields.forEach(function (field) { if (typeof saved[field.name] === 'string') field.value = saved[field.name]; });
  @endif
} catch (e) {}
detailFields.forEach(function (field) {
  field.addEventListener('input', function () {
    try {
      const data = {};
      detailFields.forEach(function (f) { data[f.name] = f.value; });
      localStorage.setItem(detailsKey, JSON.stringify(data));
    } catch (e) {}
  });
});

if (quoteForm) {
  // Enter in a field (a quantity, a detail) must not send the quote
  quoteForm.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
      e.preventDefault();
      e.target.blur();
    }
  });
  quoteForm.addEventListener('submit', function () {
    const logo = document.getElementById('quoteLogo');
    document.getElementById('hadLogo').value = logo && logo.files.length ? '1' : '';
    try { localStorage.removeItem(detailsKey); } catch (e) {}
  });
}

const logoInput = document.getElementById('quoteLogo');
if (logoInput) {
  logoInput.addEventListener('change', function () {
    document.getElementById('logoName').textContent = logoInput.files.length ? logoInput.files[0].name : '';
  });
}

// Empty cart toaster
function showCartToast() {
  const toast = document.getElementById('cartToast');
  toast.classList.add('show');
  setTimeout(hideCartToast, 4000);
}

function hideCartToast() {
  document.getElementById('cartToast').classList.remove('show');
}

@if(session('error'))
document.addEventListener('DOMContentLoaded', showCartToast);
@endif

// Auth modals
function openAuthModal(type) {
  closeAuthModal();
  document.getElementById(type === 'register' ? 'registerModal' : 'loginModal').classList.add('show');
  document.body.style.overflow = 'hidden';
}

function switchAuthModal(type) {
  openAuthModal(type);
}

function closeAuthModal() {
  document.querySelectorAll('.auth-overlay').forEach(el => el.classList.remove('show'));
  document.body.style.overflow = '';
}

function togglePassword(fieldId, icon) {
  const field = document.getElementById(fieldId);
  if (field.type === 'password') {
    field.type = 'text';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  } else {
    field.type = 'password';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  }
}

// Close on overlay click
document.querySelectorAll('.auth-overlay').forEach(overlay => {
  overlay.addEventListener('click', function(e) {
    if (e.target === this) closeAuthModal();
  });
});

// Re-open modal after failed auth attempt
@if(session('auth_form'))
  document.addEventListener('DOMContentLoaded', function() {
    openAuthModal('{{ session('auth_form') }}');
  });
@elseif($errors->any())
  document.addEventListener('DOMContentLoaded', function() {
    openAuthModal('login');
  });
@endif
</script>
@endsection
