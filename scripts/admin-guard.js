/**
 * Re-check admin session after back/forward or tab focus.
 * If the public site cleared the session, leave admin immediately.
 */
(function () {
  "use strict";

  function verify() {
    fetch("session-ping.php", {
      credentials: "same-origin",
      cache: "no-store",
      headers: { Accept: "application/json" },
    }).then(function (res) {
      if (!res.ok) {
        window.location.replace("login.php");
      }
    }).catch(function () {
      /* ignore transient network errors */
    });
  }

  window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
      verify();
    }
  });

  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "visible") {
      verify();
    }
  });
})();
