function initLazyCss() {
  // Generic lazy load for any link with class "lazy-css"
  document
    .querySelectorAll('link[media="print"].lazy-css')
    .forEach(function (link) {
      "use strict";

      link.media = "all";
    });

  // Legacy ID support
  const gfonts = document.getElementById("google-fonts-css");
  if (gfonts) gfonts.media = "all";
  const fa = document.getElementById("fa-css");
  if (fa) fa.media = "all";
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initLazyCss);
} else {
  initLazyCss();
}
window.addEventListener("lavdin:pageLoaded", initLazyCss);
