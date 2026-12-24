# Administrator pages (owner: Irfan)

Only Irfan changes files in this folder.

| Folder | Inside |
|---|---|
| `html/` | the 11 administrator pages |
| `css/admin.css` | the design of these pages (a class name guide is at the top of the file) |
| `js/admin.js` | JavaScript of these pages (empty for now, put small helpers here) |

Later, in the PHP stage, this role gets `app/Controllers/AdminController.php`, its own models and `app/Views/admin/`.

## Pages
- `admin-activity.html`
- `admin-doctor.html`
- `admin-doctors.html`
- `admin-home.html`
- `admin-lab-staff.html`
- `admin-lab.html`
- `admin-messages.html`
- `admin-patient.html`
- `admin-patients.html`
- `admin-settings.html`
- `admin-tests.html`

Admin Module
The Admin Module is developed as part of the CareNivo project.
Main features include:
Admin Dashboard Management
User Account Management
Doctor Management
Patient Management
Lab Technician Management
User Role Management
System Monitoring
Administrative Control
Technologies Used:
HTML
CSS
JavaScript
Project files are organized into separate HTML, CSS, and JavaScript folders.

## Rules for this folder
1. File names start with `admin-`. Do not rename a file, other pages link to it by name.
2. Keep every form field name as it is. The names are listed in `docs/form-fields.txt` and become `$_POST` keys and MySQL columns.
3. Keep the hidden `csrf_token` field in every POST form.
4. Use only classes that exist in `css/admin.css`; add new classes at the end of that file.
5. Open the pages with Live Server, sign in is not needed in this stage. Check the page at a narrow width too (under 900px).
