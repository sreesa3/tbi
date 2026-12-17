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

  /** Smooth top→down parallax on the hero background (lerped for mobile). */
  function heroParallax() {
    var bg = document.querySelector(".hero__bg");
    if (!bg) return;
    if (reduceMotion) return;

    var current = 0;
    var target = 0;
    var running = false;
    var coarse =
      window.matchMedia("(pointer: coarse)").matches ||
      window.matchMedia("(max-width: 700px)").matches;

    function measure() {
      var y = window.scrollY || window.pageYOffset || 0;
      var factor = coarse ? 0.22 : 0.4;
      var max = coarse ? 56 : 110;
      target = Math.min(max, y * factor);
    }

    function tick() {
      var ease = coarse ? 0.12 : 0.18;
      current += (target - current) * ease;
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
      measure();
      if (!running) {
        running = true;
        window.requestAnimationFrame(tick);
      }
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll, { passive: true });
    onScroll();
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
