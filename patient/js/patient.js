// CareNivo patient and public pages: small helpers. Nothing here is needed for the pages to open;
// the pages still work without JavaScript (the server must check everything again).

// 1. Esc closes a pop-up (the pop-ups open with the address #id and close with #close)
document.addEventListener("keydown", function (e) {
  if (e.key === "Escape" && document.querySelector(".modal:target")) {
    location.hash = "close";
  }
});

// 2. Password and confirm password must match (register, reset, set password, profile)
document.querySelectorAll("form").forEach(function (form) {
  var pw = form.querySelector('input[name="password"], input[name="new_password"]');
  var again = form.querySelector('input[name="password_confirm"], input[name="new_password_confirm"]');
  if (!pw || !again) { return; }
  function check() {
    again.setCustomValidity(again.value && again.value !== pw.value ? "The two passwords are not the same." : "");
  }
  pw.addEventListener("input", check);
  again.addEventListener("input", check);
});

// 3. Health card on the home page: Show / Hide number and Copy
//    (PHP later: print the number only after the patient asks for it, instead of keeping it in data-full)
(function () {
  var num = document.getElementById("card-number");
  if (!num) { return; }
  var toggle = document.querySelector('[data-card="toggle"]');
  var copy = document.querySelector('[data-card="copy"]');
  var status = document.getElementById("card-status");
  var timer = null;

  function say(text) { if (status) { status.textContent = text; } }
  function hide() {
    num.textContent = num.dataset.masked;
    toggle.textContent = "Show number";
    toggle.setAttribute("aria-pressed", "false");
    clearTimeout(timer);
  }
  function show() {
    num.textContent = num.dataset.full;
    toggle.textContent = "Hide number";
    toggle.setAttribute("aria-pressed", "true");
    timer = setTimeout(hide, 15000); // hides itself after 15 seconds
  }
  toggle.addEventListener("click", function () {
    if (toggle.getAttribute("aria-pressed") === "true") { hide(); } else { show(); }
  });
  copy.addEventListener("click", function () {
    var text = num.dataset.full;
    function done(ok) {
      copy.textContent = ok ? "Copied" : "Press Ctrl+C";
      say(ok ? "Health card number copied." : "Could not copy. Show the number and copy it by hand.");
      setTimeout(function () { copy.textContent = "Copy"; }, 2000);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
    } else {
      var box = document.createElement("textarea");
      box.value = text;
      box.style.position = "fixed";
      box.style.opacity = "0";
      document.body.appendChild(box);
      box.select();
      var ok = false;
      try { ok = document.execCommand("copy"); } catch (err) { ok = false; }
      document.body.removeChild(box);
      done(ok);
    }
  });
})();

// 4. Booking page: the Summary box follows what the patient picks
//    (PHP later: load the free times of the chosen doctor and day from the database)
(function () {
  var form = document.querySelector("form[data-booking]");
  if (!form) { return; }
  var doctor = form.querySelector('select[name="doctor_id"]');
  function put(id, text) { var el = document.getElementById(id); if (el) { el.textContent = text; } }

  function showDoctor() {
    if (!doctor) { return; }
    var opt = doctor.options[doctor.selectedIndex];
    var name = opt.textContent.split(" · ")[0];
    put("sum-doctor", name + " (" + opt.dataset.degree + ")");
    put("sum-room", opt.dataset.room);
    put("sum-fee", opt.dataset.fee);
    put("consent-doctor", name);
  }
  if (doctor) {
    var wanted = new URLSearchParams(location.search).get("doctor_id"); // from the Book buttons
    if (wanted) { doctor.value = wanted; }
    doctor.addEventListener("change", showDoctor);
    showDoctor();
  }
  form.addEventListener("change", function (e) {
    if (e.target.name === "appointment_date") { put("sum-date", e.target.dataset.label); }
    if (e.target.name === "appointment_time") { put("sum-time", e.target.value); }
  });
})();

// 4. Reminder settings (My profile): when "Send me SMS reminders" is off, the two time choices are switched off too
(function () {
  var master = document.querySelector('input[name="sms_reminders"][data-reminder-master]');
  if (!master) { return; }
  var parts = document.querySelectorAll('input[data-reminder-part]');
  function sync() { parts.forEach(function (box) { box.disabled = !master.checked; }); }
  master.addEventListener("change", sync);
  sync();
})();
