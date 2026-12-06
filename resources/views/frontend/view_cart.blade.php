@extends('frontend.layouts.app')

@section('content')

    <style>
        .hm-cart{ --hmc-ink:#241f24; --hmc-muted:#8b8389; --hmc-line:rgba(31,26,30,.08);
            --hmc-soft:#f6f5f7; --hmc-primary:var(--primary,#df1f8f); color:var(--hmc-ink); }
        .hm-cart-wrap{ padding:36px 0 0; background:#faf9fa; }
        .hm-cart-body{ padding:28px 0 56px; background:#faf9fa; }

        /* ---- progress steps ---- */
        .hm-steps{ display:flex; align-items:flex-start; max-width:760px; margin:0 auto 34px; }
        .hm-step{ flex:1 1 0; position:relative; text-align:center; }
        .hm-step::before{ content:""; position:absolute; top:22px; left:-50%; width:100%; height:2px; background:var(--hmc-line); z-index:1; }
        .hm-step:first-child::before{ display:none; }
        .hm-step.is-done::before{ background:linear-gradient(90deg,#f04aa9,var(--hmc-primary)); }
        .hm-step-dot{ position:relative; z-index:2; width:46px; height:46px; margin:0 auto 10px; border-radius:50%;
            display:flex; align-items:center; justify-content:center; background:#fff; border:2px solid var(--hmc-line);
            color:var(--hmc-muted); font-size:19px; transition:.3s; }
        .hm-step.is-active .hm-step-dot{ background:linear-gradient(135deg,#f04aa9,var(--hmc-primary)); border-color:transparent;
            color:#fff; box-shadow:0 10px 20px rgba(223,31,143,.3); }
        .hm-step-label{ font-size:12.5px; font-weight:600; color:var(--hmc-muted); }
        .hm-step.is-active .hm-step-label{ color:var(--hmc-ink); }

        /* ---- layout ---- */
        .hm-cart-grid{ display:grid; grid-template-columns:1fr 360px; gap:24px; align-items:start; }
        .hm-cart-card{ background:#fff; border:1px solid var(--hmc-line); border-radius:18px;
            box-shadow:0 1px 2px rgba(31,26,30,.04),0 12px 32px rgba(31,26,30,.05); overflow:hidden; }
        .hm-cart-head{ display:flex; align-items:baseline; justify-content:space-between; padding:20px 22px; border-bottom:1px solid var(--hmc-line); }
        .hm-cart-head h2{ font-size:18px; font-weight:700; margin:0; }
        .hm-cart-head .hm-count{ font-size:13px; color:var(--hmc-muted); font-weight:600; }

        /* ---- item row ---- */
        .hm-citem{ display:grid; grid-template-columns:84px 1fr auto; gap:6px 16px; align-items:center; padding:18px 22px;
            border-bottom:1px solid var(--hmc-line);
            grid-template-areas:"img info remove" "img qty total"; }
        .hm-citem:last-child{ border-bottom:0; }
        .hm-citem-img{ grid-area:img; display:block; width:84px; height:84px; border-radius:14px; overflow:hidden;
            background:#f4f5f6; border:1px solid var(--hmc-line); }
        .hm-citem-img img{ width:100%; height:100%; object-fit:contain; padding:6px; mix-blend-mode:multiply; }
        .hm-citem-info{ grid-area:info; min-width:0; }
        .hm-citem-name{ font-size:14.5px; font-weight:600; line-height:1.4; color:var(--hmc-ink); text-decoration:none;
            display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        a.hm-citem-name:hover{ color:var(--hmc-primary); }
        .hm-citem-unit{ font-size:12.5px; color:var(--hmc-muted); margin-top:5px; }
        .hm-citem-unit strong{ color:var(--hmc-ink); font-weight:700; }
        .hm-citem-unit .hm-tax{ margin-left:10px; }
        .hm-citem-remove{ grid-area:remove; justify-self:end; }
        .hm-citem-qty{ grid-area:qty; }
        .hm-citem-total{ grid-area:total; justify-self:end; font-size:16px; font-weight:800; color:var(--hmc-primary); white-space:nowrap; }

        /* stepper (keeps .aiz-plus-minus hooks) */
        .hm-qty.aiz-plus-minus{ display:inline-flex; align-items:center; gap:2px; background:var(--hmc-soft);
            border:1px solid var(--hmc-line); border-radius:999px; padding:3px; }
        .hm-qty button{ width:30px; height:30px; min-width:30px; padding:0; border:0; border-radius:50%!important; background:#fff;
            color:var(--hmc-ink); display:inline-flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(31,26,30,.14); cursor:pointer; }
        .hm-qty button[disabled]{ opacity:.4; cursor:not-allowed; box-shadow:none; }
        .hm-qty .input-number{ width:42px; height:30px; border:0; background:transparent; text-align:center; font-weight:700;
            font-size:15px; color:var(--hmc-ink); -moz-appearance:textfield; }
        .hm-qty .input-number::-webkit-outer-spin-button,.hm-qty .input-number::-webkit-inner-spin-button{ -webkit-appearance:none; margin:0; }
        .hm-citem-qty .hm-qty-one{ display:inline-flex; align-items:center; justify-content:center; min-width:40px; height:34px;
            padding:0 12px; border-radius:999px; background:var(--hmc-soft); font-weight:700; }
        .hm-remove-btn{ width:36px; height:36px; border-radius:50%; border:0; background:transparent; color:var(--hmc-muted);
            display:inline-flex; align-items:center; justify-content:center; font-size:17px; cursor:pointer; transition:.2s; }
        .hm-remove-btn:hover{ background:rgba(223,31,143,.1); color:var(--hmc-primary); }

        /* ---- summary ---- */
        .hm-sum{ position:sticky; top:90px; padding:22px; }
        .hm-sum h3{ font-size:16px; font-weight:700; margin:0 0 18px; }
        .hm-sum-row{ display:flex; justify-content:space-between; align-items:center; font-size:14px; margin-bottom:13px; color:var(--hmc-muted); }
        .hm-sum-row span:last-child{ color:var(--hmc-ink); font-weight:600; }
        .hm-sum-free{ color:#1f9254!important; font-weight:700!important; }
        .hm-sum-total{ display:flex; justify-content:space-between; align-items:baseline; padding-top:16px; margin-top:4px; border-top:1px dashed var(--hmc-line); }
        .hm-sum-total-label{ font-size:15px; font-weight:700; color:var(--hmc-ink); }
        .hm-sum-total-val{ font-size:23px; font-weight:800; color:var(--hmc-primary); }
        .hm-checkout-btn{ display:flex; align-items:center; justify-content:center; gap:8px; width:100%; margin-top:20px; height:52px;
            border:0; border-radius:14px; color:#fff; font-weight:700; font-size:15px; cursor:pointer; text-decoration:none;
            background:linear-gradient(135deg,#f04aa9 0%,var(--hmc-primary) 55%,#c0137a 100%); box-shadow:0 10px 24px rgba(223,31,143,.32); transition:.3s; }
        .hm-checkout-btn:hover{ transform:translateY(-2px); box-shadow:0 14px 30px rgba(223,31,143,.42); color:#fff; }
        .hm-return{ display:inline-flex; align-items:center; gap:6px; margin-top:15px; font-size:13.5px; font-weight:600; color:var(--hmc-muted); text-decoration:none; }
        .hm-return:hover{ color:var(--hmc-primary); }
        .hm-trust{ display:flex; align-items:center; justify-content:center; gap:7px; margin-top:18px; padding-top:16px;
            border-top:1px solid var(--hmc-line); font-size:12px; color:var(--hmc-muted); }
        .hm-trust i{ color:#1f9254; font-size:15px; }

        /* ---- empty ---- */
        .hm-empty{ text-align:center; padding:64px 24px; }
        .hm-empty-ic{ width:96px; height:96px; border-radius:50%; margin:0 auto 22px; display:flex; align-items:center; justify-content:center;
            background:var(--hmc-soft); color:var(--hmc-primary); font-size:44px; }
        .hm-empty h3{ font-size:21px; font-weight:700; margin:0 0 8px; }
        .hm-empty p{ color:var(--hmc-muted); margin:0 0 24px; }

        @media (max-width:991.98px){ .hm-cart-grid{ grid-template-columns:1fr; } .hm-sum{ position:static; } }
        @media (max-width:575.98px){
            .hm-step-label{ display:none; }
            .hm-step-dot{ width:40px; height:40px; font-size:16px; }
            .hm-step::before{ top:19px; }
            .hm-citem{ grid-template-columns:64px 1fr auto; padding:16px; gap:4px 12px; }
            .hm-citem-img{ width:64px; height:64px; }
        }
    </style>

    <div class="hm-cart hm-cart-wrap">
        <div class="container">
            <div class="hm-steps">
                <div class="hm-step is-active">
                    <div class="hm-step-dot"><i class="las la-shopping-cart"></i></div>
                    <div class="hm-step-label">{{ translate('My Cart') }}</div>
                </div>
                <div class="hm-step">
                    <div class="hm-step-dot"><i class="las la-map"></i></div>
                    <div class="hm-step-label">{{ translate('Shipping info') }}</div>
                </div>
                <div class="hm-step">
                    <div class="hm-step-dot"><i class="las la-truck"></i></div>
                    <div class="hm-step-label">{{ translate('Delivery info') }}</div>
                </div>
                <div class="hm-step">
                    <div class="hm-step-dot"><i class="las la-credit-card"></i></div>
                    <div class="hm-step-label">{{ translate('Payment') }}</div>
                </div>
                <div class="hm-step">
                    <div class="hm-step-dot"><i class="las la-check-circle"></i></div>
                    <div class="hm-step-label">{{ translate('Confirmation') }}</div>
                </div>
            </div>
        </div>
    </div>

    <section class="hm-cart hm-cart-body" id="cart-summary">
        <div class="container">
            @if ($carts && count($carts) > 0)
                @php
                    $total = 0;
                @endphp
                <div class="hm-cart-grid">
                    <div class="hm-cart-card">
                        <div class="hm-cart-head">
                            <h2>{{ translate('Shopping Cart') }}</h2>
                            <span class="hm-count">{{ count($carts) }} {{ count($carts) > 1 ? translate('items') : translate('item') }}</span>
                        </div>
                        @foreach ($carts as $key => $cartItem)
                            @php
                                $product = \App\Models\Product::find($cartItem['product_id']);
                                $product_stock = $product->stocks->where('variant', $cartItem['variation'])->first();
                                $total = $total + cart_product_price($cartItem, $product, false) * $cartItem['quantity'];
                                $product_name_with_choice = $product->getTranslation('name');
                                if ($cartItem['variation'] != null) {
                                    $product_name_with_choice = $product->getTranslation('name') . ' - ' . $cartItem['variation'];
                                }
                            @endphp
                            <div class="hm-citem">
                                <a href="{{ route('product', $product->slug) }}" class="hm-citem-img">
                                    <img src="{{ uploaded_asset($product->thumbnail_img) }}"
                                        alt="{{ $product->getTranslation('name') }}">
                                </a>
                                <div class="hm-citem-info">
                                    <a href="{{ route('product', $product->slug) }}" class="hm-citem-name">{{ $product_name_with_choice }}</a>
                                    <div class="hm-citem-unit">
                                        {{ translate('Price') }}: <strong>{{ cart_product_price($cartItem, $product, true, false) }}</strong>
                                        <span class="hm-tax">{{ translate('Tax') }}: {{ cart_product_tax($cartItem, $product) }}</span>
                                    </div>
                                </div>
                                <div class="hm-citem-remove">
                                    <button type="button" onclick="removeFromCartView(event, {{ $cartItem['id'] }})"
                                        class="hm-remove-btn" title="{{ translate('Remove') }}">
                                        <i class="las la-trash"></i>
                                    </button>
                                </div>
                                <div class="hm-citem-qty">
                                    @if ($cartItem['digital'] != 1 && $product->auction_product == 0)
                                        <div class="aiz-plus-minus hm-qty">
                                            <button type="button" data-type="minus"
                                                data-field="quantity[{{ $cartItem['id'] }}]">
                                                <i class="las la-minus"></i>
                                            </button>
                                            <input type="number" name="quantity[{{ $cartItem['id'] }}]"
                                                class="input-number" placeholder="1" value="{{ $cartItem['quantity'] }}"
                                                min="{{ $product->min_qty }}" max="{{ $product_stock->qty }}"
                                                onchange="updateQuantity({{ $cartItem['id'] }}, this)">
                                            <button type="button" data-type="plus"
                                                data-field="quantity[{{ $cartItem['id'] }}]">
                                                <i class="las la-plus"></i>
                                            </button>
                                        </div>
                                    @elseif($product->auction_product == 1)
                                        <span class="hm-qty-one">1</span>
                                    @endif
                                </div>
                                <div class="hm-citem-total">{{ single_price(cart_product_price($cartItem, $product, false) * $cartItem['quantity']) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hm-cart-card hm-sum">
                        <h3>{{ translate('Order Summary') }}</h3>
                        <div class="hm-sum-row">
                            <span>{{ translate('Subtotal') }}</span>
                            <span>{{ single_price($total) }}</span>
                        </div>
                        <div class="hm-sum-row">
                            <span>{{ translate('Shipping') }}</span>
                            <span class="hm-sum-free">{{ translate('Calculated at checkout') }}</span>
                        </div>
                        <div class="hm-sum-total">
                            <span class="hm-sum-total-label">{{ translate('Total') }}</span>
                            <span class="hm-sum-total-val">{{ single_price($total) }}</span>
                        </div>
                        <a href="{{ route('checkout.express.show') }}" class="hm-checkout-btn">
                            <i class="las la-bolt"></i>
                            {{ translate('Proceed to Checkout') }}
                        </a>
                        <a href="{{ route('home') }}" class="hm-return">
                            <i class="las la-arrow-left"></i>
                            {{ translate('Return to shop') }}
                        </a>
                        <div class="hm-trust">
                            <i class="las la-shield-alt"></i>
                            {{ translate('Secure checkout — your data is protected') }}
                        </div>
                    </div>
                </div>
            @else
                <div class="hm-cart-card">
                    <div class="hm-empty">
                        <div class="hm-empty-ic"><i class="las la-shopping-bag"></i></div>
                        <h3>{{ translate('Your Cart is empty') }}</h3>
                        <p>{{ translate('Looks like you haven’t added anything yet.') }}</p>
                        <a href="{{ route('home') }}" class="hm-checkout-btn" style="max-width:260px;margin-left:auto;margin-right:auto;">
                            <i class="las la-store"></i>
                            {{ translate('Continue Shopping') }}
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

@endsection

@section('modal')
    <div class="modal fade" id="login-modal">
        <div class="modal-dialog modal-dialog-zoom">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-600">{{ translate('Login') }}</h6>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true"></span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="p-3">
                        <form class="form-default" role="form" action="{{ route('cart.login.submit') }}" method="POST" id="login-form">
                            @csrf
                            <input type="hidden" name="checkout_type" id="checkout_type" value="">
                            <div class="form-group phone-form-group mb-1">
                                <input type="tel" id="phone-code"
                                    class="form-control{{ $errors->has('phone') ? ' is-invalid' : '' }}"
                                    value="{{ old('phone') }}" placeholder="" name="phone" autocomplete="off">
                            </div>

                            <input type="hidden" name="country_code" value="">

                            <div class="form-group email-form-group mb-1 d-none">
                                <input type="email"
                                    class="form-control {{ $errors->has('email') ? ' is-invalid' : '' }}"
                                    value="{{ old('email') }}" placeholder="{{ translate('Email') }}" name="email"
                                    id="email" autocomplete="off">
                                @if ($errors->has('email'))
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('email') }}</strong>
                                    </span>
                                @endif
                            </div>

                            <div class="form-group text-right">
                                <button class="btn btn-link p-0 opacity-50 text-reset" type="button"
                                    onclick="toggleEmailPhone(this)">{{ translate('Use Email Instead') }}</button>
                            </div>

                            <div class="form-group">
                                <input type="password"
                                    class="form-control {{ $errors->has('password') ? ' is-invalid' : '' }}"
                                    placeholder="{{ translate('Password') }}" name="password" id="password">
                            </div>

                            <div class="row mb-2">
                                <div class="col-6">
                                    <label class="aiz-checkbox">
                                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                                        <span class=opacity-60>{{ translate('Remember Me') }}</span>
                                        <span class="aiz-square-check"></span>
                                    </label>
                                </div>
                                <div class="col-6 text-right">
                                    <a href="{{ route('password.request') }}"
                                        class="text-reset opacity-60 fs-14">{{ translate('Forgot password?') }}</a>
                                </div>
                            </div>

                            <div class="mb-5">
                                <button type="submit"
                                    class="btn btn-primary btn-block fw-600 ">{{ translate('Login') }}</button>
                            </div>
                        </form>

                    </div>
                    <div class="text-center mb-3">
                        <p class="text-muted mb-0">{{ translate('Dont have an account?') }}</p>
                        <a href="{{ route('user.registration') }}">{{ translate('Register Now') }}</a>
                    </div>
                    @if (get_setting('google_login') == 1 || get_setting('facebook_login') == 1 || get_setting('twitter_login') == 1)
                        <div class="separator mb-3">
                            <span class="bg-white px-3 opacity-60">{{ translate('Or Login With') }}</span>
                        </div>
                        <ul class="list-inline social colored text-center mb-3">
                            @if (get_setting('facebook_login') == 1)
                                <li class="list-inline-item">
                                    <a href="{{ route('social.login', ['provider' => 'facebook']) }}"
                                        class="facebook">
                                        <i class="lab la-facebook-f"></i>
                                    </a>
                                </li>
                            @endif
                            @if (get_setting('google_login') == 1)
                                <li class="list-inline-item">
                                    <a href="{{ route('social.login', ['provider' => 'google']) }}"
                                        class="google">
                                        <i class="lab la-google"></i>
                                    </a>
                                </li>
                            @endif
                            @if (get_setting('twitter_login') == 1)
                                <li class="list-inline-item">
                                    <a href="{{ route('social.login', ['provider' => 'twitter']) }}"
                                        class="twitter">
                                        <i class="lab la-twitter"></i>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        function removeFromCartView(e, key) {
            e.preventDefault();
            removeFromCart(key);
        }

        function updateQuantity(key, element) {
            $.post('{{ route('cart.updateQuantity') }}', {
                _token: AIZ.data.csrf,
                id: key,
                quantity: element.value
            }, function(data) {
                updateNavCart(data.nav_cart_view, data.cart_count);
                $('#cart-summary').html(data.cart_view);
            });
        }

        function showCheckoutModal(checkoutType = 'traditional') {
            $('#checkout_type').val(checkoutType);
            $('#login-modal').modal();
        }

        // Country Code
        var isPhoneShown = true,
            countryData = window.intlTelInputGlobals.getCountryData(),
            input = document.querySelector("#phone-code");

        for (var i = 0; i < countryData.length; i++) {
            var country = countryData[i];
            if (country.iso2 == 'bd') {
                country.dialCode = '88';
            }
        }

        var iti = intlTelInput(input, {
            separateDialCode: true,
            utilsScript: "{{ static_asset('assets/js/intlTelutils.js') }}?1590403638580",
            onlyCountries: @php echo json_encode(\App\Models\Country::where('status', 1)->pluck('code')->toArray()) @endphp,
            customPlaceholder: function(selectedCountryPlaceholder, selectedCountryData) {
                if (selectedCountryData.iso2 == 'bd') {
                    return "01234567890";
                }
                return selectedCountryPlaceholder;
            }
        });

        var country = iti.getSelectedCountryData();
        $('input[name=country_code]').val(country.dialCode);

        input.addEventListener("countrychange", function(e) {
            // var currentMask = e.currentTarget.placeholder;

            var country = iti.getSelectedCountryData();
            $('input[name=country_code]').val(country.dialCode);

        });

        function toggleEmailPhone(el) {
            if (isPhoneShown) {
                $('.phone-form-group').addClass('d-none');
                $('.email-form-group').removeClass('d-none');
                $('input[name=phone]').val(null);
                isPhoneShown = false;
                $(el).html('{{ translate('Use Phone Instead') }}');
            } else {
                $('.phone-form-group').removeClass('d-none');
                $('.email-form-group').addClass('d-none');
                $('input[name=email]').val(null);
                isPhoneShown = true;
                $(el).html('{{ translate('Use Email Instead') }}');
            }
        }
    </script>
@endsection
