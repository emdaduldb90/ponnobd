<div>
  <style>
    .nx-header{--nx-break:1196px;--nx-bg:#ffffff;--nx-fg:#0f172a;--nx-muted:#6b7280;--nx-border:#e5e7eb;--nx-accent:#0ea5e9;--nx-shadow:0 6px 18px rgba(0,0,0,.06)}
    .nx-header *{box-sizing:border-box}
    .nx-header a{text-decoration:none;color:inherit;font-weight:600}
    .nx-header ul{list-style:none;margin:0;padding:0}
    .nx-header button{border:0;background:none;cursor:pointer;color:inherit;font:inherit}

    .nx-header__bar{height:64px;background:var(--nx-bg);color:var(--nx-fg);display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:16px;padding:0 16px;border-bottom:1px solid var(--nx-border);position:relative;z-index:50}
    .nx-header__logo img{height:36px;display:block}

    .nx-header__burger{width:40px;height:40px;display:flex;align-items:center;justify-content:center}
    .nx-nav{display:none}
    .nx-nav__list{display:flex;align-items:center;gap:18px}
    .nx-nav__link{display:inline-flex;align-items:center;height:40px;padding:0 10px;border-radius:8px;color:var(--nx-fg)}
    .nx-nav__link:hover,.nx-nav__link:focus{background:#f4f6f8;outline:none}

    .nx-has-dropdown{position:relative}
    .nx-dropdown{position:absolute;top:100%;left:0;min-width:240px;background:#fff;border:1px solid var(--nx-border);border-radius:12px;padding:8px;box-shadow:var(--nx-shadow);opacity:0;visibility:hidden;transform:translateY(8px);transition:.18s ease}
    .nx-has-dropdown:hover .nx-dropdown,.nx-has-dropdown:focus-within .nx-dropdown{opacity:1;visibility:visible;transform:translateY(0)}
    .nx-dropdown__link{display:block;padding:10px 12px;border-radius:8px;color:#111827}
    .nx-dropdown__link:hover,.nx-dropdown__link:focus{background:#f3f4f6;color:#0f172a}

    .nx-header__actions{display:flex;align-items:center;gap:12px}
    .nx-search{display:none;align-items:center;border:1px solid var(--nx-border);border-radius:10px;padding:0 8px;height:40px}
    .nx-search__input{border:0;outline:0;width:220px}
    .nx-search__btn{padding:0 6px}
    .nx-action{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:10px;background:#f4f6f8}
    .nx-action:hover{background:#eef2f7}
    .nx-cart__count{margin-left:6px;font-size:12px;background:#111827;color:#fff;padding:2px 6px;border-radius:999px}

    .nx-drawer{position:fixed;inset:0 auto 0 0;width:85%;max-width:360px;background:#fff;transform:translateX(-100%);transition:transform .25s ease;display:flex;flex-direction:column;z-index:80;border-right:1px solid var(--nx-border)}
    .nx-drawer.is-open{transform:translateX(0)}
    .nx-drawer__head{height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 16px;border-bottom:1px solid var(--nx-border)}
    .nx-drawer__logo img{height:32px}
    .nx-drawer__close{width:40px;height:40px;border-radius:8px;background:#f3f4f6}
    .nx-drawer__body{padding:12px 16px 24px;overflow:auto}

    .nx-mobsearch{display:flex;gap:8px;margin-bottom:12px}
    .nx-mobsearch__input{flex:1;height:42px;border:1px solid var(--nx-border);border-radius:10px;padding:0 10px}
    .nx-mobsearch__btn{width:42px;height:42px;border-radius:10px;background:#f4f6f8}

    .nx-drawer__menu{display:grid;gap:6px}
    .nx-dm__item{border:1px solid var(--nx-border);border-radius:12px}
    .nx-dm__toggle{width:100%;text-align:left;padding:12px 14px;border-radius:12px;background:#f9fafb;display:flex;justify-content:space-between;align-items:center}
    .nx-dm__toggle[aria-expanded="true"]{background:#eef2f7}
    .nx-dm__panel{display:none;padding:8px 6px 12px}
    .nx-dm__panel a{display:block;padding:10px 12px;border-radius:10px;color:#111827}
    .nx-dm__panel a:hover{background:#f3f4f6}
    .nx-dm__link{display:block;padding:12px 14px;border:1px solid var(--nx-border);border-radius:12px;background:#fff}
    .nx-dm__hr{height:1px;background:var(--nx-border);margin:6px 0}

    .nx-overlay{position:fixed;inset:0;background:rgba(2,6,23,.45);opacity:0;visibility:hidden;transition:.2s ease;z-index:70}
    .nx-overlay.is-open{opacity:1;visibility:visible}

    @media (min-width:1196px){
      .nx-header__bar{grid-template-columns:auto 1fr auto;gap:24px;padding:0 24px;height:72px}
      .nx-header__burger{display:none}
      .nx-nav{display:block}
      .nx-search{display:flex}
      .nx-drawer,.nx-overlay{display:none}
    }

    .nx-has-flyout{position:relative}
    .nx-flyout{position:absolute;top:0;left:100%;min-width:200px;margin-left:6px;background:#fff;border:1px solid #e5e7eb;box-shadow:0 8px 24px rgba(0,0,0,.08);padding:.5rem 0;opacity:0;visibility:hidden;transform:translateY(6px);transition:opacity .18s ease,transform .18s ease,visibility .18s;z-index:1000}
    .nx-flyout a{display:block;padding:.6rem 1rem;text-decoration:none;white-space:nowrap}
    .nx-flyout a:hover,.nx-flyout a:focus{background:#f3f4f6}
    .nx-has-flyout:hover>.nx-flyout,.nx-has-flyout:focus-within>.nx-flyout{opacity:1;visibility:visible;transform:translateY(0)}
  </style>

  <header class="nx-header" role="banner">
    <div class="nx-header__bar">
      <button class="nx-header__burger" id="nxBurger" aria-label="Open menu" aria-expanded="false" aria-controls="nxDrawer">
        <i class="fa-solid fa-bars nx-ico me-2" aria-hidden="true"></i>
      </button>

      <a href="/" class="nx-header__logo" aria-label="Home">
        <img src="{{ uploadedFile(settings('header_logo')) }}" alt="Ponnobd">
      </a>

      <nav class="nx-nav" aria-label="Primary">
        <ul class="nx-nav__list">
          <li class="nx-nav__item nx-has-dropdown">
            <a href="#" class="nx-nav__link" aria-haspopup="true">
              <i class="fa-solid fa-bars nx-ico me-2" aria-hidden="true"></i>Products
            </a>
            <div class="nx-dropdown" role="menu">
              <ul class="nx-dropdown__list">
                <li class="nx-has-flyout">
                  <a class="nx-dropdown__link" href="/led-tv-price-in-bangladesh" aria-haspopup="true">
                    Television <span class="nx-caret" aria-hidden="true">&ensp;▸</span>
                  </a>

                  <ul class="nx-flyout" role="menu" aria-label="Television brands">
                    <li class="nx-has-flyout">
                      <a class="nx-dropdown__link" href="/led-tv-price-in-bangladesh" aria-haspopup="true">
                        Pentanik TV <span class="nx-caret" aria-hidden="true">&ensp;▸</span>
                      </a>
                      <ul class="nx-flyout" role="menu" aria-label="Pentanik TV types">
                        <li><a class="nx-dropdown__link" role="menuitem" href="/regular-pentanik-tv">Smart Regular</a></li>
                        <li><a class="nx-dropdown__link" role="menuitem" href="/pentanik-premium-tv">Google Premium</a></li>
                        <li><a class="nx-dropdown__link" role="menuitem" href="/pentanik-qled-tv-price-in-bangladesh">Google QLED</a></li>
                      </ul>
                    </li>

                    <li><a class="nx-dropdown__link" role="menuitem" href="/sony-tv-price-in-bangladesh">Sony TV</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/samsung-tv-price-in-bangladesh">Samsung TV</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/jpe-tv-price-in-bangladesh">JPE TV</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/discover-tv-price-in-bangladesh">Discover TV</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/tcl-tv-price-in-bangladesh">TCL TV</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/lg-tv-price-in-bangladesh">LG TV</a></li>
                  </ul>
                </li>

                <li><a class="nx-dropdown__link" href="/remote">TV Remote</a></li>
                <li><a class="nx-dropdown__link" href="/speaker-price-in-bangladesh">TV Speaker</a></li>
                <li><a class="nx-dropdown__link" href="/pentanik-ac-price-in-bangladesh">Air Conditioner</a></li>
                <li><a class="nx-dropdown__link" href="/home-appliances">Home Appliances</a></li>
                <li><a class="nx-dropdown__link" href="/starlink-price-in-bangladesh">Starlink</a></li>
                <li><a class="nx-dropdown__link" href="/pentanik-smartboard-price-in-bangladesh">Smartboard</a></li>
                <li><a class="nx-dropdown__link" href="/accessories">Others</a></li>
              </ul>
            </div>
          </li>

          <li class="nx-nav__item nx-has-dropdown">
            <a href="/led-tv-price-in-bangladesh" class="nx-nav__link" aria-haspopup="true">
              <i class="fa-solid fa-tv nx-ico me-2" aria-hidden="true"></i>TV
            </a>
            <div class="nx-dropdown" role="menu">
              <ul class="nx-dropdown__list">
                <li class="nx-has-flyout">
                  <a class="nx-dropdown__link" href="/led-tv-price-in-bangladesh" aria-haspopup="true">
                    Pentanik TV <span class="nx-caret" aria-hidden="true">&ensp;▸</span>
                  </a>
                  <ul class="nx-flyout" role="menu" aria-label="Pentanik TV types">
                    <li><a class="nx-dropdown__link" role="menuitem" href="/regular-pentanik-tv">Smart Regular</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/pentanik-premium-tv">Google Premium</a></li>
                    <li><a class="nx-dropdown__link" role="menuitem" href="/pentanik-qled-tv-price-in-bangladesh">Google QLED</a></li>
                  </ul>
                </li>
                <li><a class="nx-dropdown__link" href="/sony-tv-price-in-bangladesh">Sony TV</a></li>
                <li><a class="nx-dropdown__link" href="/samsung-tv-price-in-bangladesh">Samsung TV</a></li>
                <li><a class="nx-dropdown__link" href="/jpe-tv-price-in-bangladesh">JPE TV</a></li>
                <li><a class="nx-dropdown__link" href="/discover-tv-price-in-bangladesh">Discover TV</a></li>
                <li><a class="nx-dropdown__link" href="/tcl-tv-price-in-bangladesh">TCL TV</a></li>
                <li><a class="nx-dropdown__link" href="/lg-tv-price-in-bangladesh">LG TV</a></li>
              </ul>
            </div>
          </li>

          <li class="nx-nav__item nx-has-dropdown">
            <a href="/pentanik-ac-price-in-bangladesh" class="nx-nav__link" aria-haspopup="true">
              <i class="fa-regular fa-snowflake nx-ico me-2" aria-hidden="true"></i>AC
            </a>
            <div class="nx-dropdown" role="menu">
              <ul class="nx-dropdown__list">
                <li><a class="nx-dropdown__link" href="/pentanik-ac-price-in-bangladesh">Pentanik AC</a></li>
                <li><a class="nx-dropdown__link" href="/chigo-ac-price-in-bangladesh">Chigo AC</a></li>
                <li><a class="nx-dropdown__link" href="/general-ac-price-in-bangladesh">General AC</a></li>
                <li><a class="nx-dropdown__link" href="/gree-ac-price-in-bangladesh">Gree AC</a></li>
              </ul>
            </div>
          </li>

          <li class="nx-nav__item">
            <a class="nx-nav__link" href="/remote"><i class="fa-solid fa-mobile-retro me-2"></i>TV Remote</a>
          </li>

          <li class="nx-nav__item">
            <a class="nx-nav__link" href="/about-us"><i class="fa-solid fa-circle-info nx-ico me-2" aria-hidden="true"></i>About</a>
          </li>
        </ul>
      </nav>

      <div class="nx-header__actions">
        <form class="nx-search" action="/shop" role="search">
          <input class="nx-search__input" type="search" name="query" placeholder="Search" aria-label="Search">
          <button class="nx-search__btn" type="submit" aria-label="Submit search"><i class="fa-solid fa-search"></i></button>
        </form>

        <a class="nx-action nx-action--login" href="/login" aria-label="Login"><i class="fa-solid fa-user"></i></a>
        <a class="nx-action nx-action--cart" href="/cart" aria-label="Cart">
          <i class="fa-solid fa-cart-shopping"></i>
          <span class="nx-cart__count" aria-label="Items in cart">{{ $cartCount }}</span>
        </a>
      </div>
    </div>

    <div class="nx-drawer" id="nxDrawer" aria-hidden="true">
      <div class="nx-drawer__head">
        <a href="/" class="nx-drawer__logo"><img src="{{ uploadedFile(settings('header_logo')) }}" alt="Ponnobd"></a>
        <button class="nx-drawer__close" id="nxClose" aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
      </div>

      <div class="nx-drawer__body">
        <form class="nx-mobsearch" action="/shop" role="search">
          <input class="nx-mobsearch__input" type="search" name="query" placeholder="Search" aria-label="Search">
          <button class="nx-mobsearch__btn" type="submit" aria-label="Submit search"><i class="fa-solid fa-search"></i></button>
        </form>

        <ul class="nx-drawer__menu">
          <li class="nx-dm__item">
            <button class="nx-dm__toggle fw--700" aria-expanded="false">Products</button>
            <ul class="nx-dm__panel">
              <li><a href="/led-tv-price-in-bangladesh">Television</a></li>
              <li><a href="/remote">TV Remote</a></li>
              <li><a href="/speaker-price-in-bangladesh">TV Speaker</a></li>
              <li><a href="/pentanik-ac-price-in-bangladesh">Air Conditioner</a></li>
              <li><a href="/home-appliances">Home Appliances</a></li>
              <li><a href="/starlink-price-in-bangladesh">Starlink</a></li>
              <li><a href="/pentanik-smartboard-price-in-bangladesh">Smartboard</a></li>
              <li><a href="/accessories">Others</a></li>
            </ul>
          </li>

          <li class="nx-dm__item">
            <button class="nx-dm__toggle fw--700" aria-expanded="false">Televisions</button>
            <ul class="nx-dm__panel">
              <li><a href="/led-tv-price-in-bangladesh">Pentanik TV</a></li>
              <li><a href="/sony-tv-price-in-bangladesh">Sony TV</a></li>
              <li><a href="/samsung-tv-price-in-bangladesh">Samsung TV</a></li>
              <li><a href="/jpe-tv-price-in-bangladesh">JPE TV</a></li>
              <li><a href="/discover-tv-price-in-bangladesh">Discover TV</a></li>
              <li><a href="/tcl-tv-price-in-bangladesh">TCL TV</a></li>
              <li><a href="/lg-tv-price-in-bangladesh">LG TV</a></li>
            </ul>
          </li>

          <li><a class="nx-dm__link" href="/remote">TV Remote</a></li>

          <li class="nx-dm__item">
            <button class="nx-dm__toggle fw--700" aria-expanded="false">Air Conditioners</button>
            <ul class="nx-dm__panel">
              <li><a href="/pentanik-ac-price-in-bangladesh">Pentanik AC</a></li>
              <li><a href="/chigo-ac-price-in-bangladesh">Chigo AC</a></li>
              <li><a href="/general-ac-price-in-bangladesh">General AC</a></li>
              <li><a href="/gree-ac-price-in-bangladesh">Gree AC</a></li>
            </ul>
          </li>

          <li><a class="nx-dm__link" href="/about-us">About</a></li>

          <li class="nx-dm__hr"></li>

          <li><a class="nx-dm__link" href="/login">Login</a></li>
          <li><a class="nx-dm__link" href="/cart">Cart</a></li>
        </ul>
      </div>
    </div>

    <div class="nx-overlay" id="nxOverlay" hidden></div>
  </header>

  <script>
    (function () {
      const burger  = document.getElementById('nxBurger');
      const drawer  = document.getElementById('nxDrawer');
      const overlay = document.getElementById('nxOverlay');
      const close   = document.getElementById('nxClose');
      const mq      = window.matchMedia('(min-width: 1196px)');

      function openDrawer() {
        drawer.classList.add('is-open');
        overlay.classList.add('is-open');
        overlay.hidden = false;
        burger.setAttribute('aria-expanded', 'true');
        drawer.setAttribute('aria-hidden', 'false');
        document.documentElement.style.overflow = 'hidden';
      }
      function closeDrawer() {
        drawer.classList.remove('is-open');
        overlay.classList.remove('is-open');
        burger.setAttribute('aria-expanded', 'false');
        drawer.setAttribute('aria-hidden', 'true');
        document.documentElement.style.overflow = '';
        setTimeout(() => { if (!overlay.classList.contains('is-open')) overlay.hidden = true; }, 200);
      }

      burger && burger.addEventListener('click', openDrawer);
      close && close.addEventListener('click', closeDrawer);
      overlay && overlay.addEventListener('click', closeDrawer);
      document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrawer(); });

      // Mobile accordion toggles
      document.querySelectorAll('.nx-dm__toggle').forEach(btn => {
        btn.addEventListener('click', () => {
          const expanded = btn.getAttribute('aria-expanded') === 'true';
          btn.setAttribute('aria-expanded', String(!expanded));
          const panel = btn.nextElementSibling;
          if (!panel) return;
          panel.style.display = expanded ? 'none' : 'block';
        });
      });

      // Close drawer if resize to desktop
      const onChange = (e) => { if (e.matches) closeDrawer(); };
      mq.addEventListener ? mq.addEventListener('change', onChange) : mq.addListener(onChange);
    })();
  </script>
</div>
