# Lab technician pages (owner: Jannat)

Only Jannat changes files in this folder.

| Folder | Inside |
|---|---|
| `html/` | the 4 lab technician pages |
| `css/lab.css` | the design of these pages (a class name guide is at the top of the file) |
| `js/lab.js` | JavaScript of these pages (empty for now, put small helpers here) |

Later, in the PHP stage, this role gets `app/Controllers/LabController.php`, its own models and `app/Views/lab/`.

## Pages
- `lab-profile.html`
- `lab-reports.html`
- `lab-request.html`
- `lab-requests.html`

## Rules for this folder
1. File names start with `lab-`. Do not rename a file, other pages link to it by name.
2. Keep every form field name as it is. The names are listed in `docs/form-fields.txt` and become `$_POST` keys and MySQL columns.
3. Keep the hidden `csrf_token` field in every POST form.
4. Use only classes that exist in `css/lab.css`; add new classes at the end of that file.
5. Open the pages with Live Server, sign in is not needed in this stage. Check the page at a narrow width too (under 900px).
