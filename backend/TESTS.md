# CareNivo V3 desktop test report

The tests ran on Linux with Apache 2.4, PHP 8.4, MariaDB 11.8 and desktop Chromium. The browser used the real PHP pages and database on localhost. Each scenario used a temporary database imported from the supplied schema with an isolated database name. Test accounts created during testing and log files are excluded. The initial 11 classroom accounts are in the SQL file.

## Changes and verification

| Area | Issue addressed and result |
|---|---|
| Frontend | The original 77 HTML, CSS and JavaScript files are unchanged. Apache routes their URLs to PHP. Some screens are grouped. A link with no real record selected opens a list so the user can select a visit, report or account. |
| Authentication | Signed in using all four patient, three doctor, three laboratory and one administrator accounts. Used the email-fill buttons. Registered a new patient, activated it, changed an email, reset a password and signed back in. Failed sign-in, suspension and restoration behaved as expected. |
| New staff | Admin invited a new doctor and lab technician. Both activated and signed in. The doctor appeared in search after registration confirmation and publishing hours. A duplicate doctor registration was rejected without leaving a user behind. |
| Scheduling | The old slot comparison only checked start times. V3 stores appointment lengths. A 09:00–09:30 visit prevented a 09:15 visit with another doctor. 09:30 was available. A second patient could book another doctor at 09:00. Tested specialty filter, booking, rescheduling, cancellation, one-day and full-week hours, breaks and time off. |
| Patient | Tested profile updates, health card display, hiding and copying, read notifications, allergy add/remove, file upload and byte-for-byte PDF download, appointment detail, records and revocation. Another patient could not open the first patient's appointment or report. |
| Doctor | Tested search, saving and reloading drafts, allergy conflict rejection, multiple medicines, lab orders, attachment, follow-up, visit completion and critical result acknowledgement. An unrelated doctor could not open the visit. |
| Queue | Used two prepared same-day appointments. Two different patients checked in. Their doctor called both, undid one call and reset the unfinished queue. A public guest could view serials without controls or patient names. Only the signed-in doctor controls their own board. |
| Lab | Tested a separate internal note across accounts, sample rejection, replacement, multiple results, draft restore, reference rules, critical call requirement, verification, release, correction and logged head-technician exception. The result author could not verify and the verifier could not release. Internal lab notes stayed out of patient records. |
| Reports | Unreleased values stayed hidden. The patient opened released values after signing back in. Checked record print views, PDF generation and the report Print button's call to the browser print function. |
| Admin | Tested invitation, extension, resend, registration confirmation, bulk suspension, restoration, reset request, settings, activity search, catalog editing, adding parameters and retry of a simulated failed reminder. |
| Installation | All 29 packaged PHP files passed syntax checks. The schema created 32 tables. Direct browser access to local configuration, schema and mail logs returned HTTP 403. |

## Additional controls checked

- Saved health details and reminder preferences separately, restored record sharing, changed a password and signed in again. Saved doctor and laboratory profile changes.
- Removed extra medicine and lab result lines, confirmed a fictional allergy override, issued a prescription revision and rejected a duplicate open test order.
- Submitted an outdated lab form after the original sample was rejected and replaced. The submission was blocked and no incorrect result rows were written.
- Deactivated and reactivated a test, removed a catalog parameter, searched admin activity and filtered account details. Admin sent a new patient verification code. The old code failed and the new one worked.
- The reminder worker wrote two due reminders to the local SMS log with delivery enabled and cancelled an opted-out reminder in a separate test.

## Repeat on your computer

Follow XAMPP.md. Use a separate browser profile per signed-in role or sign out between roles. Run tests/check.php from Terminal as described there to check database connectivity and required extensions. The installation checker is read-only. The separate browser tests used temporary data.

## Limits

This is a local coursework demo. The seeded accounts and reference values are fictional. Do not enter real medical data or publish the running app with demo credentials. The tests cover the scenarios above. A successful page load does not establish that every possible button state or input combination works. Native macOS XAMPP, other browsers, mobile devices, physical printers, external email or SMS gateways and simultaneous heavy use were outside this test.
