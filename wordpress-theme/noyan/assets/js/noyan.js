/* =========================================================
   NOYAN — front-end behaviour for WordPress
   ========================================================= */
(function () {
  "use strict";

  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
  var WP = window.NOYAN_WP || {};
  var root = document.documentElement;

  function on(el, ev, fn, opts) { if (el) el.addEventListener(ev, fn, opts); }
  function lockScroll(state) { document.body.classList.toggle("no-scroll", !!state); }
  function isRTL() { return (root.getAttribute("dir") || "rtl") === "rtl"; }
  function T(key, fallback) { return (WP.i18n && WP.i18n[key]) || fallback; }

  /* ---------------------------------------------------------
     Theme
     --------------------------------------------------------- */
  function initTheme() {
    var btns = $$("[data-theme-toggle]");
    var meta = document.querySelector('meta[name="theme-color"]');

    function apply(mode) {
      var dark = mode === "dark";
      root.setAttribute("data-theme", dark ? "dark" : "light");
      if (meta) meta.setAttribute("content", dark ? "#08140F" : "#F5F3ED");
      btns.forEach(function (b) {
        b.setAttribute("aria-pressed", String(dark));
        b.setAttribute("aria-label", dark ? "حالت روشن" : "حالت شب");
      });
    }

    apply(root.getAttribute("data-theme") === "dark" ? "dark" : "light");

    btns.forEach(function (b) {
      on(b, "click", function () {
        var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
        try { localStorage.setItem("noyan-theme", next); } catch (e) {}
        apply(next);
      });
    });
  }

  /* ---------------------------------------------------------
     Header + mobile menu
     --------------------------------------------------------- */
  function initHeader() {
    var head = $(".site-head");
    function onScroll() { if (head) head.classList.toggle("scrolled", window.scrollY > 8); }
    onScroll();
    on(window, "scroll", onScroll, { passive: true });

    var menu = $("#mobileMenu");
    function openMenu() {
      if (!menu) return;
      menu.classList.add("open");
      menu.setAttribute("aria-hidden", "false");
      document.body.classList.add("menu-open");
      lockScroll(true);
    }
    function closeMenu() {
      if (!menu) return;
      menu.classList.remove("open");
      menu.setAttribute("aria-hidden", "true");
      document.body.classList.remove("menu-open");
      lockScroll(false);
    }

    $$("[data-open-menu]").forEach(function (b) { on(b, "click", openMenu); });
    $$("[data-close-menu]").forEach(function (b) { on(b, "click", closeMenu); });
    on(menu, "click", function (e) {
      if (e.target.closest("a")) closeMenu();
    });

    // close the mobile menu when resizing to desktop
    on(window, "resize", function () {
      if (window.innerWidth > 1100) closeMenu();
    });
  }

  /* ---------------------------------------------------------
     Search overlay + live results
     --------------------------------------------------------- */
  function initSearch() {
    var modal = $("#searchModal");
    if (!modal) return;
    var input = $("#searchInput");
    var results = $("#searchResults");
    var timer = null;
    var seq = 0;

    function open() {
      modal.classList.add("open");
      document.body.classList.add("search-open");
      lockScroll(true);
      setTimeout(function () { if (input) input.focus(); }, 60);
    }
    function close() {
      modal.classList.remove("open");
      document.body.classList.remove("search-open");
      lockScroll(false);
    }

    $$("[data-open-search]").forEach(function (b) { on(b, "click", open); });
    $$("[data-close-search]").forEach(function (b) { on(b, "click", close); });
    on(modal, "click", function (e) { if (e.target === modal) close(); });

    if (!input || !results || !WP.ajaxUrl) return;

    function renderEmpty(text) {
      results.innerHTML = '<div class="search-empty">' + text + "</div>";
    }

    function render(items) {
      if (!items.length) {
        renderEmpty(T("searchNone", "چیزی پیدا نشد؛ عبارت دیگری را امتحان کن."));
        return;
      }
      results.innerHTML = items.map(function (p) {
        return (
          '<a class="search-hit" href="' + p.url + '">' +
            '<span class="sh-img">' + (p.image || "") + "</span>" +
            '<span class="sh-meta"><small>' + (p.cat || "") + "</small><b>" + p.name + "</b><span>" + (p.price || "") + "</span></span>" +
            '<span class="sh-go">←</span>' +
          "</a>"
        );
      }).join("");
    }

    function search(term) {
      var my = ++seq;
      var body = new URLSearchParams();
      body.set("action", "noyan_search");
      body.set("nonce", WP.nonce || "");
      body.set("term", term);

      fetch(WP.ajaxUrl, { method: "POST", body: body, credentials: "same-origin" })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (my !== seq) return;
          if (res && res.success) render(res.data || []);
          else renderEmpty(T("searchFail", "جست‌وجو ممکن نشد؛ دوباره تلاش کن."));
        })
        .catch(function () { if (my === seq) renderEmpty(T("searchFail", "جست‌وجو ممکن نشد؛ دوباره تلاش کن.")); });
    }

    on(input, "input", function () {
      var term = input.value.trim();
      clearTimeout(timer);
      if (term.length < 2) {
        renderEmpty(T("searchEmpty", "عبارت مورد نظر را بنویس و Enter بزن."));
        return;
      }
      timer = setTimeout(function () { search(term); }, 260);
    });

    on(input, "keydown", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        var term = input.value.trim();
        if (term) window.location.href = WP.homeUrl + "?s=" + encodeURIComponent(term) + (WP.isWoo ? "&post_type=product" : "");
      }
    });
  }

  /* ---------------------------------------------------------
     Cart drawer
     --------------------------------------------------------- */
  function initCart() {
    var drawer = $("#cartDrawer");
    var overlay = $("#overlay");
    if (!drawer) return;

    function open() {
      drawer.classList.add("open");
      drawer.setAttribute("aria-hidden", "false");
      if (overlay) overlay.classList.add("show");
      document.body.classList.add("cart-open");
      lockScroll(true);
      var first = drawer.querySelector("a,button");
      if (first) first.focus({ preventScroll: true });
    }
    function close() {
      drawer.classList.remove("open");
      drawer.setAttribute("aria-hidden", "true");
      if (overlay) overlay.classList.remove("show");
      document.body.classList.remove("cart-open");
      lockScroll(false);
    }

    $$("[data-open-cart]").forEach(function (b) { on(b, "click", open); });
    $$("[data-close-cart]").forEach(function (b) { on(b, "click", close); });
    on(overlay, "click", close);
    on(drawer, "click", function (e) {
      if (e.target.closest("[data-close-cart]")) close();
    });

    window.noyanOpenCart = open;
    window.noyanCloseCart = close;

    // Open the drawer after an AJAX add to cart.
    if (window.jQuery) {
      window.jQuery(document.body).on("added_to_cart", function () {
        open();
      });
      window.jQuery(document.body).on("wc_fragments_refreshed wc_fragments_loaded", function () {
        updateCartCount();
      });
    }

    updateCartCount();
  }

  function updateCartCount() {
    $$("[data-cart-count]").forEach(function (el) {
      var text = (el.textContent || "").replace(/[^\d۰-۹]/g, "");
      var n = text ? parseInt(text.replace(/[۰-۹]/g, function (d) { return "۰۱۲۳۴۵۶۷۸۹".indexOf(d); }), 10) : 0;
      el.hidden = !n;
    });
  }

  /* ---------------------------------------------------------
     Story viewer
     --------------------------------------------------------- */
  function initStory() {
    var modal = $("[data-story-modal]");
    if (!modal) return;
    var slides = $$("[data-story-slides] figure", modal);
    var bars = $$(".story-progress i", modal);
    var video = $("[data-story-video]", modal);
    var index = 0;
    var timer = null;
    var videoReady = false;
    var videoBroken = false;

    function stopTimer() {
      if (timer) clearTimeout(timer);
      timer = null;
    }

    function show(i) {
      if (!slides.length) return;
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle("active", n === index); });
      bars.forEach(function (b, n) {
        b.classList.remove("active", "done");
        if (n < index) b.classList.add("done");
        if (n === index) b.classList.add("active");
      });
      stopTimer();

      if (video && index === 0 && !videoBroken) {
        video.hidden = false;
        try {
          video.currentTime = 0;
          var p = video.play();
          if (p && p.catch) p.catch(function () {});
        } catch (e) {}
      } else if (video) {
        video.pause();
        video.hidden = true;
      }

      if (!(video && index === 0 && !videoBroken)) {
        timer = setTimeout(function () { show(index + 1); }, 4600);
      }
    }

    function open(start) {
      modal.classList.add("open");
      modal.setAttribute("aria-hidden", "false");
      lockScroll(true);
      show(start || 0);
    }
    function close() {
      modal.classList.remove("open");
      modal.setAttribute("aria-hidden", "true");
      lockScroll(false);
      stopTimer();
      if (video) { video.pause(); video.hidden = true; }
    }

    $$("[data-open-story]").forEach(function (b) {
      on(b, "click", function () {
        open(parseInt(b.getAttribute("data-story-index") || "0", 10) || 0);
      });
    });
    $$("[data-close-story]", modal).forEach(function (b) { on(b, "click", close); });
    $$("[data-story-prev]", modal).forEach(function (b) { on(b, "click", function () { show(index - 1); }); });
    $$("[data-story-next]", modal).forEach(function (b) { on(b, "click", function () { show(index + 1); }); });
    on(modal, "click", function (e) { if (e.target === modal) close(); });

    if (video) {
      on(video, "canplay", function () { videoReady = true; });
      on(video, "ended", function () { show(index + 1); });
      on(video, "error", function () {
        videoReady = false;
        videoBroken = true;
        video.hidden = true;
        if (index === 0) show(1);
      });
    }

    window.noyanCloseStory = close;
  }

  /* ---------------------------------------------------------
     Lookbook hotspots
     --------------------------------------------------------- */
  function initLookbook() {
    $$("[data-lookbook]").forEach(function (look) {
      var spots = $$(".hotspot", look);
      var cards = $$("[data-hs-card]", look);

      spots.forEach(function (spot) {
        on(spot, "click", function (e) {
          e.stopPropagation();
          var id = spot.getAttribute("data-hs");
          var isOpen = spot.classList.contains("active");
          spots.forEach(function (s) { s.classList.remove("active"); });
          cards.forEach(function (c) { c.classList.remove("open"); });
          if (!isOpen) {
            spot.classList.add("active");
            var card = look.querySelector('[data-hs-card="' + id + '"]');
            if (card) card.classList.add("open");
          }
        });
      });

      on(look, "click", function (e) {
        if (e.target.closest(".hotspot-card")) return;
        if (!e.target.closest(".hotspot")) {
          spots.forEach(function (s) { s.classList.remove("active"); });
          cards.forEach(function (c) { c.classList.remove("open"); });
        }
      });
    });
  }

  /* ---------------------------------------------------------
     Accordions
     --------------------------------------------------------- */
  function initAccordions() {
    $$(".acc-btn").forEach(function (btn) {
      var panel = btn.nextElementSibling;
      if (!panel) return;

      function set(open) {
        btn.setAttribute("aria-expanded", String(open));
        if (open) {
          panel.style.maxHeight = panel.scrollHeight + 40 + "px";
        } else {
          panel.style.maxHeight = "0px";
        }
      }

      set(btn.getAttribute("aria-expanded") === "true");
      on(btn, "click", function () {
        set(btn.getAttribute("aria-expanded") !== "true");
      });
    });
  }

  /* ---------------------------------------------------------
     Reveal on scroll + lazy iframes
     --------------------------------------------------------- */
  function initReveal() {
    var items = $$("[data-reveal]");
    if (!("IntersectionObserver" in window) || !items.length) {
      items.forEach(function (el) { el.classList.add("in"); });
    } else {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) {
            en.target.classList.add("in");
            io.unobserve(en.target);
          }
        });
      }, { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });
      items.forEach(function (el) { io.observe(el); });
    }

    var frames = $$("iframe[data-src]");
    if (!("IntersectionObserver" in window)) {
      frames.forEach(function (f) { f.src = f.getAttribute("data-src"); });
      return;
    }
    var fo = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          var f = en.target;
          f.src = f.getAttribute("data-src");
          fo.unobserve(f);
        }
      });
    }, { rootMargin: "300px" });
    frames.forEach(function (f) { fo.observe(f); });
  }

  /* ---------------------------------------------------------
     Horizontal product rails
     --------------------------------------------------------- */
  function initRails() {
    function rail(wrap, prevSel, nextSel) {
      if (!wrap) return;
      var prev = $(prevSel);
      var next = $(nextSel);
      var step = function () { return Math.max(240, Math.min(340, wrap.clientWidth * 0.8)); };
      function update() {
        var max = wrap.scrollWidth - wrap.clientWidth - 4;
        if (prev) prev.disabled = wrap.scrollLeft >= max;
        if (next) next.disabled = wrap.scrollLeft <= 4;
      }
      var dir = isRTL() ? -1 : 1;
      on(prev, "click", function () { wrap.scrollBy({ left: step() * dir, behavior: "smooth" }); });
      on(next, "click", function () { wrap.scrollBy({ left: -step() * dir, behavior: "smooth" }); });
      on(wrap, "scroll", update, { passive: true });
      update();
    }
    rail($("[data-featured]"), "[data-featured-prev]", "[data-featured-next]");
    rail($("[data-picks]"), "[data-picks-prev]", "[data-picks-next]");
  }

  /* ---------------------------------------------------------
     Wishlist (localStorage + AJAX)
     --------------------------------------------------------- */
  function initWishlist() {
    var KEY = "noyan-wish";
    var drawer = $("#wishDrawer");
    var body = $("#wishBody");

    function read() {
      try {
        var raw = JSON.parse(localStorage.getItem(KEY) || "[]");
        return Array.isArray(raw) ? raw.map(String) : [];
      } catch (e) { return []; }
    }
    function write(list) {
      try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {}
    }

    function syncButtons() {
      var list = read();
      $$("[data-wish]").forEach(function (b) {
        if (!b.closest("#wishDrawer")) {
          b.classList.toggle("active", list.indexOf(String(b.getAttribute("data-wish"))) !== -1);
        }
      });
      $$("[data-wish-count]").forEach(function (c) {
        c.textContent = list.length ? list.length.toLocaleString("fa-IR") : "";
        c.hidden = !list.length;
      });
    }

    function renderEmpty() {
      if (body) body.innerHTML = '<p class="note">' + T("wishEmpty", "محصولی را با قلب ذخیره کن تا اینجا ببینی.") + "</p>";
    }

    function load() {
      var list = read();
      syncButtons();
      if (!body) return;
      if (!list.length || !WP.ajaxUrl) { renderEmpty(); return; }

      var data = new URLSearchParams();
      data.set("action", "noyan_wishlist");
      data.set("nonce", WP.nonce || "");
      list.forEach(function (id) { data.append("ids[]", id); });

      fetch(WP.ajaxUrl, { method: "POST", body: data, credentials: "same-origin" })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.success || !res.data.length) { renderEmpty(); return; }
          body.innerHTML = res.data.map(function (p) {
            return (
              '<div class="wish-item">' +
                '<a class="wi-img" href="' + p.url + '">' + (p.image || "") + "</a>" +
                '<div class="wi-meta"><a href="' + p.url + '">' + p.name + "</a><small>" + (p.price || "") + "</small></div>" +
                '<button type="button" class="wi-remove" data-wish-remove="' + p.id + '" aria-label="حذف">×</button>' +
              "</div>"
            );
          }).join("");
        })
        .catch(renderEmpty);
    }

    function open() {
      if (!drawer) return;
      load();
      drawer.classList.add("open");
      drawer.setAttribute("aria-hidden", "false");
      var ov = $("#wishOverlay");
      if (ov) ov.classList.add("show");
      lockScroll(true);
    }
    function close() {
      if (!drawer) return;
      drawer.classList.remove("open");
      drawer.setAttribute("aria-hidden", "true");
      var ov = $("#wishOverlay");
      if (ov) ov.classList.remove("show");
      lockScroll(false);
    }

    $$("[data-open-wish]").forEach(function (b) { on(b, "click", open); });
    $$("[data-close-wish]").forEach(function (b) { on(b, "click", close); });

    on(document, "click", function (e) {
      var btn = e.target.closest("[data-wish]");
      if (btn && !btn.closest("#wishDrawer")) {
        e.preventDefault();
        var id = String(btn.getAttribute("data-wish"));
        var list = read();
        var i = list.indexOf(id);
        if (i === -1) list.push(id); else list.splice(i, 1);
        write(list);
        syncButtons();
        load();
        return;
      }

      var remove = e.target.closest("[data-wish-remove]");
      if (remove) {
        var rid = String(remove.getAttribute("data-wish-remove"));
        write(read().filter(function (x) { return x !== rid; }));
        syncButtons();
        load();
      }
    });

    syncButtons();
    load();
    window.noyanWishlistRefresh = syncButtons;
  }

  /* ---------------------------------------------------------
     Newsletter
     --------------------------------------------------------- */
  function initNewsletter() {
    $$("[data-newsletter]").forEach(function (form) {
      on(form, "submit", function (e) {
        e.preventDefault();
        var input = form.querySelector('input[type="email"], input[name="email"]');
        var value = input ? input.value.trim() : "";
        if (!value || !WP.ajaxUrl) return;

        var data = new URLSearchParams();
        data.set("action", "noyan_newsletter");
        data.set("nonce", WP.nonce || "");
        data.set("email", value);

        fetch(WP.ajaxUrl, { method: "POST", body: data, credentials: "same-origin" })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            var msg = res && res.data && res.data.message ? res.data.message : T("newsletter", "ثبت شد؛ ممنون!");
            if (input) { input.value = ""; input.placeholder = msg; }
          })
          .catch(function () {});
      });
    });
  }

  /* ---------------------------------------------------------
     Product gallery, quantity and variation swatches
     --------------------------------------------------------- */
  function initProduct() {
    var main = $("#pdMainImg");
    if (main) {
      $$(".pd-thumb").forEach(function (thumb) {
        on(thumb, "click", function () {
          var img = thumb.querySelector("img");
          if (!img) return;
          var full = img.getAttribute("data-large") || img.getAttribute("src");
          $$(".pd-thumb").forEach(function (t) { t.classList.remove("active"); });
          thumb.classList.add("active");
          main.setAttribute("src", full);
        });
      });
    }

    // Quantity +/- buttons
    $$(".pd-cart .quantity").forEach(function (wrap) {
      if (wrap.querySelector(".qty-btn")) return;
      var input = wrap.querySelector("input.qty");
      if (!input) return;
      var minus = document.createElement("button");
      var plus = document.createElement("button");
      minus.type = plus.type = "button";
      minus.className = plus.className = "qty-btn";
      minus.setAttribute("aria-label", "کاهش");
      plus.setAttribute("aria-label", "افزایش");
      minus.textContent = "−";
      plus.textContent = "+";
      wrap.insertBefore(minus, input);
      wrap.appendChild(plus);

      function change(delta) {
        var min = parseFloat(input.getAttribute("min")) || 1;
        var max = parseFloat(input.getAttribute("max")) || 999;
        var val = (parseFloat(input.value) || min) + delta;
        input.value = Math.max(min, Math.min(max, val));
        input.dispatchEvent(new Event("change", { bubbles: true }));
      }
      on(minus, "click", function () { change(-1); });
      on(plus, "click", function () { change(1); });
    });

    // Variation selects -> swatches
    var colorMap = {
      "مشکی": "#171717", "سفید": "#f6f6f3", "خاکی": "#a97c5b", "سبز": "#2f5d4a",
      "زیتونی": "#6b7150", "کرم": "#e8ddc7", "طوسی": "#9aa0a0", "خاکستری": "#8d9494",
      "آبی": "#3b5d7a", "سرمه‌ای": "#24344d", "قهوه‌ای": "#6b4b3a", "قرمز": "#8f2f2f",
      "بژ": "#d8c3a5", "نقره‌ای": "#c9c9c9", "صورتی": "#d8a3ad", "بنفش": "#6b4f7a",
      "نارنجی": "#c06a35"
    };

    $$(".pd-cart .variations select").forEach(function (select) {
      var td = select.closest("td") || select.parentElement;
      if (!td) return;
      var isColor = /color|رنگ/i.test(select.name);
      var box = document.createElement("div");
      box.className = "noyan-swatches";

      function sync() {
        $$(".noyan-swatch", box).forEach(function (b) {
          b.classList.toggle("active", b.getAttribute("data-value") === select.value);
        });
      }

      $$("option", select).forEach(function (opt) {
        if (!opt.value) return;
        var b = document.createElement("button");
        b.type = "button";
        b.className = "noyan-swatch";
        b.setAttribute("data-value", opt.value);
        if (isColor) {
          var i = document.createElement("i");
          i.style.setProperty("--sw", colorMap[opt.textContent.trim()] || "#b7d7c5");
          b.appendChild(i);
        }
        b.appendChild(document.createTextNode(opt.textContent.trim()));
        on(b, "click", function () {
          select.value = opt.value;
          select.dispatchEvent(new Event("change", { bubbles: true }));
          sync();
        });
        box.appendChild(b);
      });

      td.appendChild(box);
      on(select, "change", sync);
      sync();
    });

    // Keep swatches in sync with WooCommerce availability updates.
    function syncVariationSwatches() {
      $$(".pd-cart .variations select").forEach(function (select) {
        var td = select.closest("td") || select.parentElement;
        if (!td) return;
        var box = td.querySelector(".noyan-swatches");
        if (!box) return;
        $$("option", select).forEach(function (opt) {
          if (!opt.value) return;
          $$(".noyan-swatch", box).forEach(function (b) {
            if (b.getAttribute("data-value") !== opt.value) return;
            b.classList.toggle("active", opt.value === select.value);
            b.disabled = opt.disabled;
          });
        });
      });
    }

    if (window.jQuery) {
      window.jQuery(document.body).on(
        "woocommerce_update_variation_values found_variation reset_data",
        syncVariationSwatches
      );
      window.jQuery(document.body).on("found_variation", function (event, variation) {
        var main = document.getElementById("pdMainImg");
        if (main && variation && variation.image && variation.image.src) {
          main.setAttribute("src", variation.image.src);
        }
      });
    }

    syncVariationSwatches();
  }

  /* ---------------------------------------------------------
     Global keyboard + boot
     --------------------------------------------------------- */
  function initKeys() {
    on(document, "keydown", function (e) {
      if (e.key !== "Escape") return;
      if (window.noyanCloseCart) window.noyanCloseCart();
      if (window.noyanCloseStory) window.noyanCloseStory();
      var search = $("#searchModal");
      if (search && search.classList.contains("open")) {
        search.classList.remove("open");
        document.body.classList.remove("search-open");
        lockScroll(false);
      }
      var menu = $("#mobileMenu");
      if (menu && menu.classList.contains("open")) {
        menu.classList.remove("open");
        document.body.classList.remove("menu-open");
        lockScroll(false);
      }
      var wish = $("#wishDrawer");
      if (wish && wish.classList.contains("open")) {
        wish.classList.remove("open");
        wish.setAttribute("aria-hidden", "true");
        var ov = $("#wishOverlay");
        if (ov) ov.classList.remove("show");
        lockScroll(false);
      }
    });
  }

  function boot() {
    initTheme();
    initHeader();
    initSearch();
    initCart();
    initStory();
    initLookbook();
    initAccordions();
    initReveal();
    initRails();
    initWishlist();
    initNewsletter();
    initProduct();
    initKeys();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
