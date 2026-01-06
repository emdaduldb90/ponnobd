<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FixBadSlugs extends Command
{
    /**
     * Run:
     *  php artisan seo:fix-bad-slugs --dry-run
     *  php artisan seo:fix-bad-slugs
     *  php artisan seo:fix-bad-slugs --only=products
     *  php artisan seo:fix-bad-slugs --only=categories --limit=500
     */
    protected $signature = 'seo:fix-bad-slugs
        {--dry-run : Show what would change, but do not write}
        {--only=all : products|categories|pages|blog_posts|blog_categories|brands|all}
        {--limit=0 : Limit total processed per entity (0 = no limit)}
        {--chunk=200 : Chunk size for DB processing}';

    protected $description = 'Fix bad/encoded slugs (zero-width, non-printing) and create 301 redirects for changed URLs.';

    public function handle(): int
    {
        $only   = strtolower((string) $this->option('only'));
        $dryRun = (bool) $this->option('dry-run');
        $limit  = (int) $this->option('limit');
        $chunk  = max(50, (int) $this->option('chunk'));

        // Redirect table must exist for auto 301 mapping
        $hasRedirectTable = Schema::hasTable('seo_redirects');

        if (!$hasRedirectTable) {
            $this->warn("seo_redirects টেবিল পাওয়া যায়নি। Slug clean হবে, কিন্তু 301 redirect insert হবে না।");
        }

        $entities = $this->entities();

        if ($only !== 'all') {
            if (!isset($entities[$only])) {
                $this->error("Invalid --only={$only}. Allowed: " . implode(', ', array_keys($entities)));
                return self::FAILURE;
            }
            $entities = [$only => $entities[$only]];
        }

        $this->info("Starting FixBadSlugs " . ($dryRun ? '(DRY RUN)' : '(WRITE MODE)') . " ...");

        foreach ($entities as $key => $cfg) {
            $this->line(str_repeat('-', 70));
            $this->info("Entity: {$key}");

            $modelClass = $cfg['model'];
            $slugCol    = $cfg['slug_column'];
            $nameCol    = $cfg['name_column'] ?? null;
            $prefix     = $cfg['url_prefix'] ?? null; // null means "no public URL redirect mapping"
            $label      = $cfg['label'] ?? $key;

            $totalTouched = 0;
            $totalChanged = 0;
            $totalRedirects = 0;

            $query = $modelClass::query()->select(['id', $slugCol]);

            if ($nameCol) {
                $query->addSelect($nameCol);
            }

            // Only rows that likely have issues (still safe even if none)
            // e2808b appears as literal in some DB exports; also target unicode format/control chars.
            $query->where(function ($q) use ($slugCol) {
                $q->where($slugCol, 'LIKE', '%e2808b%')
                  ->orWhere($slugCol, 'LIKE', '%e2%80%8b%')
                  ->orWhereRaw("{$slugCol} REGEXP '[[:cntrl:]]'"); // fallback
            });

            if ($limit > 0) {
                $query->limit($limit);
            }

            $query->orderBy('id');

            $query->chunkById($chunk, function ($rows) use (
                &$totalTouched, &$totalChanged, &$totalRedirects,
                $modelClass, $slugCol, $nameCol, $prefix, $label, $dryRun, $hasRedirectTable
            ) {
                foreach ($rows as $row) {
                    $totalTouched++;

                    $oldSlug = (string) ($row->{$slugCol} ?? '');
                    $source  = $oldSlug;

                    // If slug empty, fallback to name (best effort)
                    if ($this->isBlank($source) && $nameCol) {
                        $source = (string) ($row->{$nameCol} ?? '');
                    }

                    $cleanSource = $this->sanitizeSlugSource($source);
                    $baseSlug    = Str::slug($cleanSource, '-');

                    // Final fallback if everything is empty
                    if ($this->isBlank($baseSlug)) {
                        $baseSlug = $label . '-' . $row->id;
                    }

                    // Ensure unique within the same table/model
                    $newSlug = $this->uniqueSlug($modelClass, $slugCol, $baseSlug, $row->id);

                    // If no change, skip
                    if ($newSlug === $oldSlug) {
                        continue;
                    }

                    $totalChanged++;

                    // Print change
                    $this->line(" - #{$row->id}: {$oldSlug}  =>  {$newSlug}");

                    if ($dryRun) {
                        // In dry-run, do not write anything
                        continue;
                    }

                    // Update slug
                    $model = $modelClass::find($row->id);
                    if (!$model) {
                        $this->warn("   ! Model not found for ID {$row->id}, skipped");
                        continue;
                    }

                    // Save new slug
                    $model->{$slugCol} = $newSlug;
                    $model->save();

                    // Create redirect mapping only if entity has public URL
                    if ($hasRedirectTable && $prefix !== null) {
                        $fromPath = $this->buildPath($prefix, $oldSlug);
                        $toPath   = $this->buildPath($prefix, $newSlug);

                        if ($fromPath !== $toPath) {
                            $ok = $this->upsertRedirect($fromPath, $toPath, $label, (int) $row->id);
                            if ($ok) $totalRedirects++;
                        }
                    }
                }
            });

            $this->info("Done: touched={$totalTouched}, changed={$totalChanged}, redirects={$totalRedirects}");
        }

        $this->line(str_repeat('-', 70));
        $this->info("FixBadSlugs completed.");

        return self::SUCCESS;
    }

    /**
     * Entity map:
     * - products & categories use catch-all /{slug} on your site, so prefix = ''.
     * - pages use /page/{slug}
     * - blog posts use /blog/{slug}
     * - blog_categories / brands: usually no direct public URL (keep null unless you have routes)
     */
    private function entities(): array
    {
        return [
            'products' => [
                'model'       => \App\Models\Product::class,
                'slug_column' => 'slug',
                'name_column' => 'name',
                'url_prefix'  => '', // catch-all /{slug}
                'label'       => 'product',
            ],
            'categories' => [
                'model'       => \App\Models\Category::class,
                'slug_column' => 'slug',
                'name_column' => 'name',
                'url_prefix'  => '', // catch-all /{slug}
                'label'       => 'category',
            ],
            'pages' => [
                'model'       => \App\Models\Page::class,
                'slug_column' => 'slug',
                'name_column' => 'name',
                'url_prefix'  => 'page/', // /page/{slug}
                'label'       => 'page',
            ],
            'blog_posts' => [
                'model'       => \App\Models\Blog::class,
                'slug_column' => 'slug',
                'name_column' => 'title',
                'url_prefix'  => 'blog/', // /blog/{slug}
                'label'       => 'blog',
            ],
            'blog_categories' => [
                'model'       => \App\Models\BlogCategory::class,
                'slug_column' => 'slug',
                'name_column' => 'name',
                'url_prefix'  => null, // no public route found in your web.php
                'label'       => 'blog_category',
            ],
            'brands' => [
                'model'       => \App\Models\Brand::class,
                'slug_column' => 'slug',
                'name_column' => 'name',
                'url_prefix'  => null, // set if you have brand route
                'label'       => 'brand',
            ],
        ];
    }

    private function sanitizeSlugSource(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove zero-width & soft-hyphen
        $value = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u', '', $value);

        // Remove control + format chars (covers many invisible chars)
        $value = preg_replace('/[\p{Cc}\p{Cf}]/u', '', $value);

        // Normalize whitespace
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim((string) $value);
    }

    private function uniqueSlug(string $modelClass, string $slugCol, string $baseSlug, int $ignoreId): string
    {
        $slug = $baseSlug;
        $i = 2;

        while ($modelClass::query()
            ->where($slugCol, $slug)
            ->where('id', '!=', $ignoreId)
            ->exists()
        ) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function buildPath(string $prefix, string $slug): string
    {
        $prefix = (string) $prefix;
        $slug   = (string) $slug;

        $path = trim($prefix . $slug);

        // Ensure leading slash
        $path = '/' . ltrim($path, '/');

        // Remove double slashes
        $path = preg_replace('#/+#', '/', $path);

        return $path;
    }

    /**
     * Upsert into seo_redirects table
     * Expected columns (recommended):
     * - from_path (unique)
     * - to_path
     * - http_code (301)
     * - type (product/category/page/blog/etc)
     * - entity_id
     * - is_active
     * - hits (optional)
     */
    private function upsertRedirect(string $fromPath, string $toPath, string $type, int $entityId): bool
    {
        try {
            // If your migration uses different column names, update here accordingly.
            DB::table('seo_redirects')->updateOrInsert(
                ['from_path' => $fromPath],
                [
                    'to_path'    => $toPath,
                    'http_code'  => 301,
                    'type'       => $type,
                    'entity_id'  => $entityId,
                    'is_active'  => 1,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            return true;
        } catch (\Throwable $e) {
            $this->warn("   ! Redirect insert failed for {$fromPath} => {$toPath}. " . $e->getMessage());
            return false;
        }
    }

    private function isBlank(?string $v): bool
    {
        return $v === null || trim($v) === '';
    }
}
