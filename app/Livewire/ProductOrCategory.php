<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;
use App\Models\Category;
use Livewire\Attributes\Locked;

class ProductOrCategory extends Component
{
    #[Locked]
    public string $type = 'product';

    #[Locked]
    public string $slug = '';

    public ?Product $product = null;

    #[Locked]
    public ?Category $category = null;

    public function mount($slug)
    {
        $this->slug = rawurldecode((string) $slug);

        // ✅ sanitize: remove zero-width / non-printing chars + trim
        $cleanSlug = $this->sanitizeSlug($this->slug);

        // Candidate slugs (original + cleaned)
        $slugCandidates = array_values(array_unique(array_filter([$this->slug, $cleanSlug])));

        // 1) Try Product (publish only)
        $this->product = Product::query()
            ->publish()
            ->with(['categories.category', 'stocks', 'reviews.user'])
            ->whereIn('slug', $slugCandidates)
            ->first();

        if ($this->product) {
            $this->type = 'product';

            // Canonical redirect if URL slug != DB slug
            if ($this->slug !== $this->product->slug) {
                return redirect()->to(url('/' . ltrim($this->product->slug, '/')), 301);
            }

            return;
        }

        // 2) Try Category
        $category = Category::query()
            ->whereIn('slug', $slugCandidates)
            ->first();

        if ($category) {
            $this->type = 'category';
            $this->category = $category;

            // Canonical redirect if URL slug != DB slug
            if ($this->slug !== $category->slug) {
                return redirect()->to(url('/' . ltrim($category->slug, '/')), 301);
            }

            return;
        }

        // 3) OPTIONAL: SEO redirect old -> new
        if (class_exists(\App\Models\SeoRedirect::class)) {
            $path = ltrim(parse_url(url()->current(), PHP_URL_PATH) ?? '', '/');

            $redirect = \App\Models\SeoRedirect::query()
                ->where('is_active', 1)
                ->where('old_path', $path)
                ->first();

            if ($redirect && !empty($redirect->new_path)) {
                return redirect()->to(url('/' . ltrim($redirect->new_path, '/')), 301);
            }
        }

        abort(404);
    }

    public function render()
    {
        $title = config('app.name');

        if ($this->type === 'product' && $this->product) {
            $title = $this->product->meta_title ?: ($this->product->name ?: $title);
        }

        if ($this->type === 'category' && $this->category) {
            $title = $this->category->meta_title ?: ($this->category->name ?: $title);
        }

        return view('livewire.product-or-category')->title($title);
    }

    /**
     * Remove zero-width + non-printing characters that create e2808b spammy slugs
     */
    private function sanitizeSlug(string $slug): string
    {
        $slug = trim($slug);

        // Remove common zero-width characters: U+200B..U+200D, U+FEFF
        $slug = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $slug) ?? $slug;

        // Remove control characters (safe)
        $slug = preg_replace('/[\p{C}]/u', '', $slug) ?? $slug;

        return $slug;
    }
}
