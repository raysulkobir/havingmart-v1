@php
    $product_url = route('product', $product->slug);
    if($product->auction_product == 1) { $product_url = route('auction-product', $product->slug); }
    $hm_name      = $product->getTranslation('name');
    $hm_discount  = discount_in_percentage($product);
    $hm_brand     = $product->brand;

    // Live rating from published reviews (all cards share one grouped query per request)
    $hm_review    = product_review_stats($product->id);
    $hm_reviews   = $hm_review['count'];
    $hm_rating    = $hm_review['avg'];

    $hm_wishlisted = in_customer_wishlist($product->id);

    // Second gallery photo (if any) is shown on hover
    $hm_alt_img = collect(explode(',', (string) $product->photos))
        ->map(fn ($v) => trim($v))
        ->first(fn ($v) => $v !== '' && $v != $product->thumbnail_img);

    // Real stock lives in product_stocks (orders decrement it; products.current_stock is not kept in sync)
    $hm_stock_qty = (int) $product->stocks->sum('qty');
    $hm_in_stock  = ($product->digital == 1) || ($hm_stock_qty > 0);
    $hm_low_limit = $product->low_stock_quantity > 0 ? (int) $product->low_stock_quantity : 5;
    $hm_low_stock = $hm_in_stock && $product->digital != 1 && $hm_stock_qty <= $hm_low_limit;

    // Products with variants (size/colour…) need the options popup; others are added straight to the cart drawer
    $hm_has_options = count(json_decode($product->choice_options ?? '[]', true) ?: []) > 0
                   || count(json_decode($product->colors ?? '[]', true) ?: []) > 0;
    $hm_add_label   = $hm_has_options ? translate('Choose Options') : translate('Add to Cart');

    $hm_price_now = home_discounted_base_price($product);
    $hm_price_was = home_base_price($product);
@endphp
<div class="aiz-card-box hm-card has-transition {{ $hm_in_stock ? '' : 'is-sold-out' }}">
    {{-- Image: the centrepiece (~75% of the card) — badges, wishlist, quick view and add-to-cart float on it --}}
    <div class="hm-card-media-wrap position-relative">
        <a href="{{ $product_url }}" class="hm-card-media {{ $hm_alt_img && $hm_in_stock ? 'has-alt' : '' }}" aria-label="{{ $hm_name }}">
            <img
                class="hm-card-img hm-card-img-main lazyload"
                src="{{ static_asset('assets/img/placeholder.jpg') }}"
                data-src="{{ uploaded_asset($product->thumbnail_img) }}"
                alt="{{ $hm_name }}"
                loading="lazy" decoding="async"
                onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';"
            >
            @if($hm_alt_img && $hm_in_stock)
                <img
                    class="hm-card-img hm-card-img-alt lazyload"
                    src="{{ static_asset('assets/img/placeholder.jpg') }}"
                    data-src="{{ uploaded_asset($hm_alt_img) }}"
                    alt="" aria-hidden="true" loading="lazy" decoding="async"
                    onerror="this.closest('.hm-card-media').classList.remove('has-alt');this.remove();"
                >
            @endif
            @unless($hm_in_stock)
                <span class="hm-soldout-ribbon">{{ translate('Out of Stock') }}</span>
            @endunless
        </a>

        <div class="hm-card-badges">
            @if($hm_discount > 0)
                <span class="hm-badge hm-badge-off">-{{ $hm_discount }}%</span>
            @endif
            @if($product->best_selling == 1)
                <span class="hm-badge hm-badge-best"><i class="las la-crown"></i>{{ translate('Best Seller') }}</span>
            @elseif($product->new_product == 1)
                <span class="hm-badge hm-badge-new">{{ translate('New') }}</span>
            @endif
            @if ($product->wholesale_product)
                <span class="hm-badge hm-badge-wholesale">{{ translate('Wholesale') }}</span>
            @endif
        </div>

        <div class="hm-card-tools">
            {{-- Wishlist hidden for now
            <button type="button"
                    class="hm-wish-btn {{ $hm_wishlisted ? 'is-active' : '' }}"
                    onclick="addToWishList({{ $product->id }}, this)"
                    aria-pressed="{{ $hm_wishlisted ? 'true' : 'false' }}"
                    aria-label="{{ translate('Add to wishlist') }}" title="{{ translate('Add to wishlist') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
            </button>
            --}}
            {{-- Quick View: opens the existing product popup (showAddToCartModal) --}}
            <button type="button" class="hm-quick-view" onclick="showAddToCartModal({{ $product->id }})"
                    aria-label="{{ translate('Quick View') }}" title="{{ translate('Quick View') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
        </div>

        {{-- Stock availability: only shown when it matters (low); out-of-stock gets the ribbon + disabled button --}}
        @if($hm_low_stock)
            <span class="hm-stock-chip is-low">
                <span class="hm-stock-dot"></span>
                @if($product->stock_visibility_state == 'quantity')
                    {{ translate('Only') }} {{ $hm_stock_qty }} {{ translate('left') }}
                @else
                    {{ translate('Low Stock') }}
                @endif
            </span>
        @endif

    </div>

    {{-- Minimal information --}}
    <div class="hm-card-body">
        <div class="hm-card-meta">
            @if($hm_brand)
                <a href="{{ route('products.brand', $hm_brand->slug) }}" class="hm-card-brand">{{ $hm_brand->getTranslation('name') }}</a>
            @else
                <span class="hm-card-brand"></span>
            @endif
            {{-- Star rating hidden for now
            <span class="hm-card-rating {{ $hm_reviews ? 'has-reviews' : '' }}"
                  title="{{ $hm_reviews ? $hm_rating . ' / 5 · ' . $hm_reviews . ' ' . translate('reviews') : translate('No reviews yet') }}">
                <i class="las la-star" aria-hidden="true"></i>
                @if($hm_reviews)
                    <span class="hm-rating-value">{{ number_format($hm_rating, 1) }}</span>
                @endif
                <span class="hm-review-count">({{ $hm_reviews }})</span>
            </span>
            --}}
        </div>

        <h3 class="hm-card-title">
            <a href="{{ $product_url }}">{{ $hm_name }}</a>
        </h3>

        {{-- Price + Add to Cart on one row --}}
        <div class="hm-card-buy">
            <div class="hm-price">
                <span class="hm-price-now">{{ $hm_price_now }}</span>
                @if($hm_price_was != $hm_price_now)
                    <span class="hm-price-sub">
                        <del class="hm-price-was">{{ $hm_price_was }}</del>
                        @if($hm_discount > 0)
                            <span class="hm-price-off">{{ $hm_discount }}% {{ translate('off') }}</span>
                        @endif
                    </span>
                @endif
            </div>

            @if($hm_in_stock)
                <button type="button" class="hm-add-btn"
                        onclick="hmQuickAdd({{ $product->id }}, {{ $hm_has_options ? 'true' : 'false' }}, {{ max(1, (int) $product->min_qty) }}, this)"
                        aria-label="{{ $hm_add_label }}" title="{{ $hm_add_label }}">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    <span>{{ $hm_has_options ? translate('Options') : translate('Add') }}</span>
                </button>
            @else
                <span class="hm-btn-soldout" aria-disabled="true">{{ translate('Sold Out') }}</span>
            @endif
        </div>

        @if (addon_is_activated('club_point'))
            <div class="hm-card-points">
                {{ translate('Club Point') }}: <span class="fw-700">{{ $product->earn_point }}</span>
            </div>
        @endif
    </div>
</div>
