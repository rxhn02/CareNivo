# Run CareNivo on your Mac

## First installation

1. Install native XAMPP with PHP 8.2 or newer. Extract the ZIP. Find the folder named CareNivo that contains index.php and database/schema.sql.
2. In Finder press Command + Shift + G and open /Applications/XAMPP/xamppfiles/htdocs/. Copy CareNivo here. If an earlier copy already exists, keep it and name this new folder CareNivoV3. Keep the hidden .htaccess files with the project.
3. Open Applications → XAMPP → manager-osx → Manage Servers. Start Apache Web Server and MySQL Database.
4. At http://localhost/phpmyadmin/ choose Import at the server level. Choose the new folder's database/schema.sql and click Import once. It creates carenivo_v3 with 32 tables and eleven fictional accounts. Earlier carenivo and carenivo_v2 databases stay separate. The new database starts empty of previous visits. No data migration is performed.
5. Visit http://localhost/CareNivo/index.php or http://localhost/CareNivoV3/index.php if you used that name. Choose Sign in. For a nonstandard Apache port add it to localhost, for example localhost:8080.
6. For later runs, start Apache and MySQL and revisit the same URL. No repeat import is needed.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Patient · Rahim | patient@carenivo.test | Patient123! |
| Patient · Maya | patient2@carenivo.test | Patient2123! |
| Patient · Nabil | patient3@carenivo.test | Patient3123! |
| Patient · Farah | patient4@carenivo.test | Patient4123! |
| Doctor · General Medicine | doctor@carenivo.test | Doctor123! |
| Doctor · Dermatology | doctor2@carenivo.test | Doctor2123! |
| Doctor · Cardiology | doctor3@carenivo.test | Doctor3123! |
| Lab · Head technician | lab@carenivo.test | Lab123! |
| Lab · Second reviewer | review@carenivo.test | Review123! |
| Lab · Technician | lab2@carenivo.test | Lab2123! |
| Administrator | admin@carenivo.test | Admin123! |

Expand Demo accounts on the login page and choose Fill in for an email. Type its password above. Use the accounts in this table. Old names and credentials shown in the static mockups are examples only. There is one administrator, with no public admin signup.

## Add your own accounts

Use invented data. Before registering or inviting anyone, check the log folder permissions under Troubleshooting. This matters on a fresh Mac installation. Local codes are written to the server's storage/logs/mail.log file. The browser cannot open that private file.

- Patient — Choose Create a patient account on the homepage. Enter an unused email, adult date of birth, a phone starting with 01 and nine more digits, and matching passwords of at least ten characters. Agree to the terms and submit. Paste the latest code for the email and enter the password twice. Sign in.
- Doctor — As admin open Add staff. Choose Doctor and fill in the details, including a unique registration number, specialty, room and numeric fee. Create the invitation. Find that doctor and click Confirm registration. Sign out. From Sign in choose Use an invitation or verification code. Paste the latest invitation code and set a password twice. Sign in as the doctor. In Availability set working days and save weekly hours. A new doctor appears for booking only after activation, registration confirmation and setting working hours. Pick a date matching the new schedule.
- Lab — As admin choose Add staff and Lab technician. Enter a new name and email, create the invitation, sign out and activate using the latest code. All technicians work in the same classroom laboratory. The person who submits results cannot verify them. Someone other than the verifier releases them.
- Admin — Search Accounts or an individual role list. Select eligible accounts for a bulk action or open Account details to work with one. Use Restore or unlock to restore suspended users. Activity shows recorded actions. A new invitation or verification code replaces the previous code.

## One demonstration for four students

Use one Mac and one database. Sign out between roles or use separate browser profiles. Tabs in the same profile share the login.

1. Irfan opens Lab tests and creates a fictional test. Under Add parameter, type a made-up label and fictional normal and critical limits. Repeat for a second parameter. Test age bands use whole years, inclusive at each end. A specific sex is preferred over an all-sex rule, then the narrowest age band. If no rules exist, a technician can add manual result lines.
2. Raihan uses Find a doctor. Search for General Medicine. Select a date two or three days ahead, skipping Friday. The seeded schedule is 09:00–13:00 with a break at 11:00. Choose a time, enter a reason, consent and book. Open Appointments → Appointment details. The initial cancellation cutoff is two hours.
3. Pranto opens the visit. Enter a fictional multi-line prescription using Add medicine. Request the test you just created. Try attaching a fictional PDF or JPEG up to 2 MB. Schedule a follow-up with permission. Sign the visit. Use fictitious data throughout.
4. Jannat signs in as lab and records a sample. Enter values within the mock ranges and submit for verification. Sign out and sign in as review to verify. Sign in again as lab to release. If a simulated critical flag was triggered, record the simulated call before release. The doctor can acknowledge it.
5. Raihan opens My records. Search and select a prescription or released report, then Print. On macOS use the system print panel to save a PDF. In Who can see my records, remove access and confirm the doctor's access closes.
6. For the live queue, book a same-day visit while eligible or prepare one the previous day. Check in on its date. The doctor calls the next patient or undoes a call. Open Waiting room from the homepage or doctor dashboard. The board refreshes every five seconds and shows serial numbers without patient names. The queue changes by date. Only a signed-in doctor can call, undo or reset their own queue. Confirm Reset demo queue to put today's unfinished visits back in serial order. This preserves completed visits.

## Local account codes and reminders

For registration, invitations and resets, open storage/logs/mail.log in Finder. Use the last code for that address. Never publish this file. For a profile email change, enter the new email and current password, then confirm the code inside My profile. Codes are single-use. Requesting a new code replaces older ones. Public reset requests are rate limited.

For simulated SMS, enable reminders and the desired reminder times under My profile. From Terminal inside the project run these optional commands.

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/check.php
/Applications/XAMPP/xamppfiles/bin/php scripts/send_reminders.php
```

The worker processes reminders due at the time it runs. Inspect storage/logs/sms.log. Retry in the admin log requeues failed upcoming reminders. Run the worker again after fixing delivery. The app does not install a scheduler.

Delivery is local by default. External delivery requires separate configuration. CARENIVO_MAIL=php uses PHP mail with a configured server transport. The optional SMS adapter requires PHP cURL, CARENIVO_SMS_URL pointing to an HTTPS endpoint that accepts JSON fields to and message, and CARENIVO_SMS_TOKEN for bearer authentication. A 2xx response means the gateway accepted the request. Configure secrets privately in the process environment and use fictional data only. External delivery was not tested.

## Troubleshooting

- 404 → Check the project path. Avoid CareNivo/CareNivo/index.php unless you intentionally nested the folders.
- Database error → Check that the new database is carenivo_v3 and that PDO MySQL, mbstring and fileinfo are enabled. Defaults use 127.0.0.1, root, empty password. For different settings, copy config/config.example.php to config/config.php and edit only the copy. Keep it private.
- Already have a populated carenivo_v3 database → Back it up first. To keep it unchanged, use a different name in both CREATE DATABASE and USE in a private copy of the SQL file. Set the same name in config/config.php.
- Missing account codes → Make sure Apache can write to storage/logs. Grant write access only to that folder for the appropriate local account. Keep .htaccess enabled. Do not make the entire application writable.
- Old static pages → Start at index.php. The Apache shortcuts require mod_rewrite and support for .htaccess. phpMyAdmin, local logs and the PHP server should remain private to your computer.

### If Apache cannot create mail.log on Mac

In Terminal, change to the project directory and check which group your native XAMPP Apache uses.

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/CareNivo
grep '^Group ' /Applications/XAMPP/xamppfiles/etc/httpd.conf
```

If you renamed the folder, use its new name in the cd command. If the result is Group daemon, use the following commands on the newly extracted project. Adjust the folder name above if you renamed it. If the group is different, use that group in place of daemon.

```bash
sudo chgrp daemon storage/logs
sudo chmod 2770 storage/logs
```

Then request a new code. Open the log locally in Finder. The web server blocks direct browser requests to that folder.
