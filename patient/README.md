# Patient pages (owner: Raihan)

Only Raihan changes files in this folder.

| Folder | Inside |
|---|---|
| `html/` | the 19 patient pages |
| `css/patient.css` | the design of these pages (a class name guide is at the top of the file) |
| `js/patient.js` | JavaScript of these pages (small helpers: pop-up close, password match, health card) |

Later, in the PHP stage, this role gets `app/Controllers/PatientController.php`, its own models and `app/Views/patient/`.

## Pages
- `patient-appointment.html`
- `patient-appointments-cancelled.html`
- `patient-appointments-completed.html`
- `patient-appointments.html`
- `patient-book.html`
- `patient-dashboard.html`
- `patient-doctors.html`
- `patient-labtests.html`
- `patient-notifications.html`
- `patient-prescription-2.html`
- `patient-prescription.html`
- `patient-prescriptions.html`
- `patient-profile.html`
- `patient-records.html`
- `patient-report.html`
- `patient-reschedule.html`
- `patient-sharing.html`
- `patient-visit-2.html`
- `patient-visit.html`

## Rules for this folder
1. File names start with `patient-`. Do not rename a file, other pages link to it by name.
2. Keep every form field name as it is. The names are listed in `docs/form-fields.txt` and become `$_POST` keys and MySQL columns.
3. Keep the hidden `csrf_token` field in every POST form.
4. Use only classes that exist in `css/patient.css`; add new classes at the end of that file.
5. Open the pages with Live Server, sign in is not needed in this stage. Check the page at a narrow width too (under 900px).
