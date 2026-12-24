# CareNivo: HTML, CSS and JavaScript stage

Clinic portal with four roles: patient, doctor, lab technician and administrator.
This stage has only the screens (HTML, CSS and a little JavaScript). PHP, MySQL and PDO (MVC) come next.
The forms do not save anything yet. A demo script opens the next page so the whole flow can be clicked through.

## Team and folders
| Member | Role | Folder |
|---|---|---|
| Raihan | Patient | `patient/` |
| Pranto | Doctor | `doctor/` |
| Jannat | Lab technician | `lab/` |
| Irfan | Administrator | `admin/` |
| Raihan (ask him first) | pages before sign-in, shared code, docs | `index.html`, `shared/`, `docs/` |

```
index.html              home page (stays in the root so GitHub Pages can open it)
patient/  doctor/  lab/  admin/
   html/   the pages of the role        css/   the design of the role        js/   the JavaScript of the role
shared/
   html/   login, register, forgot, reset, set password, help, terms, privacy, error pages, invitation pages, queue-screen.html (waiting room), pages.html
   css/public.css     design of the pages seen before sign-in
   js/offline.js      red bar when the internet is lost
   js/public.js       small helpers for the public pages
   js/queue.js        live queue engine (demo: works between browser tabs; PHP stage: fetch every 5 seconds)
   js/demo-forms.js   demo only: opens the next page when a form is sent (remove in the PHP stage)
docs/   GITHUB-GUIDE.md, PHP-MVC-PLAN.md, QUEUE-AND-SMS-PLAN.md, COMPLIANCE-CHECKLIST.md, form-fields.txt, backend-checklist.txt, DESIGN-NOTES.txt
```
`pages.html` (in `shared/html/`) lists every page, so it is the best starting point to see the whole project.

## How to open it
- VS Code: install **Live Server**, right-click `index.html`, **Open with Live Server**.
- Or run `python3 -m http.server` in this folder and open http://localhost:8000
- Online (the live show): see `docs/GITHUB-GUIDE.md`, part D.

## Demo accounts for the live show
There are no real accounts in the HTML stage. On the login page the **email decides which portal opens**, and **any password works** (nothing is checked or stored). The login page also lists these four with a **Fill in** button.

| Member | Role | Demo email | Opens |
|---|---|---|---|
| Raihan | Patient | `raihan@carenivo.test` | patient home |
| Pranto | Doctor | `pranto@carenivo.test` | doctor Today page |
| Jannat | Lab technician | `jannat@carenivo.test` | lab requests |
| Irfan | Administrator | `irfan@carenivo.test` | admin home |

These emails are fake on purpose (`.test` addresses cannot receive mail). Never put a real password or a real Gmail address in the code or in this file: this repository is public. Real accounts, with passwords saved scrambled in MySQL, come in the PHP stage.

## New: live queue and SMS reminders
- **Live queue (which serial is running now).** The doctor presses **Call next patient** on the Today page. The patient's appointment page, the patient home page and the waiting-room screen (`shared/html/queue-screen.html`) change at once. Names are never shown to patients or on the screen.
- **SMS reminders, 1 day and 1 hour before a visit.** Settings in **My profile**, an optional box at registration (not ticked), what was sent on the appointment page, the log and the two times for the administrator (`admin-messages.html`, `admin-settings.html`).
- What is real and what is not: the queue demo moves only between tabs of the same browser. No SMS is sent from HTML. Both become real in the PHP stage. Read `docs/QUEUE-AND-SMS-PLAN.md`.

### Live show in 3 minutes
1. Open three tabs on the live link (or Live Server): `doctor/html/doctor-today.html`, `patient/html/patient-appointment.html`, `shared/html/queue-screen.html`. Put the windows side by side.
2. On the doctor tab press **Call next patient** three times. Watch the numbers change on the other two tabs. The patient card says "You are next", then turns green: "It is your turn now".
3. Show the reminders: the card on the appointment page, the settings in **My profile**, then the administrator pages **Messages** and **Settings**.
4. Say clearly: the real SMS and a queue that works between different phones come with PHP and MySQL.

## How the pages are connected
- Every page links to the others with normal relative links, so it works from any folder and on GitHub Pages.
- Page names start with the role: `patient-`, `doctor-`, `lab-`, `admin-`. Everything else lives in `shared/html/`.
- Forms use real names, types and `required` rules. POST forms have a hidden `csrf_token`. Search and filter forms use GET.
- The demo data in the pages (Rahim Uddin, Dr. Nusrat Jahan and so on) is fake and the same on every page.

## Next stage
Classic PHP MVC with MySQL and PDO. Read `docs/PHP-MVC-PLAN.md` and `docs/backend-checklist.txt`.
## Patient Module

The Patient module provides the following features:

- Patient appointment booking.
- Viewing appointment status and details.
- Accessing medical records.
- Searching and filtering appointments.

Main files:
- backend/app/Controllers/PatientController.php
- backend/app/Views/patient.php