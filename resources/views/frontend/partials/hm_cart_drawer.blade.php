{{-- Slide-in cart drawer content. Loaded by GET cart.drawer and re-rendered after every change. --}}
@php
    $hm_total = 0;
    $hm_all_cod = $carts->count() > 0;
    foreach ($carts as $c) {
        $hm_total += ($c->price + $c->tax) * $c->quantity;
        if (!$c->cash_on_delivery) { $hm_all_cod = false; }
    }
@endphp

<div class="hm-cd-header">
    <h3 class="hm-cd-title">
        {{ translate('Your Cart') }} <span class="hm-cd-count">({{ $carts->count() }})</span>
    </h3>
    <button type="button" class="hm-cd-close" onclick="hmCloseCartDrawer()" aria-label="{{ translate('Close') }}">
        <i class="las la-times"></i>
    </button>
</div>

<div class="hm-cd-scroll">
    @if ($carts->count() > 0)
        <div class="hm-cd-toolbar">
            <button type="button" class="hm-cd-clear" onclick="hmDrawerClear()" title="{{ translate('Remove all items') }}">
                <i class="las la-trash-alt"></i>
            </button>
        </div>

        @foreach ($carts as $c)
            @php
                $p = $c->product;
                $stock = $p->stocks->where('variant', $c->variation)->first();
                $max_qty = $c->digital == 1 ? 1 : (int) ($stock->qty ?? 0);
                $min_qty = max(1, (int) $p->min_qty);
            @endphp
            <div class="hm-cd-item" id="hm-cd-item-{{ $c->id }}">
                <a href="{{ route('product', $p->slug) }}" class="hm-cd-thumb">
                    <img src="{{ uploaded_asset($p->thumbnail_img) }}" alt="{{ $p->getTranslation('name') }}"
                         onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                </a>
                <div class="hm-cd-info">
                    <a href="{{ route('product', $p->slug) }}" class="hm-cd-name">{{ $p->getTranslation('name') }}</a>
                    @if ($c->variation)
                        <div class="hm-cd-variant">{{ $c->variation }}</div>
                    @endif
                    <div class="hm-cd-price">{{ single_price(($c->price + $c->tax) * $c->quantity) }}</div>
                </div>
                @if ($c->digital != 1)
                    <div class="hm-cd-stepper">
                        @if ($c->quantity <= $min_qty)
                            <button type="button" class="hm-cd-step is-remove" onclick="hmDrawerRemove({{ $c->id }})" title="{{ translate('Remove') }}">
                                <i class="las la-trash-alt"></i>
                            </button>
                        @else
                            <button type="button" class="hm-cd-step" onclick="hmDrawerQty({{ $c->id }}, {{ $c->quantity - 1 }})" title="{{ translate('Decrease') }}">
                                <i class="las la-minus"></i>
                            </button>
                        @endif
                        <span class="hm-cd-qty">{{ $c->quantity }}</span>
                        <button type="button" class="hm-cd-step" onclick="hmDrawerQty({{ $c->id }}, {{ $c->quantity + 1 }})"
                                @if ($c->quantity >= $max_qty) disabled title="{{ translate('Maximum available quantity') }}" @else title="{{ translate('Increase') }}" @endif>
                            <i class="las la-plus"></i>
                        </button>
                    </div>
                @else
                    <button type="button" class="hm-cd-step is-remove" onclick="hmDrawerRemove({{ $c->id }})" title="{{ translate('Remove') }}">
                        <i class="las la-trash-alt"></i>
                    </button>
                @endif
            </div>
        @endforeach
    @else
        <div class="hm-cd-empty">
            <i class="las la-shopping-bag"></i>
            <p>{{ translate('Your Cart is empty') }}</p>
            <button type="button" class="hm-cd-continue" onclick="hmCloseCartDrawer()">{{ translate('Continue Shopping') }}</button>
        </div>
    @endif

    @if ($suggestions->count() > 0)
        <div class="hm-cd-pairs">
            <h6 class="hm-cd-pairs-title">{{ $carts->count() > 0 ? translate('Pairs Well With') : translate('Popular Picks') }}</h6>
            <div class="hm-cd-pairs-track">
                @foreach ($suggestions as $s)
                    @php
                        $s_has_options = count(json_decode($s->choice_options ?? '[]', true) ?: []) > 0
                                      || count(json_decode($s->colors ?? '[]', true) ?: []) > 0;
                    @endphp
                    <div class="hm-cd-pair">
                        <a href="{{ route('product', $s->slug) }}" class="hm-cd-pair-thumb">
                            <img src="{{ uploaded_asset($s->thumbnail_img) }}" alt="{{ $s->getTranslation('name') }}" loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                        </a>
                        <div class="hm-cd-pair-info">
                            <a href="{{ route('product', $s->slug) }}" class="hm-cd-pair-name">{{ $s->getTranslation('name') }}</a>
                            <div class="hm-cd-pair-price">{{ home_discounted_base_price($s) }}</div>
                        </div>
                        <button type="button" class="hm-cd-pair-add"
                                onclick="hmQuickAdd({{ $s->id }}, {{ $s_has_options ? 'true' : 'false' }}, {{ max(1, (int) $s->min_qty) }}, this)"
                                title="{{ translate('Add to Cart') }}">
                            <i class="las la-plus"></i>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

@if ($carts->count() > 0)
    <div class="hm-cd-footer">
        <div class="hm-cd-total-row">
            <span class="hm-cd-total">{{ translate('Total') }}: <strong>{{ single_price($hm_total) }}</strong></span>
            <a href="{{ route('cart') }}" class="hm-cd-viewcart">{{ translate('View Cart') }}</a>
        </div>
        <a href="{{ route('checkout.express.show') }}" class="hm-cd-checkout">
            <span class="hm-cd-checkout-text">
                <strong>{{ translate('Checkout Now') }}</strong>
                @if ($hm_all_cod)
                    <small>{{ translate('Cash on Delivery available') }}</small>
                @endif
            </span>
            <span class="hm-cd-checkout-icon"><i class="las la-shipping-fast"></i></span>
        </a>
        <div class="hm-cd-secure"><i class="las la-lock"></i> {{ translate('100% Secure Checkout') }}</div>
    </div>
@endif
