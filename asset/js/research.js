/* Puts the question about an item into the panel. */
(function () {
  "use strict";
  function fill() {
    var desk = document.querySelector("[data-automatio-desk][data-question]");
    var text = desk && desk.querySelector("textarea");
    if (!text || text.value || !desk.getAttribute("data-question")) return;
    text.value = desk.getAttribute("data-question");
    text.style.height = Math.min(text.scrollHeight + 4, 420) + "px";
  }
  if (document.readyState === "complete") fill();
  else window.addEventListener("load", fill);
})();
