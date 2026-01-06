<?php

namespace App\Http\Controllers\Backend\Blog;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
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
        $categories = BlogCategory::query()
            ->when(request('search'), function ($query) {
                $search = trim((string) request('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', '%'.$search.'%')
                      ->orWhere('slug', 'LIKE', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20);

        return view('backend.blog.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.blog.categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Keep your existing inputs, but validate properly
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            // extra fields are allowed (won't break old forms)
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
            'description' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $name = $this->sanitizeText($request->name);

            $category = new BlogCategory();
            $category->name = $name;

            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $category->slug = $this->uniqueBlogCategorySlug($baseSlug);

            // Optional fields (only if columns exist)
            $this->fillOptionalMeta($category, $request);

            $category->save();

            DB::commit();

            return to_route('blog.categories.index')->with('success', 'Category added successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('BlogCategory store failed', [
                'error' => $th->getMessage(),
            ]);

            return to_route('blog.categories.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $category = BlogCategory::findOrFail($id);

        return view('backend.blog.categories.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            // extra fields safe
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
            'description' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $category = BlogCategory::findOrFail($id);
            $oldSlug  = (string) $category->slug;

            $name = $this->sanitizeText($request->name);
            $category->name = $name;

            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $newSlug = $this->uniqueBlogCategorySlug($baseSlug, $category->id);
            $category->slug = $newSlug;

            // Optional meta
            $this->fillOptionalMeta($category, $request);

            $category->save();

            // slug change হলে 301 map save (seo_redirects টেবিল থাকলে)
            if ($oldSlug && $newSlug && $oldSlug !== $newSlug) {
                $this->storeSeoRedirectIfPossible(
                    '/blog/category/'.$oldSlug,
                    '/blog/category/'.$newSlug,
                    'blog_category',
                    (int) $category->id
                );
            }

            DB::commit();

            return to_route('blog.categories.index')->with('success', 'Category updated successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('BlogCategory update failed', [
                'blog_category_id' => $id,
                'error' => $th->getMessage(),
            ]);

            return to_route('blog.categories.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $category = BlogCategory::findOrFail($id);
            $category->delete();

            return back()->with('success', 'Category deleted successfully!');
        } catch (\Throwable $th) {
            Log::error('BlogCategory delete failed', [
                'blog_category_id' => $id,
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
        return 0;
    }

    /* =========================
     * Helpers (SEO/AEO safe)
     * ========================= */

    private function sanitizeText(?string $text): string
    {
        $text = (string) $text;

        // Remove zero-width & non-printing chars (e2808b stuff)
        $text = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00AD}]/u', '', $text);

        // Normalize whitespace
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }

    private function slugify(?string $text): string
    {
        $clean = $this->sanitizeText($text);
        $slug  = Str::slug($clean, '-');

        return $slug ?: 'blog-category';
    }

    private function uniqueBlogCategorySlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 2;

        while (
            BlogCategory::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function fillOptionalMeta(BlogCategory $category, Request $request): void
    {
        try {
            // description column (if exists)
            if ($this->hasColumn('blog_categories', 'description') && $request->filled('description')) {
                $category->description = $request->description;
            }

            // meta_title/meta_description columns (if exist)
            if ($this->hasColumn('blog_categories', 'meta_title')) {
                $category->meta_title = $request->filled('meta_title')
                    ? $this->sanitizeText($request->meta_title)
                    : $category->name;
            }

            if ($this->hasColumn('blog_categories', 'meta_description')) {
                $fallback = '';

                if ($this->hasColumn('blog_categories', 'description')) {
                    $fallback = strip_tags((string) ($category->description ?? ''));
                }

                $fallback = $this->sanitizeText($fallback);

                $category->meta_description = $request->filled('meta_description')
                    ? $this->sanitizeText($request->meta_description)
                    : Str::limit($fallback !== '' ? $fallback : ("Browse ".$category->name." blogs, guides, and updates."), 160, '...');
            }
        } catch (\Throwable $e) {
            // If any schema check fails, silently skip (won't break)
            Log::warning('fillOptionalMeta skipped', ['err' => $e->getMessage()]);
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        return DB::getSchemaBuilder()->hasColumn($table, $column);
    }

    private function storeSeoRedirectIfPossible(string $from, string $to, string $type = 'blog_category', ?int $entityId = null): void
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('seo_redirects')) {
                return;
            }

            $from = '/'.ltrim($from, '/');
            $to   = '/'.ltrim($to, '/');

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
