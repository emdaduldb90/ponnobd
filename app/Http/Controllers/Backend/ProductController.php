<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductCategories;
use App\Models\ProductReview;
use App\Models\ProductStock;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $products = Product::with('categories.category', 'brand')
            ->when(request('search'), function ($query) {
                $query->where('name', 'LIKE', '%'.request('search').'%');
            })
            ->latest()
            ->paginate(30);

        return view('backend.products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Category::withCount('products')->latest()->get();
        $brands     = Brand::all();
        $attributes = Attribute::all();
        $colors     = Color::all();

        return view('backend.products.create', compact('categories', 'colors', 'attributes', 'brands'));
    }

    public function get(Request $request)
    {
        $products = Product::publish()
            ->whereHas('categories', function ($query) use ($request) {
                $query->whereIn('category_id', $request->categories);
            })
            ->select('id', 'name')
            ->get();

        return view('backend.products.inc.product_get', compact('products'))->render();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $product = new Product();
            $product->name    = $request->name;
            $product->user_id = User::where('user_type', 'admin')->first()->id;

            // Categories JSON + Pivot
            $category_ids = [];
            foreach (($request->categories_id ?? []) as $category) {
                $category_ids[] = ['id' => $category];
            }
            $product->category_ids = json_encode($category_ids);

            $product->brand_id = $request->brand_id;
            $product->barcode  = $request->barcode;
            $product->weight   = $request->weight;

            // Galleries
            $photos = [];
            foreach (explode(',', (string) $request->galleries) as $photo) {
                $photo = trim($photo);
                if ($photo !== '') $photos[] = ['id' => $photo];
            }
            $product->photos = json_encode($photos);

            $product->thumbnail_img = $request->thumbnail;
            $product->unit          = $request->unit;

            $product->tags          = $request->tags;
            $product->alt           = $request->alt;
            $product->galleries_alt = $request->galleries_alt;

            $product->description         = $request->description;
            $product->product_video       = $request->product_video;
            $product->short_description   = $request->short_description;
            $product->support_description = $request->support_description;

            $product->unit_price    = $request->unit_price;
            $product->discount      = $request->discount_price;
            $product->discount_type = 'amount';

            $product->features          = json_encode($request->features);
            $product->shipping_type     = json_encode($request->shipping_type);
            $product->est_shipping_days = $request->estimate_delivery_days;

            // keep your existing logic (even if shipping_type is json)
            $product->shipping_cost = $request->shipping_type == 'flat_rate' ? $request->shipping_cost : 0;

            $product->current_stock = $request->quantity;

            $product->meta_title       = $request->meta_title       != null ? $request->meta_title       : $product->name;
            $product->meta_img         = $request->meta_img         != null ? $request->meta_img         : $product->thumbnail_img;
            $product->meta_description = $request->meta_description != null ? $request->meta_description : strip_tags((string) $product->description);

            // ✅ FIXED: sanitize + safe unique slug
            $baseInput = $request->slug ? $request->slug : $request->name;
            $baseSlug  = $this->makeCleanSlug($baseInput);
            $product->slug = $this->generateUniqueProductSlug($baseSlug);

            // Attributes JSON
            $attributes_list = [];
            foreach (($request->get('attributes') ?? []) as $attribute_id) {
                $key = "attributes_values_" . $attribute_id;
                $attributes_list[$attribute_id] = $request->get($key);
            }
            $product->attributes = json_encode($attributes_list);

            $product->choice_options = json_encode([]);
            $product->status = $request->button == 'unpublish'
                ? 'unpublish'
                : ($request->button == 'draft' ? 'unpublish' : 'publish');

            // VAT & Tax
            $product->vat      = $request->vat;
            $product->tax      = $request->tax;
            $product->vat_type = $request->vat_type;
            $product->tax_type = $request->tax_type;

            $product->save();

            // Pivot insert
            $categories = [];
            foreach (($request->categories_id ?? []) as $id) {
                $categories[] = [
                    'product_id'  => $product->id,
                    'category_id' => $id,
                ];
            }
            if (!empty($categories)) {
                ProductCategories::insert($categories);
            }

            DB::commit();
            return to_route('products.index')->with('success', 'Product has been added successfully!');

        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Product store failed', [
                'error' => $th->getMessage(),
                'file'  => $th->getFile(),
                'line'  => $th->getLine(),
            ]);
            return to_route('products.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $product = Product::findOrFail($id);

        $categories = Category::withCount('products')->latest()->get();
        $brands     = Brand::all();
        $attributes = Attribute::all();
        $colors     = Color::all();

        return view('backend.products.edit', compact('product', 'categories', 'attributes', 'colors', 'brands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            // keep your validation
            'slug' => 'required|unique:products,slug,'.$id
        ]);

        try {
            DB::beginTransaction();

            $product = Product::findOrFail($id);

            $oldSlug = $product->slug;

            $product->name    = $request->name;
            $product->user_id = User::where('user_type', 'admin')->first()->id;

            // Categories JSON + Pivot
            $category_ids = [];
            foreach (($request->categories_id ?? []) as $category) {
                $category_ids[] = ['id' => $category];
            }
            $product->category_ids = json_encode($category_ids);

            $product->brand_id = $request->brand_id;
            $product->barcode  = $request->barcode;
            $product->weight   = $request->weight;

            // Galleries
            $photos = [];
            foreach (explode(',', (string) $request->galleries) as $photo) {
                $photo = trim($photo);
                if ($photo !== '') $photos[] = ['id' => $photo];
            }
            $product->photos = json_encode($photos);

            $product->thumbnail_img = $request->thumbnail;
            $product->unit          = $request->unit;

            $product->tags          = $request->tags;
            $product->alt           = $request->alt;
            $product->galleries_alt = $request->galleries_alt;

            $product->current_stock       = $request->quantity;
            $product->description         = $request->description;
            $product->product_video       = $request->product_video;
            $product->short_description   = $request->short_description;
            $product->support_description = $request->support_description;

            $product->unit_price    = $request->unit_price;
            $product->discount      = $request->discount_price;
            $product->discount_type = 'amount';

            $product->features          = json_encode($request->features);
            $product->shipping_type     = json_encode($request->shipping_type);
            $product->est_shipping_days = $request->estimate_delivery_days;

            $product->shipping_cost = $request->shipping_type == 'flat_rate' ? $request->shipping_cost : 0;

            $product->meta_title       = $request->meta_title       != null ? $request->meta_title       : $product->name;
            $product->meta_img         = $request->meta_img         != null ? $request->meta_img         : $product->thumbnail_img;
            $product->meta_description = $request->meta_description != null ? $request->meta_description : strip_tags((string) $product->description);

            // ✅ FIXED: sanitize + safe unique slug (excluding current ID)
            $baseInput = $request->slug ? $request->slug : $request->name;
            $baseSlug  = $this->makeCleanSlug($baseInput);
            $product->slug = $this->generateUniqueProductSlug($baseSlug, (int) $id);

            // Attributes JSON
            $attributes_list = [];
            foreach (($request->get('attributes') ?? []) as $attribute_id) {
                $key = "attributes_values_" . $attribute_id;
                $attributes_list[$attribute_id] = $request->get($key);
            }
            $product->attributes = json_encode($attributes_list);

            // status
            $product->status = $request->button == 'unpublish'
                ? 'unpublish'
                : ($request->button == 'draft' ? 'unpublish' : 'publish');

            // VAT & Tax
            $product->vat      = $request->vat;
            $product->tax      = $request->tax;
            $product->vat_type = $request->vat_type;
            $product->tax_type = $request->tax_type;

            $product->save();

            // Pivot sync
            $categories = [];
            foreach (($request->categories_id ?? []) as $catId) {
                $categories[] = [
                    'product_id'  => $product->id,
                    'category_id' => $catId,
                ];
            }
            ProductCategories::where('product_id', $product->id)->delete();
            if (!empty($categories)) {
                ProductCategories::insert($categories);
            }

            // Delete old stock data (your existing behavior)
            ProductStock::where('product_id', $product->id)->delete();

            // ✅ Save 301 redirect if slug changed (only if seo_redirects table exists)
            if ($oldSlug && $oldSlug !== $product->slug) {
                $oldPath = $this->safeRoutePath('product.details', ['slug' => $oldSlug]);
                $newPath = $this->safeRoutePath('product.details', ['slug' => $product->slug]);

                $this->storeSeoRedirectIfTableExists(
                    $oldPath,
                    $newPath,
                    'product',
                    (int) $product->id
                );
            }

            DB::commit();

            Log::info('Product updated successfully', [
                'product_id' => $product->id,
                'old_slug'   => $oldSlug,
                'new_slug'   => $product->slug,
            ]);

            Artisan::call('cache:clear');

            return to_route('products.index')->with('success', 'Product has been updated successfully!');

        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Product update failed', [
                'product_id' => $id,
                'error'      => $th->getMessage(),
                'file'       => $th->getFile(),
                'line'       => $th->getLine(),
            ]);

            return to_route('products.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        try {
            foreach ($product->stocks as $stock) {
                $stock->delete();
            }

            ProductCategories::where('product_id', $id)->delete();
            ProductReview::where('product_id', $id)->delete();
            Cart::where('product_id', $id)->delete();
            Wishlist::where('product_id', $id)->delete();

            $product->delete();

            Artisan::call('cache:clear');

            return back()->with('success', 'Product deleted successfully!');

        } catch (\Throwable $th) {
            Log::error('Product delete failed', [
                'product_id' => $id,
                'error'      => $th->getMessage(),
            ]);
            return back()->with('error', 'Sorry, something went wrong!');
        }
    }

    public function updateTodaysDeal(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->todays_deal = $request->status;
        $product->save();

        return 1;
    }

    public function updatePublished(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->status = $request->status == 1 ? 'publish' : 'unpublish';
        $product->save();

        return 1;
    }

    public function updateFeatured(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->featured = $request->status;

        return $product->save() ? 1 : 0;
    }

    public function addChoiceOption(Request $request)
    {
        $attribute_values = AttributeValue::with('attribute')
            ->where('attribute_id', $request->attribute_id)
            ->get()
            ->unique('value');

        return response([
            'view' => view('backend.products.inc.add_more_option', compact('attribute_values'))->render(),
        ]);
    }

    public function skuCombination(Request $request)
    {
        $options = [];
        $unit_price = $request->unit_price;
        $product_name = $request->name;

        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'attributes_values_'.$no;
                $data = [];

                foreach ($request[$name] as $k => $item) {
                    $data[] = $item;
                }
                $options[] = $data;
            }
        }

        $combinations = $this->makeCombinations($options);

        return response([
            'view' => view('backend.products.inc.sku_combinations', compact('combinations', 'unit_price', 'product_name'))->render(),
        ]);
    }

    public function editSkuCombination(Request $request)
    {
        $product = Product::findOrFail($request->id);

        $options = [];
        $unit_price = $request->unit_price;
        $product_name = $request->name;

        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'attributes_values_'.$no;
                $data = [];

                foreach ($request[$name] as $k => $item) {
                    $data[] = $item;
                }
                $options[] = $data;
            }
        }

        $combinations = $this->makeCombinations($options);

        return response([
            'view' => view('backend.products.inc.edit_sku_combinations', compact('combinations', 'product', 'unit_price', 'product_name'))->render(),
        ]);
    }

    private static function makeCombinations($arrays)
    {
        $result = [[]];
        foreach ($arrays as $property => $property_values) {
            $tmp = [];
            foreach ($result as $result_item) {
                foreach ($property_values as $property_value) {
                    $tmp[] = array_merge($result_item, [$property => $property_value]);
                }
            }
            $result = $tmp;
        }
        return $result;
    }

    public function bulkDelete(Request $request)
    {
        $ids = explode(',', $request->ids);
        if (is_array($ids)) {
            foreach ($ids as $id) {
                $this->destroy($id);
            }
            session()->flash('success', count($ids).' Bulk deleted successfully!');
            return 1;
        }

        session()->flash('error', 'Whoops, something went wrong!');
        return 1;
    }

    public function postReview(Request $request, Product $product)
    {
        $rules = [
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:5000',
        ];

        if (!auth()->check()) {
            $rules['guest_name'] = 'required|string|min:2|max:120';
        }

        $validated = $request->validate($rules);

        if (auth()->check()) {
            $user = auth()->user();
            $identifier = [
                'product_id' => $product->id,
                'user_id'    => $user->id,
            ];
            $guestName = $user->name;
        } else {
            $guestName  = $validated['guest_name'];
            $identifier = [
                'product_id' => $product->id,
                'user_id'    => null,
                'guest_name' => $guestName,
            ];
        }

        $review = ProductReview::updateOrCreate(
            $identifier,
            [
                'guest_name' => $guestName,
                'rating'     => (int) $validated['rating'],
                'comment'    => $validated['comment'],
            ]
        );

        $product->loadAvg('reviews as average_rating', 'rating')
            ->loadCount('reviews as total_reviews');

        $msg = $review->wasRecentlyCreated ? 'Review has been added!' : 'Review has been updated!';

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 200,
                'message' => $msg,
                'review'  => [
                    'rating'  => $review->rating,
                    'comment' => $review->comment,
                    'guest'   => $review->guest_name,
                ],
                'stats' => [
                    'average' => round($product->average_rating ?? 0, 1),
                    'total'   => (int) ($product->total_reviews ?? 0),
                ],
            ]);
        }

        session()->flash('success', 'Review has been added');
        return redirect()->to(url()->previous());
    }

    /* ==========================
        SEO HELPERS (Step-9)
    ========================== */

    /**
     * Remove zero-width + invisible chars, normalize spaces, then make slug.
     */
    private function makeCleanSlug(?string $input): string
    {
        $input = (string) $input;

        // Remove zero-width and common invisible/control chars
        $input = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}\x{FEFF}\x{00AD}]/u', '', $input);
        $input = preg_replace('/\p{C}+/u', '', $input); // other control chars
        $input = trim(preg_replace('/\s+/u', ' ', $input));

        $slug = Str::slug($input, '-');

        // fallback if everything becomes empty
        if ($slug === '') {
            $slug = 'product';
        }

        return $slug;
    }

    /**
     * Unique slug generator (safe, no precedence bug)
     */
    private function generateUniqueProductSlug(string $baseSlug, int $ignoreId = 0): string
    {
        $baseSlug = trim($baseSlug) !== '' ? $baseSlug : 'product';
        $slug = $baseSlug;

        $existsQuery = Product::query()
            ->when($ignoreId > 0, fn($q) => $q->where('id', '!=', $ignoreId));

        $i = 1;
        while ($existsQuery->clone()->where('slug', $slug)->exists()) {
            $i++;
            $slug = $baseSlug . '-' . $i;
        }

        return $slug;
    }

    /**
     * Get relative path from route safely (e.g. /product/abc).
     */
    private function safeRoutePath(string $routeName, array $params = []): string
    {
        try {
            $url = route($routeName, $params, false); // relative
            // ensure starts with /
            return str_starts_with($url, '/') ? $url : '/'.$url;
        } catch (\Throwable $e) {
            // fallback: best-effort
            return '/';
        }
    }

    /**
     * Store redirect if seo_redirects table exists.
     */
    private function storeSeoRedirectIfTableExists(string $fromPath, string $toPath, string $type, int $entityId): void
    {
        if (!Schema::hasTable('seo_redirects')) {
            return;
        }

        $fromPath = $this->normalizePath($fromPath);
        $toPath   = $this->normalizePath($toPath);

        if ($fromPath === '/' || $toPath === '/' || $fromPath === $toPath) {
            return;
        }

        // Prevent duplicates
        $exists = DB::table('seo_redirects')
            ->where('from', $fromPath)
            ->exists();

        if ($exists) {
            // update target if changed
            DB::table('seo_redirects')
                ->where('from', $fromPath)
                ->update([
                    'to'         => $toPath,
                    'status_code'=> 301,
                    'type'       => $type,
                    'entity_id'  => $entityId,
                    'updated_at' => now(),
                ]);
            return;
        }

        DB::table('seo_redirects')->insert([
            'from'        => $fromPath,
            'to'          => $toPath,
            'status_code' => 301,
            'type'        => $type,
            'entity_id'   => $entityId,
            'hits'        => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') return '/';

        // remove domain if accidentally passed a full URL
        $parsed = parse_url($path);
        if (is_array($parsed) && isset($parsed['path'])) {
            $path = $parsed['path'];
            if (!empty($parsed['query'])) {
                $path .= '?' . $parsed['query'];
            }
        }

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }
}
