@section('meta')
<meta property="title" content="{{ $product->name }} | {{ config('app.name') }}" />
<meta name="keywords" content="{{ $product->tags }}" />
<meta property="og:title" content="{{ $product->name }} | {{ config('app.name') }}" />
<meta property="og:description" content="{{ strip_tags($product->meta_description) }}" />
<meta name="description" content="{{ strip_tags($product->meta_description) }}" />
<meta property="og:image" content="{{ uploadedFile($product->thumbnail_img) }}" />
<meta property="og:image:secure_url" content="{{ uploadedFile($product->thumbnail_img) }}" />
<meta property="og:image:alt" content="{{ $product->name }} | {{ config('app.name') }}" />
<meta name="twitter:title" content="{{ $product->name }} | {{ config('app.name') }}" />
<meta name="twitter:description" content="{{ strip_tags($product->meta_description) }}" />
<meta name="twitter:image" content="{{ uploadedFile($product->thumbnail_img) }}" />

<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "WebSite",
      "@id": "{{ url('/') }}#website",
      "url": "{{ url('/') }}",
      "name": "{{ config('app.name') }}",
      "inLanguage": "en",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "{{ url('/') }}/search?q={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    },
    {
      "@type": "WebPage",
      "@id": "{{ url()->current() }}#webpage",
      "url": "{{ url()->current() }}",
      "name": "{{ $product->name }} | {{ config('app.name') }}",
      "isPartOf": { "@id": "{{ url('/') }}#website" },
      "primaryImageOfPage": {
        "@type": "ImageObject",
        "url": "{{ uploadedFile($product->thumbnail_img) }}"
      },
      "description": "{{ e(strip_tags($product->meta_description)) }}",
      "breadcrumb": { "@id": "{{ url()->current() }}#breadcrumb" },
      "datePublished": "{{ optional($product->created_at)->toIso8601String() }}",
      "dateModified": "{{ optional($product->updated_at)->toIso8601String() }}"
    },
    {
      "@type": "BreadcrumbList",
      "@id": "{{ url()->current() }}#breadcrumb",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "{{ url('/') }}"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Product",
          "item": "{{ url()->current() }}"
        }
      ]
    },
    {
      "@type": "Product",
      "@id": "{{ url()->current() }}#product",
      "name": "{{ $product->name }}",
      "url": "{{ url()->current() }}",
      "description": "{{ e(strip_tags($product->meta_description)) }}",
      "sku": "{{ $product->sku ?? ($product->code ?? $product->id) }}",
      "image": [
        
        @php $photos = json_decode($product->photos) ?? []; @endphp
        @foreach ($photos as $idx => $photo)
        "{{ uploadedFile($photo->id) }}",
        @endforeach
      ],
      "brand": {
        "@type": "Brand",
        "name": "{{ $product->brand->name ?? config('app.name') }}"
      },
      "category": "{{ optional(optional($product->categories->first())->category)->name ?? 'Product' }}",
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "{{ number_format((float) $product->reviews->avg('rating'), 1, '.', '') }}",
        "reviewCount": "{{ (int) $product->reviews->count() }}"
      },
      "offers": {
        "@type": "Offer",
        "url": "{{ url()->current() }}",
        "priceCurrency": "BDT",
        "price": "{{ number_format((float) $product->discountPrice(false), 2, '.', '') }}",
        "availability": "{{ (($product->variant_product ? $product->stocks->sum('qty') : $product->current_stock) > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}",
        "itemCondition": "https://schema.org/NewCondition",
        "seller": {
          "@type": "Organization",
          "name": "{{ config('app.name') }}",
          "telephone": "{{ settings('header_phone') }}"
        },
        "priceValidUntil": "{{ \Carbon\Carbon::now()->addMonths(1)->toDateString() }}"
      }
    }
  ]
}
</script>

@endsection



<div>
  <section class="product-details bg--white py-50">
    <div class="container">
      @php
        $photos = json_decode($product->photos);
        $galleries_alt = $product->galleries_alt !== null ? explode(',',$product->galleries_alt) : [];
      @endphp

      <div class="row gy-4 mb-2">
        <div class="col-xxl-6 col-xl-7 col-lg-7">
          <div class="row gy-4 flex-wrap-reverse">
            <div class="col-xxl-2 col-xl-2 col-lg-3">
              <div class="product-all--img">
                @foreach ($photos as $key => $photo)
                  <a data-zoom-id="productImg"
                     href="{{ uploadedFile($photo->id) }}"
                     data-image="{{ uploadedFile($photo->id) }}">
                    <img src="{{ uploadedFile($photo->id) }}" alt="{{ isset($galleries_alt[$key]) ? trim($galleries_alt[$key]) : $product->alt }}">
                  </a>
                @endforeach
              </div>
            </div>

            <div class="col-xx-10 col-xl-10 col-lg-9">
              <div class="product--thumb">
                @if($variationImg != null)
                  <a href="{{ uploadedFile($variationImg) }}"
                     class="MagicZoom" id="productImg"
                     data-options="zoomWidth:500;zoomHeight:500;zoomPosition:inner;zoomDistance:3;selectorTrigger:hover;lazyZoom:true;rightClick:true;variableZoom:true;"
                     data-mobile-options="zoomMode:zoom;textClickZoomHint:Double tap to zoom;">
                    <img class="fit--img" src="{{ uploadedFile($variationImg) }}" alt="{{ $product->alt }}">
                  </a>
                @else
                  <a href="{{ uploadedFile($product->thumbnail_img) }}"
                     class="MagicZoom" id="productImg"
                     data-options="zoomWidth:500;zoomHeight:500;zoomPosition:inner;zoomDistance:3;selectorTrigger:hover;lazyZoom:true;rightClick:true;variableZoom:true;"
                     data-mobile-options="zoomMode:zoom;textClickZoomHint:Double tap to zoom;">
                    <img class="fit--img" src="{{ uploadedFile($product->thumbnail_img) }}" alt="{{ $product->alt }}">
                  </a>
                @endif
              </div>
            </div>
          </div>
        </div>

        <div class="col-xxl-6 col-xl-5 col-lg-5">
          <div class="details-wrap">
            <div class="title--wrap mb-3">
              <h1 class="title fs--28 fw--700">{{ $product->name }}</h1>
            </div>

            <ul class="details--list d-flex flex-column gap--8 mb-3">
              {!! $product->short_description !!}
            </ul>

            <div class="support--number mb-3">
              <p class="text--base fw--600 fs--20">&ensp;&ensp;Details :
                <a href="tel:{{ settings('header_phone') }}" class="text--base">{{ settings('header_phone') }}</a>
              </p>
            </div>

            <ul class="product--status d-flex flex-wrap justify-content-start align-items-center gap--12">
              <li class="price">
                <p class="fs--14">Price:
                  @if(($homePrice = $product->regularPrice(false)) != ($discountPrice = $product->discountPrice(false)))
                    <span class="fw--900 fs--16 text--danger">{{ formatPrice($discountPrice) }} {!! $product->unit != null ? '/ <sup><small>PC</small></sup>' : '' !!}</span>
                    <span class="del--price text--sm">{{ formatPrice($homePrice) }}</span>
                  @else
                    <span class="fw--900 fs--16 text--danger">{{ formatPrice($discountPrice) }} {!! $product->unit != null ? '/ <sup><small>PC</small></sup>' : '' !!}</span>
                  @endif
                </p>
              </li>

              @php
                $quantity = $product->variant_product ? $product->stocks->sum('qty') : $product->current_stock;
              @endphp

              <li class="price">
                <p class="fs--14">Status:
                  <span class="fw--900">
                    @if($quantity > 0)
                      In Stock
                    @else
                      <span class="text-danger">Out Of Stock</span>
                    @endif
                  </span>
                </p>
              </li>

              @if($totalPrice != 0)
                <li>
                  @if($quantity > 0)
                    {{-- Make sure this is NOT inside a <form> and is a plain button --}}
                    <button class="btn btn--base pill" type="button" wire:click="addToCart">Add To Cart</button>
                  @endif
                </li>

                <li>
                  {{-- Prevent hard submit: use .prevent --}}
                  <form wire:submit.prevent="addToCart(true)">
                    @if($quantity > 0)
                      <button type="submit" class="btn btn-success">Order Now</button>
                    @endif
                  </form>
                </li>
              @endif
            </ul>
          </div>
        </div>
      </div>

      <div class="row gy-5">
        <div class="col-lg-12">
          <div class="ticket--description radius--8 card--bg">
            <div class="tab-pane fade show" id="buy" role="tabpanel" aria-labelledby="buy-tab">
              <ul class="nav nav-tabs custom--tabs mb-2" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="Win-tab" data-bs-toggle="tab"
                          data-bs-target="#Win" type="button" role="tab" aria-selected="false" tabindex="-1">Specifications</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="specifications-tab" data-bs-toggle="tab"
                          data-bs-target="#specifications" type="button" role="tab" aria-selected="true">Descriptions</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="support-tab" data-bs-toggle="tab"
                          data-bs-target="#support" type="button" role="tab" aria-selected="true">Support</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="galleries-tab" data-bs-toggle="tab"
                          data-bs-target="#galleries" type="button" role="tab" aria-selected="false" tabindex="-1">Galleries</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="video-tab" data-bs-toggle="tab"
                          data-bs-target="#video" type="button" role="tab" aria-selected="false" tabindex="-1">Video</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="review-tab" data-bs-toggle="tab"
                          data-bs-target="#review" type="button" role="tab" aria-selected="false" tabindex="-1">Reviews</button>
                </li>
              </ul>

              <div class="tab-content">
                <div class="tab-pane fade active show" id="Win" role="tabpanel" aria-labelledby="Win-tab">
                  <div class="row justify-content-start">
                    <div class="col-lg-8 product-description">
                      {!! $product->description !!}
                    </div>
                  </div>
                </div>

                <div class="tab-pane fade" id="specifications" role="tabpanel" aria-labelledby="specifications-tab">
                  <div class="details-wrap mb-4">
                    <style>
                      .wrap{ width: 1200px; margin: 0 auto; }
                      p{ margin-bottom:10px; font-size:16px; color:#01132d; font-family:"Trebuchet MS",sans-serif; }
                      h1{ font-size:26px; line-height:35px; margin-bottom:5px; font-family:"Trebuchet MS",sans-serif; }
                      h2{ font-size:24px; line-height:30px; margin-bottom:5px; font-family:"Trebuchet MS",sans-serif; }
                      h3{ font-size:20px; line-height:26px; margin-bottom:5px; font-family:"Trebuchet MS",sans-serif; }
                      .wrap>img{ width:1200px; height:630px; }
                      table{ width:100%; text-align:center; border:1px solid black; }
                      table td,table th{ border:1px solid black; }
                      li{ margin-bottom:0; font-size:16px; color:#01132d; line-height:26px; font-family:"Trebuchet MS",sans-serif; margin-left:15px; }
                    </style>
                    {!! $product->support_description !!}
                  </div>
                </div>

                <div class="tab-pane fade" id="support" role="tabpanel" aria-labelledby="support-tab">
                  <div class="details-wrap mb-4">
                    {!! $product->short_description !!}
                  </div>
                </div>

                <div class="tab-pane fade" id="galleries" role="tabpanel" aria-labelledby="galleries-tab">
                  @foreach ($photos as $key => $photo)
                    <div class="thumb--wrap">
                      <img src="{{ uploadedFile($photo->id) }}" alt="{{ isset($galleries_alt[$key]) ? trim($galleries_alt[$key]) : $product->alt }}">
                    </div>
                  @endforeach
                </div>

                <div class="tab-pane fade" id="video" role="tabpanel" aria-labelledby="video-tab">
                  <div class="details-wrap mb-4">
                    {!! $product->product_video !!}
                  </div>
                </div>

                <div class="tab-pane fade" id="review" role="tabpanel" aria-labelledby="review-tab">
                  <div class="details-wrap mb-4">
                    @if($product->reviews)
                      <div class="reviews-container">
                            <h2 class="section-title">Customer Reviews</h2>
                      
                            <div class="rating-summary">
                              <div class="average-rating">
                                {{ number_format($product->reviews->avg('rating')) }}
                                <span style="font-size:1.5rem;">/5</span>
                                <span class="mx-3 review-rating">
                                  {!! str_repeat('★', (int) $product->reviews->avg('rating')) . str_repeat('☆', 5 - (int) $product->reviews->avg('rating')) !!}
                                </span>
                              </div>
                            </div>

                          @php
                          // Full unique list (latest first)
                          $uniqueAll = $product->reviews
                              ->sortByDesc('created_at')
                                    
                              ->values();

                          $initialCount = 2;           // how many to show collapsed
                          @endphp

                          <div class="reviews-list" id="reviewsList">
                            
                          @foreach ($uniqueAll as $i => $review)
                              <div class="review-item {{ $i >= $initialCount ? 'review-extra hidden' : '' }}">
                              <div class="review-header">
                                  <span class="reviewer-name">{{ optional($review->user)->name ?? ($review->guest_name ?? 'Anonymous') }}</span>
                                  <span class="review-date">{{ $review->created_at->format('M d, Y') }}</span>
                              </div>
                              <div class="review-rating" aria-label="{{ (int) $review->rating }} out of 5">
                                  {!! str_repeat('★', (int) $review->rating) . str_repeat('☆', 5 - (int) $review->rating) !!}
                              </div>
                              <p class="review-content">{{ $review->comment }}</p>
                              </div>
                          @endforeach
                          </div>

                          @if ($uniqueAll->count() > $initialCount)
                          <button type="button"
                                  id="toggleReviewsBtn"
                                  class="add-review-btn"
                                  data-expanded="0">
                              See all reviews ({{ $uniqueAll->count() }})
                          </button>
                          @endif

                          <style>
                              .hidden{display:none;}
                              
                              .show-all-btn:hover{background:#0b5ed7;}

                          </style>

                            {{-- Toggle button is NOT a submit --}}
                            <button class="add-review-btn" id="show-form-btn" type="button">Write a Review</button>

                            <div class="review-form" id="review-form">
                              <h3 class="form-title">Add Your Review</h3>
              <!-- review form -->
                          <form id="reviewForm"  action="{{ route('reviews.store', $product) }}" method="POST" novalidate>
                            @csrf

                             
                              <div class="form-group">
                                  <label class="form-label" for="name">Your Name</label>
                                  <input type="text" class="form-input" id="name" name="guest_name" required>
                              </div>
                              

                              <div class="form-group">
                                  <label class="form-label">Your Rating</label>
                                  <div class="rating-input" style="display:flex; gap:.25rem; flex-direction: row-reverse;">
                                      <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                                      <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                      <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                      <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                      <input type="radio" id="star1" name="rating" value="1" required><label for="star1">★</label>
                                  </div>
                              </div>

                              <div class="form-group">
                                  <label class="form-label" for="review">Your Review</label>
                                  <textarea class="form-input" id="review" name="comment" required></textarea>
                              </div>

                              <button type="button" class="submit-btn" id="submitBtn">
                                  <span class="btn-text">Submit Review</span>
                                  <span class="btn-loading" style="display:none;">Submitting…</span>
                              </button>
                          
                            
                          
                              
                          
                          </form>
                            </div>
                          </div>

                          <style>
                            .reviews-container{max-width:800px;background:#fff;border-radius:8px;box-shadow:0 2px 16px rgba(0,0,0,.08);padding:2rem;}
                            .section-title{font-size:1.5rem;font-weight:600;margin-bottom:1.5rem;color:#2c3e50;border-bottom:1px solid #eaecef;padding-bottom:.75rem;}
                            .rating-summary{display:flex;align-items:center;margin-bottom:2rem;padding:1.5rem;background:#f8f9fa;border-radius:6px;}
                            .average-rating{font-size:3rem;font-weight:300;color:#2c3e50;margin-right:1.5rem;}
                            .reviews-list{margin-bottom:2rem;}
                            .review-item{padding:1.5rem 0;border-bottom:1px solid #eaecef;}
                            .review-item:last-child{border-bottom:none;}
                            .review-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;}
                            .reviewer-name{font-weight:600;color:#2c3e50;}
                            .review-date{font-size:.85rem;color:#6c757d;}
                            .review-rating{color:#ffc107;margin-bottom:.5rem;font-size:1.1rem;letter-spacing:2px;}
                            .review-content{color:#495057;line-height:1.6;}
                            .add-review-btn{background:#2c3e50;color:#fff;border:none;padding:.75rem 1.5rem;border-radius:4px;font-weight:500;cursor:pointer;transition:background .2s;}
                            .add-review-btn:hover{background:#1a252f;}
                            .review-form{display:none;margin-top:2rem;padding:1.5rem;background:#f8f9fa;border-radius:6px;}
                            .form-title{font-size:1.2rem;margin-bottom:1rem;color:#2c3e50;}
                            .form-group{margin-bottom:1rem;}
                            .form-label{display:block;margin-bottom:.5rem;font-weight:500;color:#495057;}
                            .form-input{width:100%;padding:.75rem;border:1px solid #ced4da;border-radius:4px;font-size:1rem;}
                            textarea.form-input{min-height:120px;resize:vertical;}
                            .rating-input{display:flex;flex-direction:row-reverse;justify-content:flex-end;margin-bottom:1rem;}
                            .rating-input input{display:none;}
                            .rating-input label{cursor:pointer;width:30px;height:30px;background:#e9ecef;display:flex;justify-content:center;align-items:center;color:#6c757d;font-size:1.5rem;transition:all .2s;}
                            .rating-input input:checked ~ label,
                            .rating-input label:hover,
                            .rating-input label:hover ~ label{background:#ffc107;color:#fff;}
                            .submit-btn{background:#28a745;color:#fff;border:none;padding:.75rem 1.5rem;border-radius:4px;font-weight:500;cursor:pointer;transition:background .2s;}
                            .submit-btn:hover{background:#218838;}
                            @media (max-width:600px){
                              .rating-summary{flex-direction:column;align-items:flex-start;}
                              .average-rating{margin-bottom:1rem;}
                              .reviews-container{padding:1rem;}
                            }
                          </style>

      
                          <script>
                          
                              const showFormBtn = document.getElementById('show-form-btn');
                              const reviewForm = document.getElementById('review-form');

                              showFormBtn.addEventListener('click', function () {
                                const open = reviewForm.style.display === 'block';
                                reviewForm.style.display = open ? 'none' : 'block';
                                showFormBtn.textContent = open ? 'Write a Review' : 'Cancel';
                              });
                          


                          </script>
                          <script>
                              (function () {
                                  const btn = document.getElementById('toggleReviewsBtn');
                                  if (!btn) return;

                                  const extras = () => document.querySelectorAll('.review-extra');
                                  const total  = {{ $uniqueAll->count() }};
                                  const seeAllText = `See all reviews (${total})`;
                                  const showLessText = 'Show less';

                                  function setExpanded(expanded) {
                                  extras().forEach(el => el.classList.toggle('hidden', !expanded));
                                  btn.dataset.expanded = expanded ? '1' : '0';
                                  btn.textContent = expanded ? showLessText : seeAllText;
                                  }

                                  btn.addEventListener('click', () => {
                                  const expanded = btn.dataset.expanded === '1';
                                  setExpanded(!expanded);
                                  });

                              
                              })();
                          </script>
                          <script>
                            document.addEventListener("DOMContentLoaded", function () {
                                @if (session('success'))
                                    toastr.success("{{ session('success') }}");
                                @endif

                                @if (session('error'))
                                    toastr.error("{{ session('error') }}");
                                @endif
                            });
                          </script>


                           <script>
                              (function () {
                                const form        = document.getElementById('reviewForm');
                                const submitBtn   = document.getElementById('submitBtn');
                                const btnText     = submitBtn?.querySelector('.btn-text');
                                const btnLoading  = submitBtn?.querySelector('.btn-loading');
                                const reviewsList = document.getElementById('reviewsList');
                                const actionUrl   = form?.getAttribute('action') || '';
                                const csrfToken   =
                                  form?.querySelector('input[name="_token"]')?.value ||
                                  document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                                  '';

                                if (!form) return;

                                function setLoading(state) {
                                  if (!submitBtn) return;
                                  submitBtn.disabled = !!state;
                                  if (btnText)    btnText.style.display = state ? 'none' : '';
                                  if (btnLoading) btnLoading.style.display = state ? '' : 'none';
                                }

                                // --- helpers ---
                                function escapeHtml(str = '') {
                                  return String(str)
                                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
                                    .replace(/'/g, '&#39;');
                                }

                                function formatDateMdY(input) {
                                  const d = input ? new Date(input) : new Date();
                                  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                                  return `${months[d.getMonth()]} ${String(d.getDate()).padStart(2,'0')}, ${d.getFullYear()}`;
                                }

                                function renderStars(ratingNum) {
                                  const n = Math.max(0, Math.min(5, Number(ratingNum) || 0));
                                  return '★'.repeat(n) + '☆'.repeat(5 - n);
                                }

                                // === UPDATED: now also injects a dynamic review item (on success) ===
                                function insertAlert(message, type = 'success', reviewData = null) {
                                  if (!reviewsList) return;

                                  // If success and we have review data/snippet, prepend the review item first
                                  if (type === 'success' && reviewData) {
                                    // 1) If server sent ready-made HTML snippet
                                    if (typeof reviewData.html === 'string' && reviewData.html.trim()) {
                                      const wrap = document.createElement('div');
                                      wrap.innerHTML = reviewData.html.trim();
                                      const node = wrap.firstElementChild;
                                      if (node) reviewsList.prepend(node);
                                    } else {
                                      // 2) Build from JSON / form data
                                      const name    = reviewData.guest ?? 'Anonymous';
                                      const date    = reviewData.created_at ?? new Date().toISOString();
                                      const rating  = reviewData.rating ?? 0;
                                      const comment = reviewData.comment ?? '';
                                      const isExtra = !!reviewData.is_extra; // if you want to mark as hidden for "load more" logic

                                      const item = document.createElement('div');
                                      // Avoid DOMTokenList token errors: add classes properly
                                      item.classList.add('review-item');
                                      if (isExtra) {
                                        item.classList.add('review-extra');
                                        
                                      }

                                      // Mirror your Blade template structure & semantics
                                      item.innerHTML = `
                                        <div class="review-header">
                                          <span class="reviewer-name">${escapeHtml(name)}</span>
                                          <span class="review-date">${formatDateMdY(date)}</span>
                                        </div>
                                        <div class="review-rating" aria-label="${Number(rating) || 0} out of 5">
                                          ${renderStars(rating)}
                                        </div>
                                        <p class="review-content">${escapeHtml(comment)}</p>
                                      `.trim();

                                      reviewsList.prepend(item);
                                    }
                                  }

                                  // Now show the alert at the very top
                                  const alert = document.createElement('div');
                                  alert.className = `alert alert-${type} my-2`;
                                  alert.setAttribute('role', 'alert');
                                  alert.textContent = message;
                                  reviewsList.append(alert);
                                  setTimeout(() => alert.remove(), 5000);
                                }

                                submitBtn.addEventListener('click', async function (e) {
                                  e.preventDefault();
                                  setLoading(true);

                                  const formData = new FormData(form);

                                  try {
                                    const res = await fetch(actionUrl, {
                                      method: 'POST',
                                      headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'X-CSRF-TOKEN': csrfToken,
                                        'Accept': 'application/json'
                                      },
                                      body: formData
                                    });

                                    const raw = await res.text();
                                    let data = null; try { data = JSON.parse(raw); } catch (_){}

                                    if (!res.ok) {
                                      if (res.status === 422 && data?.errors) {
                                        insertAlert('There were some errors. Please correct and submit again.', 'danger');
                                      } else {
                                        insertAlert(data?.message || 'Something went wrong. Please try again.', 'danger');
                                      }
                                    } else {
                                      // Build a flexible review payload:
                                      const reviewPayload =
                                        data?.review
                                          ? data.review
                                          : {
                                              // Fallback to form values if server didn't return a review object
                                              name: formData.get('guest_name') || formData.get('name') || (data?.name) || 'Anonymous',
                                              created_at: data?.created_at || new Date().toISOString(),
                                              rating: Number(formData.get('rating') || data?.rating || 0),
                                              comment: formData.get('comment') || data?.comment || '',
                                              is_extra: false
                                            };

                                      insertAlert('✅ Thank you! Your review has been submitted.', 'success', {
                                        html: data?.html, // preferred if your API sends rendered HTML
                                        ...reviewPayload
                                      });

                                      form.reset();
                                      form.querySelectorAll('input[name="rating"]').forEach(r => (r.checked = false));
                                    }
                                  } catch (_) {
                                    insertAlert('Network error. Please try again.', 'danger');
                                  } finally {
                                    setLoading(false);
                                  }
                                });
                              })();
                            </script>


                      

                        </div>
                      </div> {{-- /#review --}}
                    @else
                        <div>No Ratings and reviews yet</div>
                    @endif
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>
