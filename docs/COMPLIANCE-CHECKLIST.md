# Trust and compliance checklist (status of the HTML stage)

How to use it: each line says what the project does today, what I suggest, and the status.
Status words: **OK** (already fine, nothing to do), **Added**, **Skipped** (with the reason), **Waiting** (the team decides; change the word when you decide).
Checked on the pages of this zip. Automated accessibility scan (axe, WCAG 2.1 A and AA) ran on all 64 pages.

## What the app does
Patient portal for a clinic. It collects name, email, phone, date of birth, optional gender, address and national ID, plus health data (allergies, blood group, emergency contact, prescriptions, reports). Booking is free; the fee is paid at the clinic. No online payment, no images, no ads, no analytics. The only outside service is Google Fonts (all pages). New: SMS reminders (needs the phone number and the patient's yes) and a live queue (serial numbers only).

## Items
| # | Item | What I found | Suggestion | Status |
|---|---|---|---|---|
| 1 | Privacy policy | `shared/html/privacy.html` exists (about 2 KB). It does not mention SMS reminders, the queue, or Google Fonts. | Add 4 to 5 sentences: what the phone number is used for, who sees what, how long data is kept, how to ask for deletion. | Waiting |
| 2 | Terms of service | `terms.html` exists. Nothing about SMS or missed appointments. | Add 2 lines: SMS reminders are a courtesy and can fail; the patient must still come on time. | Waiting |
| 3 | Refund policy | No online payment, the fee is paid at the clinic. | Skip until you take money online. | Waiting (advice: skip) |
| 4 | Cookie policy and consent banner | No cookies in the HTML stage (the demo queue uses browser storage only on the same computer). In PHP the session cookie is strictly necessary. | No banner now. Mention the session cookie in the privacy page. Add a banner only if you add analytics. | Waiting (advice: skip banner) |
| 5 | Form consents | Register has the terms box. Booking has the record-access consent. The SMS box at registration is **not ticked** by default. | Keep. | **Added** with the SMS feature (tell me if you want it removed) |
| 6 | Collect only needed data | National ID, address and gender are optional on the register page, but the page does not say why they are asked. | Remove national ID from registration, or keep it optional with a one-line reason. | Waiting (advice: remove) |
| 7 | Third-party audit | Google Fonts on every page: each visit sends the visitor's IP address to Google. No other SDK. | Download the Inter font and serve it from `shared/css`. Also makes the live show work without internet. | Waiting (advice: add) |
| 8 | No dark patterns | Nothing is pre-ticked except saved settings in My profile. No countdown or pressure texts. | None. | OK |
| 9 | No hidden fees | The fee is shown before booking ("Due at the clinic: 500 BDT"). | None. | OK |
| 10 | No fake reviews | There are no reviews or testimonials. | None. | OK |
| 11 | No unsupported claims | The home page says only doctors with a visit see the records. That is true only when PHP enforces it. | Keep the sentence, and do rules 7 to 12 of `backend-checklist.txt` in PHP. | OK for now |
| 12 | Alt text | No `<img>`. Icons are decorative inline SVG. Scan found no problem. | None. | OK |
| 13 | Colour contrast | Scan found 1 old spot: the grey "Version history" link on `patient-report.html`. My new queue labels had the same problem and are fixed. | Darken that grey in `patient.css` (one line). | Waiting (advice: fix) |
| 14 | Keyboard navigation | The scan passed. Pop-ups use the address `#id` and close with Esc. I did not do a full Tab-key walk of every page. | A short Tab-key test of the main flows, then fix what breaks. | Waiting |
| 15 | Business details | Home page footer has clinic address and hours; support email everywhere; phone on the Help page. | Enough for a student project. A real clinic adds its legal name and licence number. | Skipped (not a real business yet) |
| 16 | Age consent for kids | The register page asks date of birth but nothing happens for under 18. | In PHP: under 18 needs a guardian name and phone and the guardian's consent. | Waiting |
| 17 | Unsubscribe | No marketing messages. SMS reminders can be turned off in My profile. Emails are service emails only. | None. | OK |
| 18 | Licensed images | No images. | None. | OK |
| 19 | Data deletion | There is no way to ask for deletion or to download the data. | Add a "Delete my account" section in My profile (a request form now, real in PHP). Medical records may have to be kept for a period, so the text must say what is kept. | Waiting |
