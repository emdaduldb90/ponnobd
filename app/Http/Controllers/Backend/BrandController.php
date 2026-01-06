<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $brands = Brand::withCount('products')
            ->when(request('search'), function ($query) {
                $search = trim((string) request('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', '%'.$search.'%')
                      ->orWhere('slug', 'LIKE', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20);

        return view('backend.brands.index', compact('brands'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.brands.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'logo'             => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $name = $this->sanitizeText($request->name);

            $brand = new Brand();
            $brand->name = $name;
            $brand->description = $request->description;
            $brand->logo = $request->logo;

            // Slug (sanitize + unique)
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $brand->slug = $this->uniqueBrandSlug($baseSlug);

            // Meta fallback
            $brand->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $brand->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : $this->buildMetaDescription($brand);

            $brand->save();

            DB::commit();

            return to_route('brand.index')->with('success', 'Brand added successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Brand store failed', [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);

            return to_route('brand.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $brand = Brand::findOrFail($id);

        return view('backend.brands.edit', compact('brand'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'logo'             => 'required|string|max:255',
            'slug'             => 'nullable|string|max:255',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $brand = Brand::findOrFail($id);
            $oldSlug = (string) $brand->slug;

            $name = $this->sanitizeText($request->name);

            $brand->name = $name;
            $brand->description = $request->description;
            $brand->logo = $request->logo;

            // Slug (sanitize + unique excluding current)
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $newSlug = $this->uniqueBrandSlug($baseSlug, $brand->id);
            $brand->slug = $newSlug;

            // Meta fallback
            $brand->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $brand->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : $this->buildMetaDescription($brand);

            $brand->save();

            // slug change হলে 301 map save (seo_redirects টেবিল থাকলে)
            if ($oldSlug && $newSlug && $oldSlug !== $newSlug) {
                $this->storeSeoRedirectIfPossible(
                    '/brand/'.$oldSlug,
                    '/brand/'.$newSlug,
                    'brand',
                    (int) $brand->id
                );
            }

            DB::commit();

            return to_route('brand.index')->with('success', 'Brand updated successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Brand update failed', [
                'brand_id' => $id,
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);

            return to_route('brand.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $brand = Brand::withCount('products')->findOrFail($id);

        try {
            DB::beginTransaction();

            // যদি products থাকে, safe delete: brand_id null করে দিচ্ছি (FK error avoid)
            if (($brand->products_count ?? 0) > 0) {
                DB::table('products')->where('brand_id', $brand->id)->update(['brand_id' => null]);
            }

            $brand->delete();

            DB::commit();

            return back()->with('success', 'Brand deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Brand delete failed', [
                'brand_id' => $id,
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

        return $slug ?: 'brand';
    }

    private function uniqueBrandSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 2;

        while (
            Brand::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function buildMetaDescription(Brand $brand): string
    {
        $raw = $brand->meta_description ?: $brand->description ?: '';
        $raw = strip_tags((string) $raw);
        $raw = $this->sanitizeText($raw);

        if ($raw !== '') {
            return Str::limit($raw, 160, '...');
        }

        $name = $this->sanitizeText($brand->name);

        return Str::limit("Explore {$name} products in Bangladesh with updated price, features, and availability at Ponnobd.", 160, '...');
    }

    private function storeSeoRedirectIfPossible(string $from, string $to, string $type = 'brand', ?int $entityId = null): void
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
