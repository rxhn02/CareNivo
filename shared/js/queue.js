// CareNivo live queue (DEMO version for the HTML stage).
//
// What it shows: which serial number the doctor is serving now, how many patients are before you,
// and about how long you wait. It is used by the patient pages, the doctor "Today" page and the waiting-room screen.
//
// How the demo works: the current serial of each doctor is saved in the browser (localStorage). When the doctor
// presses "Call next patient", every other open tab of the same site (patient page, waiting-room screen) changes at once.
// Open the doctor page in one tab and the patient page in another tab to see it.
//
// PHP stage: only load() and save() change. load() becomes a fetch to a PHP page that reads the queue table
// (ask every 5 seconds), and save() becomes the POST of the "Call next" form. The rest of this file stays.
// Never send patient names to the patient pages or the waiting-room screen. Serial numbers only.
//
// Page markup (all attributes are optional):
//   data-queue="nusrat"        box that belongs to one doctor
//   data-queue-mine="7"        the serial of the patient who looks at the page
//   data-queue-avg="15"        average minutes per patient (waiting-time estimate)
//   data-q="now|total|waiting|next|ahead|wait|waitline|status|updated"   places that get filled in
//   data-q-row="N"             a table row for serial N (gets q-done / q-now and a state label)
//   data-q-doctor + data-q-state-of="N"   a state label somewhere else on the page (outside the box)
//   data-q-form="next|prev|reset"         a form that moves the queue (in the PHP stage it is a normal POST)
//   data-q-clock               shows the time of day
(function () {
  var PREFIX = "carenivo.queue.v1.";
  var DEFAULTS = {
    nusrat: { now: 4, total: 8 },
    tanvir: { now: 11, total: 14 },
    farzana: { now: 2, total: 6 }
  };
  var memory = {};        // used when the browser blocks localStorage
  var openedAt = Date.now();

  function fresh(doctor) {
    var d = DEFAULTS[doctor] || { now: 1, total: 1 };
    return { now: d.now, total: d.total, at: openedAt };
  }

  // PHP stage: replace load() with a fetch.
  function load(doctor) {
    var raw = null;
    try { raw = localStorage.getItem(PREFIX + doctor); } catch (e) { raw = memory[doctor] || null; }
    if (!raw) { return fresh(doctor); }
    try {
      var s = JSON.parse(raw);
      if (typeof s.now === "number" && typeof s.total === "number") { return s; }
    } catch (e2) { /* fall through */ }
    return fresh(doctor);
  }

  // PHP stage: replace save() with the POST of the form.
  function save(doctor, state) {
    var raw = JSON.stringify(state);
    try { localStorage.setItem(PREFIX + doctor, raw); } catch (e) { memory[doctor] = raw; }
  }

  function setText(root, name, value) {
    root.querySelectorAll('[data-q="' + name + '"]').forEach(function (el) {
      var text = String(value);
      if (el.textContent !== text) {
        var changed = el.textContent !== "";
        el.textContent = text;
        if (changed && name === "now") {
          el.classList.remove("q-bump");
          void el.offsetWidth;           // restart the small animation
          el.classList.add("q-bump");
        }
      }
    });
  }

  function stateOf(serial, now) {
    if (serial < now) { return { text: "Completed", cls: "ok", row: "q-done" }; }
    if (serial === now) { return { text: "In consultation", cls: "in", row: "q-now" }; }
    return { text: "Waiting", cls: "wn", row: "" };
  }

  function ago(ms) {
    var s = Math.max(0, Math.round((Date.now() - ms) / 1000));
    if (s < 10) { return "just now"; }
    if (s < 60) { return s + " seconds ago"; }
    var m = Math.round(s / 60);
    return m === 1 ? "1 minute ago" : m + " minutes ago";
  }

  function nextList(s) {
    var out = [];
    for (var n = s.now + 1; n <= s.total && out.length < 3; n++) { out.push(n); }
    return out.length ? out.join(" \u00b7 ") : "\u2013";
  }

  function renderBox(box, s) {
    var mine = parseInt(box.getAttribute("data-queue-mine"), 10) || 0;
    var avg = parseInt(box.getAttribute("data-queue-avg"), 10) || 15;
    setText(box, "now", s.now);
    setText(box, "total", s.total);
    setText(box, "waiting", Math.max(0, s.total - s.now));
    setText(box, "next", nextList(s));
    setText(box, "updated", ago(s.at));

    if (mine) {
      var ahead = Math.max(0, mine - s.now - 1);
      var status;
      if (mine > s.now) {
        if (ahead === 0) { status = "You are next. Please wait near the room."; }
        else if (ahead === 1) { status = "1 patient is before you."; }
        else { status = ahead + " patients are before you."; }
      } else if (mine === s.now) {
        status = "It is your turn now. Please go to the room.";
      } else {
        status = "Your serial was called already. Please ask at the front desk.";
      }
      setText(box, "ahead", mine > s.now ? ahead : 0);
      setText(box, "wait", mine > s.now ? (mine - s.now) * avg : 0);
      setText(box, "status", status);
      box.querySelectorAll('[data-q="waitline"]').forEach(function (el) { el.hidden = mine <= s.now; });
      box.classList.toggle("q-turn", mine === s.now);
    }

    box.querySelectorAll("[data-q-row]").forEach(function (row) {
      var st = stateOf(parseInt(row.getAttribute("data-q-row"), 10), s.now);
      row.classList.toggle("q-done", st.row === "q-done");
      row.classList.toggle("q-now", st.row === "q-now");
      var badge = row.querySelector("[data-q-state]");
      if (badge) { badge.textContent = st.text; badge.className = "badge " + st.cls; }
    });

    box.querySelectorAll('form[data-q-form="next"] button').forEach(function (b) { b.disabled = s.now >= s.total; });
    box.querySelectorAll('form[data-q-form="prev"] button').forEach(function (b) { b.disabled = s.now <= 1; });
  }

  function render(doctor) {
    var s = load(doctor);
    document.querySelectorAll('[data-queue="' + doctor + '"]').forEach(function (box) { renderBox(box, s); });
    document.querySelectorAll('[data-q-doctor="' + doctor + '"][data-q-state-of]').forEach(function (el) {
      var st = stateOf(parseInt(el.getAttribute("data-q-state-of"), 10), s.now);
      el.textContent = st.text;
      el.className = "badge " + st.cls;
    });
  }

  function doctors() {
    var seen = {};
    document.querySelectorAll("[data-queue], [data-q-doctor]").forEach(function (el) {
      seen[el.getAttribute("data-queue") || el.getAttribute("data-q-doctor")] = true;
    });
    return Object.keys(seen);
  }

  function renderAll() { doctors().forEach(render); }

  function clock() {
    var t = new Date();
    var text = ("0" + t.getHours()).slice(-2) + ":" + ("0" + t.getMinutes()).slice(-2);
    document.querySelectorAll("[data-q-clock]").forEach(function (el) { el.textContent = text; });
  }

  // the doctor presses a button (capture phase, so it runs before demo-forms.js)
  document.addEventListener("submit", function (e) {
    var form = e.target;
    var what = form && form.getAttribute && form.getAttribute("data-q-form");
    if (!what) { return; }
    e.preventDefault();
    var box = form.closest("[data-queue]");
    if (!box) { return; }
    var doctor = box.getAttribute("data-queue");
    var s = load(doctor);
    if (what === "next" && s.now < s.total) { s.now += 1; }
    else if (what === "prev" && s.now > 1) { s.now -= 1; }
    else if (what === "reset") { s = fresh(doctor); }
    s.at = Date.now();
    save(doctor, s);
    render(doctor);
  }, true);

  // another tab changed the queue
  window.addEventListener("storage", function (e) {
    if (e.key && e.key.indexOf(PREFIX) === 0) { render(e.key.slice(PREFIX.length)); }
  });

  renderAll();
  clock();
  setInterval(function () { renderAll(); clock(); }, 5000);   // PHP stage: this is where the fetch repeats
})();
