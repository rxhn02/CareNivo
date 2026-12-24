// CareNivo Doctor Module Enhancements
document.addEventListener("DOMContentLoaded", function () {
   const searchInput = document.getElementById("doctor-patient-search");
   const table = document.getElementById("doctor-patients-table");
   if (!searchInput || !table) {
       return;
   }
   const tbody = table.querySelector("tbody");
   const count = document.getElementById("doctor-patient-count");
   const form = searchInput.closest("form");
   let rows = Array.from(tbody.querySelectorAll("tr"));
   let ascending = true;
   // Feature 1: Live Patient Search
   function searchPatients() {
       const keyword = searchInput.value.trim().toLowerCase();
       let visible = 0;
       rows.forEach(function (row) {
           const patientName = row.cells[0].textContent.toLowerCase();
           const matched = patientName.includes(keyword);
           row.hidden = !matched;
           if (matched) {
               visible++;
           }
       });
       count.textContent =
           "Showing " + visible + " of " + rows.length + " patients";
   }
   searchInput.addEventListener("input", searchPatients);
   form.addEventListener("submit", function (event) {
       event.preventDefault();
       searchPatients();
   });
   // Feature 2: Clear Search
   document.getElementById("doctor-patient-clear")
       .addEventListener("click", function () {
           searchInput.value = "";
           searchPatients();
           searchInput.focus();
       });
   // Feature 3: Sort Patients
   document.getElementById("doctor-patient-sort")
       .addEventListener("click", function () {
           rows.sort(function (a, b) {
               const nameA = a.cells[0].textContent.trim().toLowerCase();
               const nameB = b.cells[0].textContent.trim().toLowerCase();
               return ascending
                   ? nameA.localeCompare(nameB)
                   : nameB.localeCompare(nameA);
           });
           ascending = !ascending;
           rows.forEach(function (row) {
               tbody.appendChild(row);
           });
           this.textContent = ascending
               ? "Sort by name (A-Z)"
               : "Sort by name (Z-A)";
           searchPatients();
       });
   // Feature 4: Print Patient List
   document.getElementById("doctor-patient-print")
       .addEventListener("click", function () {
           window.print();
       });
   searchPatients();
});
