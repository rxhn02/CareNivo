# GitHub guide: who pushes what, and how

Repository owner: Raihan. Replace `YOUR-USERNAME` and `REPO` with the real names (the address of the repository on GitHub).

## A. Who owns which files
| Member | Pushes only these files | Branch name |
|---|---|---|
| Raihan | `patient/`, plus `index.html`, `shared/`, `docs/`, `README.md` | `raihan-patient` |
| Pranto | `doctor/` | `pranto-doctor` |
| Jannat | `lab/` | `jannat-lab` |
| Irfan | `admin/` | `irfan-admin` |

Nobody edits another person's folder. If you need a change in `shared/` (for example the login page), tell Raihan or send a pull request that he approves.

## B. Step 1: Raihan pushes the first version (once)
Unzip the project. Open a terminal **inside the `carenivo` folder** (the one that has `index.html`), then:
```bash
git init
git add .
git commit -m "First version: role folders for patient, doctor, lab, admin"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/REPO.git
git push -u origin main
```
If GitHub says the push was rejected (the repository already has a README), run this and push again:
```bash
git pull origin main --allow-unrelated-histories
git push -u origin main
```
If git says "Please tell me who you are":
```bash
git config --global user.name "Your Name"
git config --global user.email "you@example.com"
```
If git asks for a password: GitHub does not accept the account password. Sign in through VS Code or GitHub Desktop, or create a Personal Access Token (GitHub, Settings, Developer settings).

## C. Step 2: the other three
1. Accept the invitation (email or github.com/notifications).
2. Download the project and open a terminal where you want the folder:
```bash
git clone https://github.com/YOUR-USERNAME/REPO.git
cd REPO
git checkout -b pranto-doctor        # your own branch name from the table
```
3. Work only in your folder. When you finish a piece of work:
```bash
git status                           # only your folder should be listed
git add doctor/                      # your folder only (lab/ or admin/ for the others)
git commit -m "Doctor: fix availability page spacing"
git push -u origin pranto-doctor     # later only: git push
```
4. On GitHub press **Compare & pull request**, then **Create pull request**. Another member reads it and presses **Merge**.
5. After a merge, everybody updates:
```bash
git checkout main
git pull
git checkout pranto-doctor
git merge main
```
Raihan does the same with his branch `raihan-patient`.

## D. Live show (GitHub Pages)
Raihan, once: repository **Settings, Pages**, Source **Deploy from a branch**, Branch **main**, Folder **/ (root)**, Save.
After 1 to 2 minutes the link is `https://YOUR-USERNAME.github.io/REPO/`. It updates every time `main` changes.
Without GitHub: Live Server in VS Code (right-click `index.html`).

## E. Rules
1. Run `git pull` before you start work every day.
2. Small commits with a clear message: "Lab: add result table", not "update".
3. Do not rename or move files. Every page links to the others by file name.
4. Never push passwords, tokens or a real database password. `config/config.php` is already in `.gitignore`.
5. Test before you push: open your pages with Live Server, click every link and button, check the narrow width, press F12 and look for red errors.
6. A conflict is normal. Open the file, keep the right lines, delete the `<<<<<<<` and `>>>>>>>` lines, then `git add` and `git commit`. Ask the group if you are not sure.

## F. Problems
| Problem | Fix |
|---|---|
| The live link shows 404 | Check Settings, Pages (branch `main`, folder `/ (root)`). `index.html` must be in the root of the repository. |
| No design on the live link | File names are case sensitive on GitHub. `Patient.css` is not `patient.css`. |
| `git push` rejected | `git pull`, solve any conflict, push again. |
| A button shows an error page | Use Live Server or GitHub Pages, not a file from the zip preview. Check that `shared/js/demo-forms.js` is loaded at the bottom of the page. |

## G. Update: the queue and SMS reminder files
This update touches files of all four roles, because the queue links the doctor page, the patient pages and the waiting-room screen.
Easiest way (one commit by Raihan), if the first version is already on GitHub:
1. Unzip the new project somewhere else. Copy **all its contents** over your local `carenivo` folder and accept replacing files.
2. In the terminal, inside your local folder:
```bash
git checkout main
git pull
git status                           # shows the changed and new files
git add .
git commit -m "Add live queue (now serving) and SMS reminder screens"
git push
```
3. Pranto, Jannat and Irfan run `git pull` (on `main`, or `git checkout main`, `git pull`, then `git checkout their-branch`, `git merge main`).

If the first version is **not** on GitHub yet, use part B instead, with the new zip. Nothing else is needed.

Who should review which files after the pull:
| Member | Check these files |
|---|---|
| Raihan | `patient/html/patient-appointment.html`, `patient-dashboard.html`, `patient-profile.html`, `patient-book.html`, `patient/js/patient.js`, `shared/js/queue.js`, `shared/html/queue-screen.html`, `shared/html/register.html`, `shared/html/pages.html` |
| Pranto | `doctor/html/doctor-today.html` (queue card and the new Serial column), `doctor/css/doctor.css` (queue styles at the end) |
| Jannat | nothing changed in `lab/`, only read `docs/QUEUE-AND-SMS-PLAN.md` |
| Irfan | `admin/html/admin-messages.html` (new), `admin/html/admin-settings.html`, the new **Messages** link in the menu of all admin pages |

After the push, GitHub Pages rebuilds in 1 to 2 minutes. Open the live link, press Ctrl+F5 (the browser may keep old files), and follow "Live show in 3 minutes" in `README.md`.
