-- CareNivo database for MySQL 8 / XAMPP MariaDB 10.4+
CREATE DATABASE IF NOT EXISTS carenivo_v3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE carenivo_v3;
-- Import into a new/empty database. This file intentionally does not drop existing tables or data.

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, role ENUM('patient','doctor','lab','admin') NOT NULL,
 full_name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 phone VARCHAR(30) NULL, status ENUM('active','pending','suspended','inactive') NOT NULL DEFAULT 'active',
 email_verified TINYINT(1) NOT NULL DEFAULT 0, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 locked_until DATETIME NULL, last_login DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP, INDEX idx_role_status(role,status)
) ENGINE=InnoDB;
CREATE TABLE patients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE,
 date_of_birth DATE NULL, gender ENUM('male','female','other') NULL, address VARCHAR(255) NULL,
 national_id VARCHAR(40) NULL, blood_group VARCHAR(5) NULL, emergency_contact VARCHAR(120) NULL,
 emergency_phone VARCHAR(30) NULL, health_card_no VARCHAR(30) UNIQUE NULL,
 sms_reminders TINYINT(1) NOT NULL DEFAULT 0, remind_1day TINYINT(1) NOT NULL DEFAULT 1,
 remind_1hour TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE doctors (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL UNIQUE,
 specialty VARCHAR(100) NOT NULL, qualification VARCHAR(160) NULL, registration_number VARCHAR(80) NULL,
 registration_verified TINYINT(1) NOT NULL DEFAULT 0, chamber VARCHAR(160) NULL, room VARCHAR(40) NULL,
 fee_bdt DECIMAL(10,2) NOT NULL DEFAULT 0, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE laboratories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,address VARCHAR(255) NULL,phone VARCHAR(30) NULL,status ENUM('active','inactive') DEFAULT 'active') ENGINE=InnoDB;
CREATE TABLE laboratory_staff (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL UNIQUE,laboratory_id INT UNSIGNED NULL,head_technician TINYINT(1) NOT NULL DEFAULT 0,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(laboratory_id) REFERENCES laboratories(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE settings (
 id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1, slot_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
 cancel_hours SMALLINT UNSIGNED NOT NULL DEFAULT 2, access_days SMALLINT UNSIGNED NOT NULL DEFAULT 90,
 session_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15, invite_hours SMALLINT UNSIGNED NOT NULL DEFAULT 48,
 reminder_first_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24, reminder_second_hours SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 queue_avg_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15, support_email VARCHAR(190) NOT NULL DEFAULT 'support@carenivo.test',
 updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT INTO settings(id) VALUES(1);
CREATE TABLE doctor_weekly_hours (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, doctor_id INT UNSIGNED NOT NULL,
 weekday TINYINT UNSIGNED NOT NULL, is_working TINYINT(1) NOT NULL DEFAULT 0,
 start_time TIME NULL,end_time TIME NULL,break_start TIME NULL,break_end TIME NULL,slot_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
 UNIQUE KEY uq_doctor_weekday(doctor_id,weekday),FOREIGN KEY(doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE doctor_days_off (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,doctor_id INT UNSIGNED NOT NULL,date_from DATE NOT NULL,date_to DATE NOT NULL,reason VARCHAR(255) NULL,
 FOREIGN KEY(doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE appointments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,doctor_id INT UNSIGNED NOT NULL,
 appointment_date DATE NOT NULL,appointment_time TIME NOT NULL,reason TEXT NULL,
 status ENUM('scheduled','completed','cancelled','needs_reschedule','no_show') NOT NULL DEFAULT 'scheduled',
 visit_type VARCHAR(40) NULL,fee_bdt DECIMAL(10,2) NOT NULL DEFAULT 0,
 access_days_at_consent SMALLINT UNSIGNED NOT NULL DEFAULT 90,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 revoked TINYINT DEFAULT 0, active_slot TIME GENERATED ALWAYS AS (IF(status IN ("cancelled","needs_reschedule"),NULL,appointment_time)) STORED,
 UNIQUE KEY uq_patient_slot(patient_id,appointment_date,active_slot), UNIQUE KEY uq_doctor_slot(doctor_id,appointment_date,active_slot),INDEX idx_patient_date(patient_id,appointment_date),
 FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;
CREATE TABLE patient_consents (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,appointment_id INT UNSIGNED NOT NULL,
 consent_type VARCHAR(40) NOT NULL,wording TEXT NOT NULL,access_days SMALLINT UNSIGNED NULL,accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;
CREATE TABLE visit_notes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,appointment_id INT UNSIGNED NOT NULL,doctor_id INT UNSIGNED NOT NULL,
 complaint TEXT NULL,diagnosis TEXT NULL,findings TEXT NULL,plan TEXT NULL,follow_up VARCHAR(80) NULL,outcome VARCHAR(80) NULL,
 draft TINYINT(1) NOT NULL DEFAULT 0,version SMALLINT UNSIGNED NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(appointment_id) REFERENCES appointments(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB;
CREATE TABLE record_access (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,doctor_id INT UNSIGNED NOT NULL,
 accessed_by INT UNSIGNED NOT NULL,record_type VARCHAR(60) NOT NULL,record_id INT UNSIGNED NULL,accessed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id),FOREIGN KEY(accessed_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE allergens (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL UNIQUE,allergen_group VARCHAR(80) NULL) ENGINE=InnoDB;
INSERT INTO allergens(name,allergen_group) VALUES ('Penicillin','penicillin'),('Sulfa drugs','sulfa'),('Aspirin','salicylate'),('Latex','contact'),('Peanuts','food'),('Egg','food'),('Iodine contrast','contrast');
CREATE TABLE patient_allergies (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,allergen_id INT UNSIGNED NOT NULL,
 reaction VARCHAR(255) NULL,severity ENUM('mild','moderate','severe') NOT NULL DEFAULT 'moderate',is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_patient_allergen(patient_id,allergen_id),FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(allergen_id) REFERENCES allergens(id)
) ENGINE=InnoDB;
CREATE TABLE medicines (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL UNIQUE,medicine_group VARCHAR(80) NULL) ENGINE=InnoDB;
INSERT INTO medicines(name,medicine_group) VALUES ('Amoxicillin','penicillin'),('Penicillin V','penicillin'),('Cotrimoxazole','sulfa'),('Aspirin','salicylate'),('Paracetamol','analgesic');
CREATE TABLE prescriptions (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,doctor_id INT UNSIGNED NOT NULL,appointment_id INT UNSIGNED NULL,
 title VARCHAR(160) NULL,explanation TEXT NULL,instructions TEXT NULL,prescription_date DATE NOT NULL,version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 locked TINYINT(1) NOT NULL DEFAULT 1,change_reason VARCHAR(255) NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id),FOREIGN KEY(appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;
CREATE TABLE prescription_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,prescription_id INT UNSIGNED NOT NULL,medicine_id INT UNSIGNED NULL,medicine_name VARCHAR(150) NOT NULL,
 dose VARCHAR(100) NULL,frequency VARCHAR(100) NULL,duration VARCHAR(100) NULL,FOREIGN KEY(prescription_id) REFERENCES prescriptions(id),FOREIGN KEY(medicine_id) REFERENCES medicines(id)
) ENGINE=InnoDB;
CREATE TABLE lab_tests (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,test_name VARCHAR(150) NOT NULL UNIQUE,sample VARCHAR(80) NULL,is_active TINYINT(1) DEFAULT 1) ENGINE=InnoDB;
CREATE TABLE test_parameters (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,test_id INT UNSIGNED NOT NULL,parameter_name VARCHAR(120) NOT NULL,sex ENUM('all','male','female','other') NOT NULL DEFAULT 'all',
 unit VARCHAR(40) NULL,normal_from DECIMAL(10,3) NULL,normal_to DECIMAL(10,3) NULL,critical_below DECIMAL(10,3) NULL,critical_above DECIMAL(10,3) NULL,
 FOREIGN KEY(test_id) REFERENCES lab_tests(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE lab_requests (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,patient_id INT UNSIGNED NOT NULL,doctor_id INT UNSIGNED NOT NULL,test_id INT UNSIGNED NOT NULL,
 laboratory_id INT UNSIGNED NULL,appointment_id INT UNSIGNED NULL,status ENUM('requested','sample_taken','processing','verified','released','cancelled') NOT NULL DEFAULT 'requested',
 priority ENUM('normal','urgent') NOT NULL DEFAULT 'normal',note TEXT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id),FOREIGN KEY(test_id) REFERENCES lab_tests(id),FOREIGN KEY(laboratory_id) REFERENCES laboratories(id),FOREIGN KEY(appointment_id) REFERENCES appointments(id)
) ENGINE=InnoDB;
CREATE TABLE lab_reports (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,request_id INT UNSIGNED NOT NULL,version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 status ENUM('draft','processing','verified','released') NOT NULL DEFAULT 'draft',report_title VARCHAR(160) NULL,notes TEXT NULL,
 received_from VARCHAR(120) NULL,sample_id VARCHAR(80) NULL,taken_by INT UNSIGNED NULL,taken_at DATETIME NULL,
 verified_by INT UNSIGNED NULL,verified_at DATETIME NULL,released_by INT UNSIGNED NULL,released_at DATETIME NULL,
 ack_at DATETIME, ack_by INT, doctor_informed_id INT UNSIGNED NULL,time_informed DATETIME NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_request_version(request_id,version),FOREIGN KEY(request_id) REFERENCES lab_requests(id),FOREIGN KEY(taken_by) REFERENCES users(id),FOREIGN KEY(verified_by) REFERENCES users(id),FOREIGN KEY(released_by) REFERENCES users(id)
) ENGINE=InnoDB;
CREATE TABLE lab_results (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,report_id INT UNSIGNED NOT NULL,parameter_name VARCHAR(120) NOT NULL,result_value VARCHAR(100) NOT NULL,unit VARCHAR(40) NULL,flag ENUM('normal','low','high','critical') NOT NULL DEFAULT 'normal',
 FOREIGN KEY(report_id) REFERENCES lab_reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE report_versions (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,report_id INT UNSIGNED NOT NULL,version SMALLINT UNSIGNED NOT NULL,reason VARCHAR(255) NOT NULL,created_by INT UNSIGNED NOT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(report_id) REFERENCES lab_reports(id),FOREIGN KEY(created_by) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE notifications (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,title VARCHAR(160) NOT NULL,message TEXT NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,INDEX idx_user_read(user_id,is_read)) ENGINE=InnoDB;
CREATE TABLE admin_activity (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NULL,action_type VARCHAR(80) NOT NULL,description VARCHAR(255) NULL,ip_address VARCHAR(45) NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE login_attempts (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL,ip_address VARCHAR(45) NULL,attempted_at DATETIME NOT NULL,success TINYINT(1) NOT NULL DEFAULT 0,INDEX idx_login_email_ip(email,ip_address,attempted_at)) ENGINE=InnoDB;
CREATE TABLE password_tokens (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,purpose VARCHAR(20), token_hash CHAR(64) NOT NULL UNIQUE,expires_at DATETIME NOT NULL,used_at DATETIME NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE queue_entries (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,doctor_id INT UNSIGNED NOT NULL,queue_date DATE NOT NULL,serial_no SMALLINT UNSIGNED NOT NULL,
 appointment_id INT UNSIGNED NULL,patient_id INT UNSIGNED NULL,walk_in_name VARCHAR(100) NULL,status ENUM('waiting','called','done','skipped') NOT NULL DEFAULT 'waiting',
 checked_in_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,called_at DATETIME NULL,UNIQUE KEY uq_queue_serial(doctor_id,queue_date,serial_no),
 FOREIGN KEY(doctor_id) REFERENCES doctors(id),FOREIGN KEY(appointment_id) REFERENCES appointments(id),FOREIGN KEY(patient_id) REFERENCES patients(id)
) ENGINE=InnoDB;
CREATE TABLE sms_reminders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,appointment_id INT UNSIGNED NOT NULL,reminder_type ENUM('first','second') NOT NULL,send_at DATETIME NOT NULL,
 status ENUM('scheduled','sending','sent','failed','cancelled') NOT NULL DEFAULT 'scheduled',attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 provider_msg_id VARCHAR(64) NULL,error VARCHAR(200) NULL,sent_at DATETIME NULL,UNIQUE KEY uq_sms_once(appointment_id,reminder_type),
 FOREIGN KEY(appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO lab_tests(test_name,sample) VALUES ('Complete Blood Count','Blood'),('Fasting Blood Glucose','Blood'),('Serum Creatinine','Blood'),('Lipid Profile','Blood'),('Urine R/E','Urine');
CREATE TABLE documents(id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,patient_id INT UNSIGNED NOT NULL, title VARCHAR(100), mime VARCHAR(50), contents MEDIUMBLOB, FOREIGN KEY(patient_id) REFERENCES patients(id)) ENGINE=InnoDB;
CREATE TABLE drafts(user_id INT UNSIGNED, item VARCHAR(70), body TEXT, PRIMARY KEY(user_id,item)) ENGINE=InnoDB;

-- Fictional accounts for local classroom use only.
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(1,'admin','CareNivo Administrator','admin@carenivo.test','$2y$10$BX9pj/SQaJSksiwrBqVml.NoL70Y8oV/ikxVEZABrw0ZcrOwRxcXi','01700000001',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(2,'doctor','Dr. Nusrat Jahan','doctor@carenivo.test','$2y$10$TNYlZt1tBE8VqJZ1iOMpWOMpMXW/fCG1wcq.MDp/ovpRv8SJIJULO','01700000002',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(3,'lab','Jannat Lab Technician','lab@carenivo.test','$2y$10$FZC9xlBZMKUwo/sG5c/Fr.MgC96ny16fpO5fQgYKiup6cgEySnjG.','01700000003',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(4,'lab','Second reviewer','review@carenivo.test','$2y$10$sOnDx7IyQTRwWADg.sFtzuvSI6XGDjW830kJd2eiEzBQ8RhLX6Sea','01700000005',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(5,'patient','Rahim Uddin','patient@carenivo.test','$2y$10$4m0xmbp2NKfB8/6KnfRZK.C8Ay2y6XdVhtOV69hS5heSJNfqjhVJa','01700000004',1);
INSERT INTO doctors(id,user_id,specialty,qualification,registration_number,registration_verified,chamber,room,fee_bdt)
VALUES(1,2,'General Medicine','MBBS, FCPS','BMDC-DEMO-001',1,'CareNivo Clinic','204',500);
INSERT INTO laboratory_staff(user_id,head_technician) VALUES(3,1),(4,0);
INSERT INTO patients(user_id,date_of_birth,gender,address,health_card_no) VALUES(5,'1998-04-15','male','Dhaka','CN-DEMO-0001');
INSERT INTO doctor_weekly_hours(doctor_id,weekday,is_working,start_time,end_time,break_start,break_end,slot_minutes)
SELECT 1,w,1,'09:00','13:00','11:00','11:15',15 FROM
(SELECT 0 AS w UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 6) AS weekdays;

-- Extra fields for the desktop portal. Import into a fresh database.
ALTER TABLE test_parameters ADD min_age SMALLINT DEFAULT 0, ADD max_age SMALLINT DEFAULT 150;
ALTER TABLE lab_results ADD reference_text VARCHAR(100);
ALTER TABLE lab_reports ADD rejected_reason VARCHAR(200);
ALTER TABLE documents ADD report_date DATE, ADD report_type VARCHAR(70), ADD received_from VARCHAR(120), ADD notes TEXT, ADD uploaded_by INT UNSIGNED;
ALTER TABLE users ADD pending_email VARCHAR(190);
ALTER TABLE appointments ADD booked_by INT UNSIGNED;
CREATE TABLE queue_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,doctor_id INT UNSIGNED, queue_day DATE,
 previous_entry INT UNSIGNED, next_entry INT UNSIGNED, undone TINYINT DEFAULT 0
) ENGINE=InnoDB;

-- Classroom edition 3. All technicians belong to a single clinic lab.
ALTER TABLE doctors ADD CONSTRAINT uq_registration UNIQUE (registration_number);
ALTER TABLE lab_requests ADD lab_note VARCHAR(1000), ADD lab_note_by INT UNSIGNED;
ALTER TABLE appointments ADD duration_minutes SMALLINT NOT NULL DEFAULT 15;
ALTER TABLE users ADD session_version INT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(6,'patient','Maya Akter','patient2@carenivo.test','$2y$12$bEHe565cAyB2ysTCnhPpcOYFh5zfFWFgZfQRKRMnz.saj4ZEZKyKW','01700000006',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(7,'patient','Nabil Khan','patient3@carenivo.test','$2y$12$ycoO3Hn.xRYfdujsRGOMtubfO8b2UCpSHVHgWi8hNYCvuO/EhvPtS','01700000007',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(8,'patient','Farah Ahmed','patient4@carenivo.test','$2y$12$dh49mQqesCEZj8T.xQq6k.LV6ibVfeSJxzixq8BCWACcT1BUOYz3i','01700000008',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(9,'doctor','Dr. Zoya Islam','doctor2@carenivo.test','$2y$12$Pk66oHYXKC5U7p1EpoP7u.H9bqlzMEIMfeajaJyki0gcvqlItgPXa','01700000009',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(10,'doctor','Dr. Adil Hasan','doctor3@carenivo.test','$2y$12$P.5LmhyV9RRFRcdvIJoOger4GXFW0E7A1Rpe7NWxOTxB25qHuP3BW','01700000010',1);
INSERT INTO users(id,role,full_name,email,password_hash,phone,email_verified) VALUES(11,'lab','Samia Lab Technician','lab2@carenivo.test','$2y$12$IoaAdK48fgDuwROxf3kACO0iB18wk5E449U5x2wlnTZ3JIwzabdsO','01700000011',1);
INSERT INTO patients(user_id,date_of_birth,gender,address,health_card_no) VALUES
(6,'1999-02-10','female','Dhaka','CN-DEMO-0002'),(7,'1995-12-01','male','Khulna','CN-DEMO-0003'),(8,'2001-04-12','female','Sylhet','CN-DEMO-0004');
INSERT INTO doctors(id,user_id,specialty,qualification,registration_number,registration_verified,chamber,room,fee_bdt) VALUES
(2,9,'Dermatology','MBBS','BMDC-DEMO-002',1,'CareNivo Clinic','205',600),
(3,10,'Cardiology','MBBS','BMDC-DEMO-003',1,'CareNivo Clinic','206',700);
INSERT INTO laboratory_staff(user_id,head_technician) VALUES(11,0);
INSERT INTO doctor_weekly_hours(doctor_id,weekday,is_working,start_time,end_time,break_start,break_end,slot_minutes)
SELECT d.id,h.weekday,1,h.start_time,h.end_time,h.break_start,h.break_end,IF(d.id=2,30,15)
FROM doctors d CROSS JOIN doctor_weekly_hours h WHERE d.id IN (2,3) AND h.doctor_id=1;
