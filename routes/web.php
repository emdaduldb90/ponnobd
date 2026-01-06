<?php

use Livewire\Livewire;
use App\Livewire\AboutUs;
use App\Livewire\ContactUs;
use App\Livewire\Frontend\Blog;
use App\Livewire\Frontend\BlogDetails;
use App\Livewire\Frontend\Cart;
use App\Livewire\Frontend\Checkout;
use App\Livewire\Frontend\Customer\Dashboard;
use App\Livewire\Frontend\Customer\MyProfile;
use App\Livewire\Frontend\Customer\OrderDetails;
use App\Livewire\Frontend\Customer\Orders;
use App\Livewire\Frontend\Index;
use App\Livewire\Frontend\Shop;
use App\Livewire\Frontend\Wishlist;
use App\Livewire\OrderSuccess;
use App\Livewire\Page;
use App\Livewire\ProductOrCategory;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

use App\Http\Controllers\Backend\ProductController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', Index::class)->name('home');
Route::get('shop', Shop::class)->name('shop');

Route::get('/blog', Blog::class)->name('blog');
Route::get('/blog/{slug}', BlogDetails::class)->name('blog.details');

Route::get('page/{slug}', Page::class)->name('page');
Route::get('about-us', AboutUs::class)->name('about.us');
Route::get('contact-us', ContactUs::class)->name('contact.us');

Route::get('wishlists', Wishlist::class)->name('wishlist');
Route::get('cart', Cart::class)->name('cart');
Route::get('checkout', Checkout::class)->name('checkout');
Route::get('order/success/{order_id}', OrderSuccess::class)->name('order.success');


/**
 * ✅ Meta Catalog CSV Feed (Laravel route)
 * URL: https://ponnobd.com/meta/catalog.csv
 */
Route::get('/meta/catalog.csv', function () {
    $path = storage_path('app/uploads/meta/catalog.csv');

    if (!file_exists($path)) {
        abort(404, 'Catalog CSV not generated yet.');
    }

    if (!is_readable($path)) {
        abort(500, 'Catalog CSV file is not readable (permission issue).');
    }

    return response()->file($path, [
        'Content-Type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'inline; filename="catalog.csv"',
        'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
    ]);
})->name('meta.catalog.csv');


Route::middleware('auth')->prefix('customer')->name('customer.')->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');
    Route::get('profile', MyProfile::class)->name('profile');
    Route::get('orders', Orders::class)->name('orders');
    Route::get('order/details/{id}', OrderDetails::class)->name('order.details');
});


Route::prefix('uploader')->name('uploader.')->group(function () {
    Route::post('/', [App\Http\Controllers\UploaderController::class, 'show_uploader']);
    Route::post('upload', [App\Http\Controllers\UploaderController::class, 'upload']);
    Route::get('get_uploaded_files', [App\Http\Controllers\UploaderController::class, 'get_uploaded_files'])->name('get.uploaded.files');
    Route::post('get_file_by_ids', [App\Http\Controllers\UploaderController::class, 'get_preview_files'])->name('get.preview.files');
    Route::get('download/{id}', [App\Http\Controllers\UploaderController::class, 'attachment_download'])->name('download.attachment');
});


// Social Login
Route::get('auth/{provider}/callback', [App\Http\Controllers\Auth\SocialLoginController::class, 'providerCallback']);
Route::get('auth/{provider}', [App\Http\Controllers\Auth\SocialLoginController::class, 'redirectToProvider'])->name('social.redirect');


// UI Routes
Auth::routes();


// ✅ Product review submit (must be before catch-all)
Route::post('/{product}/reviews', [ProductController::class, 'postReview'])->name('reviews.store');


/**
 * ✅ DEBUG ROUTE (optional)
 */
Route::get('dev/nullable', function () {
    App\Models\Product::query()->chunkById(200, function ($products) {
        foreach ($products as $product) {
            $product->attributes = null;
            $product->save();
        }
    });

    return "Success!";
})->middleware('auth');


/**
 * ✅ OPTIONAL: Normalize “bad slugs” at the routing layer (safe)
 * - Removes zero-width / hidden chars from URL
 * - Redirects to cleaned URL (301)
 *
 * Note: This does NOT change DB. DB fix + SEO redirects should be handled by your FixBadSlugs command + seo_redirects table.
 */
Route::get('/__slug-normalize/{slug}', function ($slug) {
    $clean = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\p{C}]/u', '', (string) $slug) ?? (string) $slug;
    $clean = trim($clean);

    // If nothing to normalize, just 404 (not used normally)
    abort_if($clean === '' || $clean === $slug, 404);

    return redirect()->to(url('/' . $clean), 301);
})->where('slug', '.*');


/**
 * ✅ Product/Category Catch-All (ALWAYS KEEP LAST)
 * - Make sure it doesn't swallow known routes (blog, shop, cart, etc.)
 * - Use a constraint to block reserved words (best practice)
 */
Route::get('/{slug}', ProductOrCategory::class)
    ->where('slug', '^(?!shop$|blog$|page$|about-us$|contact-us$|wishlists$|cart$|checkout$|order$|customer$|uploader$|auth$|login$|register$|password$|meta$|dev$|__slug-normalize$).+')
    ->name('product.details');
