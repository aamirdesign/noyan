/* =========================================================
   NOYAN — storefront logic (vanilla JS, no build step)
   ========================================================= */
(function () {
  "use strict";

  /* ---------- helpers ---------- */
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const FA = new Intl.NumberFormat("fa-IR");
  const money = (n) => FA.format(Math.round(n || 0));
  const esc = (s) =>
    String(s == null ? "" : s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const toEnDigits = (s) =>
    String(s == null ? "" : s)
      .replace(/[۰-۹]/g, (d) => "۰۱۲۳۴۵۶۷۸۹".indexOf(d))
      .replace(/[٠-٩]/g, (d) => "٠١٢٣٤٥٦٧٨٩".indexOf(d));
  const clamp = (n, a, b) => Math.min(Math.max(n, a), b);
  const load = (key, fallback) => {
    try {
      const raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (e) {
      return fallback;
    }
  };
  const save = (key, val) => {
    try { localStorage.setItem(key, JSON.stringify(val)); } catch (e) {}
  };
  const byId = (id) => PRODUCTS.find((p) => p.id === id);

  const CART_KEY = "noyan_cart_v1";
  const WISH_KEY = "noyan_wish_v1";
  const COUPON_KEY = "noyan_coupon_v1";
  const FREE_FROM = (NOYAN && NOYAN.freeShippingFrom) || 2500000;
  const SHIPPING = (NOYAN && NOYAN.shipping) || 80000;

  let cart = load(CART_KEY, []);
  let wish = load(WISH_KEY, []);
  let coupon = load(COUPON_KEY, "");
  let lastFocus = null;
  let checkoutStep = 1;
  let checkoutInfo = null;

  /* ---------- icons ---------- */
  const I = {
    heart: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 1 0-7.1 7.1L12 21l8.8-8.3a5 5 0 0 0 0-7.1Z"/></svg>',
    bag: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1.2 12H4.8L6 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>',
    search: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
    user: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4.5 21c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/></svg>',
    menu: '<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>',
    close: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    check: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 12.5 5 5L20 6.5"/></svg>',
    plus: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>',
    minus: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M5 12h14"/></svg>',
    arrowL: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>',
    arrowR: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>',
    chev: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>',
    star: '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.6 2.9 6 6.6.9-4.8 4.6 1.2 6.5-5.9-3.1-5.9 3.1 1.2-6.5L2.5 9.5l6.6-.9 2.9-6Z"/></svg>',
    trash: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></svg>',
    shield: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.4 3 8 7 10 4-2 7-5.6 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
    truck: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>',
    refresh: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2 6"/><path d="M20 5v6h-6"/></svg>',
    pin: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
    mail: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>',
    phone: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 3h3l2 5-2.3 1.5a12 12 0 0 0 5.8 5.8L16 13l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 4 5a2 2 0 0 1 2-2Z"/></svg>',
    instagram: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/></svg>',
    email: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg>',
    whatsapp: '<svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.4 14.1c-.2.7-1.3 1.3-1.9 1.4-.5.1-1.1.1-1.8-.1-5.1-2.1-6.5-6.2-6.6-6.5-.2-.4-.9-1.5-.9-2.9 0-1.4.7-2 1-2.3.2-.3.5-.4.7-.4h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.4 0 .6l-.4.6-.4.4c-.1.1-.3.3-.1.6.3.5 1.1 1.7 2.3 2.7 1.5 1.3 2.7 1.7 3 1.8.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l1.9.9c.4.2.5.3.5.5 0 .1 0 .7-.3 1.4Z"/></svg>',
  };

  const starRow = (count = 5) =>
    '<span class="stars" aria-hidden="true">' +
    I.star.repeat(clamp(Math.round(count), 1, 5)) +
    "</span>";

  /* ---------- toast ---------- */
  const toastEl = (() => {
    const el = document.createElement("div");
    el.className = "toast";
    el.id = "toast";
    el.innerHTML = I.check + '<span id="toastText"></span>';
    document.body.appendChild(el);
    return el;
  })();
  let toastTimer = null;
  function toast(msg) {
    $("#toastText", toastEl).textContent = msg;
    toastEl.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove("show"), 2600);
  }

  /* ---------- cart model ---------- */
  const keyOf = (id, size, color) => id + "|" + size + "|" + color;

  function persist() {
    save(CART_KEY, cart);
    save(WISH_KEY, wish);
    save(COUPON_KEY, coupon);
  }

  function addToCart(id, size, color, qty = 1) {
    const p = byId(id);
    if (!p) return;
    size = size || p.sizes[0];
    color = color || p.colors[0].name;
    const k = keyOf(id, size, color);
    const found = cart.find((it) => it.key === k);
    if (found) found.qty += qty;
    else cart.push({ key: k, id, size, color, qty });
    persist();
    renderCart();
    toast("به سبد خرید اضافه شد");
  }

  function setQty(key, delta) {
    const it = cart.find((x) => x.key === key);
    if (!it) return;
    it.qty = Math.max(1, it.qty + delta);
    persist();
    renderCart();
  }

  function removeItem(key) {
    cart = cart.filter((x) => x.key !== key);
    persist();
    renderCart();
    toast("از سبد خرید حذف شد");
  }

  function cartCount() {
    return cart.reduce((s, i) => s + i.qty, 0);
  }

  function totals() {
    const sub = cart.reduce((s, i) => {
      const p = byId(i.id);
      return s + (p ? p.price * i.qty : 0);
    }, 0);
    const discount = coupon === "NOYAN10" ? Math.round(sub * 0.1) : 0;
    const after = sub - discount;
    const ship = sub === 0 ? 0 : after >= FREE_FROM ? 0 : SHIPPING;
    return { sub, discount, ship, total: after + ship, count: cartCount() };
  }

  function toggleWish(id) {
    wish = wish.includes(id) ? wish.filter((w) => w !== id) : wish.concat(id);
    persist();
    renderWishStates();
    renderCounts();
    window.dispatchEvent(new Event("noyanwishchange"));
    toast(wish.includes(id) ? "به علاقه‌مندی‌ها اضافه شد" : "از علاقه‌مندی‌ها حذف شد");
  }

  function renderWishStates() {
    $$("[data-wish]").forEach((b) => {
      b.classList.toggle("active", wish.includes(b.getAttribute("data-wish")));
    });
  }

  function renderCounts() {
    const c = cartCount();
    $$("[data-cart-count]").forEach((el) => {
      el.textContent = FA.format(c);
      el.hidden = c === 0;
    });
    const w = wish.length;
    $$("[data-wish-count]").forEach((el) => {
      el.textContent = FA.format(w);
      el.hidden = w === 0;
    });
  }

  /* ---------- cart markup ---------- */
  function itemHTML(it, withRemoveLabel) {
    const p = byId(it.id);
    if (!p) return "";
    return `
      <div class="cart-item" data-key="${it.key}">
        <a href="product.html?id=${p.id}"><img src="${p.img}" alt="${p.name}" loading="lazy"></a>
        <div class="ci-meta">
          <b><a href="product.html?id=${p.id}">${p.name}</a></b>
          <small>سایز ${it.size} · ${it.color}</small>
          <span class="ci-price">${money(p.price * it.qty)} تومان</span>
        </div>
        <div class="ci-side">
          <div class="qty">
            <button type="button" data-qty="${it.key}" data-dir="1" aria-label="افزایش">${I.plus}</button>
            <span>${FA.format(it.qty)}</span>
            <button type="button" data-qty="${it.key}" data-dir="-1" aria-label="کاهش">${I.minus}</button>
          </div>
          <button type="button" class="ci-remove" data-remove="${it.key}">${withRemoveLabel ? "حذف" : I.trash}</button>
        </div>
      </div>`;
  }

  function renderCart() {
    renderCounts();
    const body = $("#drawerBody");
    if (body) {
      if (!cart.length) {
        body.innerHTML = `
          <div class="empty-cart">
            <div class="e-ico">${I.bag}</div>
            <b>سبد خرید شما خالی است</b>
            <p>کالکشن جدید منتظر شماست؛ اولین انتخاب را انجام دهید.</p>
            <a class="btn btn-dark btn-sm" href="shop.html">رفتن به فروشگاه</a>
          </div>`;
      } else {
        body.innerHTML = cart.map((it) => itemHTML(it, false)).join("");
      }
      const t = totals();
      const sum = $("#drawerTotal");
      if (sum) sum.textContent = money(t.sub) + " تومان";
      const cnt = $("#drawerCount");
      if (cnt) cnt.textContent = FA.format(t.count) + " عدد";
      const btn = $("#drawerCheckout");
      if (btn) btn.classList.toggle("hide", !cart.length);
      const footNote = $("#drawerNote");
      if (footNote) {
        footNote.textContent =
          t.sub >= FREE_FROM || !cart.length
            ? "ارسال این سفارش رایگان است"
            : `${money(FREE_FROM - t.sub)} تومان تا ارسال رایگان`;
      }
    }
    renderCartPage();
    renderCheckoutPage();
  }

  /* ---------- drawers / overlays ---------- */
  function lockScroll(on) {
    document.body.classList.toggle("no-scroll", on);
  }

  function openCart() {
    const d = $("#cartDrawer");
    if (!d) return;
    lastFocus = document.activeElement;
    d.classList.add("open");
    d.setAttribute("aria-hidden", "false");
    $("#overlay")?.classList.add("show");
    lockScroll(true);
    d.querySelector("a,button")?.focus({ preventScroll: true });
  }
  function closeCart() {
    const d = $("#cartDrawer");
    if (!d) return;
    d.classList.remove("open");
    d.setAttribute("aria-hidden", "true");
    $("#overlay")?.classList.remove("show");
    if (!anyOverlayOpen()) lockScroll(false);
    lastFocus?.focus?.({ preventScroll: true });
  }

  function anyOverlayOpen() {
    return (
      document.body.classList.contains("menu-open") ||
      document.body.classList.contains("search-open") ||
      document.querySelector(".modal.open") ||
      document.querySelector(".story-modal.open")
    );
  }

  function injectDrawer() {
    const wrap = document.createElement("div");
    wrap.innerHTML = `
      <div class="overlay" id="overlay" data-close-cart></div>
      <aside class="drawer" id="cartDrawer" aria-label="سبد خرید" aria-hidden="true">
        <div class="drawer-head">
          <h3>سبد خرید <span class="count" data-cart-count hidden>۰</span></h3>
          <button class="icon-btn" type="button" data-close-cart aria-label="بستن">${I.close}</button>
        </div>
        <div class="drawer-body" id="drawerBody"></div>
        <div class="drawer-foot">
          <div class="row"><span>تعداد اقلام</span><b id="drawerCount">۰</b></div>
          <div class="row"><span>جمع سبد</span><b id="drawerTotal">۰ تومان</b></div>
          <a class="btn btn-dark btn-block" id="drawerCheckout" href="checkout.html">ادامه جهت تسویه</a>
          <p class="note" id="drawerNote"></p>
        </div>
      </aside>`;
    document.body.appendChild(wrap);
  }

  /* ---------- mobile menu ---------- */
  function injectMenu() {
    const el = document.createElement("div");
    el.className = "mobile-menu";
    el.id = "mobileMenu";
    el.innerHTML = `
      <div class="mm-head">
        <a class="brand" href="index.html">
          <span class="brand-fa">نویان</span>
          <span class="brand-en">NOYAN</span>
        </a>
        <div class="mm-tools">
          <button class="icon-btn theme-btn" type="button" data-theme-toggle aria-label="حالت شب" aria-pressed="false">
            <svg class="ico-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8Z"/></svg>
            <svg class="ico-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          </button>
          <button class="icon-btn" type="button" data-close-menu aria-label="بستن">${I.close}</button>
        </div>
      </div>
      <nav class="mm-links">
        <a href="index.html" data-page="home">خانه ${I.arrowL}</a>
        <a href="shop.html" data-page="shop">فروشگاه ${I.arrowL}</a>
        <a href="index.html#collections" data-page="collections">کالکشن‌ها ${I.arrowL}</a>
        <a href="about.html" data-page="about">داستان ما ${I.arrowL}</a>
        <a href="contact.html" data-page="contact">تماس با ما ${I.arrowL}</a>
      </nav>
      <div class="mm-foot">
        <a class="btn btn-lime btn-block" href="shop.html">خرید کالکشن جدید</a>
        <div class="socials">
          <a href="${NOYAN.instagram}" target="_blank" rel="noopener" aria-label="اینستاگرام">${I.instagram}</a>
          <a href="mailto:${NOYAN.email}" aria-label="ایمیل">${I.email}</a>
          <a href="${NOYAN.whatsapp}" target="_blank" rel="noopener" aria-label="واتساپ">${I.whatsapp}</a>
        </div>
      </div>`;
    document.body.appendChild(el);
  }
  function openMenu() {
    $("#mobileMenu")?.classList.add("open");
    document.body.classList.add("menu-open");
    lockScroll(true);
  }
  function closeMenu() {
    $("#mobileMenu")?.classList.remove("open");
    document.body.classList.remove("menu-open");
    if (!document.querySelector(".drawer.open") && !$("#searchModal.open")) lockScroll(false);
  }

  /* ---------- search ---------- */
  function injectSearch() {
    const el = document.createElement("div");
    el.className = "search-modal";
    el.id = "searchModal";
    el.innerHTML = `
      <div class="search-panel" role="dialog" aria-modal="true" aria-label="جست‌وجو">
        <div class="search-box">
          ${I.search}
          <input id="searchInput" type="search" placeholder="نام محصول، دسته‌بندی…" autocomplete="off">
          <kbd>ESC</kbd>
          <button class="icon-btn" type="button" data-close-search aria-label="بستن" style="width:32px;height:32px;border:0;background:transparent">${I.close}</button>
        </div>
        <div class="search-results" id="searchResults"></div>
        <div class="suggests">
          <span style="font-size:10px;color:var(--muted);padding:5px 0">پیشنهاد:</span>
          ${CATEGORIES.slice(0, 5)
            .map((c) => `<button type="button" data-search-term="${c.name}">${c.name}</button>`)
            .join("")}
        </div>
      </div>`;
    document.body.appendChild(el);
  }

  function searchProducts(q) {
    q = (q || "").trim().toLowerCase();
    if (!q) return PRODUCTS.slice(0, 4);
    return PRODUCTS.filter(
      (p) =>
        p.name.includes(q) ||
        p.cat.includes(q) ||
        p.en.toLowerCase().includes(q)
    );
  }

  function renderSearch(q) {
    const box = $("#searchResults");
    if (!box) return;
    const res = searchProducts(q);
    if (!res.length) {
      box.innerHTML = '<div class="search-empty">چیزی پیدا نشد. یک عبارت دیگر امتحان کنید.</div>';
      return;
    }
    box.innerHTML = res
      .map(
        (p) => `
        <a class="sr-item" href="product.html?id=${p.id}">
          <img src="${p.img}" alt="">
          <span><b>${p.name}</b><small>${p.cat}</small></span>
          <span class="sr-price">${money(p.price)} تومان</span>
        </a>`
      )
      .join("");
  }

  function openSearch() {
    const m = $("#searchModal");
    if (!m) return;
    m.classList.add("open");
    document.body.classList.add("search-open");
    lockScroll(true);
    renderSearch("");
    setTimeout(() => $("#searchInput")?.focus(), 60);
  }
  function closeSearch() {
    $("#searchModal")?.classList.remove("open");
    document.body.classList.remove("search-open");
    if (!document.querySelector(".drawer.open") && !$("#mobileMenu.open")) lockScroll(false);
  }

  /* ---------- cards ---------- */
  function badgeHTML(p) {
    if (!p.badge) return "";
    const cls = p.badgeType === "new" ? "new" : p.badgeType === "sale" ? "sale" : "";
    return `<span class="badge ${cls}">${p.badge}</span>`;
  }

  function cardHTML(p, reveal = false) {
    const colors = p.colors || [];
    const activeColor = colors.length ? colors[0].name : "";

    return `
      <article class="card" ${reveal ? 'data-reveal' : ""}>
        <div class="card-media">
          <a class="cm-link" href="product.html?id=${p.id}" aria-label="${p.name}">
            <img class="cm-shot" src="${p.img}" alt="${p.name}" width="600" height="750" loading="lazy">
          </a>
          <span class="cm-glow" aria-hidden="true"></span>
          ${badgeHTML(p)}
          <button type="button" class="wish ${wish.includes(p.id) ? "active" : ""}" data-wish="${p.id}" aria-label="علاقه‌مندی">${I.heart}</button>
          <div class="cm-reveal">
            <div class="cm-head">
              <span class="cm-label">رنگ‌بندی</span>
              <span class="cm-count">${FA.format(colors.length)} رنگ</span>
            </div>
            <div class="cm-colors">
              ${colors
                .map(
                  (c, i) =>
                    `<button type="button" class="cw" data-cw="${c.name}" title="${c.name}" aria-label="رنگ ${c.name}" aria-pressed="${i === 0 ? "true" : "false"}"><i style="--c:${c.hex}"></i><span>${c.name}</span></button>`
                )
                .join("")}
            </div>
            <div class="cm-foot">
              <div class="cm-sizes">
                <span class="cm-sizes-label">سایز</span>
                ${(p.sizes || [])
                  .map(
                    (s, i) =>
                      `<button type="button" class="sz" data-sz="${s}" title="سایز ${s}" aria-pressed="${i === 0 ? "true" : "false"}">${s}</button>`
                  )
                  .join("")}
              </div>
              <button type="button" class="cm-add" data-add="${p.id}" data-color="${activeColor}" data-size="${p.sizes[0]}">${I.plus}<span>افزودن</span></button>
            </div>
          </div>
        </div>
        <div class="card-info">
          <span class="card-cat">${p.cat}</span>
          <a class="card-name" href="product.html?id=${p.id}">${p.name}</a>
          <div class="card-row">
            <div class="price">
              ${money(p.price)}<span class="cur">تومان</span>
              ${p.oldPrice ? `<del>${money(p.oldPrice)}</del>` : ""}
            </div>
            <span class="card-colors">
              <span class="swatches">
                ${colors
                  .slice(0, 3)
                  .map((c) => `<span class="swatch" style="background:${c.hex}" title="${c.name}"></span>`)
                  .join("")}
              </span>
              <em>${FA.format(colors.length)} رنگ</em>
            </span>
          </div>
        </div>
      </article>`;
  }

  /* ---------- page init ---------- */
  function initHeader() {
    const head = $(".site-head");
    const onScroll = () => head?.classList.toggle("scrolled", window.scrollY > 8);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });

    const page = document.body.getAttribute("data-page");
    $$("[data-page]", head || document).forEach((a) => {
      if (a.getAttribute("data-page") === page) a.classList.add("active");
    });
  }

  function initReveal() {
    const items = $$("[data-reveal]");
    if (!("IntersectionObserver" in window) || !items.length) {
      items.forEach((el) => el.classList.add("in"));
      return;
    }
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((en) => {
          if (en.isIntersecting) {
            en.target.classList.add("in");
            io.unobserve(en.target);
          }
        });
      },
      { rootMargin: "0px 0px -8% 0px", threshold: 0.08 }
    );
    items.forEach((el) => io.observe(el));
  }

  function initRow(wrap, prevSelector, nextSelector) {
    if (!wrap) return;
    const prev = $(prevSelector);
    const next = $(nextSelector);
    const step = () => Math.max(240, Math.min(340, wrap.clientWidth * 0.8));
    const rtl = getComputedStyle(wrap).direction === "rtl";
    prev?.addEventListener("click", () => wrap.scrollBy({ left: (rtl ? 1 : -1) * step(), behavior: "smooth" }));
    next?.addEventListener("click", () => wrap.scrollBy({ left: (rtl ? -1 : 1) * step(), behavior: "smooth" }));

    let down = false, startX = 0, startLeft = 0;
    wrap.addEventListener("pointerdown", (e) => {
      if (e.pointerType === "mouse") {
        down = true;
        startX = e.clientX;
        startLeft = wrap.scrollLeft;
        wrap.classList.add("dragging");
      }
    });
    window.addEventListener("pointerup", () => {
      down = false;
      wrap.classList.remove("dragging");
    });
    wrap.addEventListener("pointermove", (e) => {
      if (!down) return;
      const dx = e.clientX - startX;
      wrap.scrollLeft = rtl ? startLeft + dx : startLeft - dx;
    });
  }

  function initFeatured() {
    const wrap = $("[data-featured]");
    if (!wrap) return;
    const list = PRODUCTS.slice().sort(
      (a, b) => (b.isNew ? 1 : 0) - (a.isNew ? 1 : 0) || b.reviews - a.reviews
    );
    wrap.innerHTML = list.map((p) => cardHTML(p, true)).join("");
    initRow(wrap, "[data-featured-prev]", "[data-featured-next]");
  }

  function initPicks() {
    const wrap = $("[data-picks]");
    if (!wrap) return;
    const list = PRODUCTS.slice().sort((a, b) => b.rating * b.reviews - a.rating * a.reviews);
    wrap.innerHTML = list
      .slice(0, 10)
      .map((p) => cardHTML(p, true))
      .join("");
    initRow(wrap, "[data-picks-prev]", "[data-picks-next]");
  }

  function initMaps() {
    const frames = $$("iframe[data-osm-src]");
    if (!frames.length) return;
    const hydrate = () => {
      frames.forEach((f) => {
        if (!f.getAttribute("src")) f.src = f.dataset.osmSrc;
      });
    };
    if (document.readyState === "complete") setTimeout(hydrate, 400);
    else window.addEventListener("load", () => setTimeout(hydrate, 400), { once: true });

    frames.forEach((f) => {
      f.addEventListener("load", () => {
        if (f.dataset.osmReady) return;
        f.dataset.osmReady = "1";
        setTimeout(() => {
          if (f.dataset.osmSrc) f.src = f.dataset.osmSrc;
        }, 350);
      });
    });

    let rt = null;
    window.addEventListener("resize", () => {
      clearTimeout(rt);
      rt = setTimeout(() => {
        frames.forEach((f) => {
          if (f.getAttribute("src")) f.src = f.getAttribute("src");
        });
      }, 800);
    });
  }

  function initStory() {
    const modal = $("[data-story-modal]");
    if (!modal) return;
    const slides = $$("[data-story-slides] figure", modal);
    const bars = $$(".story-progress i", modal);
    const slideWrap = $("[data-story-slides]", modal);
    const video = $("[data-story-video]", modal);
    let index = 0;
    let timer = null;
    let videoReady = false;

    const stopTimer = () => {
      if (timer) clearTimeout(timer);
      timer = null;
    };

    function show(i) {
      if (!slides.length) return;
      index = (i + slides.length) % slides.length;
      slides.forEach((s, n) => s.classList.toggle("active", n === index));
      bars.forEach((b, n) => {
        b.classList.remove("active", "done");
        if (n < index) b.classList.add("done");
        if (n === index) b.classList.add("active");
      });
      stopTimer();
      if (!videoReady) {
        timer = setTimeout(() => show(index + 1), 4600);
      }
    }

    function openStory(startIndex = 0) {
      const start = Number.isFinite(startIndex)
        ? Math.max(0, Math.min(slides.length - 1, startIndex))
        : 0;
      videoReady = false;
      stopTimer();
      modal.classList.remove("video");
      if (slideWrap) slideWrap.style.display = "";
      if (video) {
        video.pause();
        video.hidden = true;
        video.onloadeddata = null;
        video.onerror = null;
        try { video.currentTime = 0; } catch (e) {}
      }
      modal.classList.add("open");
      modal.setAttribute("aria-hidden", "false");
      lockScroll(true);
      show(start);

      if (start === 0 && video) {
        video.onloadeddata = () => {
          videoReady = true;
          stopTimer();
          modal.classList.add("video");
          video.hidden = false;
          if (slideWrap) slideWrap.style.display = "none";
          video.play().catch(() => {});
        };
        video.onerror = () => {
          videoReady = false;
          modal.classList.remove("video");
          video.hidden = true;
          if (slideWrap) slideWrap.style.display = "";
          show(0);
        };
        video.load();
      }
    }

    function closeStory() {
      stopTimer();
      modal.classList.remove("video");
      modal.classList.remove("open");
      modal.setAttribute("aria-hidden", "true");
      if (video) {
        video.pause();
        video.onloadeddata = null;
        video.onerror = null;
        video.hidden = true;
      }
      if (!anyOverlayOpen()) lockScroll(false);
    }

    $$("[data-open-story]").forEach((b) =>
      b.addEventListener("click", () => {
        const n = parseInt(b.getAttribute("data-story-index") || "0", 10);
        openStory(Number.isNaN(n) ? 0 : n);
      })
    );
    $$("[data-close-story]").forEach((b) => b.addEventListener("click", closeStory));
    $$("[data-story-prev]", modal).forEach((b) => b.addEventListener("click", () => { if (!videoReady) show(index - 1); }));
    $$("[data-story-next]", modal).forEach((b) => b.addEventListener("click", () => { if (!videoReady) show(index + 1); }));
    modal.addEventListener("click", (e) => {
      if (e.target === modal) closeStory();
    });
    modal._closeStory = closeStory;
  }

  function initCategoriesCount() {
    $$("[data-cat-count]").forEach((el) => {
      const name = el.getAttribute("data-cat-count");
      const n = PRODUCTS.filter((p) => p.cat === name).length;
      el.textContent = FA.format(n) + " محصول";
    });
  }

  function initCountdown() {
    const box = $("[data-countdown]");
    if (!box) return;
    const target = new Date(box.getAttribute("data-countdown")).getTime();
    const pad = (n) => n.toLocaleString("fa-IR", { minimumIntegerDigits: 2, useGrouping: false });
    const tick = () => {
      let diff = target - Date.now();
      if (diff < 0) diff = 0;
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      const map = { d, h, m, s };
      Object.keys(map).forEach((k) => {
        const el = box.querySelector(`[data-cd="${k}"]`);
        if (el) el.textContent = pad(map[k]);
      });
    };
    tick();
    setInterval(tick, 1000);
  }

  function initLookbook() {
    const look = $("[data-lookbook]");
    if (!look) return;
    let openCard = null;

    const close = () => {
      openCard?.classList.remove("show");
      openCard = null;
    };

    $$(".hotspot", look).forEach((btn) => {
      const id = btn.getAttribute("data-hs");
      const p = byId(id);
      if (!p) return;
      const card = document.createElement("div");
      card.className = "hotspot-card";
      card.innerHTML = `
        <img src="${p.img}" alt="${p.name}">
        <div class="hc-meta">
          <small>${p.cat}</small>
          <strong>${p.name}</strong>
          <span class="hc-price">${money(p.price)} تومان</span>
        </div>
        <a class="hc-go" href="product.html?id=${p.id}" aria-label="مشاهده ${p.name}">${I.arrowL}</a>`;
      look.appendChild(card);

      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        const wasOpen = card === openCard;
        close();
        if (wasOpen) return;
        const lw = look.clientWidth;
        const lh = look.clientHeight;
        const bx = btn.offsetLeft;
        const by = btn.offsetTop;
        const cw = 236;
        let left = clamp(bx - cw / 2, 10, lw - cw - 10);
        let top = by + 26;
        if (top + 90 > lh) top = Math.max(10, by - 100);
        card.style.left = left + "px";
        card.style.top = top + "px";
        card.classList.add("show");
        openCard = card;
      });
    });

    document.addEventListener("click", (e) => {
      if (openCard && !e.target.closest(".hotspot-card") && !e.target.closest(".hotspot")) close();
    });
    window.addEventListener("resize", close);
  }

  function initShop() {
    const grid = $("[data-shop-grid]");
    if (!grid) return;

    const params = new URLSearchParams(location.search);
    let state = {
      cat: params.get("cat") || (params.get("wish") ? "wish" : "all"),
      sort: "new",
      q: params.get("q") || "",
    };
    const PAGE = 12;
    let shown = PAGE;

    const chipsBox = $("[data-chips]");
    if (chipsBox) {
      const counts = {};
      PRODUCTS.forEach((p) => (counts[p.cat] = (counts[p.cat] || 0) + 1));
      chipsBox.innerHTML =
        `<button class="chip" type="button" data-cat="all">همه <small>${FA.format(PRODUCTS.length)}</small></button>` +
        CATEGORIES.map(
          (c) =>
            `<button class="chip" type="button" data-cat="${c.name}">${c.name} <small>${FA.format(counts[c.name] || 0)}</small></button>`
        ).join("") +
        `<button class="chip" type="button" data-cat="wish">♡ علاقه‌مندی‌ها <small>${FA.format(wish.length)}</small></button>`;
    }

    const sortEl = $("[data-sort]");
    if (sortEl) state.sort = sortEl.value;

    const render = () => {
      let list = PRODUCTS.slice();
      if (state.cat === "wish") list = list.filter((p) => wish.includes(p.id));
      else if (state.cat !== "all") list = list.filter((p) => p.cat === state.cat);
      if (state.q) {
        const q = state.q.toLowerCase();
        list = list.filter((p) => p.name.includes(q) || p.cat.includes(q) || p.en.toLowerCase().includes(q));
      }
      if (state.sort === "price-asc") list.sort((a, b) => a.price - b.price);
      else if (state.sort === "price-desc") list.sort((a, b) => b.price - a.price);
      else if (state.sort === "popular") list.sort((a, b) => b.rating * b.reviews - a.rating * a.reviews);
      else list.sort((a, b) => (b.isNew ? 1 : 0) - (a.isNew ? 1 : 0));

      $$(".chip", chipsBox).forEach((c) =>
        c.classList.toggle("active", c.getAttribute("data-cat") === state.cat)
      );

      const label = $("[data-count]");
      if (label) label.textContent = FA.format(list.length) + " محصول";

      if (!list.length) {
        grid.innerHTML = `<div class="shop-empty"><b>محصولی پیدا نشد</b>فیلتر دیگری را امتحان کنید یا همهٔ محصولات را ببینید.</div>`;
      } else {
        grid.innerHTML = list.slice(0, shown).map((p) => cardHTML(p)).join("");
      }

      const moreWrap = $("[data-more-wrap]");
      if (moreWrap) {
        const rest = list.length - shown;
        moreWrap.innerHTML =
          rest > 0
            ? `<button class="btn btn-outline load-more" type="button" data-load-more>نمایش محصولات بیشتر <small>${FA.format(rest)} مورد دیگر</small></button>`
            : "";
      }

      const wishChip = $$(".chip", chipsBox).find((c) => c.getAttribute("data-cat") === "wish");
      if (wishChip) wishChip.querySelector("small").textContent = FA.format(wish.length);

      const url = new URL(location.href);
      url.search = "";
      if (state.cat !== "all") url.searchParams.set(state.cat === "wish" ? "wish" : "cat", state.cat === "wish" ? "1" : state.cat);
      if (state.q) url.searchParams.set("q", state.q);
      history.replaceState(null, "", url);
    };

    chipsBox?.addEventListener("click", (e) => {
      const chip = e.target.closest("[data-cat]");
      if (!chip) return;
      state.cat = chip.getAttribute("data-cat");
      state.q = "";
      shown = PAGE;
      render();
    });
    sortEl?.addEventListener("change", () => {
      state.sort = sortEl.value;
      shown = PAGE;
      render();
    });
    $("[data-more-wrap]")?.addEventListener("click", (e) => {
      if (!e.target.closest("[data-load-more]")) return;
      shown += PAGE;
      render();
    });
    window.addEventListener("noyanwishchange", () => {
      shown = PAGE;
      render();
    });
    render();
  }

  function initProduct() {
    const root = $("[data-product]");
    if (!root) return;
    const params = new URLSearchParams(location.search);
    const id = params.get("id");
    const p = byId(id) || PRODUCTS[0];

    document.title = p.name + " | نویان";
    const crumb = $("[data-crumb-name]");
    if (crumb) crumb.textContent = p.name;

    const state = { size: p.sizes[0], color: p.colors[0].name, qty: 1, img: 0 };

    root.innerHTML = `
      <div class="pd-gallery">
        <div class="pd-thumbs">
          ${p.gallery
            .map(
              (g, i) =>
                `<button type="button" class="pd-thumb ${i === 0 ? "active" : ""}" data-thumb="${i}" aria-label="تصویر ${i + 1}"><img src="${g}" alt=""></button>`
            )
            .join("")}
        </div>
        <div class="pd-main">
          ${badgeHTML(p)}
          <img id="pdMainImg" src="${p.gallery[0]}" alt="${p.name}">
        </div>
      </div>
      <div class="pd-info">
        <span class="pd-cat">${p.cat}</span>
        <h1 class="pd-title">${p.name}</h1>
        <div class="pd-rate">
          ${starRow(p.rating)}
          <span>${FA.format(p.rating)} از ۵</span>
          <span>·</span>
          <a href="#reviews" style="text-decoration:underline">${FA.format(p.reviews)} نظر</a>
          <span style="margin-inline-start:auto;color:var(--green);font-weight:700">موجود در انبار</span>
        </div>
        <div class="pd-price">
          <b>${money(p.price)}</b><span class="cur">تومان</span>
          ${p.oldPrice ? `<del>${money(p.oldPrice)} تومان</del>` : ""}
        </div>
        <div class="pd-desc">
          <span class="pd-desc-label">دربارهٔ محصول</span>
          <p>${p.desc}</p>
        </div>

        <div class="opt">
          <div class="opt-head"><b>رنگ: <span data-color-label>${state.color}</span></b></div>
          <div class="colors">
            ${p.colors
              .map(
                (c, i) =>
                  `<button type="button" class="color ${i === 0 ? "active" : ""}" data-color="${c.name}" style="background:${c.hex}" aria-label="${c.name}"></button>`
              )
              .join("")}
          </div>
        </div>

        <div class="opt">
          <div class="opt-head">
            <b>سایز: <span data-size-label>${state.size}</span></b>
            <button type="button" data-open-size>راهنمای سایز</button>
          </div>
          <div class="sizes">
            ${p.sizes
              .map(
                (s, i) =>
                  `<button type="button" class="size ${i === 0 ? "active" : ""}" data-size="${s}">${s}</button>`
              )
              .join("")}
          </div>
        </div>

        <div class="buy-row">
          <div class="qty-big">
            <button type="button" data-pqty="1" aria-label="افزایش">${I.plus}</button>
            <span data-pqty-val>۱</span>
            <button type="button" data-pqty="-1" aria-label="کاهش">${I.minus}</button>
          </div>
          <button type="button" class="btn btn-dark" data-padd>${I.bag} افزودن به سبد خرید</button>
          <button type="button" class="wish-btn ${wish.includes(p.id) ? "active" : ""}" data-wish="${p.id}" aria-label="علاقه‌مندی">${I.heart}</button>
        </div>

        <ul class="pd-notes">
          <li>${I.truck} ارسال رایگان برای سفارش‌های بالای ${money(FREE_FROM)} تومان</li>
          <li>${I.refresh} تعویض سایز تا ۷ روز پس از دریافت</li>
          <li>${I.shield} تضمین اصالت و کیفیت دوخت نویان</li>
        </ul>

        <div class="accordion">
          <div class="acc-item">
            <button type="button" class="acc-btn" aria-expanded="true" data-acc>مشخصات محصول ${I.plus}</button>
            <div class="acc-panel" style="max-height:340px">
              <div class="acc-inner">
                <table>
                  ${Object.entries(p.details)
                    .map(([k, v]) => `<tr><th>${k}</th><td>${v}</td></tr>`)
                    .join("")}
                </table>
              </div>
            </div>
          </div>
          <div class="acc-item">
            <button type="button" class="acc-btn" aria-expanded="false" data-acc>ارسال و مرجوعی ${I.plus}</button>
            <div class="acc-panel">
              <div class="acc-inner">
                ارسال سبزوار ۲۴ تا ۴۸ ساعت کاری و شهرستان ۲ تا ۴ روز کاری. تعویض سایز تا ۷ روز، در صورت سالم بودن برچسب و عدم استفاده. هزینهٔ ارسال مرجوعی در صورت ایراد تولیدی با نویان است.
              </div>
            </div>
          </div>
          <div class="acc-item">
            <button type="button" class="acc-btn" aria-expanded="false" data-acc>نگهداری و شست‌وشو ${I.plus}</button>
            <div class="acc-panel">
              <div class="acc-inner">شست‌وشو با آب سرد و پشت‌ورو، بدون سفیدکننده. خشک کردن در سایه و اتوی ملایم از پشت پارچه. برای حفظ فرم هودی و سویشرت، از آویز لباس استفاده نکنید.</div>
            </div>
          </div>
        </div>
      </div>`;

    // interactions
    root.addEventListener("click", (e) => {
      const thumb = e.target.closest("[data-thumb]");
      if (thumb) {
        const i = +thumb.getAttribute("data-thumb");
        $("#pdMainImg").src = p.gallery[i];
        $$(".pd-thumb", root).forEach((t) => t.classList.toggle("active", t === thumb));
        return;
      }
      const col = e.target.closest("[data-color]");
      if (col) {
        state.color = col.getAttribute("data-color");
        $$(".color", root).forEach((c) => c.classList.toggle("active", c === col));
        const lab = $("[data-color-label]", root);
        if (lab) lab.textContent = state.color;
        return;
      }
      const sz = e.target.closest("[data-size]");
      if (sz) {
        state.size = sz.getAttribute("data-size");
        $$(".size", root).forEach((s) => s.classList.toggle("active", s === sz));
        const lab = $("[data-size-label]", root);
        if (lab) lab.textContent = state.size;
        return;
      }
      const q = e.target.closest("[data-pqty]");
      if (q) {
        state.qty = clamp(state.qty + (+q.getAttribute("data-pqty")), 1, 10);
        $("[data-pqty-val]", root).textContent = FA.format(state.qty);
        return;
      }
      if (e.target.closest("[data-padd]")) {
        addToCart(p.id, state.size, state.color, state.qty);
        openCart();
      }
    });

    // related
    const rel = $("[data-related]");
    if (rel) {
      const same = PRODUCTS.filter((x) => x.cat === p.cat && x.id !== p.id);
      const rest = PRODUCTS.filter((x) => x.cat !== p.cat && x.id !== p.id);
      rel.innerHTML = same.concat(rest).slice(0, 4).map((x) => cardHTML(x)).join("");
    }

    // size guide content
    const sg = $("[data-size-guide]");
    if (sg) {
      sg.innerHTML = `
        <table>
          <tr><th>سایز</th><th>دور سینه (cm)</th><th>قد (cm)</th><th>دور باسن (cm)</th></tr>
          <tr><td>S</td><td>96</td><td>66</td><td>98</td></tr>
          <tr><td>M</td><td>102</td><td>68</td><td>104</td></tr>
          <tr><td>L</td><td>108</td><td>70</td><td>110</td></tr>
          <tr><td>XL</td><td>114</td><td>72</td><td>116</td></tr>
          <tr><td>XXL</td><td>120</td><td>74</td><td>122</td></tr>
        </table>
        <p style="margin-top:10px">اندازه‌ها با خطای ±۲ سانتی‌متر و به‌صورت تخت اندازه‌گیری شده‌اند. اگر بین دو سایز هستید، سایز بزرگ‌تر را انتخاب کنید.</p>`;
    }
  }

  function renderCartPage() {
    const host = $("#cartPage");
    if (!host) return;
    const t = totals();

    if (!cart.length) {
      host.innerHTML = `
        <div class="cart-empty" style="margin-top:26px">
          <div class="e-ico">${I.bag}</div>
          <h3>سبد خرید شما خالی است</h3>
          <p>هنوز چیزی انتخاب نکرده‌اید. کالکشن جدید نویان را ببینید و استایل خودتان را بسازید.</p>
          <a class="btn btn-dark" href="shop.html">رفتن به فروشگاه ${I.arrowL}</a>
        </div>`;
      return;
    }

    host.innerHTML = `
      <div class="cart-layout">
        <div>
          <div class="cart-box">${cart.map((it) => itemHTML(it, true)).join("")}</div>
          <div class="cart-box" style="margin-top:14px;padding:20px 22px">
            <h3 style="font-size:14px;margin-bottom:2px">ادامهٔ سفارش</h3>
            <p style="font-size:11px;color:var(--muted)">اطلاعات گیرنده و مرحلهٔ پرداخت در صفحهٔ تسویه حساب گرفته می‌شود.</p>
            <a class="btn btn-dark btn-block" href="checkout.html" style="margin-top:14px">ادامه جهت تسویه ${I.arrowL}</a>
          </div>
        </div>

        <aside class="summary">
          <h3>خلاصه سفارش</h3>
          <div class="coupon">
            <input id="couponInput" placeholder="کد تخفیف (NOYAN10)" value="${coupon === "NOYAN10" ? coupon : ""}">
            <button type="button" id="couponBtn">اعمال</button>
          </div>
          <div class="sum-row">جمع کالاها <b>${money(t.sub)} تومان</b></div>
          ${t.discount ? `<div class="sum-row discount">تخفیف (۱۰٪) <b>− ${money(t.discount)} تومان</b></div>` : ""}
          <div class="sum-row">هزینه ارسال <b>${t.ship === 0 ? "رایگان" : money(t.ship) + " تومان"}</b></div>
          <div class="sum-total"><span>مبلغ قابل پرداخت</span><b>${money(t.total)} تومان</b></div>
          <p class="note">${t.sub >= FREE_FROM ? "ارسال این سفارش رایگان است." : `${money(FREE_FROM - t.sub)} تومان تا ارسال رایگان`}</p>
          <a class="btn btn-dark btn-block" href="checkout.html">ادامه جهت تسویه ${I.arrowL}</a>
        </aside>
      </div>`;
  }

  /* ---------- checkout (new flow) ---------- */
  function renderCheckoutPage() {
    const host = $("#checkoutPage");
    if (!host) return;
    const t = totals();

    if (!cart.length) {
      host.innerHTML = `
        <div class="cart-empty" style="margin-top:26px">
          <div class="e-ico">${I.bag}</div>
          <h3>سبد خرید شما خالی است</h3>
          <p>برای رفتن به تسویه، اول یک محصول انتخاب کنید. کالکشن جدید نویان منتظر شماست.</p>
          <a class="btn btn-dark" href="shop.html">رفتن به فروشگاه ${I.arrowL}</a>
        </div>`;
      return;
    }

    if (checkoutStep === 2) {
      renderCheckoutPay(host, t);
      return;
    }

    const d = checkoutInfo || {};
    host.innerHTML = `
      <div class="checkout-layout">
        <div class="checkout-col">
          <div class="cart-box">
            <div class="co-items-head">
              <h3>محصولات سفارش</h3>
              <span>${FA.format(t.count)} عدد · ${money(t.sub)} تومان</span>
            </div>
            ${cart.map((it) => itemHTML(it, true)).join("")}
          </div>

          <form class="cart-box checkout-form" id="checkoutForm" novalidate>
            <div class="co-head">
              <h3>اطلاعات گیرنده</h3>
              <p>نام و نام خانوادگی، شماره تماس و آدرس دقیق را کامل وارد کنید.</p>
            </div>
            <div class="checkout-fields">
              <div class="field full">
                <label for="coName">نام و نام خانوادگی *</label>
                <input class="input" id="coName" name="name" required autocomplete="name" placeholder="مثلاً سینا محمدی" value="${esc(d.name)}">
              </div>
              <div class="field full">
                <label for="coPhone">شماره تماس *</label>
                <input class="input" id="coPhone" name="phone" required inputmode="numeric" autocomplete="tel" placeholder="۰۹۱۲۳۴۵۶۷۸۹" value="${esc(d.phone)}">
              </div>
              <div class="field full">
                <label for="coAddr">آدرس دقیق *</label>
                <textarea class="input" id="coAddr" name="address" required placeholder="شهر، خیابان، کوچه، پلاک، واحد و کد پستی">${esc(d.address)}</textarea>
              </div>
              <div class="field full">
                <label for="coNote">یادداشت سفارش (اختیاری)</label>
                <input class="input" id="coNote" name="note" placeholder="مثلاً زنگ واحد را دو بار بزنید" value="${esc(d.note)}">
              </div>
            </div>
            <button class="btn btn-dark btn-block" type="submit">تسویه ${I.arrowL}</button>
            <p class="note">با زدن «تسویه» اطلاعات شما ثبت می‌شود و به مرحلهٔ پرداخت می‌روید.</p>
          </form>
        </div>

        <aside class="summary">
          <h3>خلاصه سفارش</h3>
          <div class="coupon">
            <input id="couponInput" placeholder="کد تخفیف (NOYAN10)" value="${coupon === "NOYAN10" ? coupon : ""}">
            <button type="button" id="couponBtn">اعمال</button>
          </div>
          <div class="sum-row">جمع کالاها <b>${money(t.sub)} تومان</b></div>
          ${t.discount ? `<div class="sum-row discount">تخفیف (۱۰٪) <b>− ${money(t.discount)} تومان</b></div>` : ""}
          <div class="sum-row">هزینه ارسال <b>${t.ship === 0 ? "رایگان" : money(t.ship) + " تومان"}</b></div>
          <div class="sum-total"><span>مبلغ قابل پرداخت</span><b>${money(t.total)} تومان</b></div>
          <div class="co-steps">
            <span class="co-step active">۱. اطلاعات گیرنده</span>
            <span class="co-step">۲. پرداخت</span>
          </div>
          <p class="note">${t.sub >= FREE_FROM ? "ارسال این سفارش رایگان است." : `${money(FREE_FROM - t.sub)} تومان تا ارسال رایگان`}</p>
        </aside>
      </div>`;
  }

  function renderCheckoutPay(host, t) {
    const d = checkoutInfo || {};
    host.innerHTML = `
      <div class="checkout-layout">
        <div class="checkout-col">
          <div class="cart-box">
            <div class="co-items-head">
              <h3>محصولات سفارش</h3>
              <span>${FA.format(t.count)} عدد</span>
            </div>
            ${cart.map((it) => itemHTML(it, false)).join("")}
          </div>

          <div class="cart-box checkout-form">
            <div class="co-head">
              <h3>اطلاعات گیرنده</h3>
              <p>این اطلاعات برای ارسال سفارش استفاده می‌شود.</p>
            </div>
            <div class="co-review">
              <div><span>نام و نام خانوادگی</span><b>${esc(d.name)}</b></div>
              <div><span>شماره تماس</span><b>${esc(d.phone)}</b></div>
              <div><span>آدرس دقیق</span><b>${esc(d.address)}</b></div>
              ${d.note ? `<div><span>یادداشت</span><b>${esc(d.note)}</b></div>` : ""}
            </div>
            <button class="btn btn-outline btn-block" type="button" data-edit-checkout>ویرایش اطلاعات</button>
          </div>
        </div>

        <aside class="summary">
          <h3>خلاصه پرداخت</h3>
          <div class="sum-row">جمع کالاها <b>${money(t.sub)} تومان</b></div>
          ${t.discount ? `<div class="sum-row discount">تخفیف (۱۰٪) <b>− ${money(t.discount)} تومان</b></div>` : ""}
          <div class="sum-row">هزینه ارسال <b>${t.ship === 0 ? "رایگان" : money(t.ship) + " تومان"}</b></div>
          <div class="sum-total"><span>مبلغ قابل پرداخت</span><b>${money(t.total)} تومان</b></div>

          <div class="co-steps">
            <span class="co-step">۱. اطلاعات گیرنده</span>
            <span class="co-step active">۲. پرداخت</span>
          </div>

          <div class="pay-card">
            <span class="s-ico">${I.shield}</span>
            <h3>پرداخت با زرین‌پال</h3>
            <p>درگاه پرداخت امن زرین‌پال هنوز روی سایت فعال نشده است. به‌زودی می‌توانید پرداخت آنلاین را کامل کنید.</p>
            <div class="pay-amount"><span>مبلغ قابل پرداخت</span><b>${money(t.total)} تومان</b></div>
            <button class="btn btn-lime btn-block" type="button" disabled>پرداخت با زرین‌پال</button>
            <span class="pay-hint">${I.shield} درگاه پرداخت به‌زودی فعال می‌شود</span>
            <a class="btn btn-outline btn-block" href="${NOYAN.whatsapp}" target="_blank" rel="noopener">هماهنگی پرداخت در واتساپ</a>
            <p class="note">پس از فعال‌شدن درگاه، لینک پرداخت امن برای شما ارسال می‌شود.</p>
          </div>
        </aside>
      </div>`;
  }

  function submitCheckout(form) {
    const data = new FormData(form);
    const info = {
      name: String(data.get("name") || "").trim(),
      phone: String(data.get("phone") || "").trim(),
      address: String(data.get("address") || "").trim(),
      note: String(data.get("note") || "").trim(),
    };
    if (!info.name) {
      toast("نام و نام خانوادگی را وارد کنید");
      form.querySelector('[name="name"]')?.focus();
      return;
    }
    if (!info.phone) {
      toast("شماره تماس را وارد کنید");
      form.querySelector('[name="phone"]')?.focus();
      return;
    }
    const phone = toEnDigits(info.phone).replace(/\D/g, "");
    if (!/^09\d{9}$/.test(phone)) {
      toast("شماره تماس معتبر وارد کنید (۰۹xxxxxxxxx)");
      form.querySelector('[name="phone"]')?.focus();
      return;
    }
    if (!info.address) {
      toast("آدرس دقیق را وارد کنید");
      form.querySelector('[name="address"]')?.focus();
      return;
    }
    info.phone = phone;
    checkoutInfo = info;
    checkoutStep = 2;
    renderCheckoutPage();
    window.scrollTo({ top: 0, behavior: "smooth" });
    toast("اطلاعات ثبت شد؛ ادامهٔ پرداخت");
  }

  /* ---------- order ---------- */
  function placeOrder(form) {
    const data = new FormData(form);
    const required = ["name", "phone", "city", "address"];
    for (const k of required) {
      if (!String(data.get(k) || "").trim()) {
        toast("لطفاً فیلدهای ستاره‌دار را کامل کنید");
        form.querySelector(`[name="${k}"]`)?.focus();
        return;
      }
    }
    const phone = String(data.get("phone")).replace(/\D/g, "");
    if (!/^09\d{9}$/.test(phone)) {
      toast("شماره تماس معتبر وارد کنید (۰۹xxxxxxxxx)");
      form.querySelector('[name="phone"]')?.focus();
      return;
    }
    const code = "NV-" + Math.floor(100000 + Math.random() * 900000);
    const t = totals();
    const order = {
      code,
      at: new Date().toISOString(),
      name: data.get("name"),
      phone,
      city: data.get("city"),
      address: data.get("address"),
      note: data.get("note"),
      pay: data.get("pay"),
      items: cart,
      total: t.total,
    };
    save("noyan_last_order_v1", order);

    const modal = $("#orderModal");
    if (modal) {
      $("#orderCode").textContent = code;
      $("#orderTotal").textContent = money(t.total) + " تومان";
      const wa = $("#orderWa");
      if (wa) {
        const txt = encodeURIComponent(`سلام، سفارش ${code} را ثبت کردم. مبلغ: ${money(t.total)} تومان`);
        wa.href = `https://wa.me/989330337993?text=${txt}`;
      }
      modal.classList.add("open");
      lockScroll(true);
    }
    cart = [];
    coupon = "";
    persist();
    renderCart();
  }

  /* ---------- accordions ---------- */
  function initAccordions() {
    document.addEventListener("click", (e) => {
      const btn = e.target.closest(".acc-btn");
      if (!btn) return;
      const panel = btn.nextElementSibling;
      const open = btn.getAttribute("aria-expanded") === "true";
      btn.setAttribute("aria-expanded", String(!open));
      if (panel) {
        panel.style.maxHeight = open ? "0px" : panel.scrollHeight + 40 + "px";
      }
    });
    // open ones
    $$(".acc-btn[aria-expanded='true']").forEach((btn) => {
      const panel = btn.nextElementSibling;
      if (panel) panel.style.maxHeight = panel.scrollHeight + 40 + "px";
    });
  }

  /* ---------- forms ---------- */
  function initForms() {
    document.addEventListener("submit", (e) => {
      const form = e.target;
      if (form.id === "checkoutForm") {
        e.preventDefault();
        if ($("#checkoutPage")) submitCheckout(form);
        else placeOrder(form);
      }
      if (form.matches("[data-newsletter]")) {
        e.preventDefault();
        const input = form.querySelector("input");
        if (input && !input.value.trim()) return toast("ایمیل یا شماره را وارد کنید");
        form.reset();
        toast("عضویت شما ثبت شد؛ خوش آمدید ✳");
      }
      if (form.id === "contactForm") {
        e.preventDefault();
        const name = form.querySelector('[name="name"]');
        if (!name?.value.trim()) return toast("نام خود را وارد کنید");
        const val = (sel) => (form.querySelector(sel)?.value || "").trim();
        const lines = [
          "سلام نویان، پیام از فرم تماس سایت:",
          `نام: ${val('[name="name"]')}`,
          `شماره: ${val('[name="phone"]')}`,
          `موضوع: ${val('[name="subject"]') || "—"}`,
          `پیام: ${val('[name="message"]')}`,
        ];
        const url = `https://wa.me/989330337993?text=${encodeURIComponent(lines.join("\n"))}`;
        window.open(url, "_blank", "noopener");
        form.reset();
        toast("پیام برای واتساپ نویان آماده شد");
      }
    });

    document.addEventListener("click", (e) => {
      const cbtn = e.target.closest("#couponBtn");
      if (cbtn) {
        const input = $("#couponInput");
        const val = (input?.value || "").trim().toUpperCase();
        if (val === "NOYAN10") {
          coupon = "NOYAN10";
          persist();
          renderCartPage();
          renderCheckoutPage();
          toast("کد تخفیف ۱۰٪ اعمال شد");
        } else {
          coupon = "";
          persist();
          renderCartPage();
          renderCheckoutPage();
          toast("کد تخفیف معتبر نیست");
        }
      }
    });
  }

  /* ---------- global events ---------- */
  function initGlobalEvents() {
    document.addEventListener("click", (e) => {
      if (e.target.closest("[data-open-cart]")) {
        e.preventDefault();
        openCart();
      }
      if (e.target.closest("[data-close-cart]")) {
        e.preventDefault();
        closeCart();
      }
      if (e.target.closest("[data-open-menu]")) {
        e.preventDefault();
        openMenu();
      }
      if (e.target.closest("[data-close-menu]")) {
        e.preventDefault();
        closeMenu();
      }
      if (e.target.closest("[data-open-search]")) {
        e.preventDefault();
        openSearch();
      }
      if (e.target.closest("[data-close-search]")) {
        e.preventDefault();
        closeSearch();
      }
      if (e.target.closest("[data-open-size]")) {
        $("#sizeModal")?.classList.add("open");
        lockScroll(true);
      }
      if (e.target.closest("[data-close-modal]")) {
        $$(".modal.open").forEach((m) => m.classList.remove("open"));
        if (!anyOverlayOpen()) lockScroll(false);
      }
      if (e.target.closest("[data-edit-checkout]")) {
        checkoutStep = 1;
        renderCheckoutPage();
        window.scrollTo({ top: 0, behavior: "smooth" });
      }
      const term = e.target.closest("[data-search-term]");
      if (term) {
        const input = $("#searchInput");
        if (input) {
          input.value = term.getAttribute("data-search-term");
          renderSearch(input.value);
        }
      }

      const cw = e.target.closest("[data-cw]");
      if (cw) {
        const media = cw.closest(".card-media");
        if (media) {
          media.querySelectorAll("[data-cw]").forEach((b) => {
            b.setAttribute("aria-pressed", b === cw ? "true" : "false");
          });
          const btn = media.querySelector("[data-add]");
          if (btn) btn.setAttribute("data-color", cw.getAttribute("data-cw"));
        }
        if (e.detail) cw.blur();
      }

      const sz = e.target.closest("[data-sz]");
      if (sz) {
        const media = sz.closest(".card-media");
        if (media) {
          media.querySelectorAll("[data-sz]").forEach((b) => {
            b.setAttribute("aria-pressed", b === sz ? "true" : "false");
          });
          const btn = media.querySelector("[data-add]");
          if (btn) btn.setAttribute("data-size", sz.getAttribute("data-sz"));
        }
        if (e.detail) sz.blur();
      }

      const add = e.target.closest("[data-add]");
      if (add) {
        const p = byId(add.getAttribute("data-add"));
        if (p) {
          const color = add.getAttribute("data-color") || p.colors[0].name;
          const size = add.getAttribute("data-size") || p.sizes[0];
          addToCart(p.id, size, color, 1);
          toast(p.name + " به سبد اضافه شد");
        }
      }
      const w = e.target.closest("[data-wish]");
      if (w) {
        e.preventDefault();
        toggleWish(w.getAttribute("data-wish"));
      }
      const q = e.target.closest("[data-qty]");
      if (q) {
        setQty(q.getAttribute("data-qty"), +q.getAttribute("data-dir"));
      }
      const rm = e.target.closest("[data-remove]");
      if (rm) removeItem(rm.getAttribute("data-remove"));
    });

    document.addEventListener("input", (e) => {
      if (e.target.id === "searchInput") renderSearch(e.target.value);
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        closeCart();
        closeMenu();
        closeSearch();
        $$(".modal.open").forEach((m) => m.classList.remove("open"));
        const story = $("[data-story-modal]");
        if (story && story.classList.contains("open") && story._closeStory) story._closeStory();
        if (!anyOverlayOpen()) lockScroll(false);
      }
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        openSearch();
      }
    });

    // close modal when clicking backdrop
    $$(".modal").forEach((m) => {
      m.addEventListener("click", (e) => {
        if (e.target === m) {
          m.classList.remove("open");
          if (!anyOverlayOpen()) lockScroll(false);
        }
      });
    });
  }

  /* ---------- theme ---------- */
  function initTheme() {
    const root = document.documentElement;
    const btns = $$("[data-theme-toggle]");
    const meta = document.querySelector('meta[name="theme-color"]');

    const apply = (mode) => {
      const dark = mode === "dark";
      root.setAttribute("data-theme", dark ? "dark" : "light");
      if (meta) meta.setAttribute("content", dark ? "#08140F" : "#F5F3ED");
      btns.forEach((b) => {
        b.setAttribute("aria-pressed", String(dark));
        b.setAttribute("aria-label", dark ? "حالت روشن" : "حالت شب");
      });
    };

    apply(root.getAttribute("data-theme") === "dark" ? "dark" : "light");

    btns.forEach((b) => {
      b.addEventListener("click", () => {
        const next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
        try {
          localStorage.setItem("noyan-theme", next);
        } catch (e) {}
        apply(next);
      });
    });
  }

  /* ---------- boot ---------- */
  function boot() {
    injectDrawer();
    injectMenu();
    injectSearch();
    initTheme();
    initHeader();
    initGlobalEvents();
    initAccordions();
    initForms();
    initFeatured();
    initPicks();
    initStory();
    initMaps();
    initCategoriesCount();
    initCountdown();
    initLookbook();
    initShop();
    initProduct();
    renderCart();
    renderCartPage();
    renderCheckoutPage();
    renderWishStates();
    renderCounts();
    initReveal();

    // page transition nicety: close overlays on navigation
    window.addEventListener("pageshow", () => {
      document.body.classList.remove("no-scroll", "menu-open", "search-open");
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();


