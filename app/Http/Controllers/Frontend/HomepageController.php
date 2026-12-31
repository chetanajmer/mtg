<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Slider;
use App\Models\Categorybanner;
use App\Models\Header_setting;
use App\Models\Footer_setting;
use App\Models\Homepage_setting;
use App\Models\Product;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\HomeLogo;
use App\Models\Brand;
use App\Models\Tmporder;
use App\Models\Cartorder;
use App\Models\Storeuser;
use App\Models\Shipping;
use App\Models\Orderid;;
use App\Models\Product_setting;
use App\Models\Weightshipping;
use App\Models\Contact;
use App\Models\About;
use App\Models\Wishlist;
use App\Models\Color;
use App\Models\Subscribe;
use App\Models\Footerlevel1;
use App\Models\Corporatepage;
use App\Models\Midocean_product;
use App\Models\Midocean_counter;
//use App\Models\Header_setting;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use DB;
use Mail;
use Carbon\carbon;
use App\Models\Old_portfolio;
use App\Models\Portfolio;
use App\Models\Portfolio_categories;

class HomepageController extends Controller
{
	public function index()
	{
		// Managed in the admin panel: Setup & Config > Home Category Cards
		$categoryCards=\App\Models\HomeCategoryCard::forHome();

		$newArrivals=$this->newArrivals()->take(config('home_page.new_arrivals_count'));

		// Products switched to Featured in the admin (Products list), different ones on every visit
		$featuredProducts=$this->freshProducts(Product::where('featured','online'),'featured',config('home_page.featured_products_count',12));

		$homeLogos=HomeLogo::where('is_active',true)->ordered()->get()->groupBy('type');

		$categorySections=$this->categorySections();
		// Banners between those sections (admin: Banners > Page Banners > "Home: Banner between category sections"),
		// in a new order on every visit: the first goes after the 1st section, the second after the 2nd
		$categoryBanners=\App\Models\PageBanner::where('page','home-categories')->where('is_active',true)->get()->shuffle()->values();

		return view('web_frontend.home',compact('categoryCards','newArrivals','featuredProducts','homeLogos','categorySections','categoryBanners'));
	}

	/**
	 * Product sections for the categories switched on under "Home Section" in the admin (Categories list, at most 3):
	 * the category and some of its products, different ones on every visit.
	 */
	private function categorySections()
	{
		return \App\Models\Category::where('is_active','online')->where('home_section','online')
			->orderByRaw('ranking IS NULL, ranking')->orderBy('id')->take(3)->get()
			->map(function($category) {
				$products=$this->freshProducts(Product::where('category',$category->id),'category-'.$category->id,12);
				return (object) ['category'=>$category,'products'=>$products];
			})
			->filter(function($section) { return $section->products->count()>0; })->values();
	}

	/**
	 * Random online products with a picture and a price, changing each time the page is opened: the ones this visitor
	 * has not just seen come first, then those that were further along the row, and last the ones it started with.
	 */
	private function freshProducts($query,$name,$count)
	{
		$key='home_shown.'.$name;
		$shown=array_map('intval',(array)session($key,[]));
		$start=array_slice($shown,0,5); // the cards visible without sliding the row on a desktop
		if($shown) { $query->orderByRaw('case when id in ('.implode(',',$start).') then 2 when id in ('.implode(',',$shown).') then 1 else 0 end'); }

		// lazy(): checking stops as soon as there are enough
		$products=$query->where('is_active','online')->inRandomOrder()->take(60)->get()->lazy()
			->filter(function($product) { return $product->imageUrl() && $product->priceForQuantity($product->minOrderQuantity())>0; })
			->take($count)->values()->collect();

		session()->put($key,$products->pluck('id')->all());
		return $products;
	}

	/**
	 * Products marked New Arrival first, then the latest, leaving out any without a picture.
	 */
	private function newArrivals()
	{
		return Product::where('is_active','online')->orderByRaw("newarrival='online' desc")->orderByDesc('id')->take(60)->get()
			->filter(function($product) { return $product->imageUrl() && $product->priceForQuantity($product->minOrderQuantity())>0; })->values();
	}

	// Price lists and On Sale: these categories come first, in this order (Tech, Drinkware, Bags, Stationery, Gift Sets, Apparel), then the rest
	private const MIX_FIRST=['technology-and-accessories','drinkware-and-kitchenware','bags-and-travels','office-stationery-and-writing','customized-items','apparel-and-accessories'];

	// A new shuffle each time page 1 is opened; later pages (and filters) reuse it so nothing repeats between pages
	private function mixSeed(Request $request,$list)
	{
		$key='search_mix_seed.'.$list;
		if(!$request->has('page') || !session()->has($key)) {
			session()->put($key,random_int(1,PHP_INT_MAX));
		}
		return (int)session()->get($key);
	}

	// New arrivals first, then the rest. Within each, the categories take turns
	// (Tech, Drinkware, Bags, Stationery, Gift Sets, Apparel, then the others) so one type never fills the page
	private function mixedOrder($products,$seed)
	{
		$first=\App\Models\Category::whereIn('slug',self::MIX_FIRST)->pluck('id','slug');
		$firstIds=collect(self::MIX_FIRST)->map(function($slug) use ($first) { return (string)($first[$slug] ?? ''); })->filter()->values()->all();
		[$new,$old]=$products->partition(function($product) { return $product->newarrival==='online'; });

		$mix=function($group) use ($seed,$firstIds) {
			$buckets=$group->groupBy(function($product) { return (string)$product->category; })
				->map(function($items) use ($seed) { return $items->shuffle($seed)->values(); });
			$order=collect($firstIds)->filter(function($id) use ($buckets) { return $buckets->has($id); })
				->merge($buckets->keys()->reject(function($id) use ($firstIds) { return in_array((string)$id,$firstIds,true); })->shuffle($seed))
				->values();
			$out=collect();
			for($round=0;$out->count()<$group->count();$round++) {
				foreach($order as $id) {
					if(isset($buckets[$id][$round])) { $out->push($buckets[$id][$round]); }
				}
			}
			return $out;
		};

		return $mix($new)->merge($mix($old))->values();
	}

	// Search with Product Image: finds the closest products to the photo, then shows them on the search page
	public function imageSearch(Request $request,\App\Services\ImageMatch $match)
	{
		$request->validate(
			['photo'=>'required|image|mimes:jpg,jpeg,png,webp|max:8192'],
			['photo.required'=>'Please choose a photo of the product.','photo.image'=>'Please choose a photo (JPG, PNG or WEBP).','photo.mimes'=>'Please choose a photo (JPG, PNG or WEBP).','photo.max'=>'The photo must be 8 MB or smaller.']
		);
		$found=$match->closest($request->file('photo')->getRealPath());
		if(!$found) {
			return back()->with('image_search_error','We could not read that photo. Please try another picture.');
		}
		session()->put('image_search_ids',$found['ids']);
		session()->put('image_search_same',$found['same']);
		return redirect()->route('home.search',['image'=>1]);
	}

	public function search(Request $request)
	{
		$query=trim(preg_replace('/\s+/u',' ',mb_substr((string)$request->query('q',''),0,100)));
		$newOnly=$request->boolean('new') && $query==='';
		// Header product lists (config/home_page.php nav): flags set per product in the admin, or the price per piece
		$lists=['all'=>'All Products','best-sellers'=>'Best Sellers','new'=>'New Arrivals','sale'=>'On Sale','under-10'=>'Under AED 10','10-50'=>'AED 10 to 50','above-50'=>'Above AED 50','most-liked'=>'Most Liked Products','featured'=>'Featured Products'];
		$list=array_key_exists($request->query('list'),$lists) && $query==='' ? $request->query('list') : null;
		// Search with Product Image: the products found for the uploaded photo, closest first (imageSearch below)
		$imageIds=$request->query('image')==='1' && $query==='' ? session('image_search_ids') : null;
		if(is_array($imageIds))
		{
			$found=Product::where('is_active','online')->whereIn('id',$imageIds)->get()->keyBy('id');
			$all=collect($imageIds)->map(function($id) use ($found) { return $found[$id] ?? null; })->filter()->values();
			['filters'=>$filters,'chosen'=>$chosen,'listed'=>$listed]=app(\App\Services\SearchFilters::class)->apply($request,$all);
			$mostLikedCount=(int)$listed->max('likes_count');
			$page=\Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
			$products=new \Illuminate\Pagination\LengthAwarePaginator($listed->forPage($page,24)->values(),$listed->count(),24,$page,['path'=>$request->url(),'query'=>$request->query()]);
			// The products with this very photo come first; without one, say so instead of passing the closest ones off as it
			$same=(int)session('image_search_same');
			$heading=$same ? 'We found your product' : 'Products like your picture';
			$note=$same ? ($all->count()>$same ? 'Your product is first, followed by similar ones.' : null) : ($all->count() ? 'This exact product is not in our catalogue. These look the most like it.' : null);
			$keep=['image'=>1];
			return view('web_frontend.search-results',compact('products','query','heading','note','mostLikedCount','filters','chosen','keep'));
		}
		// Price lists use the price the product card shows (the price per piece at the minimum order quantity), checked after loading below
		$priceBands=['under-10'=>[0,10],'10-50'=>[10,50],'above-50'=>[50,null]];

		$products=Product::where('is_active','online');
		$closestTo=null;
		if($list)
		{
			if($list==='best-sellers') { $products->where('most_selling','online'); }
			if($list==='sale') { $products->where('sale','online'); }
			if($list==='most-liked') { $products->where('likes_count','>',0); }
			if($list==='featured') { $products->where('featured','online'); }
		}
		elseif($newOnly)
		{
			$products->orderByRaw("newarrival='online' desc");
		}
		else
		{
			// Every word must appear in the name, code or tags; the short description counts only when nothing matches there
			$words=Product::searchWords($query);
			if(!$words)
			{
				$products->whereRaw('1=0');
			}
			else
			{
				$found=(clone $products)->matchingWords($words,false)->exists() || (clone $products)->matchingWords($words,true)->exists();
				$giftWords=Product::giftWords($words);
				if(!$found && $giftWords)
				{
					// A whole sentence (typed or spoken): only the words that name a gift; then products with some of them, most words first
					$words=$giftWords;
					$found=(clone $products)->matchingWords($words,true)->exists();
					$closestTo=$found ? null : $words;
				}
				$products->matchingWords($words,!(clone $products)->matchingWords($words,false,!$closestTo)->exists(),!$closestTo);
			}
		}

		// Every match, then the search filters (category, price, brand, colour) on top
		// New Arrivals: the same products as the home page row (flagged ones first, then the latest), as few are flagged
		$all=($list==='new' || $newOnly) ? $this->newArrivals() : $products->orderByDesc('likes_count')->orderByDesc('id')->get();
		if($closestTo)
		{
			$hits=function($product) use ($closestTo) {
				$text=mb_strtolower($product->name.' '.$product->ai_tags.' '.$product->occasion_tags.' '.$product->preferences);
				return count(array_filter($closestTo,function($word) use ($text) { return mb_strpos($text,mb_strtolower($word))!==false; }));
			};
			$all=$all->sortByDesc($hits)->values(); // equal ones keep their order
		}
		if(isset($priceBands[$list]))
		{
			// More than "from", up to and including "to": AED 10.00 is under 10, AED 50.00 is 10 to 50
			[$from,$to]=$priceBands[$list];
			$all=$all->filter(function($product) use ($from,$to) {
				$shown=(float)$product->priceForQuantity($product->minOrderQuantity());
				return $shown>$from && ($to===null || $shown<=$to);
			})->values();
		}
		if(isset($priceBands[$list]) || $list==='sale')
		{
			$all=$this->mixedOrder($all,$this->mixSeed($request,$list));
		}
		['filters'=>$filters,'chosen'=>$chosen,'listed'=>$listed]=app(\App\Services\SearchFilters::class)->apply($request,$all);
		$mostLikedCount=(int)$listed->max('likes_count');
		$page=\Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
		$products=new \Illuminate\Pagination\LengthAwarePaginator($listed->forPage($page,24)->values(),$listed->count(),24,$page,['path'=>$request->url(),'query'=>$request->query()]);
		$heading=$list ? $lists[$list] : ($newOnly ? 'New Arrivals' : ($query==='' ? 'Search our gifts' : 'Results for "'.$query.'"'));
		// What the filters keep in the address: the search words or the product list
		$keep=array_filter(['q'=>$query,'list'=>$list,'new'=>$newOnly ? 1 : null],function($value){ return $value!==null && $value!==''; });

		$note=$closestTo && $all->count() ? 'Nothing matches every word, so these are the closest gifts.' : null;
		return view('web_frontend.search-results',compact('products','query','heading','note','mostLikedCount','filters','chosen','keep'));
	}

	public function product($slug)
	{
		$items=Product::where('slug',$slug)->where('is_active',"online")->first();
		$brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
		return view('frontend.product',compact('items','brands'));
	}

	public function webProduct($slug)
	{
		$product=Product::where('slug',$slug)->where('is_active',"online")->first();
		if(!$product) {
			abort(404);
		}
		// Tier rows are kept when the toggle is off, so only use them when it is on.
		// A tier that ends below the MOQ can never be ordered, so it isn't shown.
		$moq=$product->minOrderQuantity();
		$tier_prices=$product->tier_pricing_enabled==='yes'
			? \DB::table('product_tier_prices')->where('product_id',$product->id)->where('price','>',0)->orderBy('min_qty')->orderBy('id')->get()
				->filter(function($tier) use ($moq) { return !$tier->max_qty || $tier->max_qty>=$moq; })->values()
			: collect();
		$liked=ProductLikeController::likedByCurrent($product);
		// "Most Liked" when no product in its category has more likes
		$mostLiked=$product->likes_count>0 && !Product::where('is_active','online')->where('category',$product->category)->where('likes_count','>',$product->likes_count)->exists();
		// Related Products under the tabs: the same subcategory first, then the rest of the category
		$relatedProducts=$product->category
			? Product::where('is_active','online')->where('category',$product->category)->where('id','!=',$product->id)
				->orderByRaw('CASE WHEN subcategory = ? THEN 0 ELSE 1 END',[(string)$product->subcategory])
				->orderByDesc('likes_count')->orderByDesc('id')->limit(10)->get()
			: collect();
		// A small category: fill the row of 5 with the products closest in price
		if($relatedProducts->count()<5) {
			$relatedProducts=$relatedProducts->concat(Product::where('is_active','online')->where('id','!=',$product->id)->whereNotIn('id',$relatedProducts->pluck('id'))
				->orderByRaw('ABS(price - ?)',[(float)$product->price])->orderByDesc('id')->limit(5-$relatedProducts->count())->get());
		}
		return view('web_frontend.product',compact('product','tier_prices','liked','mostLiked','relatedProducts'));
	}

	public function compareProducts()
	{
		// Get previously selected products from session
		$selectedProductIds = session()->get('compare_products', []);

		// Load selected products if any
		$selectedProducts = [];
		if (!empty($selectedProductIds)) {
			$selectedProducts = Product::whereIn('id', $selectedProductIds)
				->where('is_active', 'online')
				->get()
				->keyBy('id');
		}

		return view('web_frontend.compare-products', compact('selectedProducts'));
	}

	 public function myaccount()
	{
		$footerlevel1=Footerlevel1::findorFail(1);	
		$contact=Contact::where('id','1')->first();
		return view('frontend.myaccount',compact('footerlevel1','contact'));
	}


	public function addtocart(Request $request)
	{


	  // echo"<pre>";print_r($_POST);die;     
	 
		$tmporder=new Tmporder;
		$slug=$request->slug;
		$modelno=(string)$request->modelno;
		$qty=(int)$request->qty;
		if(!empty($qty))
		{
			$quantity=$qty;
		}
		else
		{
			$quantity=1;
		}
		//echo $quantity;die;
		$sessionid=session()->get('sessionid');
		
		$productdata=Product::where('modelno',$modelno)->where('is_active',"online")->first();  
		$product_quantity=$productdata->quantity;

	   
		$product=Tmporder::where('modelno',$modelno)->where('sessionid',$sessionid)->first();
			

		if(!empty($product))
		{
			
			// $request->session()->flash('error',"Product Already in Cart !");    
				return $msg="Product Already in Enquiry List ! ";
		}

		/*else if($quantity>$product_quantity)
		{
			$message="Available quantity is " .$product_quantity;
			return $message;
		
		}*/
		else
		{   
			
			if(!isset($sessionid))
			{
				$sessionvalue=Str::random(15);
				session()->put('sessionid',$sessionvalue);
			}
		   
			$tmporder->modelno=$request->modelno;
			$tmporder->name=$request->product_name;
			$tmporder->specification=$request->specification;
			$tmporder->slug=$request->slug;
			$tmporder->thumbnail=$request->thumbnail;
			$tmporder->weight=$request->weight;
			$tmporder->price=$request->price;
			$tmporder->cprice=$request->cprice;
			$tmporder->quantity=(int)$request->quantity;
			$tmporder->sessionid=session()->get('sessionid');
			$tmporder->save();
			// $message="Product Added to the Cart !";
			
		}
		// $request->session()->flash('success','Product Added Successfully !');    
				return $msg="Product Added to Enquiry List ! ";
	 
	}

	public function incrementquantity(Request $request)
	{

		//print_r($_POST);die;
		$id=$request->id;
		$quantity=$request->quantity;
		$quantity++;
		$sessionid=session()->get('sessionid');

		// $productdata=Product::where('modelno',$modelno)->where('is_active',"online")->first();	
		
		$temporder=DB::table('tmporders')
			->where('id',$id)
			->where('sessionid',$sessionid)
			->update(['quantity' => $quantity]);
	
		if($temporder)
		{
			return $msg="Quantity Updated Successfully !";
		}
		else
		{
			return $msg="Quantity Not Updated Successfully !";
		}
			
	
	}	

	public function decrementquantity(Request $request)
	{
		// print_r($_POST);die;
		$id=$request->id;
		$quantity=(int) $request->quantity;

		$quantity--;
		$sessionid=session()->get('sessionid');

		// $productdata=Product::where('modelno',$modelno)->where('is_active',"online")->first();

		// echo $quantity;die;

		if($quantity<=0)
		{
			return $msg="Quantity Cannot be 0 !";
		}
		else
		{
			$temporder=DB::table('tmporders')
			->where('id',$id)
			->where('sessionid',$sessionid)
			->update(['quantity' => $quantity]);
		}
		
		if($temporder)
		{
			return $msg="Quantity Updated Successfully !";
		}
		else
		{
			return $msg="Quantity Not Updated Successfully !";
		}   	
	}	

	public function deleteproduct(Request $request)
	{
		$id=$request->product_id;
		Tmporder::where('id',$id)->delete();
		// session()->flash('success', 'Product Deleted successfully');
		return $msg="Product Deleted successfully";
	}

	public function clearcart(Request $request)
	{
		Tmporder::truncate();
		// session()->flash('success', 'Product Deleted successfully');
		return $msg="Enquiry List is Empty !";
	}

	// public function docheckout(Request $request)
	// {
	// 	$sessionid=session()->get('sessionid');
		

	// 	if(!empty($sessionid))
	// 	{    
	// 		$orderid_data=Orderid::orderByDesc('id')->first();
	// 		if(!empty($orderid_data))
	// 		{
	// 			$orderid=$orderid_data->orderid;
	// 			$orderid=$orderid+1;
	// 			$orderinsert=new Orderid;
	// 			$orderinsert->orderid=$orderid;
	// 			$orderinsert->save();
				
	// 		} 
	// 		else
	// 		{
	// 			$orderid="10001";
	// 			$orderinsert=new Orderid;
	// 			$orderinsert->orderid=$orderid;
	// 			$orderinsert->save();
	// 		}   
		
	// 		$orderdate=date("Y-m-d");
	// 		DB::table('tmporders')
	// 		->where('sessionid',$sessionid)
	// 		->update([

	// 		'customer_name' => $request->name,
	// 		'customer_company' =>$request->company_name,
	// 		'customer_email' => $request->email,
	// 		'customer_phone' => $request->phone,
	// 		'additional_info'=>$request->info,
	// 		'orderid' =>  $orderid,
	// 		'userid' =>  session()->get('userid'),
	// 		'ordercomplete' =>"Yes",
	// 		'orderdate'=>$orderdate,
	// 		]);

			
			 
			
	// 		$pushdata=Tmporder::where('orderid',$orderid)->get();

	// 		if(!empty($pushdata))
	// 		{
	// 				Tmporder::query()
	// 			   ->where('orderid',$orderid)
	// 			   ->each(function ($oldPost) {
	// 				$newPost = $oldPost->replicate();
	// 				$newPost->setTable('cartorders');
	// 				$newPost->save(); });
			   
	// 		}   

	// 		$headersettings= Header_setting::where('id','1')->first();

	// 		$admin_email=$headersettings->headeremail;

	// 		$orderdetails=Tmporder::query()
	// 		->where('orderid',$orderid)->first();

	// 		$detail = [
	// 		'orderid'=>$orderid,
	// 		'orderdate'=>$orderdate,
	// 		'customer_name' => $request->name,
	// 		'customer_company' =>$request->company_name,
	// 		'customer_email' => $request->email,
	// 		'customer_phone' => $request->phone,
	// 		'additional_info'=>$request->information,
	// 		 ];

	// 		 $user['to']=$request->email;
	// 		 // $user['from']="";
	// 		 $user['from']="richa@silverpixelz.com";
	// 		 Mail::send('mail/orderemail',  $detail, function($message) use ($user) {
	// 			$message->to($user['to'], 'SevenWonders')->subject
	// 			('Order Information');
	// 			$message->from($user['from'],'SevenWonders');
	// 		});

	// 		Mail::send('mail/adminorderemail',  $detail, function($message) use ($user) {
	// 			$message->to($user['from'], 'SevenWonders')->subject
	// 			('Order Information');
	// 			$message->from($user['from'],'SevenWonders');
	// 		});

	// 		// Mail::to($customer_email)->send(new \App\Mail\Orderemail($details)); 
	// 		// Mail::to($admin_email)->send(new \App\Mail\Adminorderemail($details)); 
			
	// 	   $footerlevel1=Footerlevel1::findorFail(1);   
	// 	   $contact=Contact::where('id','1')->first();
	// 		$brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
	// 		return view('frontend.thankyou',compact('orderid','footerlevel1','contact','brands'));

	// 	}    

	// 	 return Redirect::to('/');
	// }


	public function orders(Request $request)
	{
		// Check if user is authenticated
		$userid = session()->get('userid');

		if ($userid) {
			// Set fullname in session if not already set
			if (!session()->has('fullname')) {
				$user = Storeuser::where('id', $userid)->first();
				if ($user) {
					session()->put('fullname', $user->fname . ' ' . $user->lname);
				}
			}

			// One row per order: placed by this customer or sent to their email
			$email = optional(Storeuser::find($userid))->email;
			$orders = \App\Models\Order::with('items')
				->where(function ($q) use ($userid, $email) {
					$q->where('storeuser_id', $userid);
					if ($email) {
						$q->orWhere('customer_email', $email);
					}
				})->orderByDesc('created_at')->orderByDesc('id')->get();
			return view('web_frontend.orders', compact('orders'));
		}

		// The admin order list lives at /admin/orders
		return redirect()->route('corporate.login')->with('info', 'Please login to view your orders');
	}

	public function printinvoice($id)
	{
		$orders=Cartorder::where('orderid',$id)->orderBy('id')->get();
		if($orders->isEmpty()) {
			abort(404);
		}
		$items=$orders->first();
		return view('backend.orders.invoice',compact('items','orders'));
	}

	public function deleteorder($id)
	{
		$items=Cartorder::where('orderid',$id)->delete();
		session()->flash('success','Deleted Successfully !'); 
		return Redirect::back();
	}

	public function orderdetails($id)

	{
		$orders=Cartorder::where('orderid',$id)->orderBy('id')->get();
		if($orders->isEmpty()) {
			abort(404);
		}
		// The quote's details box and logo from the cart page, when the order came from one
		$enquiry = \App\Models\Enquiry::where('orderid', $id)->first();
		return view('backend.orders.orderdetail',compact('orders', 'enquiry'));

	}

	/**
	 * Download the logo a customer attached to their quote (private storage, staff only).
	 */
	public function quoteLogo($id)
	{
		$enquiry = \App\Models\Enquiry::where('orderid', $id)->whereNotNull('logo_path')->firstOrFail();
		if (!\Illuminate\Support\Facades\Storage::exists($enquiry->logo_path)) {
			abort(404);
		}
		return \Illuminate\Support\Facades\Storage::download($enquiry->logo_path, $enquiry->logo_name ?: basename($enquiry->logo_path));
	}

	public function cart_order(Request $request)
	{
		// The newest line of each order, chosen by the database instead of reading every line
		$items_array=Cartorder::whereIn('id',Cartorder::selectRaw('max(id)')->groupBy('orderid'))->orderbyDesc('id')->get();
		return view('backend.orders.list',compact('items_array'));
	}

	public function update_orderstatus(Request $request)
	{

	  $orderid=$request->orderid;
	  $orderstatus=$request->orderstatus;
	  $current_date=Carbon::now();
	  $date=$current_date->toDateString();

	   if($orderstatus=='Confirmed')
	   {
		  DB::table('cartorders')
			->where('orderid',$orderid)
			->update(['orderstatus' => $request->orderstatus,'ordercomplete' => "",'orderconfirmed_date'=>$date]);
	   }

	   if($orderstatus=='In Transit')
	   {
		  DB::table('cartorders')
			->where('orderid',$orderid)
			->update(['orderstatus' => $request->orderstatus,'ordercomplete' => "",'orderintransit_date'=>$date]);
	   }

	   if($orderstatus=='Delivered')
	   {
		  DB::table('cartorders')
			->where('orderid',$orderid)
			->update(['orderstatus' => $request->orderstatus,'ordercomplete' => "",'orderdelivery_date'=>$date]);
	   }

	   if($orderstatus=='No')
	   {
		   DB::table('cartorders')
			->where('orderid',$orderid)
			->update(['ordercomplete' => $request->orderstatus,'ordercancel_date'=>$date]);
	   }
	  
		session()->flash('success','Order Status Updated Successfully !'); 
		return Redirect::back();
		  


	}

	/** About Us page (new storefront design): live categories and the real order steps. */
	public function aboutus(Request $request)
	{
		$categories=Category::where('is_active','online')->orderBy('ranking')->orderBy('id')->get();
		// Picture for each tile: the homepage's picture for the category, else one borrowed from its products or subcategories
		$cards=\App\Models\HomeCategoryCard::whereIn('category_id',$categories->pluck('id'))->get()->keyBy('category_id');
		foreach($categories as $category){
			$category->picture=\App\Support\LightImage::url(\App\Models\HomeCategoryCard::pictureOrFallback($cards->get($category->id),$category));
		}
		$steps=config('order_steps');
		$content=About::pageContent(); // wording edited in the admin About editor
		return view('web_frontend.about',compact('categories','steps','content'));
	}

	public function contactus(Request $request)
	{
		$brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
		$items=Contact::where('id','1')->first();
		return view('frontend.contactus',compact('items','brands'));
	}


	public function variant_price(Request $request)
	{
	   
		// print_r($_POST);die;
		$product = Product::where('slug',$request->slug)->first();
		// echo "<pre>"; print_r($product);die; 
		return array('product'=>$product);
	}


	public function addsubscriber(Request $request)
	{

		$userid=session()->get('userid');

		//echo $userid."-".$id;die;
		$check=Subscribe::where('email',$request->subscribername)->first();
		
		if(!empty($check))
		{
			return "Already Subscribed !";
		}
		else
		{
				$subscribe=new Subscribe;
				$subscribe->email=$request->subscribername;
				$subscribe->save();
				return "Subscribed Successfully !";
		}    



	}

	public function privacy(Request $request)
	{
		$items=Corporatepage::where('id','1')->first();
		return view('frontend.privacypolicy',compact('items'));
	}

	public function return(Request $request)
	{
		$items=Corporatepage::where('id','1')->first();
		return view('frontend.returnpolicy',compact('items'));
	}


	public function shippment(Request $request)
	{
		$items=Corporatepage::where('id','1')->first();
		return view('frontend.shippingpolicy',compact('items'));
	}


	public function variationproduct($product_slug,$slug)
	{   

		$items=Product::where('slug',$product_slug)->get(['variations']);
		echo "<pre>"; print_r($items);
		$prod=Product::whereJsonContains('variations',"STAdapterforPowerMeter")->get();
		print_r($prod);die;
		return view('frontend.shippingpolicy',compact('items'));
	}



	public function category_filter(Request $request)
	{
	  $category_id=$request->get('categories');
	 
	  $subcatgory_id=$request->get('subcategories');

	  $brand_slug=$request->get('brand_slug');
	  // Called by the old-theme filter (AJAX); ignore requests without a brand
	  if(empty($brand_slug) || !Brand::where('slug',$brand_slug)->exists())
	  {
		return response('',204);
	  }
	  
	  if(!empty($category_id))
	  {
		$products= DB::table('products')->whereIn('category',$category_id)->Paginate(12)->onEachSide(0);
	  }

	  else
	  {
		 $branddata=Brand::where('slug',$brand_slug)->first();
		 $brandid=$branddata->id;
		 $products=DB::table('products')->where('is_active','online')->where('brand',$brandid)->Paginate(12)->onEachSide(0);
	  }
	  //return $products;
	  return view('frontend.partials.filteredproducts',compact('products'));
	}

	public function sub_category_filter(Request $request)
	{
	 
	  $subcategory_id=$request->get('subcategories');

	  $cat_slug=$request->get('cat_slug');
	  // Called by the old-theme filter (AJAX); ignore requests without a category
	  if(empty($cat_slug) || !Category::where('slug',$cat_slug)->exists())
	  {
		return response('',204);
	  }
	  

	  if(!empty($subcategory_id))
	  {
		$products= DB::table('products')->whereIn('subcategory',$subcategory_id)->Paginate(12)->onEachSide(0); 
	  }
	  else
	  {
		  $categorydata=Category::where('slug',$cat_slug)->first();
		  $brand=$categorydata->brand_id;
		  $products=DB::table('products')->where('is_active','online')->where('brand',$brand)->Paginate(12)->onEachSide(0);
		 
	  }
	  
	  return view('frontend.partials.filteredproducts',compact('products'));
	  //return $products;
	 
	}

   /**
    * Contact Us form: emails MTG staff (Reply-To the customer), then a short
    * confirmation to the customer that does not repeat their message, so the
    * form cannot be used to send arbitrary text to any address.
    */
   public function contactform(Request $request)
	{
		$data = $request->validate([
			'contact-name' => 'required|string|max:100',
			'contact-email' => 'required|email|max:150',
			'contact-phone' => 'nullable|string|max:30',
			'message' => 'required|string|max:5000',
		]);
		$contact = [
			'name' => trim($data['contact-name']),
			'email' => trim($data['contact-email']),
			'phone' => trim((string) ($data['contact-phone'] ?? '')),
			'msg' => trim($data['message']),
		];

		$staff = staff_email();
		try {
			if (empty($staff)) {
				throw new \RuntimeException('no staff email set (QUOTE_REQUEST_EMAIL or Header Settings email)');
			}
			Mail::send('mail.contact_staff', $contact, function ($message) use ($staff, $contact) {
				$message->to($staff)->replyTo($contact['email'], $contact['name'])
					->subject('Website contact message from ' . $contact['name']);
			});
		} catch (\Throwable $e) {
			\Log::error('Contact form email to staff failed: ' . $e->getMessage());
			return Redirect::back()->withInput()->with('error', 'Sorry, we could not send your message just now. Please email us at ' . config('company.contact_email') . ' or call +971 52 786 1109.');
		}

		try {
			Mail::send('mail.contact_customer', ['name' => $contact['name']], function ($message) use ($contact) {
				$message->to($contact['email'], $contact['name'])->subject('We received your message - More Than Giftz');
			});
		} catch (\Throwable $e) {
			\Log::error('Contact form confirmation to ' . $contact['email'] . ' failed: ' . $e->getMessage());
		}

		$request->session()->flash('success', 'Thank you, your message has been sent. We will get back to you soon.');
		return Redirect::back();
   }

   public function brands()
	{
		$all_brands= DB::table('brands')->where('is_active','online')->Paginate(12)->onEachSide(0);
		$brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
		return view('frontend.brands',compact('brands','all_brands'));
	}

	public function fileerror(Request $request)
	{
		 $brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
		return view('errors.404',compact('brands'));
	}

	public function servererror(Request $request)
	{
		 $brands=Brand::where('is_active','online')->where('featured','online')->orderby('ranking')->get()->take(3);
		return view('errors.500',compact('brands'));
	}
	
	public function slug($string)
	{
		$string = str_replace(' ', '-', $string);
		$string = strtolower(preg_replace('/[^A-Za-z0-9\-]/', '-', $string)); 
		return preg_replace('/-+/', '-', $string);    
	}

	public function portfolio()
	{
		$old_portfolio=Old_portfolio::get();
		foreach($old_portfolio as $old_portfolio)
		{
			 $rand_num=rand(100,1000);
			 $portfolio=new Portfolio;
			 $portfolio->category=$old_portfolio->category;
			 $portfolio->name=$old_portfolio->name;
			 $portfolio->logo=$old_portfolio->logo;
			 $portfolio->images=$old_portfolio->images;
			 $portfolio->is_active='online';
			 $portfolio->slug=$this->slug($old_portfolio->name)."-".$rand_num;;
			 $portfolio->description=$old_portfolio->description;
			 $portfolio->launch_date=$old_portfolio->tagline;
			 $portfolio->save();
		}	
	}
		

		

	
}