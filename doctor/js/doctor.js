// CareNivo Doctor Module
// Patient Management Enhancements
document.addEventListener("DOMContentLoaded", function () {
   const searchInput = document.getElementById(
       "doctor-patient-search"
   );
   const table = document.getElementById(
       "doctor-patients-table"
   );
   const count = document.getElementById(
       "doctor-patient-count"
   );
   const clearButton = document.getElementById(
       "doctor-patient-clear"
   );
   const sortButton = document.getElementById(
       "doctor-patient-sort"
   );
   const printButton = document.getElementById(
       "doctor-patient-print"
   );
   const form = document.getElementById(
       "doctor-patient-form"
   );
   if (
       !searchInput ||
       !table ||
       !count ||
       !clearButton ||
       !sortButton ||
       !printButton ||
       !form
   ) {
       return;
   }
   const tbody = table.querySelector("tbody");
   let rows = Array.from(tbody.querySelectorAll("tr"));
   let ascending = true;

   // Feature 1: Live Patient Search
   function searchPatients() {
       const keyword = searchInput.value
           .trim()
           .toLowerCase();
       let visible = 0;
       rows.forEach(function (row) {
           const patientName = row.cells[0]
               .textContent
               .trim()
               .toLowerCase();
           const matched = patientName.includes(keyword);
           row.hidden = !matched;
           if (matched) {
               visible++;
           }
       });
       count.textContent =
           "Showing " + visible +
           " of " + rows.length + " patients";
   }

   searchInput.addEventListener(
       "input",
       searchPatients
   );

   // Feature 2: Search Form
   form.addEventListener("submit", function (event) {
       event.preventDefault();
       searchPatients();
   });

   // Feature 3: Clear Search
   clearButton.addEventListener("click", function () {
       searchInput.value = "";
       searchPatients();
       searchInput.focus();
   });

   // Feature 4: Sort Patients A-Z and Z-A
   sortButton.addEventListener("click", function () {
       rows.sort(function (a, b) {
           const nameA = a.cells[0]
               .textContent.trim().toLowerCase();
           const nameB = b.cells[0]
               .textContent.trim().toLowerCase();
           return ascending
               ? nameA.localeCompare(nameB)
               : nameB.localeCompare(nameA);
       });
       ascending = !ascending;
       rows.forEach(function (row) {
           tbody.appendChild(row);
       });
       sortButton.textContent = ascending
           ? "Sort by name (A-Z)"
           : "Sort by name (Z-A)";
       searchPatients();
   });

   // Feature 5: Print Patient List
   printButton.addEventListener("click", function () {
       window.print();
   });

   // Initial Patient Count
   searchPatients();
});
has context menu