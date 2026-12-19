// DEMO ONLY (HTML stage, no PHP yet).
// A static server (GitHub Pages, Live Server) cannot answer a POST form, so every Sign in / Save button would show an error page.
// This file opens the next page instead, so you can click through the whole design.
// It touches only forms whose action is a .html page (or empty). When the forms point to .php pages it does nothing,
// so you can leave it in place. Remove it when the PHP stage is finished.
var DEMO_ROOT = new URL("../../", document.currentScript.src).href;
// Demo sign-in (HTML stage only): the EMAIL decides which portal opens. The password is not checked, because a web page
// without a server cannot check it safely. Real accounts and password_hash() come in the PHP stage.
var DEMO_HOME = {
  "raihan@carenivo.test": "patient/html/patient-dashboard.html",
  "pranto@carenivo.test": "doctor/html/doctor-today.html",
  "jannat@carenivo.test": "lab/html/lab-requests.html",
  "irfan@carenivo.test": "admin/html/admin-home.html",
  "rahim.uddin@example.com": "patient/html/patient-dashboard.html",
  "nusrat.jahan@example.com": "doctor/html/doctor-today.html",
  "sabbir.hossain@example.com": "lab/html/lab-requests.html",
  "ayesha.rahman@example.com": "admin/html/admin-home.html"
};
document.addEventListener("click", function (e) {
  var b = e.target.closest ? e.target.closest("[data-demo-fill]") : null;
  if (!b) { return; }
  var form = document.querySelector("form[data-demo-login]");
  if (!form) { return; }
  form.elements.email.value = b.getAttribute("data-demo-fill");
  form.elements.password.focus();
});
document.addEventListener("submit", function (e) {
  var f = e.target;
  if (!f || f.tagName !== "FORM" || e.defaultPrevented) { return; }
  if (f.hasAttribute("data-demo-login")) {
    e.preventDefault();
    var mail = String(f.elements.email.value || "").trim().toLowerCase();
    location.href = DEMO_ROOT + (DEMO_HOME[mail] || "patient/html/patient-dashboard.html");
    return;
  }
  if ((f.getAttribute("method") || "get").toLowerCase() !== "post") { return; }
  var action = f.getAttribute("action");
  if (action && !/\.html([?#]|$)/.test(action)) { return; }
  e.preventDefault();
  location.href = action ? action : location.href.split("#")[0];
});
