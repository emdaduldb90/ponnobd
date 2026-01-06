@section('meta')
@php
    $siteName = config('app.name');
    $page = (int) request()->get('page', 1);
    $pageSuffix = $page > 1 ? " | Page {$page}" : "";

    $activeCategory = request('category');
    $search = request('search');

    $titleBase = "Blog - Buying Guides, Tips & Updates";
    if($activeCategory){
        $titleBase = "Blog - " . ucwords(str_replace('-', ' ', $activeCategory));
    }
    if($search){
        $titleBase = "Blog Search: " . $search;
    }

    $metaTitle = "{$titleBase} | {$siteName}{$pageSuffix}";

    $descParts = [];
    $descParts[] = "Read electronics buying guides, comparisons, tips and updates from {$siteName}.";
    if($activeCategory){
        $descParts[] = "Category: " . ucwords(str_replace('-', ' ', $activeCategory)) . ".";
    }
    if($search){
        $descParts[] = "Search results for: {$search}.";
    }
    $metaDescription = implode(' ', $descParts);

    // OG image: try first post thumbnail, else site icon
    $firstThumb = null;
    try {
        $first = $posts->first();
        if($first && $first->thumbnail){
            $firstThumb = uploadedFile($first->thumbnail);
        }
    } catch (\Throwable $e) {}

    $ogImage = $firstThumb ?: uploadedFile(settings('site_icon'));
    $currentUrl = url()->full();
@endphp

<meta name="title" content="{{ $metaTitle }}" />
<meta name="description" content="{{ strip_tags($metaDescription) }}" />

<meta property="og:type" content="website" />
<meta property="og:title" content="{{ $metaTitle }}" />
<meta property="og:description" content="{{ strip_tags($metaDescription) }}" />
<meta property="og:url" content="{{ $currentUrl }}" />
<meta property="og:image" content="{{ $ogImage }}" />
<meta property="og:image:alt" content="{{ $metaTitle }}" />

<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $metaTitle }}" />
<meta name="twitter:description" content="{{ strip_tags($metaDescription) }}" />
<meta name="twitter:image" content="{{ $ogImage }}" />
@endsection

<div>
    <!--breadcrumb section -->
    <section class="breadcrumb" style="background-size: cover; background-repeat: no-repeat; background-image: url({{ asset('frontend/assets/img/bg.jpg') }});padding:40px" data-ll-status="entered">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="bread d-flex justify-content-center">
                        <ul>
                            <li><a href="{{ url('/') }}">Home</a></li>
                            <li><a>/ Blog</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--breadcrumb section -->

    <style>
        .loop-content { margin: 0 0px 56px !important; }
        .wrap{ width:1200px; margin:0 auto; }
        p{ margin-bottom:10px; font-size:16px; color:#01132d; font-family:"Trebuchet MS", sans-serif; }
        h1{ font-size:26px; line-height:35px; margin-bottom:5px; font-family:"Trebuchet MS", sans-serif; }
        h2{ font-size:24px; line-height:30px; margin-bottom:5px; font-family:"Trebuchet MS", sans-serif; }
        h3{ font-size:20px; line-height:26px; margin-bottom:5px; font-family:"Trebuchet MS", sans-serif; }
        table{ width:100%; text-align:center; border:1px solid black; }
        table td, table th{ border:1px solid black; }
        li{ margin-bottom:0px; font-size:16px; color:#01132d; line-height:26px; font-family:"Trebuchet MS", sans-serif; margin-left:15px; }
    </style>

    <section class="blogmain">
        <div class="container">
            <div class="row justify-content-center">

                <!-- Main posts -->
                <div class="col-lg-8 col-md-8">
                    @forelse ($posts as $post)
                        <div class="postloop">
                            <div class="loopimg text-center">
                                <a href="{{ route('blog.details',$post->slug) }}">
                                    <img src="{{ uploadedFile($post->thumbnail) }}" class="img-thumbnail" alt="{{ $post->thumbnail_alt }}">
                                </a>
                            </div>
                            <div class="loop-content">
                                {{-- ✅ Category link (internal linking) --}}
                                @if($post->category?->slug)
                                    <a class="tagcat" href="{{ route('blog', ['category' => $post->category->slug]) }}">
                                        {{ $post->category?->name }}
                                    </a>
                                @else
                                    <span class="tagcat">{{ $post->category?->name }}</span>
                                @endif
                                <br>

                                <a href="{{ route('blog.details',$post->slug) }}">
                                    <h2 class="looptitile">{{ $post->title }}</h2>
                                </a>
                                <br>

                                <span class="dateandtime">
                                    <i class="bi bi-clock-fill"></i> {{ $post->created_at->format('d M Y') }}
                                </span>
                                <br>

                                <p>{{ Str::words(strip_tags($post->description),70) }}</p>

                                <a href="{{ route('blog.details',$post->slug) }}" class="readmore">
                                    Read More <i class="bi bi-arrow-right-short"></i>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center">No Post Found!</div>
                    @endforelse

                    <nav aria-label="Page navigation">
                        {{ $posts->links() }}
                    </nav>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4 col-md-4">
                    <div class="sidebarblog">

                        {{-- Search --}}
                        <div class="sidebar shadow searchfrom p-3 pb-5 pt-5">
                            <h4 class="text-start sidebartitle">Search</h4>
                            <form action="{{ route('blog') }}">
                                <input type="text" name="search" class="form-control" placeholder="Search.." value="{{ request('search') }}"/>
                                @if(request('category'))
                                    <input type="hidden" name="category" value="{{ request('category') }}">
                                @endif
                                <button class="btn btn-success mt-2" type="submit">Search</button>
                            </form>
                        </div>

                        {{-- Categories (internal linking) --}}
                        <div class="sidebar shadow recentpost p-3 pb-5 pt-5">
                            <h4 class="text-start sidebartitle">Categories</h4>

                            <div class="d-flex flex-wrap gap-2">
                                <a class="tagcat" href="{{ route('blog') }}">All</a>

                                @foreach(($categories ?? []) as $cat)
                                    <a class="tagcat"
                                       href="{{ route('blog', ['category' => $cat->slug]) }}">
                                        {{ $cat->name }} ({{ $cat->posts_count ?? 0 }})
                                    </a>
                                @endforeach
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>
</div>
