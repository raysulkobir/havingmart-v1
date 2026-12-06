<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Cart;
use Auth;
use Session;
use Cookie;

class CartController extends Controller
{
    public function index(Request $request)
    {
        if(auth()->user() != null) {
            $user_id = Auth::user()->id;
            if($request->session()->get('temp_user_id')) {
                Cart::where('temp_user_id', $request->session()->get('temp_user_id'))
                        ->update(
                                [
                                    'user_id' => $user_id,
                                    'temp_user_id' => null
                                ]
                );

                Session::forget('temp_user_id');
            }
            $carts = Cart::where('user_id', $user_id)->get();
        } else {
            $temp_user_id = $request->session()->get('temp_user_id');
            // $carts = Cart::where('temp_user_id', $temp_user_id)->get();
            $carts = ($temp_user_id != null) ? Cart::where('temp_user_id', $temp_user_id)->get() : [] ;
        }

        return view('frontend.view_cart', compact('carts'));
    }

    public function showCartModal(Request $request)
    {
        $product = Product::find($request->id);
        $type = $request->type;
        return view('frontend.partials.addToCart', compact('product', 'type'));
    }

    public function showCartModalAuction(Request $request)
    {
        $product = Product::find($request->id);
        return view('auction.frontend.addToCartAuction', compact('product'));
    }

    /**
     * Cart rows owned by the current shopper (logged-in user or guest session).
     * Never matches anything when a guest has no session cart yet.
     */
    private function ownCartQuery(Request $request)
    {
        if (auth()->user() != null) {
            return Cart::where('user_id', Auth::user()->id);
        }
        $temp_user_id = $request->session()->get('temp_user_id');
        return $temp_user_id
            ? Cart::where('temp_user_id', $temp_user_id)
            : Cart::whereRaw('0 = 1');
    }

    /** Slide-in cart drawer: items, "Pairs Well With" suggestions, total + checkout. */
    public function drawer(Request $request)
    {
        $carts = $this->ownCartQuery($request)->with('product.stocks')->get()
            ->filter(fn ($c) => $c->product != null)->values();

        $cartProductIds = $carts->pluck('product_id')->all();
        $categoryIds    = $carts->pluck('product.category_id')->filter()->unique()->all();

        $suggestQuery = filter_products(Product::query())
            ->whereNotIn('id', $cartProductIds)
            ->whereHas('stocks', fn ($q) => $q->where('qty', '>', 0));
        if ($categoryIds) {
            $suggestQuery->whereIn('category_id', $categoryIds);
        }
        $suggestions = $suggestQuery->orderByDesc('num_of_sale')->limit(8)->get();

        return view('frontend.partials.hm_cart_drawer', compact('carts', 'suggestions'));
    }

    /** Empty the current shopper's cart (drawer trash icon). */
    public function clearCart(Request $request)
    {
        $this->ownCartQuery($request)->delete();
        return array(
            'status' => 1,
            'cart_count' => 0,
            'drawer_view' => $this->drawer($request)->render(),
            'nav_cart_view' => view('frontend.partials.cart')->render(),
        );
    }

    private function outOfStockResponse($carts)
    {
        return array(
            'status' => 0,
            'cart_count' => count($carts),
            'modal_view' => view('frontend.partials.outOfStockCart')->render(),
            'nav_cart_view' => view('frontend.partials.cart')->render(),
        );
    }

    public function addToCart(Request $request)
    {
        
        $product = Product::find($request->id);
        $carts = array();
        $data = array();

        // Never trust the client quantity: whole number, at least 1
        $request->merge(['quantity' => max(1, (int) $request->input('quantity', 1))]);

        if(auth()->user() != null) {
            $user_id = Auth::user()->id;
            $data['user_id'] = $user_id;
            $cartQuery = Cart::where('user_id', $user_id);
        } else {
            if($request->session()->get('temp_user_id')) {
                $temp_user_id = $request->session()->get('temp_user_id');
            } else {
                $temp_user_id = bin2hex(random_bytes(10));
                $request->session()->put('temp_user_id', $temp_user_id);
            }
            $data['temp_user_id'] = $temp_user_id;
            $cartQuery = Cart::where('temp_user_id', $temp_user_id);
        }

        $carts = (clone $cartQuery)->get();

        // Out-of-stock guard: runs before anything touches the cart
        if (!$product || ($product->auction_product == 0 && $product->digital != 1 && (int) $product->stocks->sum('qty') <= 0)) {
            return $this->outOfStockResponse($carts);
        }

        // Buy Now replaces the cart — but only once the item is known to be purchasable
        $clearCartForBuyNow = function () use ($request, $cartQuery, &$carts) {
            if ($request->boolean('buy_now')) {
                (clone $cartQuery)->delete();
                $carts = collect();
            }
        };

        $data['product_id'] = $product->id;
        $data['owner_id'] = $product->user_id;

        $str = '';
        $tax = 0;
        if($product->auction_product == 0){
            if($product->digital != 1 && $request->quantity < $product->min_qty) {
                return array(
                    'status' => 0,
                    'cart_count' => count($carts),
                    'modal_view' => view('frontend.partials.minQtyNotSatisfied', [ 'min_qty' => $product->min_qty ])->render(),
                    'nav_cart_view' => view('frontend.partials.cart')->render(),
                );
            }

            //check the color enabled or disabled for the product
            if($request->has('color')) {
                $str = $request['color'];
            }

            if ($product->digital != 1) {
                //Gets all the choice values of customer choice option and generate a string like Black-S-Cotton
                foreach (json_decode(Product::find($request->id)->choice_options) as $key => $choice) {
                    if($str != null){
                        $str .= '-'.str_replace(' ', '', $request['attribute_id_'.$choice->attribute_id]);
                    }
                    else{
                        $str .= str_replace(' ', '', $request['attribute_id_'.$choice->attribute_id]);
                    }
                }
            }

            $data['variation'] = $str;

            $product_stock = $product->stocks->where('variant', $str)->first();
            if (!$product_stock) {
                return $this->outOfStockResponse($carts);
            }
            $price = $product_stock->price;

            if($product->wholesale_product){
                $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
                if($wholesalePrice){
                    $price = $wholesalePrice->price;
                }
            }

            $quantity = $product_stock->qty;

            // quantity is always >= 1 here, so a variant with 0 stock is rejected too
            if($quantity < $request['quantity']){
                return $this->outOfStockResponse($carts);
            }

            $clearCartForBuyNow();

            //discount calculation
            $discount_applicable = false;

            if ($product->discount_start_date == null) {
                $discount_applicable = true;
            }
            elseif (strtotime(date('d-m-Y H:i:s')) >= $product->discount_start_date &&
                strtotime(date('d-m-Y H:i:s')) <= $product->discount_end_date) {
                $discount_applicable = true;
            }

            if ($discount_applicable) {
                if($product->discount_type == 'percent'){
                    $price -= ($price*$product->discount)/100;
                }
                elseif($product->discount_type == 'amount'){
                    $price -= $product->discount;
                }
            }

            //calculation of taxes
            foreach ($product->taxes as $product_tax) {
                if($product_tax->tax_type == 'percent'){
                    $tax += ($price * $product_tax->tax) / 100;
                }
                elseif($product_tax->tax_type == 'amount'){
                    $tax += $product_tax->tax;
                }
            }

            $data['quantity'] = $request['quantity'];
            $data['price'] = $price;
            $data['tax'] = $tax;
            //$data['shipping'] = 0;
            $data['shipping_cost'] = 0;
            $data['product_referral_code'] = null;
            $data['cash_on_delivery'] = $product->cash_on_delivery;
            $data['digital'] = $product->digital;

            if ($request['quantity'] == null){
                $data['quantity'] = 1;
            }

            if(Cookie::has('referred_product_id') && Cookie::get('referred_product_id') == $product->id) {
                $data['product_referral_code'] = Cookie::get('product_referral_code');
            }

            if($carts && count($carts) > 0){
                $foundInCart = false;

                foreach ($carts as $key => $cartItem){
                    $cart_product = Product::where('id', $cartItem['product_id'])->first();
                    if($cart_product->auction_product == 1){
                        return array(
                            'status' => 0,
                            'cart_count' => count($carts),
                            'modal_view' => view('frontend.partials.auctionProductAlredayAddedCart')->render(),
                            'nav_cart_view' => view('frontend.partials.cart')->render(),
                        );
                    }

                    if($cartItem['product_id'] == $request->id) {
                        $product_stock = $cart_product->stocks->where('variant', $str)->first();
                        $quantity = $product_stock->qty;
                        if($quantity < $cartItem['quantity'] + $request['quantity']){
                            return array(
                                'status' => 0,
                                'cart_count' => count($carts),
                                'modal_view' => view('frontend.partials.outOfStockCart')->render(),
                                'nav_cart_view' => view('frontend.partials.cart')->render(),
                            );
                        }
                        if(($str != null && $cartItem['variation'] == $str) || $str == null){
                            $foundInCart = true;

                            $cartItem['quantity'] += $request['quantity'];

                            if($cart_product->wholesale_product){
                                $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
                                if($wholesalePrice){
                                    $price = $wholesalePrice->price;
                                }
                            }

                            $cartItem['price'] = $price;

                            $cartItem->save();
                        }
                    }
                }
                if (!$foundInCart) {
                    Cart::create($data);
                }
            }
            else{
                Cart::create($data);
            }

            $carts = $this->ownCartQuery($request)->get();
			
            return array(
                'status' => 1,
                'cart_count' => count($carts),
                'modal_view' => view('frontend.partials.addedToCart', compact('product', 'data'))->render(),
                'nav_cart_view' => view('frontend.partials.cart')->render(),
                'gtm' => $this->gtmAddToCartData($product, $price, $tax, $data['quantity'], $str),
            );
        }
        else{
            $clearCartForBuyNow();
            $price = $product->bids->max('amount');

            foreach ($product->taxes as $product_tax) {
                if($product_tax->tax_type == 'percent'){
                    $tax += ($price * $product_tax->tax) / 100;
                }
                elseif($product_tax->tax_type == 'amount'){
                    $tax += $product_tax->tax;
                }
            }

            $data['quantity'] = 1;
            $data['price'] = $price;
            $data['tax'] = $tax;
            $data['shipping_cost'] = 0;
            $data['product_referral_code'] = null;
            $data['cash_on_delivery'] = $product->cash_on_delivery;
            $data['digital'] = $product->digital;

            if(count($carts) == 0){
                Cart::create($data);
            }
            $carts = $this->ownCartQuery($request)->get();
            return array(
                'status' => 1,
                'cart_count' => count($carts),
                'modal_view' => view('frontend.partials.addedToCart', compact('product', 'data'))->render(),
                'nav_cart_view' => view('frontend.partials.cart')->render(),
                'gtm' => $this->gtmAddToCartData($product, $price, $tax, $data['quantity'], ''),
            );
        }
    }

    private function gtmAddToCartData($product, $price, $tax, $quantity, $variant = '')
    {
        $product->loadMissing('category');
        $unit_price = round(convert_price($price + $tax), 2);
        $qty = (int) $quantity;

        return [
            'currency' => Session::has('currency_code') ? Session::get('currency_code') : get_system_default_currency()->code,
            'value' => round($unit_price * $qty, 2),
            'items' => [[
                'item_id' => (string) $product->id,
                'item_name' => $product->getTranslation('name'),
                'item_category' => optional($product->category)->getTranslation('name') ?? '',
                'price' => $unit_price,
                'quantity' => $qty,
                'variant' => $variant,
                'short_description' => \Illuminate\Support\Str::limit(strip_tags($product->meta_description ?? ''), 150),
            ]],
        ];
    }

    //removes from Cart
    public function removeFromCart(Request $request)
    {
        // Only the shopper's own cart rows can be removed
        $cartItem = $this->ownCartQuery($request)->where('id', $request->id)->first();
        $gtm = null;

        if ($cartItem) {
            $gtm = $this->gtmRemoveFromCartData($cartItem);
            $cartItem->delete();
        }
        
        $carts = $this->ownCartQuery($request)->get();

        // Calculate total for drawer
        $total = 0;
        foreach ($carts as $cartItem) {
            $total += ($cartItem['price'] + $cartItem['tax']) * $cartItem['quantity'];
        }

        return array(
            'status' => 1,
            'cart_count' => count($carts),
            'cart_total' => single_price($total),
            'cart_view' => view('frontend.partials.cart_details', compact('carts'))->render(),
            'nav_cart_view' => view('frontend.partials.cart')->render(),
            'gtm' => $gtm,
        );
    }

    private function gtmRemoveFromCartData($cartItem)
    {
        $product = Product::with('category')->find($cartItem->product_id);
        if (!$product) {
            return null;
        }

        $unit_price = round(convert_price($cartItem->price + $cartItem->tax), 2);
        $qty = (int) $cartItem->quantity;

        return [
            'currency' => Session::has('currency_code') ? Session::get('currency_code') : get_system_default_currency()->code,
            'value' => round($unit_price * $qty, 2),
            'items' => [[
                'item_id' => (string) $product->id,
                'item_name' => $product->getTranslation('name'),
                'item_category' => optional($product->category)->getTranslation('name') ?? '',
                'price' => $unit_price,
                'quantity' => $qty,
                'variant' => $cartItem->variation ?? '',
                'short_description' => \Illuminate\Support\Str::limit(strip_tags($product->meta_description ?? ''), 150),
            ]],
        ];
    }

    //updated the quantity for a cart item
    public function updateQuantity(Request $request)
    {
        // Only the shopper's own cart rows can be updated
        $cartItem = $this->ownCartQuery($request)->where('id', $request->id)->firstOrFail();
        $request->merge(['quantity' => (int) $request->quantity]);

        if($cartItem['id'] == $request->id){
            $product = Product::find($cartItem['product_id']);
            $product_stock = $product ? $product->stocks->where('variant', $cartItem['variation'])->first() : null;
            if (!$product_stock) {
                return array(
                    'status' => 0,
                    'message' => translate('Stock not available'),
                );
            }
            $quantity = $product_stock->qty;
            $price = $product_stock->price;
			
			//discount calculation
            $discount_applicable = false;

            if ($product->discount_start_date == null) {
                $discount_applicable = true;
            }
            elseif (strtotime(date('d-m-Y H:i:s')) >= $product->discount_start_date &&
                strtotime(date('d-m-Y H:i:s')) <= $product->discount_end_date) {
                $discount_applicable = true;
            }

            if ($discount_applicable) {
                if($product->discount_type == 'percent'){
                    $price -= ($price*$product->discount)/100;
                }
                elseif($product->discount_type == 'amount'){
                    $price -= $product->discount;
                }
            }

            // Check if quantity is valid
            if($quantity < $request->quantity) {
                return array(
                    'status' => 0,
                    'message' => translate('Stock not available'),
                );
            }

            if($request->quantity < $product->min_qty){
                return array(
                    'status' => 0,
                    'message' => translate('Minimum quantity is') . ' ' . $product->min_qty,
                );
            }

            $cartItem['quantity'] = $request->quantity;

            if($product->wholesale_product){
                $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
                if($wholesalePrice){
                    $price = $wholesalePrice->price;
                }
            }

            $cartItem['price'] = $price;
            $cartItem->save();
        }

        $carts = $this->ownCartQuery($request)->get();

        // Calculate totals for drawer
        $total = 0;
        foreach ($carts as $cart) {
            $total += ($cart['price'] + $cart['tax']) * $cart['quantity'];
        }

        // Calculate item total
        $item_total = ($cartItem['price'] + $cartItem['tax']) * $cartItem['quantity'];

        return array(
            'status' => 1,
            'cart_count' => count($carts),
            'cart_total' => single_price($total),
            'item_total' => single_price($item_total),
            'cart_item_id' => $cartItem['id'],
            'cart_view' => view('frontend.partials.cart_details', compact('carts'))->render(),
            'nav_cart_view' => view('frontend.partials.cart')->render(),
        );
    }

    // Re-render the express checkout product section + subtotal from the current cart
    public function expressRefresh(Request $request)
    {
        $carts = $this->ownCartQuery($request)->get();

        $subtotal = 0;
        foreach ($carts as $cartItem) {
            $product = Product::find($cartItem['product_id']);
            if ($product) {
                $subtotal += cart_product_price($cartItem, $product, false, false) * $cartItem['quantity'];
            }
        }

        return array(
            'status' => 1,
            'cart_count' => count($carts),
            'subtotal' => $subtotal,
            'subtotal_formatted' => format_price($subtotal),
            'items_view' => view('frontend.partials.express_checkout_items', compact('carts'))->render(),
            'nav_cart_view' => view('frontend.partials.cart')->render(),
        );
    }
}
