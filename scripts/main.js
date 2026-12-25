/**
 * SCSVMV TBI — light progressive enhancement only.
 * No forms, no network calls, no innerHTML of untrusted input.
 */
(function () {
  "use strict";

  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function revealOnScroll() {
    var nodes = document.querySelectorAll(".reveal");
    if (!nodes.length) return;

    if (reduceMotion || !("IntersectionObserver" in window)) {
      nodes.forEach(function (el) {
        el.classList.add("is-visible");
      });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
          }
        });
      },
      { rootMargin: "0px 0px -8% 0px", threshold: 0.12 }
    );

    nodes.forEach(function (el) {
      observer.observe(el);
    });
  }

  function hardenExternalAnchors() {
    document.querySelectorAll('a[target="_blank"]').forEach(function (a) {
      var rel = (a.getAttribute("rel") || "").toLowerCase();
      var parts = new Set(rel.split(/\s+/).filter(Boolean));
      parts.add("noopener");
      parts.add("noreferrer");
      a.setAttribute("rel", Array.from(parts).join(" "));
    });
  }

  /** Desktop-only parallax. Mobile uses a static pre-cropped image (no transform). */
  function heroParallax() {
    var bg = document.querySelector(".hero__bg");
    if (!bg) return;
    if (reduceMotion) return;

    var desktop = window.matchMedia("(min-width: 701px)");
    var current = 0;
    var target = 0;
    var running = false;
    var attached = false;

    function measure() {
      var y = window.scrollY || window.pageYOffset || 0;
      target = Math.min(110, y * 0.4);
    }

    function tick() {
      current += (target - current) * 0.18;
      if (Math.abs(target - current) < 0.15) {
        current = target;
        running = false;
      } else {
        running = true;
        window.requestAnimationFrame(tick);
      }
      bg.style.transform = "translate3d(0, " + current.toFixed(2) + "px, 0)";
    }

    function onScroll() {
      if (!desktop.matches) return;
      measure();
      if (!running) {
        running = true;
        window.requestAnimationFrame(tick);
      }
    }

    function syncMode() {
      if (desktop.matches) {
        bg.classList.add("is-parallax");
        if (!attached) {
          window.addEventListener("scroll", onScroll, { passive: true });
          attached = true;
        }
        onScroll();
      } else {
        bg.classList.remove("is-parallax");
        bg.style.transform = "";
        current = 0;
        target = 0;
        running = false;
      }
    }

    desktop.addEventListener("change", syncMode);
    window.addEventListener("resize", syncMode, { passive: true });
    syncMode();
  }

  /** Mobile hamburger menu for the site nav. */
  function mobileNav() {
    var header = document.querySelector(".site-header");
    var toggle = document.querySelector(".nav-toggle");
    var nav = document.getElementById("site-nav");
    if (!header || !toggle || !nav) return;

    function setOpen(open) {
      header.classList.toggle("is-nav-open", open);
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      toggle.setAttribute("aria-label", open ? "Close menu" : "Open menu");
    }

    toggle.addEventListener("click", function () {
      setOpen(!header.classList.contains("is-nav-open"));
    });

    nav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        setOpen(false);
      });
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") setOpen(false);
    });

    window.addEventListener(
      "resize",
      function () {
        if (window.matchMedia("(min-width: 901px)").matches) setOpen(false);
      },
      { passive: true }
    );
  }

  /** Logo / #top: always smooth-scroll (sticky header target used to no-op). */
  function scrollToTopOnBrand() {
    var home = document.querySelector(".brand__home");
    if (!home) return;

    home.addEventListener("click", function (e) {
      var href = home.getAttribute("href") || "";
      if (href !== "#top" && href !== "#") return;

      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: reduceMotion ? "auto" : "smooth",
      });

      if (history.replaceState) {
        history.replaceState(null, "", "#top");
      } else {
        window.location.hash = "top";
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      revealOnScroll();
      hardenExternalAnchors();
      heroParallax();
      mobileNav();
      scrollToTopOnBrand();
    });
  } else {
    revealOnScroll();
    hardenExternalAnchors();
    heroParallax();
    mobileNav();
    scrollToTopOnBrand();
  }
})();
