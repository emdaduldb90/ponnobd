<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
 
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-REW8ZPB8LF"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-REW8ZPB8LF');
</script>    
    
<script>window.dataLayer = window.dataLayer || [];</script>
{{-- 0 Boot dataLayer BEFORE GTM --}}
<script>
  @auth dataLayer.push({ user_id: "{{ auth()->id() }}" }); @endauth

  // Local dev logger (remove in prod)
  (function () {
    if (location.hostname === '127.0.0.1' || location.hostname === 'localhost') {
      const _push = dataLayer.push;
      dataLayer.push = function () { console.log('[dataLayer.push]', ...arguments); return _push.apply(this, arguments); };
    }
  })();
</script>

{{-- 1 GTM HEAD right after dataLayer --}}
@include('partials.gtm-head')

<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>{{ $title ?? config('app.name') }}</title>
<meta name="language" content="English">
<meta name="author" content="{{ config('app.name') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="app-url" content="{{ url()->current() }}">

{{-- ✅ FIXED: Smart canonical + robots for pagination/filter/query --}}
@php
    // Query analysis
    $query = request()->query();
    $hasPage = array_key_exists('page', $query);

    // Any query param other than "page" (e.g. search/sort/filter/min/max/etc.)
    $hasNonPageQuery = collect(array_keys($query))->filter(fn($k) => $k !== 'page')->isNotEmpty();

    // Canonical strategy:
    // - Default: base URL (no query)
    // - Pagination: self canonical with fullUrl (?page=2/3...)
    // - Filters/search/sort: keep canonical base (no query)
    $canonicalUrl = $canonical ?? url()->current();

    if ($hasPage) {
        $canonicalUrl = request()->fullUrl();
    } elseif ($hasNonPageQuery) {
        $canonicalUrl = url()->current();
    }

    // Robots strategy:
    // - If any non-page query exists => noindex,follow
    // - Pagination-only => index,follow
    $robotsIndexing = $hasNonPageQuery ? 'noindex,follow' : 'index,follow';
@endphp

<meta name="robots" content="{{ $robotsIndexing }}, max-snippet:-1, max-image-preview:large"/>

<link rel="canonical" href="{{ $canonicalUrl }}" />
<link rel="icon" href="{{ uploadedFile(settings('site_icon')) }}" sizes="32x32" />
<link rel="icon" href="{{ uploadedFile(settings('site_icon')) }}" sizes="192x192" />
<link rel="apple-touch-icon" href="{{ uploadedFile(settings('site_icon')) }}" />

<meta property="og:locale" content="en_US" />
<meta property="og:type" content="website" />
<meta property="og:url" content="{{ $canonicalUrl }}" />
<meta property="og:site_name" content="{{ config('app.name') }}" />

@yield('meta')
@stack('schema')

{{-- CSS --}}
<link rel="stylesheet" href="{{ asset('frontend/v2/css/line-awesome.min.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/fontawesome-all.min.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/slick.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/animate.min.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/splitting.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/magiczoom.css') }}">
<link rel="stylesheet" href="{{ asset('frontend/v2/css/main.css?v=3.7') }}">

<!-- Toastr CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- 2) Analytics helpers + robust SPA page_view shim --}}
<script>
  // ---- Ecommerce helpers (GA4 + Meta Pixel) ----
  window.Analytics = {
    addToCart(item) {
      item  = item || {};
      const price = Number(item.price || 0);
      const qty   = Number(item.quantity || 1) || 1;
      const value = price * qty;
      const id    = (item.id !== undefined && item.id !== null && item.id !== '')
        ? String(item.id)
        : '';

      dataLayer.push({
        event: 'add_to_cart',
        ecommerce: {
          currency: 'BDT',
          value: value,
          items: [{
            item_id: id,
            item_name: item.name,
            item_brand: item.brand,
            item_category: item.category,
            price: price,
            quantity: qty
          }]
        }
      });

      if (typeof fbq === 'function' && id) {
        try {
          fbq('track', 'AddToCart', {
            content_ids: [id],
            content_type: 'product',
            value: value,
            currency: 'BDT'
          });
        } catch (err) {
          if (window.console && console.warn) console.warn('FB AddToCart error', err);
        }
      }
    },

    beginCheckout(cart) {
      cart = cart || {};
      const items = (cart.items || []).map(p => ({
        item_id: String(p.id),
        item_name: p.name,
        item_brand: p.brand,
        item_category: p.category,
        price: Number(p.price || 0),
        quantity: Number(p.qty || 1) || 1
      }));

      const total = Number(cart.total || 0);

      dataLayer.push({
        event: 'begin_checkout',
        ecommerce: {
          currency: 'BDT',
          value: total,
          items: items
        }
      });

      if (typeof fbq === 'function' && items.length) {
        try {
          fbq('track', 'InitiateCheckout', {
            content_ids: items.map(i => i.item_id),
            content_type: 'product',
            value: total,
            currency: 'BDT'
          });
        } catch (err) {
          if (window.console && console.warn) console.warn('FB InitiateCheckout error', err);
        }
      }
    },

    purchase(order) {
      order = order || {};
      const items = (order.items || []).map(it => ({
        item_id: String(it.id),
        item_name: it.name,
        item_brand: it.brand,
        item_category: it.category,
        price: Number(it.price || 0),
        quantity: Number(it.qty || 1) || 1
      }));

      const total    = Number(order.total || 0);
      const shipping = Number(order.shipping || 0);
      const tax      = Number(order.tax || 0);

      dataLayer.push({
        event: 'purchase',
        ecommerce: {
          currency: 'BDT',
          transaction_id: order.invoice_no,
          value: total,
          shipping: shipping,
          tax: tax,
          items: items
        }
      });

      if (typeof fbq === 'function' && items.length) {
        try {
          fbq('track', 'Purchase', {
            content_ids: items.map(i => i.item_id),
            content_type: 'product',
            value: total,
            currency: 'BDT'
          });
        } catch (err) {
          if (window.console && console.warn) console.warn('FB Purchase error', err);
        }
      }
    }
  };

  window.addEventListener('view-item', (e) => {
    const p     = e.detail || {};
    const price = Number(p.price || 0);
    const qty   = Number(p.quantity || 1) || 1;
    const id    = (p.id !== undefined && p.id !== null && p.id !== '')
      ? String(p.id)
      : '';

    dataLayer.push({
      event: 'view_item',
      ecommerce: {
        currency: 'BDT',
        value: price * qty,
        items: [{
          item_id: id,
          item_name: p.name,
          item_brand: p.brand,
          item_category: p.category,
          price: price,
          quantity: qty
        }]
      }
    });

    if (typeof fbq === 'function' && id) {
      try {
        fbq('track', 'ViewContent', {
          content_ids: [id],
          content_name: p.name || '',
          content_type: 'product',
          value: price,
          currency: 'BDT'
        });
      } catch (err) {
        if (window.console && console.warn) console.warn('FB ViewContent error', err);
      }
    }
  });

  window.addEventListener('add-to-wishlist', (e) => {
    const p = e.detail || {};
    dataLayer.push({
      event: 'add_to_wishlist',
      ecommerce: {
        currency: 'BDT',
        value: Number(p.price || 0),
        items: [{
          item_id: String(p.id),
          item_name: p.name,
          item_brand: p.brand,
          item_category: p.category,
          price: Number(p.price || 0),
          quantity: 1
        }]
      }
    });
  });

  window.addEventListener('review-submitted', (e) => {
    const d = e.detail || {};
    dataLayer.push({
      event: 'review_submitted',
      product_id: d.product_id,
      rating: d.rating
    });
  });

  window.addEventListener('add-to-cart',    e => window.Analytics.addToCart(e.detail || {}));
  window.addEventListener('begin-checkout', e => window.Analytics.beginCheckout(e.detail || {}));
  window.addEventListener('purchase',       e => window.Analytics.purchase(e.detail || {}));

  (function () {
    let lastHref = location.href;

    function pushPageView(reason) {
      const href = location.href;
      if (href === lastHref) return;
      lastHref = href;
      dataLayer.push({
        event: 'page_view',
        page_location: href,
        page_title: document.title,
        _source: reason
      });
    }

    document.addEventListener('livewire:navigated', () => pushPageView('livewire'));

    const _ps = history.pushState;
    const _rs = history.replaceState;

    history.pushState = function () {
      const r = _ps.apply(this, arguments);
      window.dispatchEvent(new Event('locationchange'));
      return r;
    };

    history.replaceState = function () {
      const r = _rs.apply(this, arguments);
      window.dispatchEvent(new Event('locationchange'));
      return r;
    };

    window.addEventListener('popstate', () => {
      window.dispatchEvent(new Event('locationchange'));
    });

    window.addEventListener('locationchange', () => {
      pushPageView('history');
    });

    const target = document.querySelector('title') || document.documentElement;
    const titleObserver = new MutationObserver(() => {
      pushPageView('title-change');
    });

    titleObserver.observe(target, { childList: true, subtree: true });
  })();
</script>

</head>

<body x-data="{ cartSummaryOpened:false, checkoutModal:false }">
  {{-- 3) GTM BODY must be FIRST in body --}}
  @include('partials.gtm-body')

  {{-- Header --}}
  @livewire('frontend.inc.header')

  {{-- Main --}}
  <div class="main-content">
    {{ $slot }}
  </div>

  {{-- Cart Summary --}}
  @livewire('frontend.cart-summary')

  {{-- Footer --}}
  <footer class="footer-area overflow--hidden">
    <div class="thumb--wrap bg--img">
      <img src="{{ uploadedFile(settings('footer_logo')) }}">
    </div>

    <div class="footer-top">
      <div class="container-fluid">
        <div class="row gy-4 justify-content-center py-3">
          @php
            $widget_one = is_array(json_decode(settings('widget_one_title'))) ? json_decode(settings('widget_one_title')) : [];
            $widget_one_links = @json_decode(settings('widget_one_link'));
          @endphp
          <div class="col-xl-2 col-sm-6">
            <div class="footer-item">
              <h5 class="footer-item--title">{{ settings('widget_title_one') }}</h5>
              <ul class="footer--menu">
                @foreach ($widget_one as $key => $one)
                  <li class="menu--item"><a href="{{ @$widget_one_links[$key] }}" class="menu--link">{{ $one }}</a></li>
                @endforeach
              </ul>
            </div>
          </div>

          @php
            $widget_two = is_array(json_decode(settings('widget_two_title'))) ? json_decode(settings('widget_two_title')) : [];
            $widget_two_links = @json_decode(settings('widget_two_link'));
          @endphp
          <div class="col-xl-2 col-sm-6">
            <div class="footer-item">
              <h5 class="footer-item--title">{{ settings('widget_title_two') }}</h5>
              <ul class="footer--menu">
                @foreach ($widget_two as $key => $two)
                  <li class="menu--item"><a href="{{ @$widget_two_links[$key] }}" class="menu--link">{{ $two }}</a></li>
                @endforeach
              </ul>
            </div>
          </div>

          @php
            $footer_showrooms = is_array(json_decode(settings('footer_showroom_title'))) ? json_decode(settings('footer_showroom_title')) : [];
            $footer_descriptions = @json_decode(settings('footer_showroom_description'));
            $footer_one_phones = @json_decode(settings('footer_showroom_phone_one'));
            $footer_two_phones = @json_decode(settings('footer_showroom_phone_two'));
          @endphp

          @foreach ($footer_showrooms as $key => $title)
          <div class="col-xl-2 col-sm-6">
            <div class="footer-item">
              <h5 class="footer-item--title text-start text-sm-end">{{ $title }}</h5>
              <div class="footer-contact-info mb-3 d-flex justify-content-end flex-column gap-1">
                <div class="d-flex justify-content-end align-items-center">
                  <p class="fw--400 text-start text-sm-end">{{ @$footer_descriptions[$key] }}</p>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                  <p class="text-start text-sm-end"><a href="tel:{{ @$footer_one_phones[$key] }}">{{ @$footer_one_phones[$key] }}</a></p>
                </div>
              </div>

              @if($loop->last)
              <div class="footer-contact-info mb-3 d-flex justify-content-end flex-column gap-1">
                <div class="d-flex justify-content-end align-items-center">
                  <p class="text--black fs--18 fw--600 text-start text-sm-end">Follow {{ config('app.name') }}</p>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                  <p class="text-start text-sm-end">Please give a feedback</p>
                </div>
              </div>

              <ul class="social-list flex-wrap justify-content-start justify-content-sm-end">
                <li class="social-list--item"><a href="{{ settings('fb_link') }}" class="social-list__link icon-wrapper"><div class="icon"><i class="fab fa-facebook-f"></i></div></a></li>
                <li class="social-list--item"><a href="{{ settings('yt_link') }}" class="social-list__link icon-wrapper active"><div class="icon"><i class="fa-brands fa-youtube"></i></div></a></li>
                <li class="social-list--item"><a href="{{ settings('linkedin_link') }}" class="social-list__link icon-wrapper"><div class="icon"><i class="fab fa-linkedin-in"></i></div></a></li>
                <li class="social-list--item"><a href="{{ settings('insta_link') }}" class="social-list__link icon-wrapper"><div class="icon"><i class="fab fa-instagram"></i></div></a></li>
              </ul>
              @endif
            </div>
          </div>
          @endforeach
        </div>
      </div>

      <div class="bottom-footer pt-4 pb-3">
        <div class="container">
          <div class="row text-center gy-2">
            <div class="col-lg-12">
              <div class="bottom-footer-text">{!! settings('copyright_text') !!}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </footer>

  {{-- Floating WhatsApp --}}
  <style>
    .whatsapp-container{position:fixed;right:10px;bottom:12px;z-index:999}
    .whatsapp-button{background-color:rgba(35, 160, 77, 1);color:#fff;display:flex;align-items:center;border-radius:50px;text-decoration:none;font-family:sans-serif;font-size:16px;font-weight:bold;box-shadow:0 4px 8px rgba(0,0,0,.2);transition:all .3s ease}
    .whatsapp-button:hover{background-color:rgba(8, 116, 44, 1); color:#fff}.whatsapp-button i{font-size:28px;margin-right:10px}
  </style>
  <div class="whatsapp-container">
    <a href="https://wa.link/8riuag" class="whatsapp-button px-3 py-1" target="_blank" rel="noopener">
      <i class="lab la-whatsapp"></i><span>Whatsapp</span>
    </a>
  </div>

  {{-- JS --}}
  <script src="{{ asset('frontend/v2/js/jquery-3.7.1.min.js') }}"></script>

  {{-- ✅ FIX: toastr js after jquery (no duplicate jquery) --}}
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  <script src="{{ asset('frontend/v2/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('frontend/v2/js/slick.min.js') }}"></script>
  <script src="{{ asset('frontend/v2/js/wow.min.js') }}"></script>
  <script src="{{ asset('frontend/v2/js/splitting.min.js') }}"></script>
  <script src="{{ asset('frontend/v2/js/magiczoom.js') }}"></script>
  <script src="{{ asset('frontend/v2/js/main.js?v=1.4') }}"></script>

  {{-- ✅ FIX: now @push('js') scripts will execute --}}
  @stack('js')

  <script>
    @if (session('success'))
        toastr.success("{{ session('success') }}");
    @endif

    @if (session('error'))
        toastr.error("{{ session('error') }}");
    @endif
  </script>
</body>
</html>
