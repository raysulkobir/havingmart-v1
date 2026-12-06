@php
    // Quick View popup (opened by showAddToCartModal). Keeps every id/name/class the cart JS relies on:
    // #option-choice-form, input[name=quantity], .aiz-plus-minus, #chosen_price_div/#chosen_price,
    // #available-quantity, .add-to-cart/.buy-now/.out-of-stock, .product-gallery/.product-gallery-thumb.
    $qv_photos   = collect(explode(',', (string) $product->photos))->map(fn ($v) => trim($v))->filter()->values();
    if ($qv_photos->isEmpty() && $product->thumbnail_img) { $qv_photos = collect([$product->thumbnail_img]); }
    $qv_variant_imgs = $product->stocks->filter(fn ($s) => $s->image != null);

    $qv_name     = $product->getTranslation('name');
    $qv_url      = $product->auction_product == 1 ? route('auction-product', $product->slug) : route('product', $product->slug);
    $qv_brand    = $product->brand;
    $qv_discount = discount_in_percentage($product);
    $qv_review   = product_review_stats($product->id);
    $qv_price    = home_discounted_price($product);
    $qv_was      = home_price($product);

    $qty = (int) $product->stocks->sum('qty');
    $qv_in_stock = $product->digital == 1 || $qty > 0;

    $qv_choices  = $product->choice_options ? (json_decode($product->choice_options) ?: []) : [];
    $qv_attrs    = \App\Models\Attribute::whereIn('id', collect($qv_choices)->pluck('attribute_id'))->get()->keyBy('id');
    $qv_colors   = json_decode($product->colors ?? '[]') ?: [];
    $qv_color_names = $qv_colors ? \App\Models\Color::whereIn('code', $qv_colors)->pluck('name', 'code') : collect();

    $qv_desc = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $product->getTranslation('description')))));
    $qv_desc = \Illuminate\Support\Str::limit($qv_desc, 190);
@endphp
<div class="modal-body p-0 hm-qv">
    <div class="hm-qv-grid">
        {{-- ===== Gallery ===== --}}
        <div class="hm-qv-gallery">
            <div class="hm-qv-stage">
                @if($qv_discount > 0)
                    <span class="hm-qv-badge">-{{ $qv_discount }}%</span>
                @endif
                <div class="aiz-carousel product-gallery" data-nav-for='.product-gallery-thumb' data-fade='true' data-auto-height='true'>
                    @foreach ($qv_photos as $photo)
                        <div class="carousel-box img-zoom hm-qv-slide">
                            <img class="lazyload" src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($photo) }}"
                                 alt="{{ $qv_name }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                        </div>
                    @endforeach
                    @foreach ($qv_variant_imgs as $stock)
                        <div class="carousel-box img-zoom hm-qv-slide">
                            <img class="lazyload" src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($stock->image) }}"
                                 alt="{{ $qv_name }} {{ $stock->variant }}" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="aiz-carousel carousel-thumb product-gallery-thumb hm-qv-thumbs {{ ($qv_photos->count() + $qv_variant_imgs->count()) < 2 ? 'd-none' : '' }}"
                 data-items='5' data-sm-items='5' data-xs-items='4' data-nav-for='.product-gallery' data-focus-select='true'>
                @foreach ($qv_photos as $photo)
                    <div class="carousel-box c-pointer hm-qv-thumb">
                        <img class="lazyload" src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($photo) }}" alt=""
                             onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                    </div>
                @endforeach
                @foreach ($qv_variant_imgs as $stock)
                    <div class="carousel-box c-pointer hm-qv-thumb" data-variation="{{ $stock->variant }}">
                        <img class="lazyload" src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($stock->image) }}" alt=""
                             onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ===== Details ===== --}}
        <div class="hm-qv-info">
            <div class="hm-qv-top">
                @if($qv_brand)
                    <a href="{{ route('products.brand', $qv_brand->slug) }}" class="hm-qv-brand">{{ $qv_brand->getTranslation('name') }}</a>
                @endif
                @if($qv_review['count'])
                    <span class="hm-qv-rating">
                        <i class="las la-star" aria-hidden="true"></i>{{ number_format($qv_review['avg'], 1) }}
                        <span>({{ $qv_review['count'] }} {{ translate('reviews') }})</span>
                    </span>
                @endif
            </div>

            <h2 class="hm-qv-title">{{ $qv_name }}</h2>

            <div class="hm-qv-price">
                <span class="hm-qv-now">{{ $qv_price }}</span>
                @if($qv_was != $qv_price)
                    <del class="hm-qv-was">{{ $qv_was }}</del>
                    @if($qv_discount > 0)
                        <span class="hm-qv-save">{{ translate('Save') }} {{ $qv_discount }}%</span>
                    @endif
                @endif
            </div>

            <div class="hm-qv-facts">
                @if($product->digital != 1)
                    <span class="hm-qv-stock {{ $qv_in_stock ? 'is-in' : 'is-out' }}">
                        <span class="hm-qv-dot"></span>{{ $qv_in_stock ? translate('In Stock') : translate('Out of Stock') }}
                    </span>
                @endif
                @if($product->weight)
                    <span class="hm-qv-fact">{{ translate('Size') }}: <b>{{ (float) $product->weight }} {{ $product->unit ? $product->getTranslation('unit') : '' }}</b></span>
                @endif
                @if (addon_is_activated('club_point') && $product->earn_point > 0)
                    <span class="hm-qv-fact">{{ translate('Club Point') }}: <b>{{ $product->earn_point }}</b></span>
                @endif
            </div>

            @if($qv_desc)
                <p class="hm-qv-desc">{{ $qv_desc }}</p>
            @endif

            <form id="option-choice-form" class="hm-qv-form">
                @csrf
                <input type="hidden" name="id" value="{{ $product->id }}">

                @if($product->digital != 1)
                    @foreach ($qv_choices as $choice)
                        <div class="hm-qv-option">
                            <div class="hm-qv-label">{{ optional($qv_attrs->get($choice->attribute_id))->getTranslation('name') }}</div>
                            <div class="hm-qv-pills">
                                @foreach ($choice->values as $key => $value)
                                    <label class="hm-qv-pill">
                                        <input type="radio" name="attribute_id_{{ $choice->attribute_id }}" value="{{ $value }}" @if($key == 0) checked @endif>
                                        <span>{{ $value }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if (count($qv_colors) > 0)
                        <div class="hm-qv-option">
                            <div class="hm-qv-label">{{ translate('Color') }}</div>
                            <div class="hm-qv-pills">
                                @foreach ($qv_colors as $key => $color)
                                    @php $qv_cname = $qv_color_names[$color] ?? $color; @endphp
                                    <label class="hm-qv-swatch" title="{{ $qv_cname }}">
                                        <input type="radio" name="color" value="{{ $qv_cname }}" @if($key == 0) checked @endif>
                                        <span style="background: {{ $color }};"></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="hm-qv-option">
                        <div class="hm-qv-label">{{ translate('Quantity') }}</div>
                        <div class="d-flex align-items-center flex-wrap" style="gap:12px;">
                            <div class="aiz-plus-minus hm-qv-qty">
                                <button type="button" data-type="minus" data-field="quantity" disabled aria-label="{{ translate('Decrease') }}"><i class="las la-minus"></i></button>
                                <input type="number" name="quantity" class="input-number" placeholder="1" value="{{ $product->min_qty }}" min="{{ $product->min_qty }}" max="10" lang="en" aria-label="{{ translate('Quantity') }}">
                                <button type="button" data-type="plus" data-field="quantity" aria-label="{{ translate('Increase') }}"><i class="las la-plus"></i></button>
                            </div>
                            <span class="avialable-amount hm-qv-avail">
                                @if($product->stock_visibility_state == 'text' && $qty >= 1)
                                    <span id="available-quantity">{{ translate('In Stock') }}</span>
                                @endif
                            </span>
                        </div>
                    </div>
                @endif

                <div class="hm-qv-total d-none" id="chosen_price_div">
                    <span>{{ translate('Total Price') }}</span>
                    <strong id="chosen_price"></strong>
                </div>

                @if($type)
                    <input type="hidden" name="buy_now" value="1">
                @endif
            </form>

            <div class="hm-qv-actions">
                @if ($product->digital == 1)
                    <button type="button" class="hm-qv-btn hm-qv-btn-primary add-to-cart" onclick="addToCart()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        <span>{{ translate('Add to Cart') }}</span>
                    </button>
                @elseif($qty > 0)
                    @if ($product->external_link != null)
                        <a class="hm-qv-btn hm-qv-btn-primary add-to-cart" href="{{ $product->external_link }}">
                            <i class="las la-share"></i><span>{{ translate($product->external_link_btn) }}</span>
                        </a>
                    @elseif($type)
                        <button type="button" class="hm-qv-btn hm-qv-btn-primary buy-now add-to-cart" onclick="addToCart(true)">
                            <span>{{ translate('Complete Order') }}</span>
                        </button>
                    @else
                        <button type="button" class="hm-qv-btn hm-qv-btn-primary add-to-cart" onclick="addToCart()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>{{ translate('Add to Cart') }}</span>
                        </button>
                        <button type="button" class="hm-qv-btn hm-qv-btn-ghost buy-now" onclick="addToCart(true)">
                            <span>{{ translate('Buy Now') }}</span>
                        </button>
                    @endif
                @endif
                <button type="button" class="hm-qv-btn hm-qv-btn-disabled out-of-stock {{ ($product->digital == 1 || $qty > 0) ? 'd-none' : '' }}" disabled>
                    {{ translate('Out of Stock') }}
                </button>
            </div>

            <a href="{{ $qv_url }}" class="hm-qv-more">
                {{ translate('View full details') }}
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
        </div>
    </div>
</div>

<script type="text/javascript">
    $('#option-choice-form input').on('change', function () {
        getVariantPrice();
    });
</script>
