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
      scrollToTopOnBrand();
    });
  } else {
    revealOnScroll();
    hardenExternalAnchors();
    scrollToTopOnBrand();
  }
})();
