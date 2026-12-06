@foreach ($carts as $key => $cartItem)
    @php
        $product = \App\Models\Product::find($cartItem['product_id']);
        $cart_product_price = 0;
        $product_stock = null;
        if ($product) {
            $cart_product_price = cart_product_price($cartItem, $product, false, false);
            $product_stock = $product->stocks->where('variant', $cartItem['variation'])->first();
        }
        $is_editable = $product && $cartItem['digital'] != 1 && $product->auction_product == 0 && $product_stock;
    @endphp
    @if ($product)
        <div class="minimal-product-item" id="express-item-{{ $cartItem['id'] }}">
            <div class="minimal-product-img-wrapper">
                <img src="{{ uploaded_asset($product->thumbnail_img) }}" alt="{{ $product->getTranslation('name') }}">
            </div>
            <div class="flex-grow-1 pr-2" style="min-width: 0; overflow: hidden;">
                <div class="minimal-product-title">{{ $product->getTranslation('name') }}</div>
                @if ($cartItem['variation'] != null)
                    <small class="text-muted d-block" style="font-size: 11px;">{{ $cartItem['variation'] }}</small>
                @endif
                <div class="express-qty-wrap mt-2">
                    @if ($is_editable)
                        <div class="aiz-plus-minus hm-qty">
                            <button type="button" data-type="minus" data-field="exq[{{ $cartItem['id'] }}]">
                                <i class="las la-minus"></i>
                            </button>
                            <input type="number" name="exq[{{ $cartItem['id'] }}]" class="input-number"
                                value="{{ $cartItem['quantity'] }}"
                                min="{{ $product->min_qty }}" max="{{ $product_stock->qty }}"
                                onchange="updateExpressQty({{ $cartItem['id'] }}, this)">
                            <button type="button" data-type="plus" data-field="exq[{{ $cartItem['id'] }}]">
                                <i class="las la-plus"></i>
                            </button>
                        </div>
                    @else
                        <span class="express-qty-static">&times; {{ $cartItem['quantity'] }}</span>
                    @endif
                </div>
            </div>
            <div class="minimal-product-price-wrapper">
                <span class="minimal-product-price" id="express-line-{{ $cartItem['id'] }}">{{ format_price($cart_product_price * $cartItem['quantity']) }}</span>
                <button type="button" class="minimal-product-remove" onclick="removeExpressItem({{ $cartItem['id'] }})" title="বাদ দিন">
                    <i class="las la-times"></i>
                </button>
            </div>
        </div>
    @endif
@endforeach
