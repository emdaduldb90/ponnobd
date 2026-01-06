<?php

namespace App\Livewire\Frontend;

use App\Models\Brand;
use App\Models\Product;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Attributes\Locked;
use App\Models\Category as CategoryModel;

class Category extends Component
{
    use WithPagination;

    public $filters = [];

    #[Url]
    public $limit = 12;

    #[Url]
    public $sort = 'low';

    #[Url]
    public $availability;

    #[Locked]
    public $category = null;

    #[Url]
    public $brand;

    #[Url]
    public $maxPrice = '';

    #[Url]
    public $minPrice = '';

    public $category_id = null;

    public function mount($slug)
    {
        $slug = rawurldecode((string) $slug);
        $slug = $this->sanitizeSlug($slug);

        // slug candidates (original/clean)
        $slugCandidates = array_values(array_unique(array_filter([$slug])));

        $this->category = CategoryModel::whereIn('slug', $slugCandidates)->firstOrFail();
        $this->category_id = $this->category?->id;

        // Canonical redirect if URL slug != DB slug (zero-width/e2808b issues)
        if ($slug !== ($this->category?->slug ?? '')) {
            return redirect()->to(url('/' . ltrim($this->category->slug, '/')), 301);
        }
    }

    public function filterClear()
    {
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->availability = '';
        $this->brand = '';
        $this->filters = [];
        $this->resetPage();
    }

    public function setAvailability($availability)
    {
        $this->availability = $availability;
        $this->resetPage();
    }

    public function sortBy($sort)
    {
        $this->sort = match ($sort) {
            'oldest' => 'oldest',
            'latest' => 'latest',
            'low' => 'low',
            'high' => 'high',
            'popularity' => 'popularity',
            default => 'low',
        };

        $this->resetPage();
    }

    public function setLimit($limit)
    {
        $limit = (int) $limit;

        // Allowed limits (safe)
        $allowed = [12, 30, 50, 100];
        $this->limit = in_array($limit, $allowed, true) ? $limit : 12;

        $this->resetPage();
    }

    public function setBrand($id)
    {
        $this->brand = (string) $id;
        $this->resetPage();
    }

    #[On('refresh')]
    public function render()
    {
        // Base query (category scoped + published)
        $base = Product::publish()
            ->when($this->category_id, function ($query) {
                $query->whereHas('categories', function ($categories) {
                    $categories->where('category_id', $this->category_id);
                });
            });

        // -------- Products query --------
        $productsQuery = (clone $base)
            ->when($this->brand, fn ($query) => $query->where('brand_id', $this->brand))
            ->when(($this->minPrice !== '' || $this->maxPrice !== ''), function ($query) {
                $min = is_numeric($this->minPrice) ? (int) $this->minPrice : 0;
                $max = is_numeric($this->maxPrice) ? (int) $this->maxPrice : 999999999;

                if ($max < $min) {
                    [$min, $max] = [$max, $min];
                }

                $query->whereBetween('unit_price', [$min, $max]);
            })
            ->when($this->availability, function ($query) {
                if ($this->availability === 'in_stock') {
                    $query->where('current_stock', '>', 0);
                } else {
                    $query->where('current_stock', '<=', 0);
                }
            })
            ->when(count($this->filters) > 0, function ($query) {
                foreach ($this->filters as $key => $value) {
                    $key = (string) $key;
                    $value = (string) $value;

                    if ($value !== '') {
                        $query->whereJsonContains("attributes->$key", $value);
                    }
                }
            })
            ->when($this->sort, function ($query) {
                $query->when($this->sort === 'popularity', fn ($q) => $q->topSell());
                $query->when($this->sort === 'latest', fn ($q) => $q->latest());
                $query->when($this->sort === 'oldest', fn ($q) => $q->oldest());
                $query->when($this->sort === 'low', fn ($q) => $q->orderByPrice());
                $query->when($this->sort === 'high', fn ($q) => $q->orderByPrice('desc'));
            });

        // -------- Attributes (category scoped; published) --------
        $attribute_list = (clone $base)
            ->select('attributes')
            ->whereNotNull('attributes')
            ->pluck('attributes')
            ->reject(function ($attribute) {
                return (is_array($attribute) && count($attribute) === 0) || $attribute === null;
            });

        $attributesArray = $attribute_list->reduce(function ($carry, $item) {
            $carry = is_array($carry) ? $carry : [];

            if (is_array($item)) {
                foreach ($item as $key => $values) {
                    $key = (string) $key;

                    $vals = is_array($values) ? $values : (array) $values;

                    if (!isset($carry[$key])) {
                        $carry[$key] = $vals;
                    } else {
                        $carry[$key] = array_unique(array_merge($carry[$key], $vals));
                    }
                }
            }

            return $carry;
        }, []);

        $attributes = collect($attributesArray)->map(function ($vals) {
            $vals = is_array($vals) ? $vals : (array) $vals;
            $vals = array_values(array_unique(array_filter($vals, fn($v) => $v !== null && $v !== '')));
            sort($vals);
            return $vals;
        })->filter(fn($vals) => count($vals) > 0);

        // Attribute names map (avoid N+1 query in blade)
        $attributeIds = $attributes->keys()->map(fn($k) => (int) $k)->filter()->values();
        $attributeNames = $attributeIds->isNotEmpty()
            ? \App\Models\Attribute::whereIn('id', $attributeIds)->pluck('name', 'id')->toArray()
            : [];

        // -------- Brands (category scoped; published) --------
        $brandIds = (clone $base)
            ->whereNotNull('brand_id')
            ->distinct()
            ->pluck('brand_id');

        $brands = Brand::whereIn('id', $brandIds)->get();

        // ✅ Page title (for <title> tag in layout)
        $pageTitle = trim($this->category?->meta_title ?? '');
        if ($pageTitle === '') {
            $pageTitle = ($this->category?->name ?? 'Shop') . ' | ' . config('app.name');
        }

        return view('livewire.frontend.category', [
            'brands' => $brands,
            'products' => $productsQuery->paginate($this->limit),
            'attributes' => $attributes,
            'attributeNames' => $attributeNames,
        ])->title($pageTitle);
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
