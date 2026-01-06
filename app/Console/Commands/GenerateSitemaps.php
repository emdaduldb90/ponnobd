<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class GenerateSitemaps extends Command
{
    protected $signature = 'sitemap:generate {--path= : Output path for sitemap.xml (optional)}';
    protected $description = 'Generate sitemap(s) safely with sitemap index + clean slugs + consistent base URL';

    // Google limits: 50,000 URLs / file. Safe buffer:
    private int $maxUrlsPerFile = 45000;

    public function handle(): int
    {
        try {
            $baseUrl = $this->normalizeBaseUrl(config('app.url') ?: env('APP_URL') ?: 'https://ponnobd.com');

            // Default output: public/sitemap.xml
            $defaultPath = public_path('sitemap.xml');
            $outputPath  = $this->option('path') ? $this->option('path') : $defaultPath;

            // Ensure directory exists
            $dir = dirname($outputPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            // Determine public-relative URL prefix for sitemap files
            [$urlPrefix, $writeDir] = $this->detectPublicUrlPrefixAndDir($dir);

            // We'll generate multiple sitemap files and create an index at sitemap.xml
            $indexFiles = []; // each item: ['loc' => '...', 'lastmod' => 'YYYY-MM-DD']

            // Helper to create a new sitemap urlset writer
            $openSitemap = function (string $filename) use ($writeDir, &$indexFiles, $baseUrl, $urlPrefix) {
                $path = rtrim($writeDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

                $writer = new \XMLWriter();
                $writer->openURI($path);
                $writer->startDocument('1.0', 'UTF-8');
                $writer->setIndent(true);
                $writer->startElement('urlset');
                $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

                $loc = rtrim($baseUrl, '/') . $urlPrefix . '/' . $filename;
                $indexFiles[] = [
                    'loc' => $loc,
                    'lastmod' => now()->toDateString(),
                ];

                return [$writer, $path];
            };

            // 1) Static URLs sitemap
            [$wStatic, $staticPath] = $openSitemap('sitemap-static.xml');

            $today = now()->toDateString();
            $this->writeUrl($wStatic, $baseUrl . '/', $today, 'daily', '1.0');
            $this->writeUrl($wStatic, $baseUrl . '/shop', $today, 'daily', '0.9');
            $this->writeUrl($wStatic, $baseUrl . '/blog', $today, 'daily', '0.8');
            $this->writeUrl($wStatic, $baseUrl . '/about-us', $today, 'monthly', '0.5');
            $this->writeUrl($wStatic, $baseUrl . '/contact-us', $today, 'monthly', '0.5');

            $this->closeUrlset($wStatic);

            // 2) Pages sitemap -> /page/{slug}
            $this->generateModelSitemap(
                $openSitemap,
                $baseUrl,
                $urlPrefix,
                'sitemap-pages.xml',
                'App\\Models\\Page',
                '/page/',
                ['id', 'slug', 'updated_at'],
                null,
                'monthly',
                '0.6'
            );

            // 3) Blog sitemap -> /blog/{slug}
            $this->generateModelSitemap(
                $openSitemap,
                $baseUrl,
                $urlPrefix,
                'sitemap-blog.xml',
                'App\\Models\\Blog',
                '/blog/',
                ['id', 'slug', 'updated_at'],
                null,
                'weekly',
                '0.7'
            );

            // 4) Categories sitemap -> catch-all /{slug}
            $this->generateModelSitemap(
                $openSitemap,
                $baseUrl,
                $urlPrefix,
                'sitemap-categories.xml',
                'App\\Models\\Category',
                '/',
                ['id', 'slug', 'updated_at'],
                null,
                'weekly',
                '0.8'
            );

            // 5) Products sitemap -> catch-all /{slug} with chunked + split files
            $this->generateProductsSitemaps($openSitemap, $baseUrl, $urlPrefix);

            // Finally: write sitemap index to $outputPath (default public/sitemap.xml)
            $this->writeSitemapIndex($outputPath, $indexFiles);

            $this->info("✅ Sitemap index generated!");
            $this->info("🌐 Base URL: {$baseUrl}");
            $this->info("📍 Index: {$outputPath}");
            $this->info("🧩 Files: " . count($indexFiles));

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error("❌ Sitemap generation failed: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function generateModelSitemap(
        callable $openSitemap,
        string $baseUrl,
        string $urlPrefix,
        string $filename,
        string $modelClass,
        string $prefix,
        array $selectColumns,
        ?callable $extraQueryFilter,
        string $changefreq,
        string $priority
    ): void {
        if (!class_exists($modelClass)) {
            return;
        }

        [$writer, $path] = $openSitemap($filename);

        $model = new $modelClass;
        $table = $model->getTable();

        $query = $modelClass::query()
            ->select($this->safeSelect($table, $selectColumns))
            ->whereNotNull('slug')
            ->orderBy('id');

        if ($extraQueryFilter) {
            $query = $extraQueryFilter($query) ?? $query;
        }

        $query->chunkById(2000, function ($rows) use ($writer, $baseUrl, $prefix, $changefreq, $priority) {
            foreach ($rows as $row) {
                $slug = $this->cleanSlug($row->slug ?? null);
                if (!$slug) continue;

                // prefix may already be '/' or '/page/'
                $url = rtrim($baseUrl, '/') . $prefix . rawurlencode($slug);
                $lastmod = $this->lastmod($row->updated_at ?? null);

                $this->writeUrl($writer, $url, $lastmod, $changefreq, $priority);
            }
        });

        $this->closeUrlset($writer);
    }

    private function generateProductsSitemaps(callable $openSitemap, string $baseUrl, string $urlPrefix): void
    {
        $productClass = 'App\\Models\\Product';
        if (!class_exists($productClass)) return;

        $table = (new $productClass)->getTable();

        $query = $productClass::query()
            ->select($this->safeSelect($table, ['id', 'slug', 'updated_at', 'status']))
            ->whereNotNull('slug')
            ->orderBy('id');

        // If status exists, keep only publish
        if (Schema::hasColumn($table, 'status')) {
            $query->where('status', 'publish');
        }

        $fileIndex = 1;
        $urlCount  = 0;

        [$writer, $path] = $openSitemap('sitemap-products-' . $fileIndex . '.xml');

        $query->chunkById(2000, function ($rows) use (&$writer, $openSitemap, $baseUrl, &$fileIndex, &$urlCount) {
            foreach ($rows as $row) {
                $slug = $this->cleanSlug($row->slug ?? null);
                if (!$slug) continue;

                // Split file if too many URLs
                if ($urlCount >= $this->maxUrlsPerFile) {
                    $this->closeUrlset($writer);

                    $fileIndex++;
                    $urlCount = 0;
                    [$writer, $newPath] = $openSitemap('sitemap-products-' . $fileIndex . '.xml');
                }

                $url = rtrim($baseUrl, '/') . '/' . rawurlencode($slug);
                $lastmod = $this->lastmod($row->updated_at ?? null);

                $this->writeUrl($writer, $url, $lastmod, 'weekly', '0.9');
                $urlCount++;
            }
        });

        $this->closeUrlset($writer);
    }

    private function writeSitemapIndex(string $outputPath, array $files): void
    {
        $writer = new \XMLWriter();
        $writer->openURI($outputPath);
        $writer->startDocument('1.0', 'UTF-8');
        $writer->setIndent(true);

        $writer->startElement('sitemapindex');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($files as $f) {
            $writer->startElement('sitemap');
            $writer->writeElement('loc', $f['loc']);
            $writer->writeElement('lastmod', $f['lastmod'] ?? now()->toDateString());
            $writer->endElement(); // sitemap
        }

        $writer->endElement(); // sitemapindex
        $writer->endDocument();
        $writer->flush();
    }

    private function closeUrlset(\XMLWriter $writer): void
    {
        $writer->endElement(); // urlset
        $writer->endDocument();
        $writer->flush();
    }

    private function safeSelect(string $table, array $cols): array
    {
        $final = [];
        foreach ($cols as $c) {
            if (Schema::hasColumn($table, $c)) $final[] = $c;
        }

        // Ensure id exists for chunkById
        if (!in_array('id', $final, true)) $final[] = 'id';

        // Ensure slug exists
        if (!in_array('slug', $final, true) && Schema::hasColumn($table, 'slug')) $final[] = 'slug';

        return array_values(array_unique($final));
    }

    private function writeUrl(\XMLWriter $writer, string $loc, string $lastmod, string $changefreq, string $priority): void
    {
        $writer->startElement('url');
        $writer->writeElement('loc', $loc);
        $writer->writeElement('lastmod', $lastmod);
        $writer->writeElement('changefreq', $changefreq);
        $writer->writeElement('priority', $priority);
        $writer->endElement(); // url
    }

    private function lastmod($updatedAt): string
    {
        try {
            if ($updatedAt instanceof Carbon) return $updatedAt->toDateString();
            if (!empty($updatedAt)) return Carbon::parse($updatedAt)->toDateString();
        } catch (\Throwable $e) {}

        return now()->toDateString();
    }

    /**
     * Cleans slug:
     * - trims
     * - removes zero-width chars + control chars (\p{C})
     * - normalizes spaces to hyphen
     */
    private function cleanSlug(?string $slug): string
    {
        if (!$slug) return '';

        $slug = trim((string) $slug);
        $slug = trim($slug, "/ \t\n\r\0\x0B");

        // Remove ALL invisible/control chars (includes zero-width -> e2808b issues)
        $slug = preg_replace('/[\p{C}]/u', '', $slug);

        // Normalize whitespace to hyphen
        $slug = preg_replace('/\s+/u', '-', $slug);

        // Cleanup repeated hyphens
        $slug = preg_replace('/-+/u', '-', $slug);

        return trim($slug, '-');
    }

    private function normalizeBaseUrl(string $url): string
    {
        $url = trim($url);

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $parts  = parse_url($url);
        $scheme = $parts['scheme'] ?? 'https';

        // Force HTTPS (best practice)
        $scheme = 'https';

        $host = $parts['host'] ?? '';
        $host = preg_replace('/^www\./i', '', $host);

        return rtrim($scheme . '://' . $host, '/');
    }

    /**
     * Detect:
     * - the directory to write files into
     * - the URL prefix corresponding to that directory (if inside public/)
     */
    private function detectPublicUrlPrefixAndDir(string $dir): array
    {
        $publicRoot = public_path();

        $realDir    = realpath($dir) ?: $dir;
        $realPublic = realpath($publicRoot) ?: $publicRoot;

        $urlPrefix = '';
        $writeDir  = $dir;

        // If output dir is inside public/, compute URL prefix (e.g. /sitemaps)
        if ($realDir && $realPublic && str_starts_with($realDir, $realPublic)) {
            $relative = trim(str_replace($realPublic, '', $realDir), DIRECTORY_SEPARATOR);
            $urlPrefix = $relative ? '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relative) : '';
            $writeDir  = $realDir;
        }

        return [$urlPrefix, $writeDir];
    }
}
