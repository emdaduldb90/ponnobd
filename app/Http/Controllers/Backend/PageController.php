<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pages = Page::latest()->paginate(20);

        return view('backend.pages.index', compact('pages'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.pages.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255|unique:pages,name',
            'slug'            => 'nullable|string|max:255|unique:pages,slug',
            'content'         => 'required|string',
            'meta_title'      => 'nullable|string|max:255',
            'meta_description'=> 'nullable|string|max:2000',
            'keywords'        => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $name = $this->sanitizeText($request->name);

            $page = new Page();
            $page->name = $name;
            $page->type = 'custom';

            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $page->slug = $this->uniquePageSlug($baseSlug);

            $page->content = $request->content;

            // SEO/AEO meta fallback
            $page->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $plain = $this->sanitizeText(strip_tags((string) $request->content));
            $page->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : Str::limit($plain !== '' ? $plain : ("Learn more about ".$name."."), 160, '...');

            $page->keywords = $request->keywords;

            $page->save();

            DB::commit();

            return to_route('pages.index')->with('success', 'Page has been created successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Page store failed', ['error' => $th->getMessage()]);
            return to_route('pages.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $page = Page::findOrFail($id);

        return view('backend.pages.edit', compact('page'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name'            => ['required','string','max:255', Rule::unique('pages', 'name')->ignore($id)],
            'slug'            => ['nullable','string','max:255', Rule::unique('pages', 'slug')->ignore($id)],
            'content'         => 'required|string',
            'meta_title'      => 'nullable|string|max:255',
            'meta_description'=> 'nullable|string|max:2000',
            'keywords'        => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $page = Page::findOrFail($id);
            $oldSlug = (string) $page->slug;

            $name = $this->sanitizeText($request->name);
            $page->name = $name;

            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($name);

            $newSlug = $this->uniquePageSlug($baseSlug, $page->id);
            $page->slug = $newSlug;

            $page->content = $request->content;

            // SEO/AEO meta fallback
            $page->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $name;

            $plain = $this->sanitizeText(strip_tags((string) $request->content));
            $page->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : Str::limit($plain !== '' ? $plain : ("Learn more about ".$name."."), 160, '...');

            $page->keywords = $request->keywords;

            $page->save();

            // slug change হলে 301 map save (seo_redirects টেবিল থাকলে)
            if ($oldSlug && $newSlug && $oldSlug !== $newSlug) {
                // NOTE: যদি তোমার public route /page/{slug} হয় তাহলে এটাই ঠিক।
                // যদি route /pages/{slug} হয়, এই prefix বদলে দিও।
                $this->storeSeoRedirectIfPossible(
                    '/page/'.$oldSlug,
                    '/page/'.$newSlug,
                    'page',
                    (int) $page->id
                );
            }

            DB::commit();

            return to_route('pages.index')->with('success', 'Page has been updated successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Page update failed', ['page_id' => $id, 'error' => $th->getMessage()]);
            return to_route('pages.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            Page::destroy($id);
            return to_route('pages.index')->with('success', 'Page deleted successfully!');
        } catch (\Throwable $th) {
            Log::error('Page delete failed', ['page_id' => $id, 'error' => $th->getMessage()]);
            return to_route('pages.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    public function aboutUs()
    {
        return view('backend.pages.about');
    }

    public function contactUs()
    {
        return view('backend.pages.contact');
    }

    public function home()
    {
        return view('backend.pages.home');
    }

    public function footer()
    {
        return view('backend.pages.footer');
    }

    public function header()
    {
        return view('backend.pages.header');
    }

    public function system()
    {
        return view('backend.pages.system');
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

        return $slug ?: 'page';
    }

    private function uniquePageSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 2;

        while (
            Page::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function storeSeoRedirectIfPossible(string $from, string $to, string $type = 'page', ?int $entityId = null): void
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
