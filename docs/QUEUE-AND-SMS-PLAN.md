# Live queue and SMS reminders: what works now, and the PHP plan

## 1. What works in the HTML stage (demo)
| Feature | Where to see it | How it works now |
|---|---|---|
| "Now serving" counter | `doctor/html/doctor-today.html` (the doctor presses **Call next patient**), `patient/html/patient-appointment.html`, `patient/html/patient-dashboard.html`, `shared/html/queue-screen.html` | `shared/js/queue.js` keeps the current serial in the browser (localStorage). Every other open tab of the same site changes at once. |
| Serial, patients before you, estimated wait | patient appointment page | serial 7, now serving 4: 2 patients before you, about 45 minutes (3 x 15 minutes). |
| SMS reminders, 1 day and 1 hour before | `patient-profile.html` (settings), `patient-appointment.html` (when each was sent, the text), `register.html` (optional box, not ticked), `admin-messages.html` (log), `admin-settings.html` (the two times) | Screens only. A web page cannot send an SMS. |

Limits you must tell the teacher: the demo queue moves only between tabs of the **same browser on the same computer**. Two phones will not see each other, and no SMS is sent. Both need a server, which is the PHP stage.

## 2. PHP stage: live queue
Tables:
```sql
CREATE TABLE queue_entries (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id      INT UNSIGNED NOT NULL,
  queue_date     DATE NOT NULL,
  serial_no      SMALLINT UNSIGNED NOT NULL,
  appointment_id INT UNSIGNED NULL,          -- NULL for a walk-in
  patient_id     INT UNSIGNED NULL,
  walk_in_name   VARCHAR(100) NULL,
  status         ENUM('waiting','called','done','skipped') NOT NULL DEFAULT 'waiting',
  checked_in_at  DATETIME NOT NULL,
  called_at      DATETIME NULL,
  UNIQUE KEY uq_serial (doctor_id, queue_date, serial_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```
Pages and routes:
1. Check-in (front desk or doctor): inside a transaction take `MAX(serial_no)+1` with `FOR UPDATE`, insert the row.
2. **Call next** (doctor): set the current `called` row to `done`, then the lowest `waiting` serial to `called`. POST form with CSRF token, role check.
3. `GET queue_state.php?doctor_id=2` returns `{"now":4,"mine":7,"ahead":2,"updated":"..."}` for the signed-in patient. No names.
4. In `queue.js` only `load()` (becomes `fetch`, repeated every 5 seconds) and `save()` (becomes the form POST) change.

Real time without extra software: asking every 5 seconds is enough for one clinic and works on XAMPP. WebSockets would need another server, so do not use them for this project.

## 3. PHP stage: SMS reminders
Tables and columns:
```sql
ALTER TABLE users ADD sms_reminders TINYINT(1) NOT NULL DEFAULT 0,
                  ADD remind_1day   TINYINT(1) NOT NULL DEFAULT 1,
                  ADD remind_1hour  TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE sms_reminders (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  appointment_id   INT UNSIGNED NOT NULL,
  reminder_type    ENUM('first','second') NOT NULL,      -- 1 day, 1 hour (hours come from Settings)
  send_at          DATETIME NOT NULL,
  status           ENUM('scheduled','sending','sent','failed','cancelled') NOT NULL DEFAULT 'scheduled',
  attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  provider_msg_id  VARCHAR(64) NULL,
  error            VARCHAR(200) NULL,
  sent_at          DATETIME NULL,
  UNIQUE KEY uq_once (appointment_id, reminder_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```
Steps:
1. When a visit is booked or moved: insert (or replace) the two rows with `send_at = start - 24h` and `start - 1h`. If `send_at` is already in the past, do not insert it (a visit booked 5 hours ahead gets only the 1-hour reminder).
2. When a visit is cancelled: set its pending rows to `cancelled`.
3. A small script `cron/send_reminders.php` runs every 5 minutes. On XAMPP for Windows use Task Scheduler:
   `C:\xampp\php\php.exe C:\xampp\htdocs\carenivo\cron\send_reminders.php`
4. The script takes due rows (`status='scheduled' AND send_at <= NOW()`, visit still scheduled, patient still opted in). It claims each row with `UPDATE ... SET status='sending' WHERE id=? AND status='scheduled'` and continues only when `rowCount() == 1`. That stops two runs from sending the same SMS. Then it sends, and saves `sent` or `failed` with the error. Failed rows are tried again, up to 3 times.
5. Put the sending code behind one class, for example `app/Services/SmsGateway.php`, with two versions: `LogSmsGateway` (writes the SMS into a file or table, no cost, good for the viva) and `HttpSmsGateway` (calls the provider). Switch by one line in `config/config.php`.

Text of the messages (plain English letters, under 160 characters, so one SMS):
- `CareNivo: Reminder. Appointment with Dr. Nusrat Jahan on Sun 1 Nov at 10:30, Room 204. To change it, sign in to CareNivo.`
- `CareNivo: Your appointment with Dr. Nusrat Jahan is at 10:30 today (in 1 hour), Room 204. Please arrive 10 minutes early.`

Things to check before you choose a provider (I have not tested any provider; prices and rules change):
- price per SMS and whether the provider has an HTTP API, delivery reports and a test balance;
- the sender name (masking) rules for Bangladesh numbers;
- one real test to your own phone before the demo;
- the cost: every reminder is a paid SMS, 2 per visit.

## 4. Safety and privacy
- Reminders only after the patient says yes (the box is not ticked at registration). The patient can turn them off in My profile.
- The text never has a reason for the visit or a diagnosis. A phone screen can be read by anyone.
- The waiting-room screen and the patient pages get serial numbers only, never names.
- The API key of the SMS provider stays in `config/config.php`, which is in `.gitignore`.
- Add the SMS use of the phone number to the privacy page.
