@extends('frontend.layouts.app')

@if (isset($category_id))
    @php
        $meta_title = \App\Models\Category::find($category_id)->meta_title;
        $meta_description = \App\Models\Category::find($category_id)->meta_description;
    @endphp
@elseif (isset($brand_id))
    @php
        $meta_title = \App\Models\Brand::find($brand_id)->meta_title;
        $meta_description = \App\Models\Brand::find($brand_id)->meta_description;
    @endphp
@else
    @php
        $meta_title         = get_setting('meta_title');
        $meta_description   = get_setting('meta_description');
    @endphp
@endif

@section('meta_title'){{ $meta_title }}@stop
@section('meta_description'){{ $meta_description }}@stop

@section('meta')
    <meta itemprop="name" content="{{ $meta_title }}">
    <meta itemprop="description" content="{{ $meta_description }}">
    <meta name="twitter:title" content="{{ $meta_title }}">
    <meta name="twitter:description" content="{{ $meta_description }}">
    <meta property="og:title" content="{{ $meta_title }}" />
    <meta property="og:description" content="{{ $meta_description }}" />
@endsection

@section('content')

    <style>
        .hm-cat{ --hc-ink:#241f24; --hc-muted:#8b8389; --hc-line:rgba(31,26,30,.08); --hc-soft:#f6f5f7;
            --hc-primary:var(--primary,#df1f8f); background:#faf9fa; }
        .hm-cat{ padding:22px 0 52px; }

        /* breadcrumb */
        .hm-cat .breadcrumb{ font-size:12.5px; margin-bottom:10px; }
        .hm-cat .breadcrumb a{ color:var(--hc-muted); }
        .hm-cat .breadcrumb .text-dark a{ color:var(--hc-ink); }

        /* header */
        .hm-cat-title{ font-size:23px; font-weight:800; color:var(--hc-ink); margin:0 0 4px; line-height:1.2; }
        .hm-cat-count{ font-size:13px; color:var(--hc-muted); font-weight:600; }
        .hm-cat-clear{ color:var(--hc-primary); font-weight:700; text-decoration:none; }
        .hm-cat-clear:hover{ text-decoration:underline; }

        /* toolbar card */
        .hm-cat-toolbar{ background:#fff; border:1px solid var(--hc-line); border-radius:16px; padding:14px 16px;
            box-shadow:0 1px 2px rgba(31,26,30,.04),0 10px 26px rgba(31,26,30,.04); margin-bottom:18px; }
        .hm-cat-toolbar label{ font-size:11px; text-transform:uppercase; letter-spacing:.4px; color:var(--hc-muted)!important;
            font-weight:700; opacity:1!important; margin-bottom:3px; }
        .hm-cat select.form-control-sm{ border-radius:10px; border:1px solid var(--hc-line); height:38px; font-weight:600; color:var(--hc-ink); }
        .hm-cat .bootstrap-select>.dropdown-toggle{ border-radius:10px!important; border:1px solid var(--hc-line)!important; height:38px; }

        /* filter sidebar cards */
        .hm-cat .collapse-sidebar > .bg-white{ border:1px solid var(--hc-line)!important;
            box-shadow:0 1px 2px rgba(31,26,30,.04),0 10px 26px rgba(31,26,30,.04)!important; border-radius:16px!important; overflow:hidden; }
        .hm-cat .collapse-sidebar > .bg-white > .border-bottom{ border-bottom:1px solid var(--hc-line)!important; padding:13px 16px!important; }
        .hm-cat .collapse-sidebar .fs-15{ font-size:13.5px!important; }
        .hm-cat .collapse-sidebar .filter-section,
        .hm-cat .collapse-sidebar .fw-600{ color:var(--hc-ink)!important; }
        .hm-cat .collapse-sidebar .dropdown-toggle::after{ color:var(--hc-muted); }
        .hm-cat .collapse-sidebar ul li a{ font-size:13.5px; color:var(--hc-ink)!important; transition:color .15s; display:inline-block; }
        .hm-cat .collapse-sidebar ul li a:hover{ color:var(--hc-primary)!important; }

        /* category menu */
        .hm-catnav{ display:flex; flex-direction:column; gap:2px; }
        .hm-catnav-item{ display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 12px;
            border-radius:10px; font-size:13.5px; font-weight:600; color:var(--hc-ink)!important; text-decoration:none; transition:.18s; }
        .hm-catnav-item i{ font-size:12px; color:var(--hc-muted); transition:.18s; }
        .hm-catnav-item:hover{ background:var(--hc-soft); color:var(--hc-primary)!important; }
        .hm-catnav-item:hover i{ color:var(--hc-primary); transform:translateX(3px); }
        .hm-catnav-name{ flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .hm-catnav-meta{ display:inline-flex; align-items:center; gap:7px; flex-shrink:0; }
        .hm-catnav-badge{ min-width:22px; height:20px; padding:0 7px; border-radius:999px; background:var(--hc-soft);
            color:var(--hc-muted); font-size:11px; font-weight:700; display:inline-flex; align-items:center; justify-content:center;
            line-height:1; transition:.18s; }
        .hm-catnav-item:hover .hm-catnav-badge{ background:rgba(223,31,143,.12); color:var(--hc-primary); }
        .hm-catnav-badge-on{ background:rgba(255,255,255,.25); color:#fff; }
        .hm-catnav-back{ display:flex; align-items:center; gap:7px; padding:7px 12px; border-radius:10px; font-size:12.5px;
            font-weight:700; color:var(--hc-muted)!important; text-decoration:none; transition:.18s; }
        .hm-catnav-back i{ font-size:12px; }
        .hm-catnav-back:hover{ color:var(--hc-primary)!important; background:var(--hc-soft); }
        .hm-catnav-current{ display:flex; align-items:center; gap:8px; margin:6px 0; padding:11px 12px; border-radius:12px;
            font-size:13.5px; font-weight:800; color:#fff; background:linear-gradient(135deg,#f04aa9,var(--hc-primary));
            box-shadow:0 6px 16px rgba(223,31,143,.28); }
        .hm-catnav-current i{ font-size:15px; }
        .hm-catnav-sublabel{ font-size:10.5px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; color:var(--hc-muted);
            margin:10px 4px 4px; }
        .hm-catnav-sub{ display:flex; flex-direction:column; gap:2px; margin-left:6px; padding-left:10px; border-left:2px solid var(--hc-line); }

        /* price slider — matches reference design */
        .hm-pr{ --hp:var(--primary,#df1f8f); --hp-dark:var(--hov-primary,#c0137a); --hp-soft:rgba(223,31,143,.10); }
        .hm-pr-head{ display:flex; align-items:center; justify-content:space-between; }
        .hm-pr-head span:first-child{ font-size:15px; font-weight:800; color:#3a3540; }
        .hm-pr-tag{ font-size:11px!important; font-weight:700; color:var(--hp)!important; background:var(--hp-soft);
            padding:4px 11px; border-radius:999px; }
        /* AIZ's .aiz-range-slider is display:flex, which squeezes the empty slider div to 0 width
           (so the handles stack at the left edge and can't be dragged). Force a vertical stack. */
        .hm-cat .aiz-range-slider.hm-price{ display:block; width:100%; }
        .hm-price #input-slider-range{ display:block; width:auto; margin:16px 9px 8px; }
        .hm-cat .noUi-target{ background:#e9eaf1; border:0; box-shadow:none; border-radius:999px; }
        .hm-cat .noUi-horizontal{ height:6px; }
        .hm-cat .noUi-connect{ background:var(--hp)!important; }
        .hm-cat .noUi-horizontal .noUi-handle{ width:20px; height:20px; right:-10px; top:-7px; border:1px solid #d7d8e6;
            border-radius:7px; background:#fff; box-shadow:0 2px 5px rgba(31,26,40,.18); cursor:grab; }
        .hm-cat .noUi-handle:before, .hm-cat .noUi-handle:after{ display:none; }
        .hm-cat .noUi-handle:active{ cursor:grabbing; }
        .hm-pr-display{ margin-top:18px; padding:11px 14px; border:1px solid #e4e5ee; border-radius:10px; background:#fff;
            text-align:center; font-size:15px; font-weight:800; color:#3a3540; }
        .hm-pr-display .range-slider-value{ display:inline; color:inherit!important; background:none!important; padding:0!important; }
        .hm-pr-dash{ margin:0 6px; color:#9a97a8; font-weight:600; }
        .hm-pr-btns{ display:flex; gap:10px; margin-top:14px; }
        .hm-pr-apply{ flex:1.5; height:44px; border:0; border-radius:10px; font-weight:700; font-size:14px; color:#fff; cursor:pointer;
            background:var(--hp); transition:.2s; }
        .hm-pr-apply:hover{ background:var(--hp-dark); }
        .hm-pr-reset{ flex:1; height:44px; border:1.5px solid var(--hp); border-radius:10px; font-weight:700; font-size:14px;
            color:var(--hp); background:#fff; cursor:pointer; transition:.2s; }
        .hm-pr-reset:hover{ background:var(--hp-soft); }

        /* checkbox / color filters */
        .hm-cat .aiz-checkbox span:last-child{ font-size:13.5px; color:var(--hc-ink); }
        .hm-cat .aiz-checkbox input:checked ~ .aiz-square-check{ background:var(--hc-primary); border-color:var(--hc-primary); }
        .hm-cat .aiz-megabox input:checked ~ .aiz-megabox-elem{ border-color:var(--hc-primary); box-shadow:0 0 0 2px rgba(223,31,143,.25); }

        /* mobile filter drawer header */
        .hm-cat .collapse-sidebar .d-xl-none h3{ color:var(--hc-ink); }

        /* pagination */
        .hm-cat .pagination .page-link{ border:1px solid var(--hc-line); color:var(--hc-ink); border-radius:10px!important;
            margin:0 3px; min-width:38px; text-align:center; font-weight:600; }
        .hm-cat .pagination .page-item.active .page-link{ background:var(--hc-primary); border-color:var(--hc-primary); color:#fff; }
        .hm-cat .pagination .page-link:hover{ border-color:var(--hc-primary); color:var(--hc-primary); }
        .hm-cat .pagination .page-item.active .page-link:hover{ color:#fff; }

        @media (min-width:1200px){ .hm-cat .collapse-sidebar{ position:sticky; top:88px; } }

        /* ---- modern mobile filter drawer (below xl) ---- */
        @media (max-width:1199.98px){
            /* panel sizes to its content (no big empty gap); long lists scroll, capped at viewport */
            .hm-cat .collapse-sidebar{ display:flex; flex-direction:column; height:auto!important; max-height:100vh;
                background:var(--hc-soft); padding:0; }
            /* sticky header */
            .hm-cat .hm-filter-head{ position:sticky; top:0; z-index:6; background:#fff; padding:15px 16px;
                border-bottom:1px solid var(--hc-line); }
            .hm-cat .hm-filter-title{ font-size:17px; font-weight:800; color:var(--hc-ink); }
            .hm-cat .hm-filter-clear{ font-size:12.5px; font-weight:700; color:var(--hc-primary)!important; margin-left:12px; }
            .hm-cat .hm-filter-close{ width:36px; height:36px; border-radius:50%; background:var(--hc-soft);
                display:inline-flex; align-items:center; justify-content:center; color:var(--hc-ink)!important; }
            .hm-cat .hm-filter-close i{ font-size:20px; }
            /* grouped cards */
            .hm-cat .collapse-sidebar > .bg-white{ margin:12px 12px 0!important; border-radius:14px!important;
                box-shadow:0 1px 4px rgba(31,26,40,.05)!important; }
            /* sticky bottom action bar */
            .hm-cat .hm-filter-foot{ position:sticky; bottom:0; margin-top:10px; padding:12px 16px calc(12px + env(safe-area-inset-bottom));
                background:#fff; border-top:1px solid var(--hc-line); box-shadow:0 -4px 16px rgba(31,26,40,.08); z-index:6; }
            .hm-cat .hm-filter-show{ width:100%; height:50px; border:0; border-radius:12px; font-size:15px; font-weight:800;
                color:#fff; background:var(--hc-primary); cursor:pointer; transition:.2s; }
            .hm-cat .hm-filter-show:active{ transform:translateY(1px); background:var(--hov-primary,#c0137a); }
        }

        /* ---- simple mobile toolbar ---- */
        @media (max-width:991px){
            .hm-cat-toolbar{ padding:14px; border-radius:14px; }
            .hm-cat-title{ font-size:19px; margin-bottom:2px; }
            .hm-cat-count{ font-size:12px; }
            .hm-cat-toolbar label{ font-size:10px; margin-bottom:3px!important; }
            /* neat bordered filter button instead of a bare funnel */
            .hm-filter-btn{ width:42px; height:42px; border:1px solid var(--hc-line)!important; border-radius:11px;
                display:inline-flex!important; align-items:center; justify-content:center; color:var(--hc-ink)!important;
                background:#fff; }
            .hm-filter-btn i{ font-size:19px; }
            .hm-filter-btn:active{ background:var(--hc-soft); }
        }
    </style>

    @php
        $hm_has_filters = request()->hasAny(['sort_by', 'min_price', 'max_price', 'color', 'brand', 'selected_attribute_values']);
    @endphp

    <section class="mb-4 hm-cat">
        <div class="container sm-px-0">
            <form class="" id="search-form" action="" method="GET">
                <div class="row">
                    <div class="col-xl-3">
                        <div class="aiz-filter-sidebar collapse-sidebar-wrap sidebar-xl sidebar-right z-1035">
                            <div class="overlay overlay-fixed dark c-pointer" data-toggle="class-toggle" data-target=".aiz-filter-sidebar" data-same=".filter-sidebar-thumb"></div>
                            <div class="collapse-sidebar c-scrollbar-light text-left">
                                <div class="d-flex d-xl-none justify-content-between align-items-center hm-filter-head">
                                    <div class="d-flex align-items-baseline">
                                        <h3 class="mb-0 hm-filter-title">{{ translate('Filters') }}</h3>
                                        @if ($hm_has_filters)
                                            <a href="{{ url()->current() }}" class="hm-filter-clear">{{ translate('Clear all') }}</a>
                                        @endif
                                    </div>
                                    <button type="button" class="btn p-0 hm-filter-close filter-sidebar-thumb" data-toggle="class-toggle" data-target=".aiz-filter-sidebar" aria-label="{{ translate('Close') }}">
                                        <i class="las la-times"></i>
                                    </button>
                                </div>
                                <div class="bg-white shadow-sm rounded mb-3">
                                    <div class="fs-15 fw-600 p-3 border-bottom">
                                        <a href="#collapse_1" class="dropdown-toggle filter-section text-dark" data-toggle="collapse">
                                            <i class="las la-stream mr-1"></i>{{ translate('Categories')}}
                                        </a>
                                    </div>
                                    <div class="collapse show" id="collapse_1">
                                        @php
                                            $hm_cat_count = function ($id) {
                                                $ids = \App\Utility\CategoryUtility::children_ids($id);
                                                $ids[] = $id;
                                                return \App\Models\Product::where('published', 1)->whereIn('category_id', $ids)->count();
                                            };
                                        @endphp
                                        <div class="hm-catnav p-2">
                                            @if (!isset($category_id))
                                                @foreach (\App\Models\Category::where('level', 0)->get() as $category)
                                                    <a class="hm-catnav-item" href="{{ route('products.category', $category->slug) }}">
                                                        <span class="hm-catnav-name">{{ $category->getTranslation('name') }}</span>
                                                        <span class="hm-catnav-meta">
                                                            <span class="hm-catnav-badge">{{ $hm_cat_count($category->id) }}</span>
                                                            <i class="las la-angle-right"></i>
                                                        </span>
                                                    </a>
                                                @endforeach
                                            @else
                                                @php
                                                    $hm_cur = \App\Models\Category::find($category_id);
                                                    $hm_parent = \App\Models\Category::find(optional($hm_cur)->parent_id);
                                                    $hm_children = \App\Utility\CategoryUtility::get_immediate_children_ids($category_id);
                                                @endphp
                                                <a class="hm-catnav-back" href="{{ route('search') }}">
                                                    <i class="las la-angle-left"></i>{{ translate('All Categories')}}
                                                </a>
                                                @if ($hm_parent != null)
                                                    <a class="hm-catnav-back" href="{{ route('products.category', $hm_parent->slug) }}">
                                                        <i class="las la-angle-left"></i>{{ $hm_parent->getTranslation('name') }}
                                                    </a>
                                                @endif
                                                <div class="hm-catnav-current">
                                                    <i class="las la-folder-open"></i>
                                                    <span class="hm-catnav-name">{{ optional($hm_cur)->getTranslation('name') }}</span>
                                                    <span class="hm-catnav-badge hm-catnav-badge-on">{{ $hm_cat_count($category_id) }}</span>
                                                </div>
                                                @if (count($hm_children) > 0)
                                                    <div class="hm-catnav-sublabel">{{ translate('Subcategories') }}</div>
                                                    <div class="hm-catnav-sub">
                                                        @foreach ($hm_children as $key => $id)
                                                            @php $hm_child = \App\Models\Category::find($id); @endphp
                                                            @if ($hm_child)
                                                                <a class="hm-catnav-item" href="{{ route('products.category', $hm_child->slug) }}">
                                                                    <span class="hm-catnav-name">{{ $hm_child->getTranslation('name') }}</span>
                                                                    <span class="hm-catnav-meta">
                                                                        <span class="hm-catnav-badge">{{ $hm_cat_count($id) }}</span>
                                                                        <i class="las la-angle-right"></i>
                                                                    </span>
                                                                </a>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-white shadow-sm rounded mb-3 hm-pr">
                                    <div class="fs-15 fw-600 p-3 border-bottom hm-pr-head">
                                        <span>{{ translate('Price Range') }}</span>
                                        <span class="hm-pr-tag">{{ translate('Filter') }}</span>
                                    </div>
                                    <div class="p-3">
                                        <div class="aiz-range-slider hm-price">
                                            @php
                                                // Scoped bounds from the controller (fall back to catalog range if absent)
                                                $hm_slider_min = isset($slider_min) ? (int) $slider_min : (int) (\App\Models\Product::where('published', 1)->min('unit_price') ?? 0);
                                                $hm_slider_max = isset($slider_max) ? (int) $slider_max : (int) (\App\Models\Product::where('published', 1)->max('unit_price') ?? 0);
                                                if ($hm_slider_max <= $hm_slider_min) { $hm_slider_max = $hm_slider_min + 1; }
                                            @endphp
                                            <div
                                                id="input-slider-range"
                                                data-range-value-min="{{ $hm_slider_min }}"
                                                data-range-value-max="{{ $hm_slider_max }}"
                                            ></div>

                                            {{-- combined range display; the theme's noUiSlider writes the live values into these spans --}}
                                            <div class="hm-pr-display">
                                                {{ currency_symbol() }}<span class="range-slider-value value-low"
                                                    data-range-value-low="{{ isset($min_price) && $min_price != null ? (int) $min_price : $hm_slider_min }}"
                                                    id="input-slider-range-value-low"></span>
                                                <span class="hm-pr-dash">–</span>
                                                {{ currency_symbol() }}<span class="range-slider-value value-high"
                                                    data-range-value-high="{{ isset($max_price) && $max_price != null ? (int) $max_price : $hm_slider_max }}"
                                                    id="input-slider-range-value-high"></span>
                                            </div>

                                            <div class="hm-pr-btns">
                                                <button type="button" class="hm-pr-apply" id="hm-price-apply">{{ translate('Apply') }}</button>
                                                <button type="button" class="hm-pr-reset" id="hm-price-reset">{{ translate('Reset') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @foreach ($attributes as $attribute)
                                    <div class="bg-white shadow-sm rounded mb-3">
                                        <div class="fs-15 fw-600 p-3 border-bottom">
                                            <a href="#" class="dropdown-toggle text-dark filter-section collapsed" data-toggle="collapse" data-target="#collapse_{{ $attribute->name }}">
                                                {{ translate('Filter by') }} {{ $attribute->getTranslation('name') }}
                                            </a>
                                        </div>
                                        <div class="collapse" id="collapse_{{ $attribute->name }}">
                                            <div class="p-3  aiz-checkbox-list">
                                                @foreach ($attribute->attribute_values as $attribute_value)
                                                    <label class="aiz-checkbox">
                                                        <input
                                                            type="checkbox"
                                                            name="selected_attribute_values[]"
                                                            value="{{ $attribute_value->value }}" @if (in_array($attribute_value->value, $selected_attribute_values)) checked @endif
                                                            onchange="filter()"
                                                        >
                                                        <span class="aiz-square-check"></span>
                                                        <span>{{ $attribute_value->value }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                @if (get_setting('color_filter_activation'))
                                    <div class="bg-white shadow-sm rounded mb-3">
                                        <div class="fs-15 fw-600 p-3 border-bottom">
                                            <a href="#" class="dropdown-toggle text-dark filter-section collapsed" data-toggle="collapse" data-target="#collapse_color">
                                                {{ translate('Filter by color')}}
                                            </a>
                                        </div>
                                        <div class="collapse" id="collapse_color">
                                            <div class="p-3 aiz-radio-inline">
                                                @foreach ($colors as $key => $color)
                                                <label class="aiz-megabox pl-0 mr-2" data-toggle="tooltip" data-title="{{ $color->name }}">
                                                    <input
                                                        type="radio"
                                                        name="color"
                                                        value="{{ $color->code }}"
                                                        onchange="filter()"
                                                        @if(isset($selected_color) && $selected_color == $color->code) checked @endif
                                                    >
                                                    <span class="aiz-megabox-elem rounded d-flex align-items-center justify-content-center p-1 mb-2">
                                                        <span class="size-30px d-inline-block rounded" style="background: {{ $color->code }};"></span>
                                                    </span>
                                                </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="hm-filter-foot d-xl-none">
                                    <button type="button" class="hm-filter-show filter-sidebar-thumb" data-toggle="class-toggle" data-target=".aiz-filter-sidebar">
                                        {{ translate('Show') }} {{ $products->total() }} {{ translate('results') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-9">

                        <ul class="breadcrumb bg-transparent p-0">
                            <li class="breadcrumb-item opacity-50">
                                <a class="text-reset" href="{{ route('home') }}">{{ translate('Home')}}</a>
                            </li>
                            @if(!isset($category_id))
                                <li class="breadcrumb-item fw-600  text-dark">
                                    <a class="text-reset" href="{{ route('search') }}">"{{ translate('All Categories')}}"</a>
                                </li>
                            @else
                                <li class="breadcrumb-item opacity-50">
                                    <a class="text-reset" href="{{ route('search') }}">{{ translate('All Categories')}}</a>
                                </li>
                            @endif
                            @if(isset($category_id))
                                <li class="text-dark fw-600 breadcrumb-item">
                                    <a class="text-reset" href="{{ route('products.category', \App\Models\Category::find($category_id)->slug) }}">"{{ \App\Models\Category::find($category_id)->getTranslation('name') }}"</a>
                                </li>
                            @endif
                        </ul>

                        <div class="text-left hm-cat-toolbar">
                            <div class="row gutters-5 flex-wrap align-items-center">
                                <div class="col-lg col-10">
                                    <h1 class="hm-cat-title">
                                        @if(isset($category_id))
                                            {{ \App\Models\Category::find($category_id)->getTranslation('name') }}
                                        @elseif(isset($query))
                                            {{ translate('Search result for ') }}"{{ $query }}"
                                        @else
                                            {{ translate('All Products') }}
                                        @endif
                                    </h1>
                                    <div class="hm-cat-count">
                                        {{ $products->total() }} {{ translate('products found') }}
                                        @if ($hm_has_filters)
                                            &nbsp;·&nbsp;<a href="{{ url()->current() }}" class="hm-cat-clear"><i class="las la-times"></i> {{ translate('Clear filters') }}</a>
                                        @endif
                                    </div>
                                    <input type="hidden" name="keyword" value="{{ $query }}">
                                </div>
                                <div class="col-2 col-lg-auto d-xl-none mb-lg-3 text-right">
                                    <button type="button" class="btn btn-icon p-0 hm-filter-btn" data-toggle="class-toggle" data-target=".aiz-filter-sidebar" aria-label="{{ translate('Filter') }}">
                                        <i class="la la-filter la-2x"></i>
                                    </button>
                                </div>
                                <div class="col-6 col-lg-auto mb-3 w-lg-200px">
                                    @if (Route::currentRouteName() != 'products.brand')
                                        <label class="mb-0 opacity-50">{{ translate('Brands')}}</label>
                                        <select class="form-control form-control-sm aiz-selectpicker" data-live-search="true" name="brand" onchange="filter()">
                                            <option value="">{{ translate('All Brands')}}</option>
                                            @foreach (\App\Models\Brand::all() as $brand)
                                                <option value="{{ $brand->slug }}" @isset($brand_id) @if ($brand_id == $brand->id) selected @endif @endisset>{{ $brand->getTranslation('name') }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </div>
                                <div class="col-6 col-lg-auto mb-3 w-lg-200px">
                                    <label class="mb-0 opacity-50">{{ translate('Sort by')}}</label>
                                    <select class="form-control form-control-sm aiz-selectpicker" name="sort_by" onchange="filter()">
                                        <option value="newest" @isset($sort_by) @if ($sort_by == 'newest') selected @endif @endisset>{{ translate('Newest')}}</option>
                                        <option value="oldest" @isset($sort_by) @if ($sort_by == 'oldest') selected @endif @endisset>{{ translate('Oldest')}}</option>
                                        <option value="price-asc" @isset($sort_by) @if ($sort_by == 'price-asc') selected @endif @endisset>{{ translate('Price low to high')}}</option>
                                        <option value="price-desc" @isset($sort_by) @if ($sort_by == 'price-desc') selected @endif @endisset>{{ translate('Price high to low')}}</option>
                                    </select>
                                </div>
                                <div class="col-auto mb-3 ml-auto align-self-end d-none d-lg-block">
                                    <div class="hm-view-toggle btn-group">
                                        <button type="button" class="btn btn-sm active" data-view="grid" title="{{ translate('Grid view') }}"><i class="las la-th-large"></i></button>
                                        <button type="button" class="btn btn-sm" data-view="list" title="{{ translate('List view') }}"><i class="las la-list"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="min_price" value="">
                        <input type="hidden" name="max_price" value="">
                        <div class="row gutters-5 row-cols-xl-4 row-cols-lg-4 row-cols-md-3 row-cols-2" id="hm-product-grid">
                            @foreach ($products as $key => $product)
                                <div class="col">
                                    @include('frontend.partials.product_box_1',['product' => $product])
                                </div>
                            @endforeach
                        </div>
                        <div class="aiz-pagination aiz-pagination-center mt-4">
                            {{ $products->appends(request()->input())->links() }}
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

@endsection

@section('script')
    <script type="text/javascript">
        function filter(){
            $('#search-form').submit();
        }
        // Grid / List view toggle (remembers the choice)
        (function(){
            var grid = document.getElementById('hm-product-grid');
            var btns = document.querySelectorAll('.hm-view-toggle [data-view]');
            function setView(v){
                if(grid){ grid.classList.toggle('hm-list-view', v === 'list'); }
                btns.forEach(function(b){ b.classList.toggle('active', b.getAttribute('data-view') === v); });
                try{ localStorage.setItem('hm_product_view', v); }catch(e){}
            }
            btns.forEach(function(b){ b.addEventListener('click', function(){ setView(b.getAttribute('data-view')); }); });
            var saved = 'grid';
            try{ saved = localStorage.getItem('hm_product_view') || 'grid'; }catch(e){}
            setView(saved);
        })();
        function rangefilter(arg){
            $('input[name=min_price]').val(arg[0]);
            $('input[name=max_price]').val(arg[1]);
            filter();
        }

        // Price filter: pick a range on the slider, then Apply (Reset clears it)
        (function(){
            function initPriceFilter(retries){
                var slider = document.getElementById('input-slider-range');
                var applyBtn = document.getElementById('hm-price-apply');
                var resetBtn = document.getElementById('hm-price-reset');
                var lowEl = document.getElementById('input-slider-range-value-low');
                var highEl = document.getElementById('input-slider-range-value-high');
                if(!slider || !applyBtn){ return; }
                if(!slider.noUiSlider){
                    if(retries > 0){ setTimeout(function(){ initPriceFilter(retries - 1); }, 120); }
                    return;
                }
                var ns = slider.noUiSlider;

                // Show whole numbers in the range display (no decimals)
                ns.on('update', function(values){
                    if(lowEl){ lowEl.textContent = Math.round(parseFloat(values[0])); }
                    if(highEl){ highEl.textContent = Math.round(parseFloat(values[1])); }
                });

                // Apply button filters with the current slider range.
                // (Dragging a handle also filters on release — the theme's own 'change' handler.)
                applyBtn.addEventListener('click', function(){
                    var v = ns.get();
                    rangefilter([Math.round(parseFloat(v[0])), Math.round(parseFloat(v[1]))]);
                });

                if(resetBtn){
                    resetBtn.addEventListener('click', function(){
                        $('input[name=min_price]').val('');
                        $('input[name=max_price]').val('');
                        filter();
                    });
                }
            }
            if(document.readyState === 'loading'){
                document.addEventListener('DOMContentLoaded', function(){ initPriceFilter(25); });
            } else {
                initPriceFilter(25);
            }
        })();


        window.dataLayer = window.dataLayer || [];
        dataLayer.push({
            event: "select_category",
            ecommerce: {
                item_list_name: "{{ $query ?? 'Product Listing' }}",
                items: [
                    @foreach($products as $index => $product)
                    {
                        item_id: "{{ $product->id }}",
                        item_name: "{{ $product->name }}",
                        price: {{ $product->unit_price }},
                        item_brand: "{{ optional($product->brand)->name }}",
                        item_category: "{{ optional($product->category)->name }}",
                        index: {{ $index + 1 }}
                    }@if(!$loop->last),@endif
                    @endforeach
                ]
            }
        });
    </script>
@endsection
