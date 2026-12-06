<div class="container">
    @if( $carts && count($carts) > 0 )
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
                        $total = $total + ($cartItem['price']  + $cartItem['tax']) * $cartItem['quantity'];
                        $product_name_with_choice = $product->getTranslation('name');
                        if ($cartItem['variation'] != null) {
                            $product_name_with_choice = $product->getTranslation('name').' - '.$cartItem['variation'];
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
                                {{ translate('Price') }}: <strong>{{ single_price($cartItem['price']) }}</strong>
                                <span class="hm-tax">{{ translate('Tax') }}: {{ single_price($cartItem['tax']) }}</span>
                            </div>
                        </div>
                        <div class="hm-citem-remove">
                            <button type="button" onclick="removeFromCartView(event, {{ $cartItem['id'] }})"
                                class="hm-remove-btn" title="{{ translate('Remove') }}">
                                <i class="las la-trash"></i>
                            </button>
                        </div>
                        <div class="hm-citem-qty">
                            @if($cartItem['digital'] != 1)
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
                            @endif
                        </div>
                        <div class="hm-citem-total">{{ single_price(($cartItem['price'] + $cartItem['tax']) * $cartItem['quantity']) }}</div>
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

<script type="text/javascript">
    AIZ.extra.plusMinus();
</script>
