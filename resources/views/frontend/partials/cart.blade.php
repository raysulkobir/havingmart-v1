@php
if (auth()->user() != null) {
    $cart = \App\Models\Cart::where('user_id', Auth::user()->id)->get();
} else {
    $temp_user_id = Session()->get('temp_user_id');
    if ($temp_user_id) {
        $cart = \App\Models\Cart::where('temp_user_id', $temp_user_id)->get();
    }
}
@endphp
{{-- Header cart button: opens the slide-in cart drawer (old dropdown removed) --}}
<a href="javascript:void(0)" class="d-flex align-items-center text-reset h-100" onclick="hmOpenCartDrawer()" aria-label="{{ translate('Cart') }}">
    <i class="la la-shopping-cart la-2x opacity-80"></i>
    <span class="flex-grow-1 ml-1">
        <span class="badge badge-primary badge-inline badge-pill cart-count">{{ isset($cart) ? count($cart) : 0 }}</span>
        <span class="nav-box-text d-none d-xl-block opacity-70">{{ translate('Cart') }}</span>
    </span>
</a>
