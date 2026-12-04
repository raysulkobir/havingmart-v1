<?php

namespace App\Http\Controllers;

use App\Mail\SecondEmailVerifyMailManager;
use App\Models\AffiliateConfig;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CustomerPackage;
use App\Models\FlashDeal;
use App\Models\Order;
use App\Models\Page;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ProductQuery;
use App\Models\Shop;
use App\Models\User;
use Artisan;
use Auth;
use Cookie;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mail;

class HomeController extends Controller
{
    /**
     * Show the application frontend home.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $time = 3600;
        $eagerRelations = ['product_translations', 'taxes', 'stocks', 'brand', 'category', 'user'];

        $todays_deal_products = Cache::remember('todays_deal_products', $time, function () use ($eagerRelations) {
            return filter_products(Product::where('published', 1)->where('todays_deal', '1'))
                ->with($eagerRelations)->limit(12)->get();
        });

        $new_products = Cache::remember('new_products', $time, function () use ($eagerRelations) {
            return filter_products(Product::where(['published' => 1, 'new_product' => 1])->latest())
                ->with($eagerRelations)->limit(12)->get();
        });

        $popularCategories = Cache::remember('popular_categories', $time, function () {
            return Category::where(['featured' => 1, 'status' => 1])
                ->with(['category_translations'])
                ->limit(12)->get();
        });

        $flash_deal = Cache::remember('flash_deal_featured', $time, function () use ($eagerRelations) {
            return FlashDeal::where('status', 1)->where('featured', 1)
                ->with(['flash_deal_products.product' => function ($q) use ($eagerRelations) {
                    $q->with($eagerRelations);
                }])
                ->first();
        });

        $featured_products = Cache::remember('featured_products', $time, function () use ($eagerRelations) {
            return filter_products(Product::where(['published' => 1, 'featured' => 1]))
                ->with($eagerRelations)->limit(12)->get();
        });

        $best_selling_products = Cache::remember('best_selling_products', $time, function () use ($eagerRelations) {
            return filter_products(Product::where(['published' => 1, 'best_selling' => 1]))
                ->with($eagerRelations)
                ->orderBy('num_of_sale', 'desc')
                ->limit(20)->get();
        });

        // Cache home category IDs
        $home_categories = Cache::remember('setting.home_categories', $time, function () {
            $value = get_setting('home_categories');
            return $value ? json_decode($value) : [];
        });

        // Pre-fetch all category products in bulk to avoid N+1 in the view
        $home_category_products = [];
        if (!empty($home_categories)) {
            foreach ($home_categories as $cat_id) {
                $home_category_products[$cat_id] = get_cached_products($cat_id);
            }
        }

        // Pre-fetch category models
        $home_category_models = !empty($home_categories)
            ? Cache::remember('home_category_models', $time, function () use ($home_categories) {
                return Category::whereIn('id', $home_categories)
                    ->with(['category_translations'])
                    ->get()->keyBy('id');
            })
            : collect();

        $best_selers = Cache::remember('best_selers', $time, function () {
            return Shop::where('verification_status', 1)->orderBy('num_of_sale', 'desc')->take(20)->get();
        });

        $topBrands = Cache::remember('top_brands', $time, function () {
            return Brand::with(['brand_translations'])->limit(20)->get();
        });

        $trending_products = Cache::remember('trending_products_page1', $time, function () use ($eagerRelations) {
            return filter_products(Product::where('published', 1))
                ->with($eagerRelations)
                ->orderBy('product_view_count', 'desc')
                ->limit(12)->get();
        });

        $has_more_trending = Cache::remember('trending_products_has_more', $time, function () {
            return filter_products(Product::where('published', 1))->count() > 12;
        });

        return view('frontend.index', compact(
            'todays_deal_products', 'new_products', 'popularCategories',
            'flash_deal', 'featured_products', 'best_selling_products',
            'best_selers', 'topBrands', 'home_categories',
            'home_category_products', 'home_category_models',
            'trending_products', 'has_more_trending'
        ));
    }

    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('frontend.user_login');
    }

    public function otp_send(Request $request)
    {
        try {
            $request->validate([
                'phone' => [
                    'required',
                    'regex:/^(013|014|015|016|017|018|019)\d{8}$/'
                ],
            ]);
        } catch (ValidationException $e) {
            flash('Invalid mobile number!')->error();
            return back()->withErrors($e->errors())->withInput();
        }

        $mobile = $request->phone;

        $mobileNumberCheck = User::where('phone', $mobile)->first();
        // $otp = rand(10000, 99999);
        $otp = "1234";
        $message = urlencode("ShahinBazar: {$otp}");
        // smsSender($mobile, $message);

        if ($mobileNumberCheck) {
            $mobileNumberCheck->verification_code = $otp;
            $mobileNumberCheck->save();
        } else {
            User::create([
                'name' => '',
                'email' => $mobile . "@gmail.com",
                'phone' => $mobile,
                'password' => Hash::make($otp),
                'verification_code' => $otp,
                'email_verified_at' => date('Y-m-d H:i:s'),
            ]);
        }

        flash(translate('OTP sent successfully!'))->success();

        return redirect()
            ->route('user.otp_verify')
            ->with('mobile', $request->phone);
    }
    public function otp_verify()
    {
        return view('frontend.user_otp_verify');
    }

    public function user_otp_verify(Request $request)
    {
        // Step 1: Validate Fields
        $request->validate([
            'mobile' => 'required',
            'otp'    => 'required|digits:4',
        ]);

        // Step 2: Check OTP
        $user = User::where('phone', $request->mobile)->first();

        if (! $user) {
            flash('Mobile number not found!')->error();
            return back()->withInput();
        }

        if ($user->verification_code != $request->otp) {
            flash('Invalid OTP!')->error();
            return back()->withInput();
        }

        // Step 3: Clear OTP
        $user->verification_code = null;
        $user->save();

        // Step 4: Login the User
        Auth::login($user);

        flash('OTP verified successfully!')->success();
        $this->cartUpdate($request);
        return redirect()->route('home');
    }

    private function cartUpdate($request){
        $temp_user_id = $request->session()->get('temp_user_id');
        if($temp_user_id != null) {
            Cart::where('temp_user_id', $temp_user_id)->update(['user_id' => Auth::user()->id]);
        }
    }

    public function registration(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        if ($request->has('referral_code') && addon_is_activated('affiliate_system')) {
            try {
                $affiliate_validation_time = AffiliateConfig::where('type', 'validation_time')->first();
                $cookie_minute = 30 * 24;
                if ($affiliate_validation_time) {
                    $cookie_minute = $affiliate_validation_time->value * 60;
                }

                Cookie::queue('referral_code', $request->referral_code, $cookie_minute);
                $referred_by_user = User::where('referral_code', $request->referral_code)->first();

                $affiliateController = new AffiliateController;
                $affiliateController->processAffiliateStats($referred_by_user->id, 1, 0, 0, 0);
            } catch (\Exception $e) {
            }
        }
        return view('frontend.user_registration');
    }

    public function cart_login(Request $request)
    {
        $user = null;
        if ($request->get('phone') != null) {
            $user = User::whereIn('user_type', ['customer', 'seller'])->where('phone', "+{$request['country_code']}{$request['phone']}")->first();
        } elseif ($request->get('email') != null) {
            $user = User::whereIn('user_type', ['customer', 'seller'])->where('email', $request->email)->first();
        }

        if ($user != null) {
            if (Hash::check($request->password, $user->password)) {
                if ($request->has('remember')) {
                    auth()->login($user, true);
                } else {
                    auth()->login($user, false);
                }
                
                // Handle checkout type redirect
                if ($request->checkout_type == 'express') {
                    return redirect()->route('checkout.express.show');
                } else {
                    return redirect()->route('checkout.shipping_info');
                }
            } else {
                flash(translate('Invalid email or password!'))->warning();
            }
        } else {
            flash(translate('Invalid email or password!'))->warning();
        }
        return back();
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //$this->middleware('auth');
    }

    /**
     * Show the customer/seller dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function dashboard()
    {
        if (Auth::user()->user_type == 'seller') {
            return redirect()->route('seller.dashboard');
        } elseif (Auth::user()->user_type == 'customer') {
            return view('frontend.user.customer.dashboard');
        } elseif (Auth::user()->user_type == 'delivery_boy') {
            return view('delivery_boys.frontend.dashboard');
        } else {
            abort(404);
        }
    }

    public function profile(Request $request)
    {
        if (Auth::user()->user_type == 'seller') {
            return redirect()->route('seller.profile.index');
        } elseif (Auth::user()->user_type == 'delivery_boy') {
            return view('delivery_boys.frontend.profile');
        } else {
            $districts = City::get();
            return view('frontend.user.profile', compact('districts'));
        }
    }

    public function userProfileUpdate(Request $request)
    {
        $user = Auth::user();
        $user->name = $request->name;
        $user->address = $request->address;
        $user->country = $request->country;
        $user->city = $request->city;
        $user->postal_code = $request->postal_code;
        $user->phone = $request->phone;

        if ($request->new_password != null && ($request->new_password == $request->confirm_password)) {
            $user->password = Hash::make($request->new_password);
        }

        $user->avatar_original = $request->photo;
        $user->save();

        flash(translate('Your Profile has been updated successfully!'))->success();
        return back();
    }

    public function flash_deal_details($slug)
    {
        $flash_deal = FlashDeal::where('slug', $slug)->first();
        if ($flash_deal != null)
            return view('frontend.flash_deal_details', compact('flash_deal'));
        else {
            abort(404);
        }
    }

    public function load_featured_section()
    {
        $featured_products = Cache::remember('featured_products', 3600, function () {
            return filter_products(\App\Models\Product::where(['published' => 1, 'featured' => 1]))->withCardData()->limit(12)->get();
        });
        return view('frontend.partials.featured_products_section', compact('featured_products'));
    }

    public function load_best_selling_section()
    {
        $best_selling_products = Cache::remember('best_selling_products', 86400, function () {
            return filter_products(\App\Models\Product::where(['published' => 1, 'best_selling' => 1])->orderBy('num_of_sale', 'desc'))->withCardData()->limit(20)->get();
        });

        return view('frontend.partials.best_selling_section', compact('best_selling_products'));
    }

    public function load_trending_products(Request $request)
    {
        $page = $request->input('page', 2);
        $cacheKey = 'trending_products_ajax_page_' . $page;

        // Cache the result for 10 minutes to protect the database from parallel load
        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, 600, function() use ($page) {
            $limit = 12;
            $offset = ($page - 1) * $limit;
            $eagerRelations = ['product_translations', 'taxes', 'stocks', 'brand', 'category', 'user'];

            $trending_products = filter_products(\App\Models\Product::where('published', 1))
                ->with($eagerRelations)
                ->orderBy('product_view_count', 'desc')
                ->offset($offset)
                ->limit($limit + 1)
                ->get();

            $has_more = $trending_products->count() > $limit;
            if ($has_more) {
                $trending_products = $trending_products->take($limit);
            }

            $html = '';
            foreach ($trending_products as $product) {
                $html .= '<div class="hm-product-col">';
                $html .= view('frontend.partials.product_box_1', compact('product'))->render();
                $html .= '</div>';
            }

            return [
                'html' => $html,
                'has_more' => $has_more
            ];
        });

        return response()->json($data);
    }

    public function load_auction_products_section()
    {
        if (!addon_is_activated('auction')) {
            return;
        }
        return view('auction.frontend.auction_products_section');
    }

    public function load_home_categories_section()
    {
        $home_categories = Cache::remember(
            'setting.home_categories',
            now()->addMinutes(5),
            function () {
                $value = get_setting('home_categories');
                return $value ? json_decode($value) : [];
            }
        );
        // One query for all home categories (was one Category::find + translations query per category in the view)
        $home_category_models = \App\Models\Category::with('category_translations')
            ->whereIn('id', (array) $home_categories)->get()->keyBy('id');
        return view('frontend.partials.home_categories_section', compact('home_categories', 'home_category_models'));
    }

    public function load_best_sellers_section()
    {
        return view('frontend.partials.best_sellers_section');
    }

    public function trackOrder(Request $request)
    {
        if ($request->has('order_code')) {
            $order = Order::where('code', $request->order_code)->first();
            if ($order != null) {
                return view('frontend.track_order', compact('order'));
            }
        }
        return view('frontend.track_order');
    }

    public function product(Request $request, $slug)
    {
        $detailedProduct  = Product::with('reviews', 'brand', 'stocks')->where('auction_product', 0)->where('slug', $slug)->where('approved', 1)->first();

        if ($detailedProduct) 
        {
            $product_queries = ProductQuery::where('product_id', $detailedProduct->id)->where('customer_id', '!=', Auth::id())->latest('id')->paginate(10);
            $total_query = ProductQuery::where('product_id', $detailedProduct->id)->count();
            // Pagination using Ajax
            if (request()->ajax()) {
                return Response::json(View::make('frontend.partials.product_query_pagination', array('product_queries' => $product_queries))->render());
            }
            // End of Pagination using Ajax

            if ($detailedProduct != null && $detailedProduct->published) {
                $product_view_session_key = 'viewed_product_' . $detailedProduct->id;
                if (!$request->session()->has($product_view_session_key)) {
                    Product::where('id', $detailedProduct->id)->increment('product_view_count');
                    $detailedProduct->product_view_count = ((int) $detailedProduct->product_view_count) + 1;
                    $request->session()->put($product_view_session_key, true);
                }

                if ($request->has('product_referral_code') && addon_is_activated('affiliate_system')) {
                    $affiliate_validation_time = AffiliateConfig::where('type', 'validation_time')->first();
                    $cookie_minute = 30 * 24;
                    if ($affiliate_validation_time) {
                        $cookie_minute = $affiliate_validation_time->value * 60;
                    }
                    Cookie::queue('product_referral_code', $request->product_referral_code, $cookie_minute);
                    Cookie::queue('referred_product_id', $detailedProduct->id, $cookie_minute);

                    $referred_by_user = User::where('referral_code', $request->product_referral_code)->first();

                    $affiliateController = new AffiliateController;
                    $affiliateController->processAffiliateStats($referred_by_user->id, 1, 0, 0, 0);
                }
                if ($detailedProduct->digital == 1) {
                    return view('frontend.digital_product_details', compact('detailedProduct', 'product_queries', 'total_query'));
                } else {
                    return view('frontend.product_details', compact('detailedProduct', 'product_queries', 'total_query'));
                }
            }
        }
        abort(404);
    }

    public function shop($slug)
    {
        $shop  = Shop::where('slug', $slug)->first();
        if ($shop != null) {
            if ($shop->verification_status != 0) {
                return view('frontend.seller_shop', compact('shop'));
            } else {
                return view('frontend.seller_shop_without_verification', compact('shop'));
            }
        }
        abort(404);
    }

    public function filter_shop($slug, $type)
    {
        $shop  = Shop::where('slug', $slug)->first();
        if ($shop != null && $type != null) {
            return view('frontend.seller_shop', compact('shop', 'type'));
        }
        abort(404);
    }

    public function all_categories(Request $request)
    {
        $categories = Category::where('level', 0)->orderBy('order_level', 'desc')->get();
        return view('frontend.all_category', compact('categories'));
    }

    public function all_brands(Request $request)
    {
        $categories = Category::all();
        return view('frontend.all_brand', compact('categories'));
    }

    public function home_settings(Request $request)
    {
        return view('home_settings.index');
    }

    public function top_10_settings(Request $request)
    {
        foreach (Category::all() as $key => $category) {
            if (is_array($request->top_categories) && in_array($category->id, $request->top_categories)) {
                $category->top = 1;
                $category->save();
            } else {
                $category->top = 0;
                $category->save();
            }
        }

        foreach (Brand::all() as $key => $brand) {
            if (is_array($request->top_brands) && in_array($brand->id, $request->top_brands)) {
                $brand->top = 1;
                $brand->save();
            } else {
                $brand->top = 0;
                $brand->save();
            }
        }

        flash(translate('Top 10 categories and brands have been updated successfully'))->success();
        return redirect()->route('home_settings.index');
    }

    public function variant_price(Request $request)
    {
        $product = Product::find($request->id);
        $str = '';
        $quantity = 0;
        $tax = 0;
        $max_limit = 0;

        if ($request->has('color')) {
            $str = $request['color'];
        }

        if (json_decode($product->choice_options) != null) {
            foreach (json_decode($product->choice_options) as $key => $choice) {
                if ($str != null) {
                    $str .= '-' . str_replace(' ', '', $request['attribute_id_' . $choice->attribute_id]);
                } else {
                    $str .= str_replace(' ', '', $request['attribute_id_' . $choice->attribute_id]);
                }
            }
        }

        $product_stock = $product->stocks->where('variant', $str)->first();

        $price = $product_stock->price;


        if ($product->wholesale_product) {
            $wholesalePrice = $product_stock->wholesalePrices->where('min_qty', '<=', $request->quantity)->where('max_qty', '>=', $request->quantity)->first();
            if ($wholesalePrice) {
                $price = $wholesalePrice->price;
            }
        }

        $quantity = $product_stock->qty;
        $max_limit = $product_stock->qty;

        if ($quantity >= 1 && $product->min_qty <= $quantity) {
            $in_stock = 1;
        } else {
            $in_stock = 0;
        }

        //Product Stock Visibility
        if ($product->stock_visibility_state == 'text') {
            if ($quantity >= 1 && $product->min_qty < $quantity) {
                $quantity = translate('In Stock');
            } else {
                $quantity = translate('Out Of Stock');
            }
        }

        //discount calculation
        $discount_applicable = false;

        if ($product->discount_start_date == null) {
            $discount_applicable = true;
        } elseif (
            strtotime(date('d-m-Y H:i:s')) >= $product->discount_start_date &&
            strtotime(date('d-m-Y H:i:s')) <= $product->discount_end_date
        ) {
            $discount_applicable = true;
        }

        if ($discount_applicable) {
            if ($product->discount_type == 'percent') {
                $price -= ($price * $product->discount) / 100;
            } elseif ($product->discount_type == 'amount') {
                $price -= $product->discount;
            }
        }

        // taxes
        foreach ($product->taxes as $product_tax) {
            if ($product_tax->tax_type == 'percent') {
                $tax += ($price * $product_tax->tax) / 100;
            } elseif ($product_tax->tax_type == 'amount') {
                $tax += $product_tax->tax;
            }
        }

        $price += $tax;

        return array(
            'price' => single_price($price * $request->quantity),
            'quantity' => $quantity,
            'digital' => $product->digital,
            'variation' => $str,
            'max_limit' => $max_limit,
            'in_stock' => $in_stock
        );
    }

    public function sellerpolicy()
    {
        $page =  Page::where('type', 'seller_policy_page')->first();
        return view("frontend.policies.sellerpolicy", compact('page'));
    }

    public function returnpolicy()
    {
        $page =  Page::where('type', 'return_policy_page')->first();
        return view("frontend.policies.returnpolicy", compact('page'));
    }

    public function supportpolicy()
    {
        $page =  Page::where('type', 'support_policy_page')->first();
        return view("frontend.policies.supportpolicy", compact('page'));
    }

    public function terms()
    {
        $page =  Page::where('type', 'terms_conditions_page')->first();
        return view("frontend.policies.terms", compact('page'));
    }

    public function privacypolicy()
    {
        $page =  Page::where('type', 'privacy_policy_page')->first();
        return view("frontend.policies.privacypolicy", compact('page'));
    }

    public function get_pick_up_points(Request $request)
    {
        $pick_up_points = PickupPoint::all();
        return view('frontend.partials.pick_up_points', compact('pick_up_points'));
    }

    public function get_category_items(Request $request)
    {
        $category = Category::findOrFail($request->id);
        return view('frontend.partials.category_elements', compact('category'));
    }

    public function premium_package_index()
    {
        $customer_packages = CustomerPackage::all();
        return view('frontend.user.customer_packages_lists', compact('customer_packages'));
    }

    // public function new_page()
    // {
    //     $user = User::where('user_type', 'admin')->first();
    //     auth()->login($user);
    //     return redirect()->route('admin.dashboard');

    // }


    // Ajax call
    public function new_verify(Request $request)
    {
        $email = $request->email;
        if (isUnique($email) == '0') {
            $response['status'] = 2;
            $response['message'] = 'Email already exists!';
            return json_encode($response);
        }

        $response = $this->send_email_change_verification_mail($request, $email);
        return json_encode($response);
    }


    // Form request
    public function update_email(Request $request)
    {
        $email = $request->email;
        if (isUnique($email)) {
            $this->send_email_change_verification_mail($request, $email);
            flash(translate('A verification mail has been sent to the mail you provided us with.'))->success();
            return back();
        }

        flash(translate('Email already exists!'))->warning();
        return back();
    }

    public function send_email_change_verification_mail($request, $email)
    {
        $response['status'] = 0;
        $response['message'] = 'Unknown';

        $verification_code = Str::random(32);

        $array['subject'] = 'Email Verification';
        $array['from'] = env('MAIL_FROM_ADDRESS');
        $array['content'] = 'Verify your account';
        $array['link'] = route('email_change.callback') . '?new_email_verificiation_code=' . $verification_code . '&email=' . $email;
        $array['sender'] = Auth::user()->name;
        $array['details'] = "Email Second";

        $user = Auth::user();
        $user->new_email_verificiation_code = $verification_code;
        $user->save();

        try {
            Mail::to($email)->queue(new SecondEmailVerifyMailManager($array));

            $response['status'] = 1;
            $response['message'] = translate("Your verification mail has been Sent to your email.");
        } catch (\Exception $e) {
            // return $e->getMessage();
            $response['status'] = 0;
            $response['message'] = $e->getMessage();
        }

        return $response;
    }

    public function email_change_callback(Request $request)
    {
        if ($request->has('new_email_verificiation_code') && $request->has('email')) {
            $verification_code_of_url_param =  $request->input('new_email_verificiation_code');
            $user = User::where('new_email_verificiation_code', $verification_code_of_url_param)->first();

            if ($user != null) {

                $user->email = $request->input('email');
                $user->new_email_verificiation_code = null;
                $user->save();

                auth()->login($user, true);

                flash(translate('Email Changed successfully'))->success();
                if ($user->user_type == 'seller') {
                    return redirect()->route('seller.dashboard');
                }
                return redirect()->route('dashboard');
            }
        }

        flash(translate('Email was not verified. Please resend your mail!'))->error();
        return redirect()->route('dashboard');
    }

    public function reset_password_with_code(Request $request)
    {
        
        if (($user = User::where('email', $request->email)->where('verification_code', $request->code)->first()) != null) {
            if ($request->password == $request->password_confirmation) {
                $user->password = Hash::make($request->password);
                $user->email_verified_at = date('Y-m-d h:m:s');
                $user->save();
                event(new PasswordReset($user));
                auth()->login($user, true);

                flash(translate('Password updated successfully'))->success();

                if (auth()->user()->user_type == 'admin' || auth()->user()->user_type == 'staff') {
                    return redirect()->route('admin.dashboard');
                }
                return redirect()->route('home');
            } else {
                flash("Password and confirm password didn't match")->warning();
                return view('auth.passwords.reset');
            }
        } else {
            flash("Verification code mismatch")->error();
            return view('auth.passwords.reset');
        }
    }


    public function all_flash_deals()
    {
        $today = strtotime(date('Y-m-d H:i:s'));

        $data['all_flash_deals'] = FlashDeal::where('status', 1)
            ->where('start_date', "<=", $today)
            ->where('end_date', ">", $today)
            ->orderBy('created_at', 'desc')
            ->get();

        return view("frontend.flash_deal.all_flash_deal_list", $data);
    }

    public function all_seller(Request $request)
    {
        $shops = Shop::whereIn('user_id', verified_sellers_id())
            ->paginate(15);

        return view('frontend.shop_listing', compact('shops'));
    }

    public function all_coupons(Request $request)
    {
        $coupons = Coupon::where('start_date', '<=', strtotime(date('d-m-Y')))->where('end_date', '>=', strtotime(date('d-m-Y')))->paginate(15);
        return view('frontend.coupons', compact('coupons'));
    }

    public function inhouse_products(Request $request)
    {
        $products = filter_products(Product::where('added_by', 'admin'))->with('taxes')->paginate(12)->appends(request()->query());
        return view('frontend.inhouse_products', compact('products'));
    }

    function clearCV(Request $request)
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        flash(translate('Cleared Old Cache & Views'))->success();
        return redirect()->route('home');
    }
}
