@extends('frontend.layouts.app')

@section('content')
<style>
    .hm-co{ --co-ink:#241f24; --co-muted:#8b8389; --co-line:rgba(31,26,30,.08); --co-soft:#f6f5f7;
        --co-primary:var(--primary,#df1f8f); }
    .hm-co-wrap{ padding:34px 0 60px; background:#faf9fa; }
    .hm-co-grid{ display:grid; grid-template-columns:1fr 380px; gap:24px; align-items:start; }
    .hm-co-aside{ position:sticky; top:88px; }

    .hm-co-card{ background:#fff; border:1px solid var(--co-line); border-radius:18px;
        box-shadow:0 1px 2px rgba(31,26,30,.04),0 12px 32px rgba(31,26,30,.05); padding:22px; margin-bottom:20px; }
    .hm-co-aside .hm-co-card:last-child{ margin-bottom:0; }
    .hm-co-step{ display:inline-flex; align-items:center; justify-content:center; width:26px; height:26px; border-radius:50%;
        background:linear-gradient(135deg,#f04aa9,var(--co-primary)); color:#fff; font-size:13px; font-weight:700; margin-right:10px; flex-shrink:0; }
    .hm-co-title{ display:flex; align-items:center; font-size:15.5px; font-weight:700; color:var(--co-ink); margin:0 0 16px; }

    /* inputs */
    .minimal-input-group{ display:flex; align-items:stretch; border:1.5px solid var(--co-line); border-radius:14px;
        overflow:hidden; background:#fff; margin-bottom:14px; transition:.2s; }
    .minimal-input-group:focus-within{ box-shadow:0 0 0 4px rgba(223,31,143,.12); border-color:var(--co-primary); }
    .minimal-input-icon{ background:var(--co-soft); color:var(--co-primary); display:flex; align-items:center;
        justify-content:center; width:50px; flex-shrink:0; }
    .minimal-input-icon i{ font-size:20px; }
    .minimal-input-field{ border:none!important; outline:none!important; flex-grow:1; padding:14px 16px; font-size:15px;
        color:var(--co-ink); background:transparent; }
    .minimal-input-field::placeholder{ color:#a79fa4; }

    /* product rows */
    .minimal-product-item{ display:flex; align-items:center; padding:14px 0; border-bottom:1px solid var(--co-line); width:100%; overflow:hidden; }
    .minimal-product-item:first-child{ padding-top:0; }
    .minimal-product-item:last-child{ border-bottom:none; padding-bottom:0; }
    .minimal-product-img-wrapper{ position:relative; flex-shrink:0; margin-right:14px; }
    .minimal-product-img-wrapper img{ width:58px; height:58px; border-radius:12px; object-fit:contain; padding:4px;
        background:#f4f5f6; border:1px solid var(--co-line); mix-blend-mode:multiply; }
    .minimal-product-badge{ position:absolute; top:-7px; right:-7px; background:linear-gradient(135deg,#f04aa9,var(--co-primary));
        color:#fff; font-size:11px; font-weight:700; min-width:22px; height:22px; padding:0 5px; border-radius:999px;
        display:flex; align-items:center; justify-content:center; box-shadow:0 2px 6px rgba(223,31,143,.35); }
    .minimal-product-title{ color:var(--co-ink); font-weight:600; font-size:14px; line-height:1.4; margin-bottom:0; word-break:break-word; }
    .minimal-product-price-wrapper{ display:flex; align-items:center; margin-left:auto; padding-left:12px; flex-shrink:0; }
    .minimal-product-price{ font-weight:700; color:var(--co-ink); font-size:15px; margin-right:10px; white-space:nowrap; }
    .minimal-product-remove{ color:var(--co-muted); cursor:pointer; transition:.2s; background:none; border:none; padding:6px;
        font-size:15px; border-radius:50%; line-height:1; }
    .minimal-product-remove:hover{ color:var(--co-primary); background:rgba(223,31,143,.1); }

    /* inline quantity stepper (keeps .aiz-plus-minus hooks) */
    .express-qty-wrap{ display:flex; align-items:center; }
    .hm-qty.aiz-plus-minus{ display:inline-flex; align-items:center; gap:2px; background:var(--co-soft);
        border:1px solid var(--co-line); border-radius:999px; padding:3px; }
    .hm-qty button{ width:28px; height:28px; min-width:28px; padding:0; border:0; border-radius:50%!important; background:#fff;
        color:var(--co-ink); display:inline-flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(31,26,30,.14); cursor:pointer; }
    .hm-qty button[disabled]{ opacity:.4; cursor:not-allowed; box-shadow:none; }
    .hm-qty .input-number{ width:38px; height:28px; border:0; background:transparent; text-align:center; font-weight:700;
        font-size:14px; color:var(--co-ink); -moz-appearance:textfield; }
    .hm-qty .input-number::-webkit-outer-spin-button,.hm-qty .input-number::-webkit-inner-spin-button{ -webkit-appearance:none; margin:0; }
    .express-qty-static{ font-size:13px; font-weight:700; color:var(--co-muted); }

    /* selectable options (delivery) */
    .minimal-delivery-box{ display:grid; gap:10px; margin-bottom:4px; }
    .minimal-delivery-option{ display:flex; align-items:center; padding:14px 16px; cursor:pointer; background:#fff;
        border:1.5px solid var(--co-line); border-radius:14px; transition:.2s; }
    .minimal-delivery-option:hover{ border-color:rgba(223,31,143,.35); }
    .minimal-delivery-option input[type="radio"]{ display:none; }
    .minimal-delivery-radio-custom{ width:22px; height:22px; border:2px solid #d8d2d6; border-radius:50%; margin-right:12px;
        position:relative; flex-shrink:0; transition:.2s; }
    .minimal-delivery-option input[type="radio"]:checked + .minimal-delivery-radio-custom{ border-color:var(--co-primary); }
    .minimal-delivery-option input[type="radio"]:checked + .minimal-delivery-radio-custom::after{ content:''; position:absolute;
        width:12px; height:12px; background:var(--co-primary); border-radius:50%; top:3px; left:3px; }
    .minimal-delivery-option:has(input:checked){ border-color:var(--co-primary); background:rgba(223,31,143,.04); box-shadow:0 0 0 3px rgba(223,31,143,.08); }
    .minimal-delivery-text{ font-size:14px; font-weight:600; color:var(--co-ink); }
    .minimal-delivery-price{ margin-left:auto; font-weight:700; color:var(--co-ink); font-size:14px; }

    /* payment */
    .minimal-payment-box{ display:flex; flex-wrap:wrap; gap:10px; }
    .minimal-payment-option-label{ margin-bottom:0; flex:1 1 140px; cursor:pointer; }
    .minimal-payment-option-label .payment-inner{ display:flex; align-items:center; justify-content:center; padding:14px 12px;
        border:1.5px solid var(--co-line); border-radius:14px; background:#fff; transition:.2s; }
    .minimal-payment-option-label .payment-inner img{ max-height:20px; margin-right:8px; }
    .minimal-payment-option-label .payment-inner span{ font-size:13px; font-weight:700; color:var(--co-ink); }

    /* summary */
    .minimal-summary-box{ margin-bottom:4px; }
    .minimal-summary-row{ display:flex; justify-content:space-between; align-items:center; font-size:14.5px; color:var(--co-muted); margin-bottom:12px; }
    .minimal-summary-row span:last-child{ color:var(--co-ink); font-weight:600; }
    .minimal-summary-row.total-row{ font-size:16px; font-weight:700; color:var(--co-ink); margin:14px 0 0; padding-top:16px;
        border-top:1px dashed var(--co-line); }
    .minimal-summary-row.total-row span:last-child{ font-size:22px; font-weight:800; color:var(--co-primary); }

    /* timer */
    .minimal-timer-box{ border:1px solid #fcdce8; background:linear-gradient(135deg,#fff5fa,#ffeaf4); border-radius:14px;
        padding:14px; text-align:center; margin:18px 0; }
    .minimal-timer-text{ color:var(--co-primary); font-size:13px; font-weight:600; margin-bottom:4px; }
    .minimal-timer-clock{ color:#b01270; font-size:26px; font-weight:800; letter-spacing:1px; }

    /* submit */
    .btn-checkout-submit{ display:flex!important; align-items:center; justify-content:center; gap:8px; width:100%;
        background:linear-gradient(135deg,#f04aa9 0%,var(--co-primary) 55%,#c0137a 100%); color:#fff!important; border:none;
        border-radius:14px; font-weight:700; box-shadow:0 10px 24px rgba(223,31,143,.32); transition:.3s; }
    .btn-checkout-submit:hover{ transform:translateY(-2px); box-shadow:0 14px 30px rgba(223,31,143,.42); }
    .hm-co-trust{ display:flex; align-items:center; justify-content:center; gap:7px; margin-top:14px; font-size:12px; color:var(--co-muted); }
    .hm-co-trust i{ color:#1f9254; font-size:15px; }
    .hm-co-addnew{ display:inline-flex; align-items:center; gap:5px; font-size:13px; font-weight:700; color:var(--co-primary); text-decoration:none; }

    @media (max-width:991.98px){ .hm-co-grid{ grid-template-columns:1fr; } .hm-co-aside{ position:static; } }
    @media (max-width:768px){
        .hm-co-card{ padding:18px 16px; border-radius:16px; }
        .minimal-input-field{ padding:12px 12px; font-size:14px; }
        .minimal-input-icon{ width:44px; }
        .minimal-input-icon i{ font-size:18px; }
        .minimal-product-title{ font-size:13px; }
    }
</style>

<section class="hm-co hm-co-wrap">
    <div class="container">
        <form class="form-default" data-toggle="validator" action="{{ route('checkout.express') }}" role="form" method="POST" id="express-checkout-form">
            @csrf
            @foreach ($carts as $cartItem)
                <input type="hidden" name="cart_ids[]" value="{{ $cartItem['id'] }}">
            @endforeach
            <input type="hidden" name="shipping_method" value="home_delivery">

            @php
                $subtotal = 0;
                foreach ($carts as $ci) {
                    $p = \App\Models\Product::find($ci['product_id']);
                    if ($p) {
                        $subtotal += cart_product_price($ci, $p, false, false) * $ci['quantity'];
                    }
                }
            @endphp

            @if ($errors->any())
                <div class="alert alert-danger mb-3" style="border-radius:14px;">
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="hm-co-grid">
                <!-- ===== main column ===== -->
                <div class="hm-co-main">

                    <!-- Address/Shipping Info -->
                    <div class="hm-co-card">
                        <h3 class="hm-co-title"><span class="hm-co-step">1</span>ডেলিভারি তথ্য</h3>
                        @if(Auth::check() && count(Auth::user()->addresses) > 0)
                            <div class="minimal-delivery-box">
                                @foreach (Auth::user()->addresses as $key => $address)
                                    <label class="minimal-delivery-option mb-0">
                                        <input type="radio" name="address_id" value="{{ $address->id }}" @if ($address->set_default) checked @endif required>
                                        <span class="minimal-delivery-radio-custom"></span>
                                        <span class="minimal-delivery-text">
                                            <strong>{{ $address->name }}</strong> - {{ $address->address }}, {{ $address->phone }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-3 text-right">
                                <a href="javascript:void(0)" onclick="add_new_address()" class="hm-co-addnew">
                                    <i class="las la-plus"></i>নতুন ঠিকানা যোগ করুন
                                </a>
                            </div>
                        @else
                            <div class="minimal-input-group">
                                <div class="minimal-input-icon">
                                    <i class="las la-user"></i>
                                </div>
                                <input type="text" name="guest_name" class="minimal-input-field" placeholder="আপনার নাম" value="{{ old('guest_name', Auth::check() ? Auth::user()->name : '') }}" required>
                            </div>

                            <div class="minimal-input-group">
                                <div class="minimal-input-icon">
                                    <i class="las la-phone"></i>
                                </div>
                                <input type="text" name="guest_phone" class="minimal-input-field" placeholder="ফোন নাম্বার" value="{{ old('guest_phone', Auth::check() ? Auth::user()->phone : '') }}" required>
                            </div>

                            <div class="minimal-input-group mb-0">
                                <div class="minimal-input-icon">
                                    <i class="las la-map-marker-alt"></i>
                                </div>
                                <textarea name="guest_address" class="minimal-input-field" rows="2" placeholder="বাড়ি/ফ্ল্যাট নম্বর, রোড, এলাকা, উপজেলা, জেলা" required>{{ old('guest_address') }}</textarea>
                            </div>
                        @endif
                    </div>

                    <!-- Product List -->
                    <div class="hm-co-card">
                        <h3 class="hm-co-title"><span class="hm-co-step">2</span>আপনার অর্ডার</h3>
                        <div id="express-items">
                            @include('frontend.partials.express_checkout_items', ['carts' => $carts])
                        </div>
                    </div>

                    <!-- Delivery area selection -->
                    <div class="hm-co-card">
                        <h3 class="hm-co-title"><span class="hm-co-step">3</span>ডেলিভারি চার্জ</h3>
                        <div class="minimal-delivery-box">
                            <label class="minimal-delivery-option mb-0">
                                <input type="radio" name="shipping_charge" value="inside_dhaka" checked required>
                                <span class="minimal-delivery-radio-custom"></span>
                                <span class="minimal-delivery-text">ঢাকা সিটির মধ্যে</span>
                                <span class="minimal-delivery-price">৳৮০</span>
                            </label>
                            <label class="minimal-delivery-option mb-0">
                                <input type="radio" name="shipping_charge" value="outside_dhaka" required>
                                <span class="minimal-delivery-radio-custom"></span>
                                <span class="minimal-delivery-text">ঢাকা সিটির বাহিরে</span>
                                <span class="minimal-delivery-price">৳১২০</span>
                            </label>
                        </div>
                    </div>

                    <!-- Payment Information -->
                    <div class="hm-co-card">
                        <h3 class="hm-co-title"><span class="hm-co-step">4</span>অর্থপ্রদানের পদ্ধতি</h3>
                        <div class="minimal-payment-box">
                            <!-- Cash on Delivery -->
                            <label class="minimal-payment-option-label mb-0 cursor-pointer">
                                <input type="radio" name="payment_option" value="cash_on_delivery" checked required style="display:none;">
                                <div class="payment-inner" style="border-color: var(--primary); background: var(--soft-primary);">
                                    <img src="{{ static_asset('assets/img/cards/cod.png') }}">
                                    <span>ক্যাশ অন ডেলিভারি</span>
                                </div>
                            </label>

                            @if (get_setting('sslcommerz_payment') == 1)
                                <label class="minimal-payment-option-label mb-0 cursor-pointer">
                                    <input type="radio" name="payment_option" value="sslcommerz" style="display:none;">
                                    <div class="payment-inner" style="border-color: #e2e8f0; background: #fff;">
                                        <img src="{{ static_asset('assets/img/cards/sslcommerz.png') }}">
                                        <span>SSLCommerz</span>
                                    </div>
                                </label>
                            @endif

                            @if (get_setting('bkash') == 1)
                                <label class="minimal-payment-option-label mb-0 cursor-pointer">
                                    <input type="radio" name="payment_option" value="bkash" style="display:none;">
                                    <div class="payment-inner" style="border-color: #e2e8f0; background: #fff;">
                                        <img src="{{ static_asset('assets/img/cards/bkash.png') }}">
                                        <span>bKash</span>
                                    </div>
                                </label>
                            @endif
                        </div>

                        <!-- Comments Section -->
                        <div class="minimal-input-group mb-0 mt-3">
                            <div class="minimal-input-icon">
                                <i class="las la-edit"></i>
                            </div>
                            <input type="text" name="additional_info" class="minimal-input-field" placeholder="কোনো মন্তব্য থাকলে লিখুন...">
                        </div>
                    </div>
                </div>

                <!-- ===== sticky order summary ===== -->
                <div class="hm-co-aside">
                    <div class="hm-co-card">
                        <h3 class="hm-co-title">অর্ডার সারসংক্ষেপ</h3>

                        <div class="minimal-summary-box">
                            <div class="minimal-summary-row">
                                <span>সাব টোটাল</span>
                                <span id="summary-subtotal">{{ format_price($subtotal) }}</span>
                            </div>
                            <div class="minimal-summary-row">
                                <span>ডেলিভারি চার্জ</span>
                                <span id="shipping-cost">{{ format_price(80) }}</span>
                            </div>
                            <span class="d-none" id="summary-tax">{{ format_price(get_setting('tax', 0)) }}</span>
                            <div class="minimal-summary-row total-row">
                                <span>সর্বমোট</span>
                                <span id="grand-total">{{ format_price($subtotal + 80 + get_setting('tax', 0)) }}</span>
                            </div>
                        </div>

                        <!-- Timer Countdown -->
                        <div class="minimal-timer-box">
                            <div class="minimal-timer-text">⌛ আর অল্প সময়! অফার শেষ হবে কিছুক্ষণের মধ্যেই</div>
                            <div class="minimal-timer-clock" id="countdown-timer">15:00</div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-checkout-submit btn-lg fw-700 py-3">
                            <i class="las la-lock"></i>অর্ডার করুন (<span id="btn-grand-total">{{ format_price($subtotal + 80 + get_setting('tax', 0)) }}</span>)
                        </button>

                        <div class="hm-co-trust">
                            <i class="las la-shield-alt"></i>নিরাপদ চেকআউট — আপনার তথ্য সুরক্ষিত
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<script>
function add_new_address() {
    window.location.href = '{{ route("addresses.index") }}';
}

function removeExpressItem(id) {
    if(!confirm("আপনি কি এই পণ্যটি বাদ দিতে চান?")) return;
    $.post('{{ route('cart.removeFromCart') }}', {
        _token  : AIZ.data.csrf,
        id      : id
    }, function(data){
        AIZ.plugins.notify('success', "{{ translate('Item has been removed from cart') }}");
        var hid = document.querySelector('input[name="cart_ids[]"][value="' + id + '"]');
        if (hid) hid.remove();
        refreshExpressCart();
    });
}

// Shipping charge calculation on radio change
document.querySelectorAll('input[name="shipping_charge"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        var shippingCharge = 0;
        var selectedOption = this.value;
        
        if (selectedOption === 'inside_dhaka') {
            shippingCharge = 80;
        } else if (selectedOption === 'outside_dhaka') {
            shippingCharge = 120;
        }
        
        // Update shipping cost display
        document.getElementById('shipping-cost').textContent = formatPrice(shippingCharge);
        
        // Calculate and update grand total
        updateGrandTotal();
    });
});

// Payment option selection styling
document.querySelectorAll('input[name="payment_option"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.minimal-payment-option-label .payment-inner').forEach(function(el) {
            el.style.borderColor = '#e2e8f0';
            el.style.background = '#fff';
        });
        if(this.checked) {
            var inner = this.closest('.minimal-payment-option-label').querySelector('.payment-inner');
            inner.style.borderColor = 'var(--primary)';
            inner.style.background = 'var(--soft-primary)';
        }
    });
});

// Format price function (matches server number_format with ৳ symbol, no decimals)
function formatPrice(amount) {
    return '৳' + Math.round(amount).toLocaleString('en-US');
}

// Re-render the product section + summary from the server (same approach as the cart page)
function refreshExpressCart() {
    $.post('{{ route('cart.expressRefresh') }}', {
        _token: AIZ.data.csrf
    }, function(data) {
        if (typeof updateNavCart === 'function' && data && data.nav_cart_view !== undefined) {
            updateNavCart(data.nav_cart_view, data.cart_count);
        }
        if (!data || data.cart_count == 0) {
            window.location.href = '{{ route('home') }}';
            return;
        }
        var itemsBox = document.getElementById('express-items');
        if (itemsBox) itemsBox.innerHTML = data.items_view;
        var subEl = document.getElementById('summary-subtotal');
        if (subEl) subEl.textContent = data.subtotal_formatted;
        updateGrandTotal();
        if (window.AIZ && AIZ.extra && AIZ.extra.plusMinus) AIZ.extra.plusMinus();
    });
}

// Persist a quantity change, then re-render from the server
function updateExpressQty(id, el) {
    var min = parseInt(el.getAttribute('min')) || 1;
    var max = parseInt(el.getAttribute('max')) || 999999;
    var newQty = parseInt(el.value);
    if (isNaN(newQty) || newQty < min) newQty = min;
    if (newQty > max) newQty = max;
    el.value = newQty;

    $.post('{{ route('cart.updateQuantity') }}', {
        _token: AIZ.data.csrf,
        id: id,
        quantity: newQty
    }, function(data) {
        if (data && data.status == 0) {
            AIZ.plugins.notify('warning', data.message);
        }
        refreshExpressCart();
    });
}

// initialise quantity steppers on load
if (window.AIZ && AIZ.extra && AIZ.extra.plusMinus) AIZ.extra.plusMinus();

// Update grand total
function updateGrandTotal() {
    var subtotalElement = document.getElementById('summary-subtotal');
    var taxElement = document.getElementById('summary-tax');
    var shippingCostElement = document.getElementById('shipping-cost');
    var grandTotalElement = document.getElementById('grand-total');
    var buttonTotalElement = document.getElementById('btn-grand-total');
    
    if (subtotalElement && taxElement && shippingCostElement && grandTotalElement) {
        var subtotal = parseFloat(subtotalElement.textContent.replace(/[৳,]/g, ''));
        var tax = parseFloat(taxElement.textContent.replace(/[৳,]/g, ''));
        var shippingCost = parseFloat(shippingCostElement.textContent.replace(/[৳,]/g, ''));
        
        var grandTotal = subtotal + tax + shippingCost;
        var formatted = formatPrice(grandTotal);
        
        grandTotalElement.textContent = formatted;
        if (buttonTotalElement) {
            buttonTotalElement.textContent = formatted;
        }
    }
}

// Countdown Timer
var duration = 15 * 60; // 15 minutes
var timerDisplay = document.getElementById('countdown-timer');
if (timerDisplay) {
    var timer = duration, minutes, seconds;
    setInterval(function () {
        minutes = parseInt(timer / 60, 10);
        seconds = parseInt(timer % 60, 10);

        minutes = minutes < 10 ? "0" + minutes : minutes;
        seconds = seconds < 10 ? "0" + seconds : seconds;

        timerDisplay.textContent = minutes + ":" + seconds;

        if (--timer < 0) {
            timer = duration;
        }
    }, 1000);
}

// Form validation before submission
document.getElementById('express-checkout-form').addEventListener('submit', function(e) {
    var paymentOption = document.querySelector('input[name="payment_option"]:checked');
    var shippingCharge = document.querySelector('input[name="shipping_charge"]:checked');
    
    if (!paymentOption) {
        e.preventDefault();
        alert('Please select a payment method');
        return false;
    }
    
    if (!shippingCharge) {
        e.preventDefault();
        alert('Please select a delivery area');
        return false;
    }
    
    @if(Auth::check() && count(Auth::user()->addresses) > 0)
    var addressId = document.querySelector('input[name="address_id"]:checked');
    if (!addressId) {
        e.preventDefault();
        alert('Please select a shipping address');
        return false;
    }
    @else
    var guestName = document.querySelector('input[name="guest_name"]');
    var guestPhone = document.querySelector('input[name="guest_phone"]');
    var guestAddress = document.querySelector('textarea[name="guest_address"]');
    
    if (!guestName.value.trim()) {
        e.preventDefault();
        guestName.focus();
        alert('Please enter your name');
        return false;
    }

    if (!guestPhone.value.trim()) {
        e.preventDefault();
        guestPhone.focus();
        alert('Please enter your phone number');
        return false;
    }
    
    if (!guestAddress.value.trim()) {
        e.preventDefault();
        guestAddress.focus();
        alert('Please enter your address');
        return false;
    }
    @endif
    
    // Show loading state
    var submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="las la-spinner la-spin mr-2"></i>Processing...';
});

@php
    $ga_currency = Session::has('currency_code') ? Session::get('currency_code') : get_system_default_currency()->code;
    $ga_affiliation = get_setting('website_name') ?: get_setting('meta_title');
    $ga_checkout_value = 0;
    $ga_checkout_items = [];

    foreach ($carts as $cartItem) {
        $product = \App\Models\Product::with('category')->find($cartItem['product_id']);
        if (!$product) {
            continue;
        }

        $unit_price = round(convert_price(cart_product_price($cartItem, $product, false, true)), 2);
        $qty = (int) $cartItem['quantity'];
        $ga_checkout_value += $unit_price * $qty;

        $item_name = $product->getTranslation('name');
        if (!empty($cartItem['variation'])) {
            $item_name .= ' - ' . $cartItem['variation'];
        }

        $ga_checkout_items[] = [
            'item_id' => (string) $product->id,
            'item_name' => $item_name,
            'item_category' => optional($product->category)->getTranslation('name') ?? '',
            'affiliation' => $ga_affiliation,
            'price' => $unit_price,
            'quantity' => $qty,
            'variant' => $cartItem['variation'] ?? '',
            'short_description' => \Illuminate\Support\Str::limit(strip_tags($product->meta_description ?? ''), 150),
        ];
    }
    $ga_checkout_value = round($ga_checkout_value, 2);
@endphp

window.dataLayer = window.dataLayer || [];
dataLayer.push({
    event: 'begin_checkout',
    ecommerce: {
        currency: @json($ga_currency),
        value: {{ $ga_checkout_value }},
        items: @json($ga_checkout_items)
    }
});
</script>
@endsection

@section('modal')
    @include('frontend.partials.address_modal')
@endsection
