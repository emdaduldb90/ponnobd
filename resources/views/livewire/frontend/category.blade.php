@section('meta')
@php
    $query = request('query') ?? request('q') ?? null;

    $catName = trim($category?->name ?? 'Shop');

    // Brand spell fix (meta only)
    $fixMap = [
        'Samsang'  => 'Samsung',
        'Samsaung' => 'Samsung',
        'Samnsung' => 'Samsung',
        'Xiomi'    => 'Xiaomi',
        'Xaiomi'   => 'Xiaomi',
        'Pentanick'=> 'Pentanik',
        'Penatnik' => 'Pentanik',
        'Pentanik '=> 'Pentanik',
    ];

    $applyFix = function(string $s) use ($fixMap) {
        foreach ($fixMap as $wrong => $right) {
            $s = preg_replace('/\b'.preg_quote($wrong,'/').'\b/i', $right, $s) ?? $s;
        }
        // Remove duplicated "Latest Price in BD" (any repetition)
        $s = preg_replace('/\b(Latest Price in BD)\b(\s*\|\s*|\s+)\1\b/i', '$1', $s) ?? $s;
        // Collapse spaces
        $s = trim(preg_replace('/\s+/', ' ', $s) ?? $s);
        return $s;
    };

    // Title
    $baseTitle = trim((string) ($category?->meta_title ?? ''));
    if ($baseTitle !== '') {
        $metaTitle = $baseTitle;
    } elseif (!empty($query)) {
        $metaTitle = "Search results for {$query} | " . config('app.name');
    } else {
        $metaTitle = "{$catName} | " . config('app.name');
    }
    $metaTitle = $applyFix($metaTitle);

    // Description (more complete + attractive)
    $rawDesc = trim(strip_tags((string) ($category?->meta_description ?? '')));
    if ($rawDesc === '') $rawDesc = trim(strip_tags((string) ($category?->description ?? '')));
    $rawDesc = trim(preg_replace('/\s+/', ' ', $rawDesc) ?? $rawDesc);

    if ($rawDesc === '' || mb_strlen($rawDesc) < 80) {
        $site = config('app.name');
        $variant = (int)(($category?->id ?? 0) % 3);
        $templates = [
            "Explore {$catName} in Bangladesh at {$site}. Compare models, check specifications, and choose the best price with delivery options across BD.",
            "Buy {$catName} online in Bangladesh from {$site}. Browse latest collections, compare features, and order confidently with clear pricing info.",
            "Discover {$catName} at {$site} (Bangladesh). Find updated prices, key specs, and popular picks—then order online easily.",
        ];
        $rawDesc = $templates[$variant];
    }

    $metaDescription = mb_substr($applyFix($rawDesc), 0, 160);

    // Keywords
    $metaKeywords = trim((string) ($category?->meta_keywords ?? ''));
    if ($metaKeywords === '') {
        $metaKeywords = "{$catName}, {$catName} price in Bangladesh, " . config('app.name');
    }
    $metaKeywords = $applyFix($metaKeywords);

    // OG Image fallback
    $candidate = $category->og_image ?? $category->image ?? $category->banner_image ?? null;

    $looksLikeFile = is_string($candidate) && (
        str_contains($candidate, '/') || str_contains($candidate, '.') || str_contains($candidate, 'storage')
    );

    if (!$looksLikeFile) $candidate = null;

    $ogImage = $candidate ? uploadedFile($candidate) : uploadedFile(settings('header_logo'));

    // Remove spaces from URLs (OG/Twitter)
    $ogImage = str_replace(' ', '%20', trim((string) $ogImage));

    $canonical = url()->current();

    // Updated on (DB-based)
    $updatedOn = $category?->updated_at ? $category->updated_at->format('M Y') : now()->format('M Y');
@endphp

<meta name="title" content="{{ $metaTitle }}" />
<meta name="keywords" content="{{ $metaKeywords }}" />
<meta name="description" content="{{ $metaDescription }}" />

<meta property="og:title" content="{{ $metaTitle }}" />
<meta property="og:description" content="{{ $metaDescription }}" />
<meta property="og:image" content="{{ $ogImage }}" />
<meta property="og:image:secure_url" content="{{ $ogImage }}" />
<meta property="og:image:alt" content="{{ $catName }}" />

<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $metaTitle }}" />
<meta name="twitter:description" content="{{ $metaDescription }}" />
<meta name="twitter:image" content="{{ $ogImage }}" />
@endsection

@push('schema')
@php
  $crumbs = [];
  $crumbs[] = ['name' => 'Home', 'url' => url('/')];

  if (!empty($query)) {
      $crumbs[] = ['name' => 'Search', 'url' => $canonical];
  } else {
      $crumbs[] = ['name' => $catName, 'url' => $canonical];
  }

  $breadcrumbSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'BreadcrumbList',
      'itemListElement' => collect($crumbs)->values()->map(function($c, $i){
          return [
              '@type' => 'ListItem',
              'position' => $i + 1,
              'name' => $c['name'],
              'item' => $c['url'],
          ];
      })->toArray(),
  ];

  // Generic FAQ (safe wording)
  $faqSchema = [
      '@context' => 'https://schema.org',
      '@type' => 'FAQPage',
      'mainEntity' => [
          [
              '@type' => 'Question',
              'name'  => "Are the {$catName} prices updated?",
              'acceptedAnswer' => [
                  '@type' => 'Answer',
                  'text'  => "Prices can change over time. This page shows the latest available updates on the site. For the most accurate current price, check the product page before ordering.",
              ],
          ],
          [
              '@type' => 'Question',
              'name'  => "Do products come with warranty?",
              'acceptedAnswer' => [
                  '@type' => 'Answer',
                  'text'  => "Warranty terms depend on the product and brand. Please see the individual product page for warranty and service details.",
              ],
          ],
          [
              '@type' => 'Question',
              'name'  => "How can I choose the right model?",
              'acceptedAnswer' => [
                  '@type' => 'Answer',
                  'text'  => "Use filters like brand, price range, and key specifications. Compare multiple products to find the best match for your needs and budget.",
              ],
          ],
          [
              '@type' => 'Question',
              'name'  => "Is delivery available across Bangladesh?",
              'acceptedAnswer' => [
                  '@type' => 'Answer',
                  'text'  => "Delivery availability can vary by location and product. You can confirm delivery options during checkout or by contacting support.",
              ],
          ],
          [
              '@type' => 'Question',
              'name'  => "What if a product is out of stock?",
              'acceptedAnswer' => [
                  '@type' => 'Answer',
                  'text'  => "If a product is out of stock, you can browse similar alternatives on this page or check again later as stock updates may occur.",
              ],
          ],
      ],
  ];
@endphp

<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@push('js')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const rangeInput = document.querySelectorAll(".range-input input");
    const priceInput = document.querySelectorAll(".price-input input");
    const progress   = document.querySelector(".sliderr .progresss");
    const priceGap   = 100;

    function calculatePercent(e = null) {
      if (!rangeInput.length || !priceInput.length || !progress) return;

      let minValue = parseInt(rangeInput[0].value || 0);
      let maxValue = parseInt(rangeInput[1].value || 0);

      if (maxValue - minValue < priceGap) {
        if (e && e.target && e.target.classList.contains("range-min")) {
          rangeInput[0].value = maxValue - priceGap;
          minValue = parseInt(rangeInput[0].value || 0);
        } else {
          rangeInput[1].value = minValue + priceGap;
          maxValue = parseInt(rangeInput[1].value || 0);
        }
      }

      priceInput[0].value = minValue;
      priceInput[1].value = maxValue;

      const minMax = parseInt(rangeInput[0].max || 1);
      const maxMax = parseInt(rangeInput[1].max || 1);

      progress.style.left  = (minValue / minMax) * 100 + "%";
      progress.style.right = 100 - (maxValue / maxMax) * 100 + "%";
    }

    rangeInput.forEach(input => input.addEventListener("input", (e) => calculatePercent(e)));
    calculatePercent();
  });
</script>
@endpush

<div>
  <section class="achive--section py-10">
    <div class="container">
      <div class="row gy-4">
        <div class="col-xl-3 d-none d-xl-block">
          <div class="filter--wrap d-flex flex-column gap--12">
            <div class="range-slider" data-group-type="status">
              <div class="label">
                <span>Price Range</span>
              </div>
              <form action="" method="GET">
                <div class="range-slider-box">
                  <div class="slider-box mb-4 pb-2">
                    <div class="sliderr">
                      <div class="progresss"></div>
                    </div>
                    <div class="range-input">
                      <input type="range" class="range-min" min="0" max="700000" value="{{ request('minPrice',10) }}">
                      <input type="range" class="range-max" min="0" max="700000" value="{{ request('maxPrice',700000) }}">
                    </div>
                  </div>
                  <div class="price-input d-flex justify-content-between align-items-center gap--24">
                    <input class="form--control input-min" type="number" value="{{ request('minPrice',10) }}" name="minPrice">
                    <input class="form--control input-max" type="number" value="{{ request('maxPrice',700000) }}" name="maxPrice">
                  </div>
                  <button type="submit" class="btn btn-success text-center mt-2">Filter</button>
                </div>
              </form>
            </div>

            <div class="filter-group show" data-group-type="status">
              <div class="label">
                <span>Availability</span>
              </div>
              <div class="items">
                <label class="filter">
                  <input type="radio" name="status" wire:change='setAvailability("in_stock")' @checked($availability == 'in_stock')>
                  <span>In Stock</span>
                </label>
                <label class="filter">
                  <input type="radio" name="status" wire:change='setAvailability("out_stock")' @checked($availability == 'out_stock')>
                  <span>Out of Stock</span>
                </label>
              </div>
            </div>

            <div class="filter-group show" data-group-type="status">
              <div class="label">
                <span>Brand</span>
              </div>
              <div class="items">
                @foreach ($brands as $item)
                  <label class="filter">
                    <input type="radio" wire:click="setBrand({{ (int)$item->id }})" name="brand_id" value="{{ $item->id }}" @checked($item->id == $brand)>
                    <span>{{ $item->name }}</span>
                  </label>
                @endforeach
              </div>
            </div>

            @foreach ($attributes as $attribute => $values)
              <div class="filter-group show" data-group-type="status">
                <div class="label">
                  <span>{{ $attributeNames[$attribute] ?? '' }}</span>
                </div>
                <div class="items">
                  @foreach ($values as $value)
                    <label class="filter">
                      <input type="radio" wire:model.live='filters.{{ $attribute }}' value="{{ $value }}">
                      <span>{{ $value }}</span>
                    </label>
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        </div>

        <div class="col-xl-9 col-lg-12">
          <div class="row mb-4">
            <div class="col-lg-12">
              <div class="base--card bg--white">
                <div class="row justify-content-between align-items-center">
                  <div class="col-lg-5 col-md-6">
                    <nav aria-label="breadcrumb" class="mb-1">
                      <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
                        @if(!empty($query))
                          <li class="breadcrumb-item active" aria-current="page">Search</li>
                        @else
                          <li class="breadcrumb-item active" aria-current="page">{{ $category->name ?? 'Shop' }}</li>
                        @endif
                      </ol>
                    </nav>

                    <div class="title--wrap d-block">
                      <h1 class="mb-0" style="font-size:18px; line-height:1.3;">
                        @if(!empty($query))
                          Search Results
                        @elseif(isset($category))
                          {{ $category->name }}
                        @else
                          Shop
                        @endif
                      </h1>
                      <small class="text-muted d-block mt-1">Updated on: {{ $updatedOn }}</small>
                    </div>

                    <div class="filter-btn--wrap d-block d-xl-none mt-2">
                      <button class="btn btn--base filter--btn">Filter <i class="fa-solid fa-filter"></i></button>
                    </div>
                  </div>

                  <div class="col-lg-7 col-md-6">
                    <div class="short--filter d-flex flex-wrap gap--16 justify-content-end">
                      <div class="d-flex align-items-center gap--8 flex-shrink-0">
                        <p class="flex-shrink-0">Show:</p>
                        <select class="form-select form--select" wire:change='setLimit($event.target.value)' aria-describedby="show">
                          <option value="12" @selected($limit == 12)>12</option>
                          <option value="30" @selected($limit == 30)>30</option>
                          <option value="50" @selected($limit == 50)>50</option>
                          <option value="100" @selected($limit == 100)>100</option>
                        </select>
                      </div>

                      <div class="d-flex align-items-center gap--8 flex-shrink-0">
                        <p class="flex-shrink-0">Sort by:</p>
                        <select class="form-select form--select" wire:change='sortBy($event.target.value)' aria-describedby="sortBy">
                          <option value="popularity" @selected($sort == 'popularity')>Popularity</option>
                          <option value="latest" @selected($sort == 'latest')>Latest</option>
                          <option value="oldest" @selected($sort == 'oldest')>Oldest</option>
                          <option value="low" @selected($sort == 'low')>Price Low to High</option>
                          <option value="high" @selected($sort == 'high')>Price High to Low</option>
                        </select>
                      </div>
                    </div>
                  </div>

                </div>
              </div>
            </div>
          </div>

          <div class="row gy-4">
            @forelse ($products as $product)
              <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-6 col-sm-6">
                <livewire:frontend.product-box :product="$product" wire:key="product-box-{{ $product->id }}" />
              </div>
            @empty
              <div class="text-center p-4 text-danger">
                <i class="fas fa-warning"></i>
                No Products Matched!
              </div>
            @endforelse
          </div>

          {{ $products->onEachSide(0)->links('livewire::bootstrap') }}
        </div>
      </div>
    </div>

    <div class="contentwrp col-md-8 offset-md-2 mt-5 bg-white p-3 p-md-4">
      <style>
        .contentwrp .wrap{max-width:1200px;width:100%;margin:0 auto;}
        .contentwrp p{margin-bottom:10px;font-size:16px;color:#01132d;font-family:"Trebuchet MS",sans-serif;}
        .contentwrp h1{font-size:26px;line-height:35px;margin-bottom:5px;font-family:"Trebuchet MS",sans-serif;}
        .contentwrp h2{font-size:24px;line-height:30px;margin-bottom:5px;font-family:"Trebuchet MS",sans-serif;}
        .contentwrp h3{font-size:20px;line-height:26px;margin-bottom:5px;font-family:"Trebuchet MS",sans-serif;}
        .contentwrp img{max-width:100%;height:auto;}
        .contentwrp table{width:100%;text-align:center;border:1px solid #111;}
        .contentwrp table td,.contentwrp table th{border:1px solid #111;}
        .contentwrp li{margin-bottom:0;font-size:16px;color:#01132d;line-height:26px;font-family:"Trebuchet MS",sans-serif;margin-left:15px;}
      </style>

      {!! $category?->description ?? '' !!}
    </div>
  </section>
</div>
