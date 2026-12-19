# Plan for the PHP stage (MVC, MySQL, PDO)

Start this only after the HTML stage is merged and approved. The pages stay the same. They become PHP views.

## 1. What each current file becomes
| Now | Later |
|---|---|
| `patient/html/*.html` | `app/Views/patient/*.php` |
| `doctor/html/*.html`, `lab/html/*.html`, `admin/html/*.html` | `app/Views/doctor/`, `lab/`, `admin/` |
| `shared/html/*.html` and `index.html` | `app/Views/public/*.php` |
| the repeated sidebar and top bar in each page | `app/Views/layouts/` (`include` once, not 61 times) |
| `*/css/*.css`, `*/js/*.js`, `shared/css`, `shared/js` | `public/assets/css`, `public/assets/js` |
| `docs/form-fields.txt` | MySQL column names and `$_POST` keys |
| `docs/backend-checklist.txt` | the 26 rules each controller must enforce (each has a test) |
| `shared/js/demo-forms.js` | deleted (forms then post to real `.php` routes) |

## 2. Folder layout
```
public/        index.php (the only entry), assets/
app/Controllers/  AuthController, PatientController, DoctorController, LabController, AdminController
app/Models/       User, Appointment, Prescription, LabRequest, ...
app/Views/        layouts/, public/, patient/, doctor/, lab/, admin/
app/Core/         Database (PDO), Router, Controller, Auth, Csrf
config/           config.php (not in Git)
database/         schema.sql
```
Each member keeps their role: controller, models and views of that role. Core and Auth are written together.

## 3. Order of work
1. Create the MySQL database and the tables (XAMPP, phpMyAdmin).
2. `Core/Database.php`: one PDO connection (`utf8mb4`, `ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => false`).
3. `Core/Router.php`: the address decides the controller and method.
4. Sign-in: `password_verify()`, `session_regenerate_id(true)`, role check, the 5-tries lock.
5. One role at a time, page by page: controller reads `$_POST`, model runs a prepared statement, view prints the page.
6. Change the page links from `patient-book.html` to the PHP routes, and the form actions to the same routes.

## 4. Safety rules (show them in the viva)
- Prepared statements for every query. Output through `htmlspecialchars()`.
- `password_hash()` / `password_verify()`. CSRF token checked on every POST.
- Role check at the top of every controller. A patient reads only rows with their own id from the session.
- Uploads outside the web folder, checked by real file type. Database password only in `config/config.php`.
