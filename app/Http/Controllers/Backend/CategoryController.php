<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = Category::withCount('products')
            ->with('parentCategory')
            ->when(request('search'), function ($query) {
                $search = trim((string) request('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', '%'.$search.'%')
                      ->orWhere('slug', 'LIKE', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20);

        return view('backend.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.categories.create', [
            'categories' => Category::withCount('products')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'parent_category_id' => 'nullable|exists:categories,id',
            'icon'               => 'nullable|string|max:255',
            'slug'               => 'nullable|string|max:255',
            'meta_keywords'      => 'nullable|string|max:1000',
            'meta_title'         => 'nullable|string|max:255',
            'meta_description'   => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $name = $this->sanitizeText($request->name);

            $category = new Category();
            $category->name = $name;

            // Slug (sanitize + unique)
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $category->slug = $this->uniqueCategorySlug($baseSlug);

            $category->description = $request->description;
            $category->parent_id   = $request->parent_category_id;
            $category->icon        = $request->icon;

            $category->meta_keywords = $request->meta_keywords;

            // Meta fallback (SEO/AEO better)
            $category->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $category->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : $this->buildMetaDescription($category);

            $category->save();

            DB::commit();

            return to_route('categories.index')->with('success', 'Category added successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Category store failed', [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);

            return to_route('categories.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $category   = Category::findOrFail($id);
        $categories = Category::withCount('products')->get();

        return view('backend.categories.edit', compact('category', 'categories'));
    }

    /**
     * Category featured
     */
    public function updateFeatured(Request $request)
    {
        $category = Category::findOrFail($request->id);
        $category->featured = $request->status;
        if ($category->save()) {
            return 1;
        }
        return 0;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name'               => 'required|string|max:255',
            'description'        => 'nullable|string',
            'parent_category_id' => 'nullable|exists:categories,id',
            'icon'               => 'nullable|string|max:255',
            'slug'               => 'nullable|string|max:255',
            'meta_keywords'      => 'nullable|string|max:1000',
            'meta_title'         => 'nullable|string|max:255',
            'meta_description'   => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $category = Category::findOrFail($id);
            $oldSlug  = (string) $category->slug;

            $name = $this->sanitizeText($request->name);
            $category->name = $name;

            // Slug handling
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            // unique excluding current
            $newSlug = $this->uniqueCategorySlug($baseSlug, $category->id);
            $category->slug = $newSlug;

            $category->description = $request->description;
            $category->parent_id   = $request->parent_category_id;
            $category->icon        = $request->icon;

            $category->meta_keywords = $request->meta_keywords;

            $category->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $category->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : $this->buildMetaDescription($category);

            $category->save();

            // যদি slug পরিবর্তন হয় → 301 redirect map save
            if ($oldSlug && $newSlug && $oldSlug !== $newSlug) {
                $this->storeSeoRedirectIfPossible(
                    '/category/'.$oldSlug,
                    '/category/'.$newSlug,
                    'category',
                    (int) $category->id
                );
            }

            DB::commit();

            return to_route('categories.index')->with('success', 'Category updated successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Category update failed', [
                'category_id' => $id,
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);

            return to_route('categories.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = Category::withCount('products')->findOrFail($id);

        try {
            DB::beginTransaction();

            // Child category orphan না হয় (যদি children relation থাকে না থাকলেও query safe)
            Category::where('parent_id', $category->id)->update(['parent_id' => null]);

            // Pivot delete
            ProductCategories::where('category_id', $category->id)->delete();

            $category->delete();

            DB::commit();

            return back()->with('success', 'Category deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Category delete failed', [
                'category_id' => $id,
                'error' => $th->getMessage(),
            ]);

            return back()->with('error', 'Sorry, something went wrong!');
        }
    }

    public function bulkDelete(Request $request)
    {
        $ids = explode(',', (string) $request->ids);

        if (is_array($ids)) {
            foreach ($ids as $id) {
                $id = trim((string) $id);
                if ($id !== '') {
                    $this->destroy($id);
                }
            }

            session()->flash('success', count(array_filter($ids)).' Bulk deleted successfully!');
            return 1;
        }

        session()->flash('error', 'Whoops, something went wrong!');
        return 1;
    }

    /* =========================
     * Helpers (SEO/AEO safe)
     * ========================= */

    private function sanitizeText(?string $text): string
    {
        $text = (string) $text;

        // Remove zero-width & non-printing chars
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u', '', $text);

        // Normalize whitespace
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }

    private function slugify(?string $text): string
    {
        $clean = $this->sanitizeText($text);
        $slug  = Str::slug($clean, '-');

        return $slug ?: 'category';
    }

    private function uniqueCategorySlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 2;

        while (
            Category::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function buildMetaDescription(Category $category): string
    {
        // Prefer description if exists
        $raw = $category->meta_description ?: $category->description ?: '';
        $raw = strip_tags((string) $raw);
        $raw = $this->sanitizeText($raw);

        if ($raw !== '') {
            return Str::limit($raw, 160, '...');
        }

        // Template fallback (not too spammy)
        $name = $this->sanitizeText($category->name);
        return Str::limit("Explore {$name} products in Bangladesh with updated price, features, and availability at Ponnobd.", 160, '...');
    }

    private function storeSeoRedirectIfPossible(string $from, string $to, string $type = 'category', ?int $entityId = null): void
    {
        // Only insert if seo_redirects table exists
        try {
            if (!DB::getSchemaBuilder()->hasTable('seo_redirects')) {
                return;
            }

            $from = '/'.ltrim($from, '/');
            $to   = '/'.ltrim($to, '/');

            // prevent duplicates
            $exists = DB::table('seo_redirects')
                ->where('from_path', $from)
                ->exists();

            if ($exists) return;

            DB::table('seo_redirects')->insert([
                'from_path'   => $from,
                'to_path'     => $to,
                'http_code'   => 301,
                'type'        => $type,
                'entity_id'   => $entityId,
                'is_active'   => 1,
                'hits'        => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('SEO redirect insert skipped', [
                'from' => $from,
                'to'   => $to,
                'err'  => $e->getMessage(),
            ]);
        }
    }
}
