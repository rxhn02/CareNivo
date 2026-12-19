// DEMO ONLY (HTML stage, no PHP yet).
// A static server (GitHub Pages, Live Server) cannot answer a POST form, so every Sign in / Save button would show an error page.
// This file opens the next page instead, so you can click through the whole design.
// It touches only forms whose action is a .html page (or empty). When the forms point to .php pages it does nothing,
// so you can leave it in place. Remove it when the PHP stage is finished.
document.addEventListener("submit", function (e) {
  var f = e.target;
  if (!f || f.tagName !== "FORM" || e.defaultPrevented) { return; }
  if ((f.getAttribute("method") || "get").toLowerCase() !== "post") { return; }
  var action = f.getAttribute("action");
  if (action && !/\.html([?#]|$)/.test(action)) { return; }
  e.preventDefault();
  location.href = action ? action : location.href.split("#")[0];
});
