@extends('frontend.layouts.app')

@section('meta_title'){{ $detailedProduct->meta_title }}@stop

@section('meta_description'){{ $detailedProduct->meta_description }}@stop

@section('meta_keywords'){{ $detailedProduct->tags }}@stop

@section('meta')
    <meta itemprop="name" content="{{ $detailedProduct->meta_title }}">
    <meta itemprop="description" content="{{ $detailedProduct->meta_description }}">
    <meta itemprop="image" content="{{ uploaded_asset($detailedProduct->meta_img) }}">
    <meta name="twitter:card" content="product">
    <meta name="twitter:site" content="@publisher_handle">
    <meta name="twitter:title" content="{{ $detailedProduct->meta_title }}">
    <meta name="twitter:description" content="{{ $detailedProduct->meta_description }}">
    <meta name="twitter:creator" content="@author_handle">
    <meta name="twitter:image" content="{{ uploaded_asset($detailedProduct->meta_img) }}">
    <meta name="twitter:data1" content="{{ single_price($detailedProduct->unit_price) }}">
    <meta name="twitter:label1" content="Price">
    <meta property="og:title" content="{{ $detailedProduct->meta_title }}" />
    <meta property="og:type" content="og:product" />
    <meta property="og:url" content="{{ route('product', $detailedProduct->slug) }}" />
    <meta property="og:image" content="{{ uploaded_asset($detailedProduct->meta_img) }}" />
    <meta property="og:description" content="{{ $detailedProduct->meta_description }}" />
    <meta property="og:site_name" content="{{ get_setting('meta_title') }}" />
    <meta property="og:price:amount" content="{{ single_price($detailedProduct->unit_price) }}" />
    <meta property="product:price:currency"
        content="{{ \App\Models\Currency::findOrFail(get_setting('system_default_currency'))->code }}" />
    <meta property="fb:app_id" content="{{ env('FACEBOOK_PIXEL_ID') }}">
@endsection

@section('content')
    <style>
        .hm-pd{ --pd-ink:#1f1a1e; --pd-muted:#8f8590; --pd-line:rgba(31,26,30,.08); --pd-soft:#f7f5f7;
            --pd-blush:#FFF4F9; --pd-blush2:#FBE3EF; --pd-magenta:var(--primary,#df1f8f); --pd-magenta-dark:var(--hov-primary,#c0137a);
            color:var(--pd-ink); }

        .hm-pd-crumb{ font-size:13px; color:var(--pd-muted); margin:2px 0 14px; }
        .hm-pd-crumb a{ color:var(--pd-muted); }
        .hm-pd-crumb a:hover{ color:var(--pd-magenta); text-decoration:none; }
        .hm-pd-crumb .sep{ margin:0 7px; opacity:.5; }
        .hm-pd-crumb .cur{ color:var(--pd-ink); font-weight:600; }

        .hm-pd-card{ background:#fff; border:1px solid var(--pd-line); border-radius:22px; overflow:hidden;
            box-shadow:0 1px 3px rgba(31,26,30,.04), 0 18px 50px rgba(223,31,143,.06); }
        .hm-pd-grid{ display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); }

        /* gallery — clean neutral so product photos read crisp (no colour clash) */
        .hm-pd-gallery{ padding:26px; border-right:1px solid var(--pd-line);
            background:radial-gradient(125% 90% at 50% 38%, #ffffff 0%, #f7f7f9 62%, #eef0f2 100%); }
        .hm-pd-gallery .product-gallery .carousel-box{ border-radius:18px; overflow:hidden; }
        .hm-pd-gallery .product-gallery img{ width:100%; aspect-ratio:1/1; object-fit:contain; padding:2%; mix-blend-mode:multiply; }
        .hm-pd-gallery .product-gallery-thumb{ margin-top:14px; }
        .hm-pd-gallery .product-gallery-thumb .carousel-box{ border:1.5px solid transparent !important; border-radius:12px !important;
            background:#fff; padding:5px !important; transition:border-color .2s ease; }
        .hm-pd-gallery .product-gallery-thumb .slick-current .carousel-box,
        .hm-pd-gallery .product-gallery-thumb .carousel-box:hover{ border-color:var(--pd-magenta) !important; }
        .hm-pd-gallery .product-gallery-thumb img{ mix-blend-mode:multiply; }

        /* info */
        .hm-pd-info{ padding:34px 36px; display:flex; flex-direction:column; min-width:0; }
        .hm-pd-top{ display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:8px; }
        .hm-pd-brand{ font-size:12px; font-weight:800; letter-spacing:1.4px; text-transform:uppercase; color:var(--pd-magenta); }
        .hm-pd-brand:hover{ color:var(--pd-magenta-dark); text-decoration:none; }
        .hm-pd-rating{ display:inline-flex; align-items:center; gap:6px; font-size:13px; color:var(--pd-muted); }
        .hm-pd-rating .rating{ color:#f5a623; font-size:14px; line-height:1; }
        .hm-pd-views{ display:inline-flex; align-items:center; gap:5px; font-size:13px; color:var(--pd-muted); }
        .hm-pd-title{ font-size:26px; line-height:1.3; font-weight:700; margin:0 0 16px; color:var(--pd-ink); }

        .hm-pd-price{ display:flex; align-items:baseline; flex-wrap:wrap; gap:6px 12px; margin-bottom:16px; }
        .hm-pd-now{ font-size:32px; font-weight:800; letter-spacing:-.5px; color:var(--pd-magenta); line-height:1; }
        .hm-pd-unit{ font-size:15px; color:var(--pd-muted); font-weight:600; }
        .hm-pd-was{ font-size:18px; color:var(--pd-muted); }
        .hm-pd-save{ align-self:center; padding:4px 11px; border-radius:999px; font-size:12px; font-weight:800; letter-spacing:.3px;
            color:var(--pd-magenta); background:var(--pd-blush2); text-transform:uppercase; }

        .hm-pd-facts{ display:flex; flex-wrap:wrap; gap:8px; margin-bottom:18px; }
        .hm-pd-chip{ display:inline-flex; align-items:center; gap:6px; padding:7px 13px; border-radius:999px; font-size:13px; background:var(--pd-soft); color:#5a525a; }
        .hm-pd-chip b{ color:var(--pd-ink); font-weight:700; }
        .hm-pd-stock{ font-weight:700; }
        .hm-pd-stock.in{ background:#e9f7ef; color:#1f9254; }
        .hm-pd-stock.out{ background:#fdecec; color:#c0392b; }
        .hm-pd-dot{ width:7px; height:7px; border-radius:50%; background:currentColor; }

        .hm-pd-sep{ border:0; border-top:1px solid var(--pd-line); margin:4px 0 20px; }

        /* wholesale table */
        .hm-pd-whole{ width:100%; border:1px solid var(--pd-line); border-radius:12px; overflow:hidden; margin-bottom:18px; font-size:13.5px; }
        .hm-pd-whole th{ background:var(--pd-soft); text-align:left; padding:9px 14px; font-weight:700; color:var(--pd-ink); }
        .hm-pd-whole td{ padding:9px 14px; border-top:1px solid var(--pd-line); }

        /* options */
        .hm-pd-opt{ margin-bottom:20px; }
        .hm-pd-label{ font-size:12px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--pd-muted); margin-bottom:10px; }
        .hm-pd .aiz-radio-inline{ display:flex; flex-wrap:wrap; gap:9px; margin:0; }
        .hm-pd .aiz-megabox{ margin:0 !important; padding:0 !important; cursor:pointer; }
        .hm-pd .aiz-megabox-elem{ min-height:40px; padding:0 18px !important; margin:0 !important; border-radius:999px !important;
            border:1.5px solid #ece3e8 !important; background:#fff; font-size:13.5px; font-weight:600; color:var(--pd-ink); transition:all .18s ease; }
        .hm-pd .aiz-megabox input{ position:absolute; opacity:0; pointer-events:none; }
        .hm-pd .aiz-megabox input:checked ~ .aiz-megabox-elem{ border-color:var(--pd-magenta) !important; background:var(--pd-blush);
            color:var(--pd-magenta); box-shadow:0 0 0 3px rgba(223,31,143,.12); }
        /* colour swatches */
        .hm-pd .hm-pd-swatch .aiz-megabox-elem{ min-height:0; width:40px; height:40px; padding:4px !important; border-radius:50% !important; }
        .hm-pd .hm-pd-swatch-dot{ width:100%; height:100%; border-radius:50%; display:block; box-shadow:inset 0 0 0 1px rgba(31,26,30,.1); }
        .hm-pd .hm-pd-swatch input:checked ~ .aiz-megabox-elem{ box-shadow:0 0 0 2px var(--pd-magenta); }

        /* quantity */
        .hm-pd-qtyrow{ display:flex; align-items:center; gap:16px; flex-wrap:wrap; }
        .hm-pd .aiz-plus-minus{ display:inline-flex !important; align-items:center; width:auto !important; height:48px;
            border-radius:999px; background:var(--pd-soft); padding:5px; }
        .hm-pd .aiz-plus-minus .btn{ width:38px; height:38px; min-width:38px; padding:0; border-radius:50% !important; border:0 !important;
            background:#fff !important; color:var(--pd-ink) !important; box-shadow:0 2px 6px rgba(31,26,30,.08); display:flex; align-items:center; justify-content:center; }
        .hm-pd .aiz-plus-minus .btn:hover:not([disabled]){ background:var(--pd-magenta) !important; color:#fff !important; }
        .hm-pd .aiz-plus-minus .btn[disabled]{ opacity:.4; }
        .hm-pd .aiz-plus-minus .input-number{ width:52px !important; border:0 !important; background:transparent !important;
            text-align:center; font-size:17px; font-weight:700; color:var(--pd-ink); -moz-appearance:textfield; }
        .hm-pd .aiz-plus-minus .input-number::-webkit-outer-spin-button,
        .hm-pd .aiz-plus-minus .input-number::-webkit-inner-spin-button{ -webkit-appearance:none; margin:0; }
        .hm-pd-avail{ font-size:13px; color:var(--pd-muted); font-weight:600; }

        /* total price */
        .hm-pd-total{ display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-top:20px;
            padding:14px 18px; border-radius:14px; background:var(--pd-blush); }
        .hm-pd-total.d-none{ display:none !important; }
        .hm-pd-total .lbl{ font-size:14px; font-weight:600; color:#6b636b; }
        .hm-pd-total strong{ font-size:22px; font-weight:800; color:var(--pd-magenta); }

        /* actions */
        .hm-pd-actions{ display:flex; gap:12px; flex-wrap:wrap; margin-top:22px; }
        .hm-pd-btn{ flex:1 1 0; min-width:160px; display:inline-flex; align-items:center; justify-content:center; gap:9px; height:54px; padding:0 18px;
            border-radius:999px; font-size:15px; font-weight:700; cursor:pointer; white-space:nowrap;
            transition:transform .2s ease, box-shadow .2s ease, background .2s ease, color .2s ease; }
        .hm-pd-btn.d-none{ display:none !important; }
        .hm-pd-btn:hover{ text-decoration:none; }
        .hm-pd-cart{ border:1.5px solid var(--pd-ink) !important; background:#fff; color:var(--pd-ink) !important; }
        .hm-pd-cart:hover{ background:var(--pd-ink); color:#fff !important; }
        .hm-pd-buy{ flex-grow:1.3; border:0; color:#fff !important;
            background:linear-gradient(135deg, #f04aa9 0%, var(--pd-magenta) 55%, #c0137a 100%); box-shadow:0 10px 24px rgba(223,31,143,.3); }
        .hm-pd-buy:hover{ transform:translateY(-1px); box-shadow:0 14px 30px rgba(223,31,143,.4); color:#fff !important; }
        .hm-pd-out{ border:0; background:#f1edf0; color:#9a8f97 !important; cursor:not-allowed; width:100%; flex:1 1 100%; }

        /* sub actions + share */
        .hm-pd-sub{ display:flex; gap:22px; flex-wrap:wrap; margin-top:18px; }
        .hm-pd-sub .btn{ padding:0 !important; border:0; background:none; font-size:13.5px; font-weight:700; color:var(--pd-muted) !important;
            display:inline-flex; align-items:center; gap:7px; }
        .hm-pd-sub .btn i{ font-size:17px; }
        .hm-pd-sub .btn:hover{ color:var(--pd-magenta) !important; }
        .hm-pd-share{ display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-top:20px; padding-top:18px; border-top:1px solid var(--pd-line); }
        .hm-pd-share .lbl{ font-size:12px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--pd-muted); }

        /* lower panels: tabs, related, queries */
        .hm-pd-panel{ background:#fff; border:1px solid var(--pd-line); border-radius:18px; overflow:hidden; margin-bottom:22px; }
        .hm-pd-tabs{ display:flex; flex-wrap:wrap; gap:2px; border-bottom:1px solid var(--pd-line); padding:0 8px; }
        .hm-pd-tabs a{ padding:15px 18px; font-size:15px; font-weight:700; color:var(--pd-muted) !important; position:relative; }
        .hm-pd-tabs a:hover{ color:var(--pd-ink) !important; text-decoration:none; }
        .hm-pd-tabs a.active, .hm-pd-tabs a.active.show{ color:var(--pd-ink) !important; }
        .hm-pd-tabs a.active::after{ content:""; position:absolute; left:18px; right:18px; bottom:-1px; height:3px; border-radius:3px 3px 0 0; background:var(--pd-magenta); }
        .hm-pd .aiz-editor-data{ font-size:14.5px; line-height:1.75; color:#4a434a; }
        /* collapsible description with "View more" */
        .hm-pd-desc-body{ position:relative; overflow:hidden; transition:max-height .35s ease; }
        .hm-pd-desc:not(.is-open) .hm-pd-desc-body{ max-height:210px; }
        .hm-pd-desc:not(.is-open) .hm-pd-desc-body::after{ content:""; position:absolute; left:0; right:0; bottom:0; height:76px;
            pointer-events:none; background:linear-gradient(to bottom, rgba(255,255,255,0) 0%, #fff 92%); }
        .hm-pd-desc.is-open .hm-pd-desc-body{ max-height:none; }
        .hm-pd-descmore{ display:none; align-items:center; gap:7px; margin-top:16px; height:42px; padding:0 22px; border-radius:999px;
            border:1.5px solid var(--pd-magenta); background:#fff; color:var(--pd-magenta); font-weight:700; font-size:13.5px; cursor:pointer;
            transition:background .2s ease, color .2s ease; }
        .hm-pd-descmore:hover{ background:var(--pd-magenta); color:#fff; }
        .hm-pd-desc.can-expand .hm-pd-descmore{ display:inline-flex; }
        .hm-pd-descmore i{ transition:transform .25s ease; }
        .hm-pd-desc.is-open .hm-pd-descmore i{ transform:rotate(180deg); }
        .hm-pd-sechead{ font-size:19px; font-weight:800; color:var(--pd-ink); }
        /* reviews */
        .hm-pd-rev-summary{ display:flex; align-items:center; gap:22px; flex-wrap:wrap; padding:4px 0 18px; margin-bottom:6px; border-bottom:1px solid var(--pd-line); }
        .hm-pd-rev-score{ display:flex; flex-direction:column; align-items:center; justify-content:center; min-width:120px;
            padding:16px 20px; border-radius:16px; background:var(--pd-soft); }
        .hm-pd-rev-score .num{ font-size:44px; font-weight:800; line-height:1; color:var(--pd-ink); }
        .hm-pd-rev-score .stars{ color:#f5a623; font-size:15px; margin-top:8px; line-height:1; }
        .hm-pd-rev-score .count{ font-size:12.5px; color:var(--pd-muted); margin-top:6px; }
        .hm-pd-review{ display:flex; gap:14px; padding:20px 0; border-bottom:1px solid var(--pd-line); }
        .hm-pd-review:last-child{ border-bottom:0; }
        .hm-pd-review .avatar{ flex:0 0 auto; }
        .hm-pd-review .avatar img{ width:46px; height:46px; border-radius:50%; object-fit:cover; background:var(--pd-soft); }
        .hm-pd-review .rev-name{ font-size:15px; font-weight:700; color:var(--pd-ink); line-height:1.3; }
        .hm-pd-review .rev-date{ font-size:12px; color:var(--pd-muted); margin-top:2px; }
        .hm-pd-review .rating .la-star{ color:#e3dde1; font-size:14px; }
        .hm-pd-review .rating .la-star.active{ color:#f5a623; }
        .hm-pd-review .rev-text{ font-size:14px; line-height:1.7; color:#4a434a; margin:8px 0 0; }
        .hm-pd-rev-empty{ text-align:center; padding:44px 20px; color:var(--pd-muted); }
        .hm-pd-rev-empty i{ font-size:46px; color:#e3dde1; display:block; margin-bottom:12px; }
        .hm-pd-rev-empty p{ font-size:15px; margin:0; }

        @media (max-width:991px){
            .hm-pd-grid{ grid-template-columns:1fr; }
            .hm-pd-gallery{ border-right:0; border-bottom:1px solid var(--pd-line); padding:18px; }
            .hm-pd-info{ padding:22px 18px; }
            .hm-pd-title{ font-size:21px; }
            .hm-pd-now{ font-size:28px; }
            .hm-pd-btn{ height:50px; min-width:140px; }
        }
    </style>

    @php
        $pd = $detailedProduct;
        $pd_photos = array_values(array_filter(array_map('trim', explode(',', (string) $pd->photos))));
        $pd_qty = (int) $pd->stocks->sum('qty');
        $pd_in_stock = $pd->digital == 1 || $pd_qty > 0;
        $pd_now = home_discounted_price($pd);
        $pd_was = home_price($pd);
        $pd_has_discount = $pd_now != $pd_was;
        $pd_discount = discount_in_percentage($pd);
        $pd_cat = optional($pd->category);
    @endphp

    <section class="mb-4 pt-3 hm-pd">
        <div class="container">
            <nav class="hm-pd-crumb">
                <a href="{{ route('home') }}">{{ translate('Home') }}</a>
                @if ($pd_cat->id)
                    <span class="sep">/</span><a href="{{ route('products.category', $pd_cat->slug) }}">{{ $pd_cat->getTranslation('name') }}</a>
                @endif
                <span class="sep">/</span><span class="cur">{{ \Illuminate\Support\Str::limit($pd->getTranslation('name'), 45) }}</span>
            </nav>

            <div class="hm-pd-card">
                <div class="hm-pd-grid">
                    {{-- ===== Gallery ===== --}}
                    <div class="hm-pd-gallery">
                        <div class="aiz-carousel product-gallery" data-nav-for='.product-gallery-thumb'
                            data-fade='true' data-auto-height='true' data-arrows='false'>
                            @forelse ($pd_photos as $key => $photo)
                                <div class="carousel-box img-zoom rounded">
                                    <img class="img-fluid lazyload"
                                        src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                        data-src="{{ uploaded_asset($photo) }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                </div>
                            @empty
                                <div class="carousel-box img-zoom rounded">
                                    <img class="img-fluid lazyload"
                                        src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                        data-src="{{ uploaded_asset($pd->thumbnail_img) }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                </div>
                            @endforelse
                            @foreach ($pd->stocks as $key => $stock)
                                @if ($stock->image != null)
                                    <div class="carousel-box img-zoom rounded">
                                        <img class="img-fluid lazyload"
                                            src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                            data-src="{{ uploaded_asset($stock->image) }}"
                                            onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        <div class="aiz-carousel product-gallery-thumb" data-items='5'
                            data-nav-for='.product-gallery' data-vertical='false' data-focus-select='true'
                            data-arrows='true'>
                            @foreach ($pd_photos as $key => $photo)
                                <div class="carousel-box c-pointer">
                                    <img class="lazyload mw-100 mx-auto"
                                        src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                        data-src="{{ uploaded_asset($photo) }}"
                                        onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                </div>
                            @endforeach
                            @foreach ($pd->stocks as $key => $stock)
                                @if ($stock->image != null)
                                    <div class="carousel-box c-pointer" data-variation="{{ $stock->variant }}">
                                        <img class="lazyload mw-100 mx-auto"
                                            src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                            data-src="{{ uploaded_asset($stock->image) }}"
                                            onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    {{-- ===== Info ===== --}}
                    <div class="hm-pd-info">
                        <div class="hm-pd-top">
                            @if ($pd->brand != null)
                                <a href="{{ route('products.brand', $pd->brand->slug) }}" class="hm-pd-brand">{{ $pd->brand->getTranslation('name') }}</a>
                            @endif
                            <span class="hm-pd-rating">
                                <span class="rating">{{ renderStarRating($pd->rating) }}</span>
                                <span>({{ $pd->reviews->count() }} {{ translate('reviews') }})</span>
                            </span>
                            <span class="hm-pd-views"><i class="las la-eye"></i> {{ number_format((int) $pd->product_view_count) }} {{ translate('views') }}</span>
                        </div>

                        <h1 class="hm-pd-title">{{ $pd->getTranslation('name') }}</h1>

                        @if ($pd->wholesale_product)
                            <table class="hm-pd-whole">
                                <thead>
                                    <tr>
                                        <th>{{ translate('Min Qty') }}</th>
                                        <th>{{ translate('Max Qty') }}</th>
                                        <th>{{ translate('Unit Price') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pd->stocks->first()->wholesalePrices as $wholesalePrice)
                                        <tr>
                                            <td>{{ $wholesalePrice->min_qty }}</td>
                                            <td>{{ $wholesalePrice->max_qty }}</td>
                                            <td>{{ single_price($wholesalePrice->price) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="hm-pd-price">
                                <span class="hm-pd-now">{{ $pd_now }}</span>
                                @if ($pd->unit != null)
                                    <span class="hm-pd-unit">/ {{ $pd->getTranslation('unit') }}</span>
                                @endif
                                @if ($pd_has_discount)
                                    <del class="hm-pd-was">{{ $pd_was }}</del>
                                    @if ($pd_discount > 0)
                                        <span class="hm-pd-save">{{ translate('Save') }} {{ $pd_discount }}%</span>
                                    @endif
                                @endif
                            </div>
                        @endif

                        <div class="hm-pd-facts">
                            <span class="hm-pd-chip hm-pd-stock {{ $pd_in_stock ? 'in' : 'out' }}">
                                <span class="hm-pd-dot"></span>{{ $pd_in_stock ? translate('In Stock') : translate('Out of Stock') }}
                            </span>
                            @if ($pd->weight && $pd->unit != null)
                                <span class="hm-pd-chip">{{ translate('Size') }}: <b>{{ (float) $pd->weight }} {{ $pd->getTranslation('unit') }}</b></span>
                            @endif
                            @if ($pd->est_shipping_days)
                                <span class="hm-pd-chip"><i class="las la-truck"></i> {{ $pd->est_shipping_days }} {{ translate('Days') }}</span>
                            @endif
                            @if (addon_is_activated('club_point') && $pd->earn_point > 0)
                                <span class="hm-pd-chip">{{ translate('Club Point') }}: <b>{{ $pd->earn_point }}</b></span>
                            @endif
                        </div>

                        <hr class="hm-pd-sep">

                        <form id="option-choice-form">
                            @csrf
                            <input type="hidden" name="id" value="{{ $pd->id }}">

                            @if ($pd->choice_options != null)
                                @foreach (json_decode($pd->choice_options) as $key => $choice)
                                    <div class="hm-pd-opt">
                                        <div class="hm-pd-label">{{ \App\Models\Attribute::find($choice->attribute_id)->getTranslation('name') }}</div>
                                        <div class="aiz-radio-inline">
                                            @foreach ($choice->values as $k2 => $value)
                                                <label class="aiz-megabox">
                                                    <input type="radio" name="attribute_id_{{ $choice->attribute_id }}"
                                                        value="{{ $value }}" @if ($k2 == 0) checked @endif>
                                                    <span class="aiz-megabox-elem d-flex align-items-center justify-content-center">{{ $value }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            @endif

                            @if (count(json_decode($pd->colors)) > 0)
                                <div class="hm-pd-opt">
                                    <div class="hm-pd-label">{{ translate('Color') }}</div>
                                    <div class="aiz-radio-inline">
                                        @foreach (json_decode($pd->colors) as $k3 => $color)
                                            <label class="aiz-megabox hm-pd-swatch" data-toggle="tooltip"
                                                data-title="{{ \App\Models\Color::where('code', $color)->first()->name }}">
                                                <input type="radio" name="color"
                                                    value="{{ \App\Models\Color::where('code', $color)->first()->name }}"
                                                    @if ($k3 == 0) checked @endif>
                                                <span class="aiz-megabox-elem d-flex align-items-center justify-content-center">
                                                    <span class="hm-pd-swatch-dot" style="background: {{ $color }};"></span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="hm-pd-opt">
                                <div class="hm-pd-label">{{ translate('Quantity') }}</div>
                                <div class="hm-pd-qtyrow">
                                    <div class="aiz-plus-minus">
                                        <button class="btn btn-icon" type="button" data-type="minus" data-field="quantity" disabled>
                                            <i class="las la-minus"></i>
                                        </button>
                                        <input type="number" name="quantity" class="input-number" placeholder="1"
                                            value="{{ $pd->min_qty }}" min="{{ $pd->min_qty }}" max="10" lang="en">
                                        <button class="btn btn-icon" type="button" data-type="plus" data-field="quantity">
                                            <i class="las la-plus"></i>
                                        </button>
                                    </div>
                                    <div class="hm-pd-avail">
                                        @if ($pd->stock_visibility_state == 'quantity')
                                            <span id="available-quantity">{{ $pd_qty }}</span> {{ translate('available') }}
                                        @elseif($pd->stock_visibility_state == 'text' && $pd_qty >= 1)
                                            <span id="available-quantity">{{ translate('In Stock') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="hm-pd-total d-none" id="chosen_price_div">
                                <span class="lbl">{{ translate('Total Price') }}</span>
                                <strong id="chosen_price"></strong>
                            </div>
                        </form>

                        <div class="hm-pd-actions">
                            @if (!$pd_in_stock)
                                {{-- Out of stock: button rendered below --}}
                            @elseif ($pd->external_link != null)
                                <a type="button" class="hm-pd-btn hm-pd-buy buy-now" href="{{ $pd->external_link }}">
                                    <i class="la la-share"></i> {{ translate($pd->external_link_btn) }}
                                </a>
                            @else
                                <button type="button" class="hm-pd-btn hm-pd-cart add-to-cart" onclick="addToCart()">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                    {{ translate('Add to Cart') }}
                                </button>
                                <button type="button" class="hm-pd-btn hm-pd-buy buy-now" onclick="buyNow()">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                    {{ translate('Buy Now') }}
                                </button>
                            @endif
                            <button type="button" class="hm-pd-btn hm-pd-out out-of-stock {{ $pd_in_stock ? 'd-none' : '' }}" disabled>
                                <i class="la la-cart-arrow-down"></i> {{ translate('Out of Stock') }}
                            </button>
                        </div>

                        <div class="hm-pd-sub">
                            <button type="button" class="btn" onclick="addToWishList({{ $pd->id }})">
                                <i class="las la-heart"></i> {{ translate('Add to wishlist') }}
                            </button>
                            <button type="button" class="btn" onclick="addToCompare({{ $pd->id }})">
                                <i class="las la-sync"></i> {{ translate('Add to compare') }}
                            </button>
                            @if (Auth::check() && addon_is_activated('affiliate_system') && (\App\Models\AffiliateOption::where('type', 'product_sharing')->first()->status || \App\Models\AffiliateOption::where('type', 'category_wise_affiliate')->first()->status) && Auth::user()->affiliate_user != null && Auth::user()->affiliate_user->status)
                                @php
                                    if (Auth::user()->referral_code == null) {
                                        Auth::user()->referral_code = substr(Auth::user()->id . Str::random(10), 0, 10);
                                        Auth::user()->save();
                                    }
                                    $referral_code = Auth::user()->referral_code;
                                    $referral_code_url = URL::to('/product') . '/' . $pd->slug . "?product_referral_code=$referral_code";
                                @endphp
                                <button type="button" id="ref-cpurl-btn" class="btn"
                                    data-attrcpy="{{ translate('Copied') }}" onclick="CopyToClipboard(this)"
                                    data-url="{{ $referral_code_url }}"><i class="las la-link"></i> {{ translate('Copy the Promote Link') }}</button>
                            @endif
                        </div>

                        <div class="hm-pd-share">
                            <span class="lbl">{{ translate('Share') }}</span>
                            <div class="aiz-share"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-4 hm-pd">
        <div class="container">
            {{-- Description / Video / Downloads / Reviews --}}
            <div class="hm-pd-panel">
                <div class="nav hm-pd-tabs aiz-nav-tabs">
                    <a href="#tab_default_1" data-toggle="tab" class="text-reset active show">{{ translate('Description') }}</a>
                    @if ($detailedProduct->video_link != null)
                        <a href="#tab_default_2" data-toggle="tab" class="text-reset">{{ translate('Video') }}</a>
                    @endif
                    @if ($detailedProduct->pdf != null)
                        <a href="#tab_default_3" data-toggle="tab" class="text-reset">{{ translate('Downloads') }}</a>
                    @endif
                    <a href="#tab_default_4" data-toggle="tab" class="text-reset">{{ translate('Reviews') }}</a>
                </div>

                <div class="tab-content pt-0">
                    <div class="tab-pane fade active show" id="tab_default_1">
                        <div class="p-4">
                            <div class="hm-pd-desc" id="hm-pd-desc">
                                <div class="hm-pd-desc-body">
                                    <div class="mw-100 text-left aiz-editor-data">
                                        <?php echo $detailedProduct->getTranslation('description'); ?>
                                    </div>
                                </div>
                                <button type="button" class="hm-pd-descmore" onclick="hmToggleDesc(this)">
                                    <span class="hm-pd-descmore-text">{{ translate('View more') }}</span>
                                    <i class="las la-angle-down"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab_default_2">
                        <div class="p-4">
                            <div class="embed-responsive embed-responsive-16by9">
                                @if ($detailedProduct->video_provider == 'youtube' && isset(explode('=', $detailedProduct->video_link)[1]))
                                    <iframe class="embed-responsive-item"
                                        src="https://www.youtube.com/embed/{{ get_url_params($detailedProduct->video_link, 'v') }}"></iframe>
                                @elseif ($detailedProduct->video_provider == 'dailymotion' && isset(explode('video/', $detailedProduct->video_link)[1]))
                                    <iframe class="embed-responsive-item"
                                        src="https://www.dailymotion.com/embed/video/{{ explode('video/', $detailedProduct->video_link)[1] }}"></iframe>
                                @elseif ($detailedProduct->video_provider == 'vimeo' && isset(explode('vimeo.com/', $detailedProduct->video_link)[1]))
                                    <iframe src="https://player.vimeo.com/video/{{ explode('vimeo.com/', $detailedProduct->video_link)[1] }}"
                                        width="500" height="281" frameborder="0" webkitallowfullscreen mozallowfullscreen
                                        allowfullscreen></iframe>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tab_default_3">
                        <div class="p-4 text-center">
                            <a href="{{ uploaded_asset($detailedProduct->pdf) }}" class="btn btn-primary">{{ translate('Download') }}</a>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tab_default_4">
                        <div class="p-4">
                            @php
                                $pd_reviews = $detailedProduct->reviews->filter(fn ($r) => $r->user != null)->values();
                                $pd_rev_count = $pd_reviews->count();
                                $pd_rev_avg = $pd_rev_count ? $pd_reviews->avg('rating') : 0;
                            @endphp
                            @if ($pd_rev_count > 0)
                                <div class="hm-pd-rev-summary">
                                    <div class="hm-pd-rev-score">
                                        <span class="num">{{ number_format($pd_rev_avg, 1) }}</span>
                                        <span class="stars">{{ renderStarRating($pd_rev_avg) }}</span>
                                        <span class="count">{{ $pd_rev_count }} {{ translate('reviews') }}</span>
                                    </div>
                                </div>
                                @foreach ($pd_reviews as $review)
                                    <div class="hm-pd-review">
                                        <span class="avatar">
                                            <img class="lazyload"
                                                src="{{ static_asset('assets/img/placeholder.jpg') }}"
                                                onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';"
                                                @if ($review->user->avatar_original != null) data-src="{{ uploaded_asset($review->user->avatar_original) }}"
                                                @else data-src="{{ static_asset('assets/img/placeholder.jpg') }}" @endif>
                                        </span>
                                        <div class="flex-grow-1 text-left">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <div class="rev-name">{{ $review->user->name }}</div>
                                                    <div class="rev-date">{{ date('d M Y', strtotime($review->created_at)) }}</div>
                                                </div>
                                                <span class="rating">
                                                    @for ($i = 0; $i < $review->rating; $i++)
                                                        <i class="las la-star active"></i>
                                                    @endfor
                                                    @for ($i = 0; $i < 5 - $review->rating; $i++)
                                                        <i class="las la-star"></i>
                                                    @endfor
                                                </span>
                                            </div>
                                            <p class="rev-text">{{ $review->comment }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="hm-pd-rev-empty">
                                    <i class="las la-comment-dots"></i>
                                    <p>{{ translate('There have been no reviews for this product yet.') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Related products --}}
            @php
                $pd_related = filter_products(\App\Models\Product::where('category_id', $detailedProduct->category_id)->where('id', '!=', $detailedProduct->id))->with('stocks')->limit(10)->get();
            @endphp
            @if ($pd_related->count() > 0)
                <h2 class="hm-pd-sechead mb-3">{{ translate('Related products') }}</h2>
                <div class="aiz-carousel gutters-5 half-outside-arrow mb-2" data-items="5" data-xl-items="5"
                    data-lg-items="4" data-md-items="3" data-sm-items="2" data-xs-items="2" data-arrows='false'
                    data-infinite='true'>
                    @foreach ($pd_related as $key => $related_product)
                        <div class="carousel-box">
                            @include('frontend.partials.product_box_1', ['product' => $related_product])
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Product Query --}}
            @if (get_setting('product_query_activation') == 1)
                <div class="hm-pd-panel mt-3">
                    <div class="border-bottom p-3">
                        <h3 class="fs-18 fw-600 mb-0">
                            <span>{{ translate(' Product Queries ') }} ({{ $total_query }})</span>
                        </h3>
                    </div>
                    @guest
                        <p class="fs-14 fw-400 mb-0 p-3"><a href="{{ route('user.login') }}">{{ translate('Login') }}</a> {{ translate('or') }}
                            <a class="mr-1" href="{{ route('user.registration') }}">{{ translate('Register ') }}</a>{{ translate(' to submit your questions to seller') }}
                        </p>
                    @endguest
                    @auth
                        <div class="query form p-3">
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <form action="{{ route('product-queries.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="product" value="{{ $detailedProduct->id }}">
                                <div class="form-group">
                                    <textarea class="form-control" rows="3" cols="40" name="question"
                                        placeholder="{{ translate('Write your question here...') }}" style="resize: none;"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">{{ translate('Submit') }}</button>
                            </form>
                        </div>
                        @php
                            $own_product_queries = Auth::user()->product_queries->where('product_id', $detailedProduct->id);
                        @endphp
                        @if ($own_product_queries->count() > 0)
                            <div class="question-area my-4 mb-0 ml-3">
                                <div class="border-bottom py-3">
                                    <h3 class="fs-18 fw-600 mb-0">
                                        <span class="mr-4">{{ translate('My Questions') }}</span>
                                    </h3>
                                </div>
                                @foreach ($own_product_queries as $product_query)
                                    <div class="produc-queries border-bottom">
                                        <div class="query d-flex my-4">
                                            <span class="mt-1"><i class="las la-question-circle la-2x text-primary"></i></span>
                                            <div class="ml-3">
                                                <div class="fs-14">{{ strip_tags($product_query->question) }}</div>
                                                <span class="text-secondary">{{ $product_query->user->name }} </span>
                                            </div>
                                        </div>
                                        <div class="answer d-flex my-4">
                                            <span class="mt-1"><i class="las la-comment-dots la-2x text-warning"></i></span>
                                            <div class="ml-3">
                                                <div class="fs-14">
                                                    {{ strip_tags($product_query->reply ? $product_query->reply : translate('Seller did not respond yet')) }}
                                                </div>
                                                <span class="text-secondary">{{ $product_query->product->user->name }} </span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endauth

                    <div class="pagination-area my-4 mb-0 ml-3">
                        @include('frontend.partials.product_query_pagination')
                    </div>
                </div>
            @endif
            {{-- End of Product Query --}}
        </div>
    </section>

@endsection

@section('modal')
    <div class="modal fade" id="chat_modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-zoom product-modal" id="modal-size" role="document">
            <div class="modal-content position-relative">
                <div class="modal-header">
                    <h5 class="modal-title fw-600 h5">{{ translate('Any query about this product') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form class="" action="{{ route('conversations.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $detailedProduct->id }}">
                    <div class="modal-body gry-bg px-3 pt-3">
                        <div class="form-group">
                            <input type="text" class="form-control mb-3" name="title"
                                value="{{ $detailedProduct->name }}" placeholder="{{ translate('Product Name') }}"
                                required>
                        </div>
                        <div class="form-group">
                            <textarea class="form-control" rows="8" name="message" required
                                placeholder="{{ translate('Your Question') }}">{{ route('product', $detailedProduct->slug) }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary fw-600 "
                            data-dismiss="modal">{{ translate('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary fw-600 ">{{ translate('Send') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="login_modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-zoom" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-600">{{ translate('Login') }}</h6>
                    <button type="button" class="close" data-dismiss="modal">
                        <span aria-hidden="true"></span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="p-3">
                        <form class="form-default" role="form" action="{{ route('cart.login.submit') }}"
                            method="POST">
                            @csrf
                            <div class="form-group">
                                @if (addon_is_activated('otp_system'))
                                    <input type="text"
                                        class="form-control h-auto form-control-lg {{ $errors->has('email') ? ' is-invalid' : '' }}"
                                        value="{{ old('email') }}" placeholder="{{ translate('Email Or Phone') }}"
                                        name="email" id="email">
                                @else
                                    <input type="email"
                                        class="form-control h-auto form-control-lg {{ $errors->has('email') ? ' is-invalid' : '' }}"
                                        value="{{ old('email') }}" placeholder="{{ translate('Email') }}"
                                        name="email">
                                @endif
                                @if (addon_is_activated('otp_system'))
                                    <span class="opacity-60">{{ translate('Use country code before number') }}</span>
                                @endif
                            </div>

                            <div class="form-group">
                                <input type="password" name="password" class="form-control h-auto form-control-lg"
                                    placeholder="{{ translate('Password') }}">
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

                        <div class="text-center mb-3">
                            <p class="text-muted mb-0">{{ translate('Dont have an account?') }}</p>
                            <a href="{{ route('user.registration') }}">{{ translate('Register Now') }}</a>
                        </div>
                        @if (get_setting('google_login') == 1 || get_setting('facebook_login') == 1 || get_setting('twitter_login') == 1)
                            <div class="separator mb-3">
                                <span class="bg-white px-3 opacity-60">{{ translate('Or Login With') }}</span>
                            </div>
                            <ul class="list-inline social colored text-center mb-5">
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
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        $(document).ready(function() {
            getVariantPrice();
            hmInitDescToggle();
        });

        // Show the "View more" button only when the description actually overflows the collapsed height
        function hmInitDescToggle() {
            var box = document.getElementById('hm-pd-desc');
            if (!box) return;
            var body = box.querySelector('.hm-pd-desc-body');
            var check = function () {
                if (body.scrollHeight > 230) {
                    box.classList.add('can-expand');
                }
            };
            check();
            // re-check after images/fonts in the description finish loading
            $(window).on('load', check);
            setTimeout(check, 1200);
        }

        function hmToggleDesc(btn) {
            var box = btn.closest('.hm-pd-desc');
            box.classList.toggle('is-open');
            var txt = btn.querySelector('.hm-pd-descmore-text');
            if (txt) {
                txt.textContent = box.classList.contains('is-open') ?
                    '{{ translate('View less') }}' : '{{ translate('View more') }}';
            }
        }

        function CopyToClipboard(e) {
            var url = $(e).data('url');
            var $temp = $("<input>");
            $("body").append($temp);
            $temp.val(url).select();
            try {
                document.execCommand("copy");
                AIZ.plugins.notify('success', '{{ translate('Link copied to clipboard') }}');
            } catch (err) {
                AIZ.plugins.notify('danger', '{{ translate('Oops, unable to copy') }}');
            }
            $temp.remove();
        }

        function show_chat_modal() {
            @if (Auth::check())
                $('#chat_modal').modal('show');
            @else
                $('#login_modal').modal('show');
            @endif
        }

        // Pagination using ajax
        $(window).on('hashchange', function() {
            if (window.location.hash) {
                var page = window.location.hash.replace('#', '');
                if (page == Number.NaN || page <= 0) {
                    return false;
                } else {
                    getQuestions(page);
                }
            }
        });

        $(document).ready(function() {
            $(document).on('click', '.pagination a', function(e) {
                getQuestions($(this).attr('href').split('page=')[1]);
                e.preventDefault();
            });
        });

        function getQuestions(page) {
            $.ajax({
                url: '?page=' + page,
                dataType: 'json',
            }).done(function(data) {
                $('.pagination-area').html(data);
                location.hash = page;
            }).fail(function() {
                alert('Something went worng! Questions could not be loaded.');
            });
        }


    @php
        $ga_price_raw = (double) trim(explode('-', home_discounted_price($detailedProduct, false))[0]);
        $ga_price = round(convert_price($ga_price_raw), 2);
        $ga_currency = Session::has('currency_code') ? Session::get('currency_code') : get_system_default_currency()->code;
        $ga_category = optional($detailedProduct->category)->getTranslation('name') ?? '';
        $ga_variant = optional($detailedProduct->stocks->first())->variant ?? '';
        $ga_quantity = max(1, (int) $detailedProduct->min_qty);
        $ga_short_description = Str::limit(strip_tags($detailedProduct->meta_description ?? ''), 150);
    @endphp

    window.dataLayer = window.dataLayer || [];
    dataLayer.push({
        event: "view_item",
        ecommerce: {
            currency: @json($ga_currency),
            value: {{ $ga_price }},
            items: [{
                item_id: @json((string) $detailedProduct->id),
                item_name: @json($detailedProduct->getTranslation('name')),
                item_category: @json($ga_category),
                price: {{ $ga_price }},
                quantity: {{ $ga_quantity }},
                variant: @json($ga_variant),
                short_description: @json($ga_short_description)
            }]
        }
    });
</script>
@endsection
