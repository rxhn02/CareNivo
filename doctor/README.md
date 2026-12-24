# Doctor pages (owner: Pranto)

Only Pranto changes files in this folder.

| Folder | Inside |
|---|---|
| `html/` | the 10 doctor pages |
| `css/doctor.css` | the design of these pages (a class name guide is at the top of the file) |
| `js/doctor.js` | JavaScript of these pages (empty for now, put small helpers here) |

Later, in the PHP stage, this role gets `app/Controllers/DoctorController.php`, its own models and `app/Views/doctor/`.

## Pages
- `doctor-availability.html`
- `doctor-patient-history.html`
- `doctor-patient-prescription.html`
- `doctor-patient-report.html`
- `doctor-patient-schedule.html`
- `doctor-patient-test.html`
- `doctor-patient-visit.html`
- `doctor-patients.html`
- `doctor-profile.html`
- `doctor-today.html
- `
  ## Doctor Module
The Doctor Module is developed as part of the CareNivo project.
Main features include:
- Doctor Profile Management
- Patient Management
- Patient Medical History
- Prescription Management
- Patient Reports
- Appointment Scheduling
- Doctor Availability

Technologies Used:
- HTML
- CSS
- JavaScript
Project files are organized into separate HTML, CSS, and JavaScript folders.
 

## Rules for this folder
1. File names start with `doctor-`. Do not rename a file, other pages link to it by name.
2. Keep every form field name as it is. The names are listed in `docs/form-fields.txt` and become `$_POST` keys and MySQL columns.
3. Keep the hidden `csrf_token` field in every POST form.
4. Use only classes that exist in `css/doctor.css`; add new classes at the end of that file.
5. Open the pages with Live Server, sign in is not needed in this stage. Check the page at a narrow width too (under 900px).
