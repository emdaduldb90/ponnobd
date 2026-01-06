<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMetaCatalogCsv extends Command
{
    protected $signature = 'meta:catalog-csv';
    protected $description = 'Generate Meta (Facebook) product catalog CSV feed';

    public function handle()
    {
        $baseUrl = rtrim(config('app.url'), '/');

        // CSV file will be stored at: storage/app/uploads/meta/catalog.csv
        $relativePath = 'uploads/meta/catalog.csv';
        $fullPath = storage_path('app/' . $relativePath);

        if (!is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0775, true);
        }

        $fp = fopen($fullPath, 'w');

        // CSV headers for Meta/Commerce Manager
        fputcsv($fp, [
            'id',
            'title',
            'description',
            'availability',
            'condition',
            'price',
            'link',
            'image_link',
            'brand',
        ]);

        DB::table('products')
            ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
            ->select([
                'products.id',
                'products.name',
                'products.slug',
                'products.thumbnail_img',
                'products.featured_img',
                'products.photos',
                'products.short_description',
                'products.description',
                'products.unit_price',
                'products.discount',
                'products.variant_product',
                'products.current_stock',
                'products.status',
                'brands.name as brand_name',
            ])
            ->orderBy('products.id', 'desc')
            ->chunk(500, function ($products) use ($fp, $baseUrl) {

                $ids = $products->pluck('id')->all();

                $variantAgg = DB::table('product_stocks')
                    ->selectRaw('product_id, MIN(price) as min_price, SUM(qty) as total_qty')
                    ->whereIn('product_id', $ids)
                    ->groupBy('product_id')
                    ->get()
                    ->keyBy('product_id');

                // Preload uploads file_name for this chunk (performance)
                $uploadIds = [];
                foreach ($products as $p) {
                    foreach ([$p->thumbnail_img, $p->featured_img] as $maybe) {
                        if ($maybe !== null && ctype_digit((string) $maybe)) $uploadIds[] = (int) $maybe;
                    }

                    // photos json: [{"id":123},{"id":456}]
                    $photos = json_decode((string) $p->photos, true);
                    if (is_array($photos) && isset($photos[0]['id']) && ctype_digit((string) $photos[0]['id'])) {
                        $uploadIds[] = (int) $photos[0]['id'];
                    }
                }

                $uploadMap = [];
                if (!empty($uploadIds)) {
                    $uploadIds = array_values(array_unique($uploadIds));
                    $uploadMap = DB::table('uploads')
                        ->whereIn('id', $uploadIds)
                        ->pluck('file_name', 'id')
                        ->toArray();
                }

                foreach ($products as $p) {

                    // আপনার প্রজেক্টে publish স্ট্যাটাস থাকলে
                    if ($p->status !== 'publish') continue;

                    $id = (string) $p->id;
                    $title = $this->clean((string) $p->name);

                    $descRaw = $p->short_description ?: $p->description;
                    $desc = $this->clean(strip_tags((string) $descRaw));

                    // Your product route is "/{slug}"
                    $link = $baseUrl . '/' . ltrim((string) $p->slug, '/');

                    // Pick image: thumbnail > featured > first gallery photo
                    $imageLink = $this->resolveImageUrl($p->thumbnail_img, $uploadMap, $baseUrl);
                    if (!$imageLink) $imageLink = $this->resolveImageUrl($p->featured_img, $uploadMap, $baseUrl);

                    if (!$imageLink) {
                        $photos = json_decode((string) $p->photos, true);
                        $first = (is_array($photos) && isset($photos[0]['id'])) ? $photos[0]['id'] : null;
                        $imageLink = $this->resolveImageUrl($first, $uploadMap, $baseUrl);
                    }

                    // If no image, skip (Meta often rejects empty images)
                    if (!$imageLink) continue;

                    // ✅ আপনার সার্ভারে যেহেতু ইমেজ ঠিকমতো কাজ করে /public/uploads/... এ
                    // তাই এখানে forced করে দিলাম:
                    $imageLink = $this->forcePublicUploadsUrl($imageLink, $baseUrl);

                    // Stock & price
                    $stock = (int) ($p->current_stock ?? 0);

                    $basePrice = (float) ($p->unit_price ?? 0);
                    $salePrice = (float) ($p->discount ?? 0);
                    $finalPrice = ($salePrice > 0 && $salePrice < $basePrice) ? $salePrice : $basePrice;

                    // Variant product হলে product_stocks থেকে নেবে
                    if ((int) $p->variant_product === 1 && isset($variantAgg[$p->id])) {
                        $finalPrice = (float) $variantAgg[$p->id]->min_price;
                        $stock = (int) $variantAgg[$p->id]->total_qty;
                    }

                    /**
                     * ✅ আপনার চাওয়া পরিবর্তন:
                     * Out of stock হলে CSV থেকে বাদ
                     */
                    if ($stock <= 0) {
                        continue;
                    }

                    $availability = 'in stock'; // কারণ out-of-stock আমরা বাদ দিয়েছি
                    $condition = 'new';
                    $price = number_format(max($finalPrice, 0), 2, '.', '') . ' BDT';

                    // brand clean (fallback)
                    $brand = $this->clean((string) ($p->brand_name ?: config('app.name')));

                    fputcsv($fp, [
                        $id,
                        $title,
                        $desc,
                        $availability,
                        $condition,
                        $price,
                        $link,
                        $imageLink,
                        $brand,
                    ]);
                }
            });

        fclose($fp);

        // Feed URL (আপনার রুট/সার্ভিং অনুযায়ী)
        $publicUrl = $baseUrl . '/uploads/meta/catalog.csv';
        $this->info("✅ Catalog CSV generated: {$publicUrl}");

        return self::SUCCESS;
    }

    private function resolveImageUrl($value, array $uploadMap, string $baseUrl): ?string
    {
        if ($value === null) return null;
        $v = trim((string) $value);
        if ($v === '') return null;

        // Already full URL
        if (preg_match('~^https?://~i', $v)) return $v;

        // Upload ID
        if (ctype_digit($v)) {
            $id = (int) $v;
            if (isset($uploadMap[$id]) && $uploadMap[$id]) {
                return $baseUrl . '/' . ltrim($uploadMap[$id], '/'); // e.g. uploads/all/xxx.webp
            }
            return null;
        }

        // Path string
        return $baseUrl . '/' . ltrim($v, '/');
    }

    /**
     * ✅ Force image_link to use: /public/uploads/...
     * Also fixes spaces -> %20
     */
    private function forcePublicUploadsUrl(string $url, string $baseUrl): string
    {
        $url = trim($url);

        // Space fix (Meta crawler safe)
        $url = str_replace(' ', '%20', $url);

        // If full URL, normalize path
        if (preg_match('~^https?://~i', $url)) {

            // Convert: https://domain.com/uploads/...  => https://domain.com/public/uploads/...
            $url = preg_replace(
                '~^' . preg_quote($baseUrl, '~') . '/uploads/~',
                $baseUrl . '/public/uploads/',
                $url
            );

            return $url;
        }

        // If relative path:
        if (str_starts_with($url, 'uploads/')) {
            $url = 'public/' . $url;
        }

        if (str_starts_with($url, '/uploads/')) {
            $url = '/public' . $url;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
    }

    private function clean(string $text): string
    {
        $text = str_replace(["\r", "\n", "\t"], ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
