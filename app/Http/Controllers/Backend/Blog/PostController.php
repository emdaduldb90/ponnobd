<?php

namespace App\Http\Controllers\Backend\Blog;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $posts = Blog::query()
            ->when(request('search'), function ($query) {
                $search = trim((string) request('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'LIKE', '%'.$search.'%')
                      ->orWhere('slug', 'LIKE', '%'.$search.'%')
                      ->orWhere('meta_title', 'LIKE', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(20);

        return view('backend.blog.posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.blog.posts.create', [
            'categories' => BlogCategory::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title'             => 'required|string|max:255',
            'description'       => 'required|string',
            'category_id'       => 'required|exists:blog_categories,id',
            'thumbnail'         => 'nullable|string|max:2048',
            'thumbnail_alt'     => 'nullable|string|max:255',
            'slug'              => 'nullable|string|max:255', // user may provide or not
            'meta_title'        => 'nullable|string|max:255',
            'meta_description'  => 'nullable|string|max:2000',
            'meta_keywords'     => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $title = $this->sanitizeText($request->title);

            $post = new Blog();
            $post->title = $title;

            // slug sanitize + unique + fallback
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($title);

            $post->slug = $this->uniqueBlogSlug($baseSlug);

            $post->description = $request->description;
            $post->category_id = $request->category_id;
            $post->thumbnail = $request->thumbnail;
            $post->thumbnail_alt = $request->thumbnail_alt;
            $post->meta_keywords = $request->meta_keywords;

            // Meta fallback (SEO/AEO friendly)
            $post->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $title;

            $descPlain = $this->sanitizeText(strip_tags((string) $request->description));
            $post->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : Str::limit($descPlain !== '' ? $descPlain : ("Read ".$title." — blog post & insights."), 160, '...');

            $post->save();

            DB::commit();

            return to_route('posts.index')->with('success', 'Post added successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Blog post store failed', [
                'error' => $th->getMessage(),
            ]);

            return to_route('posts.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $post = Blog::findOrFail($id);
        $categories = BlogCategory::all();

        return view('backend.blog.posts.edit', compact('post', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'title'             => 'required|string|max:255',
            'description'       => 'required|string',
            'category_id'       => 'nullable|exists:blog_categories,id',
            'thumbnail'         => 'nullable|string|max:2048',
            'thumbnail_alt'     => 'nullable|string|max:255',
            'slug'              => 'nullable|string|max:255',
            'meta_title'        => 'nullable|string|max:255',
            'meta_description'  => 'nullable|string|max:2000',
            'meta_keywords'     => 'nullable|string|max:2000',
        ]);

        try {
            DB::beginTransaction();

            $post = Blog::findOrFail($id);
            $oldSlug = (string) $post->slug;

            $title = $this->sanitizeText($request->title);
            $post->title = $title;

            // slug sanitize + unique (ignore current)
            $baseSlug = $request->filled('slug')
                ? $this->slugify($request->slug)
                : $this->slugify($title);

            $newSlug = $this->uniqueBlogSlug($baseSlug, $post->id);
            $post->slug = $newSlug;

            $post->description = $request->description;
            $post->category_id = $request->category_id;
            $post->thumbnail = $request->thumbnail;
            $post->thumbnail_alt = $request->thumbnail_alt;
            $post->meta_keywords = $request->meta_keywords;

            // Meta fallback (SEO/AEO friendly)
            $post->meta_title = $request->filled('meta_title')
                ? $this->sanitizeText($request->meta_title)
                : $title;

            $descPlain = $this->sanitizeText(strip_tags((string) $request->description));
            $post->meta_description = $request->filled('meta_description')
                ? $this->sanitizeText($request->meta_description)
                : Str::limit($descPlain !== '' ? $descPlain : ("Read ".$title." — blog post & insights."), 160, '...');

            $post->save();

            // slug change হলে 301 map save (seo_redirects টেবিল থাকলে)
            if ($oldSlug && $newSlug && $oldSlug !== $newSlug) {
                $this->storeSeoRedirectIfPossible(
                    '/blog/'.$oldSlug,
                    '/blog/'.$newSlug,
                    'blog_post',
                    (int) $post->id
                );
            }

            DB::commit();

            return to_route('posts.index')->with('success', 'Post updated successfully!');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('Blog post update failed', [
                'blog_id' => $id,
                'error'   => $th->getMessage(),
            ]);

            return to_route('posts.index')->with('error', 'Sorry, something went wrong!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $post = Blog::findOrFail($id);
            $post->delete();

            return back()->with('success', 'Post deleted successfully!');
        } catch (\Throwable $th) {
            Log::error('Blog post delete failed', [
                'blog_id' => $id,
                'error'   => $th->getMessage(),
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

        return $slug ?: 'blog-post';
    }

    private function uniqueBlogSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 2;

        while (
            Blog::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function storeSeoRedirectIfPossible(string $from, string $to, string $type = 'blog_post', ?int $entityId = null): void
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
