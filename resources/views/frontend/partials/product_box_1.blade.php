@php
    $product_url = route('product', $product->slug);
    if($product->auction_product == 1) { $product_url = route('auction-product', $product->slug); }
    $hm_discount  = discount_in_percentage($product);
    $hm_brand     = $product->brand;
    // Live rating from published reviews (one query: average + count)
    // (disabled while the rating block below is commented out — saves one query per card)
    // $hm_review_stats = $product->reviews()->selectRaw('COUNT(*) as cnt, AVG(rating) as avg_rating')->first();
    // $hm_reviews   = (int) ($hm_review_stats->cnt ?? 0);
    // $hm_rating    = round((float) ($hm_review_stats->avg_rating ?? 0), 1);

    // Real stock lives in product_stocks (orders decrement it; products.current_stock is not kept in sync)
    $hm_stock_qty = (int) $product->stocks->sum('qty');
    $hm_in_stock  = ($product->digital == 1) || ($hm_stock_qty > 0);
    $hm_low_limit = $product->low_stock_quantity > 0 ? (int) $product->low_stock_quantity : 5;
    $hm_low_stock = $hm_in_stock && $product->digital != 1 && $hm_stock_qty <= $hm_low_limit;

    // Products with variants (size/colour…) need the options popup; others are added straight to the cart drawer
    $hm_has_options = count(json_decode($product->choice_options ?? '[]', true) ?: []) > 0
                   || count(json_decode($product->colors ?? '[]', true) ?: []) > 0;
@endphp
<div class="aiz-card-box hm-card border border-light hov-shadow-md mt-1 mb-2 has-transition bg-white {{ $hm_in_stock ? '' : 'is-sold-out' }}">
    <div class="position-relative">
        {{-- New Arrival / Best Seller / discount badges --}}
        <div class="hm-card-badges">
            @if($hm_discount > 0)
                <span class="hm-badge hm-badge-off">-{{ $hm_discount }}%</span>
            @endif
            @if($product->best_selling == 1)
                <span class="hm-badge hm-badge-best">{{ translate('Best Seller') }}</span>
            @elseif($product->new_product == 1)
                <span class="hm-badge hm-badge-new">{{ translate('New') }}</span>
            @endif
        </div>

        <a href="{{ $product_url }}" class="d-block">
            <img
                class="img-fit lazyload mx-auto h-180px h-md-230px h-lg-260px"
                src="{{ static_asset('assets/img/placeholder.jpg') }}"
                data-src="{{ uploaded_asset($product->thumbnail_img) }}"
                alt="{{ $product->getTranslation('name') }}"
                onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';"
            >
            @unless($hm_in_stock)
                <span class="hm-soldout-ribbon">{{ translate('Out of Stock') }}</span>
            @endunless
        </a>

        @if ($product->wholesale_product)
            <span class="absolute-bottom-left fs-11 text-white fw-600 px-2 lh-1-8" style="background-color: #455a64">
                {{ translate('Wholesale') }}
            </span>
        @endif

    </div>

    <div class="pt-2 text-center">
        <div class="p-md-2">
            @if($hm_brand)
                <a href="{{ route('products.brand', $hm_brand->slug) }}" class="hm-card-brand d-block text-reset">{{ $hm_brand->getTranslation('name') }}</a>
            @endif

            <h3 class="fw-600 fs-13 text-truncate-2 lh-1-4 mb-0 h-35px">
                <a href="{{ $product_url }}" class="d-block text-reset">{{ $product->getTranslation('name') }}</a>
            </h3>

            {{-- Rating hidden for now
            <div class="rating rating-sm mt-1" title="{{ $hm_reviews ? $hm_rating . ' / 5' : translate('No reviews yet') }}">
                {{ renderStarRating($hm_rating) }}
                <span class="hm-review-count">({{ $hm_reviews }})</span>
            </div>
            --}}

            <div class="hm-price fs-15 mt-1">
                <span class="fw-700 text-primary">{{ home_discounted_base_price($product) }}</span>
                @if(home_base_price($product) != home_discounted_base_price($product))
                    <del class="fw-600">{{ home_base_price($product) }}</del>
                @endif
            </div>

            {{-- Stock pill hidden for now (out-of-stock is still shown by the image ribbon + disabled button)
            @if(!$hm_in_stock)
                <div class="hm-stock is-out"><span class="hm-stock-dot"></span>{{ translate('Out of Stock') }}</div>
            @elseif($hm_low_stock && $product->stock_visibility_state == 'quantity')
                <div class="hm-stock is-low"><span class="hm-stock-dot"></span>{{ translate('Only') }} {{ $hm_stock_qty }} {{ translate('left') }}</div>
            @elseif($hm_low_stock)
                <div class="hm-stock is-low"><span class="hm-stock-dot"></span>{{ translate('Low Stock') }}</div>
            @else
                <div class="hm-stock is-in"><span class="hm-stock-dot"></span>{{ translate('In Stock') }}</div>
            @endif
            --}}
        </div>

        @if($hm_in_stock)
            <div class="product-actions mt-1">
                <a href="javascript:void(0)" onclick="hmQuickAdd({{ $product->id }}, {{ $hm_has_options ? 'true' : 'false' }}, {{ max(1, (int) $product->min_qty) }}, this)" data-placement="left">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2" style="vertical-align: middle;"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                    {{ translate("Add to Cart") }}
                </a>
            </div>
        @else
            <div class="product-actions mt-1">
                <span class="hm-btn-soldout" aria-disabled="true">
                    <i class="las la-ban mr-2"></i>{{ translate('Out of Stock') }}
                </span>
            </div>
        @endif

        @if (addon_is_activated('club_point'))
            <div class="rounded px-2 mt-2 bg-soft-primary border-soft-primary border">
                {{ translate('Club Point') }}:
                <span class="fw-700 float-right">{{ $product->earn_point }}</span>
            </div>
        @endif
    </div>
</div>
