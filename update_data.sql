-- ============================================================
-- ClassFlow data maintenance: dedupe faculty, complete timetable,
-- assign exam duties. Run against the LIVE classflow database.
-- ============================================================
USE classflow;

-- ---------- 1. Merge duplicate faculty accounts ----------
-- Vishwajeet (12,14,21,22) -> keep 12
UPDATE timetable SET faculty_id = 12 WHERE faculty_id IN (14,21,22);
UPDATE exam_duties SET faculty_id = 12 WHERE faculty_id IN (14,21,22);
-- Sharmila (15,17,18) -> keep 15
UPDATE timetable SET faculty_id = 15 WHERE faculty_id IN (17,18);
UPDATE exam_duties SET faculty_id = 15 WHERE faculty_id IN (17,18);
-- Shubham (19,20) -> keep 19
UPDATE timetable SET faculty_id = 19 WHERE faculty_id = 20;
UPDATE exam_duties SET faculty_id = 19 WHERE faculty_id = 20;
-- fix notification references
UPDATE notifications SET ref_id = 12 WHERE audience = 'faculty' AND ref_id IN (14,21,22);
UPDATE notifications SET ref_id = 15 WHERE audience = 'faculty' AND ref_id IN (17,18);
UPDATE notifications SET ref_id = 19 WHERE audience = 'faculty' AND ref_id = 20;
-- remove the duplicates
DELETE FROM users WHERE id IN (14,17,18,20,21,22);

-- expertise covering every subject each person teaches
UPDATE users SET expertise = '[10,13,14,15]' WHERE id = 12;  -- Vishwajeet: AI (theory+lab), DS (theory+lab)
UPDATE users SET expertise = '[11,20,21]' WHERE id = 15;   -- Sharmila: SE, Data Analytics (theory+lab)
UPDATE users SET expertise = '[16,17]' WHERE id = 19;       -- Shubham: OOP (lab+theory)

-- ---------- 2. Fix rooms: lab subjects go to Wi-Fi lab LAB1 ----------
UPDATE timetable SET classroom_id = 5 WHERE subject_id IN (13,14,16,20);
-- OOP theory in a lecture hall (was L101)
UPDATE timetable SET classroom_id = 2 WHERE id = 48;

-- ---------- 3. Complete MCA-A timetable (Thu + Fri) ----------
INSERT INTO timetable (batch_id, subject_id, faculty_id, classroom_id, day_of_week, start_time, end_time) VALUES
(1,10,12,1,4,'09:00:00','10:00:00'),  -- Thu 09:00 AI theory    Vishwajeet L101
(1,11,15,2,4,'10:00:00','11:00:00'),  -- Thu 10:00 SE          Sharmila  L102
(1,16,19,5,4,'11:15:00','12:15:00'),  -- Thu 11:15 OOP lab     Shubham   LAB1
(1,19,23,4,4,'12:15:00','13:15:00'),  -- Thu 12:15 Maths       Sujata    L201
(1,18,24,2,5,'09:00:00','10:00:00'),  -- Fri 09:00 German      Dhanshri  L102
(1,15,12,4,5,'10:00:00','11:00:00'),  -- Fri 10:00 DS theory   Vishwajeet L201
(1,21,15,1,5,'11:15:00','12:15:00'),  -- Fri 11:15 DA theory   Sharmila  L101
(1,17,19,2,5,'14:00:00','15:00:00');  -- Fri 14:00 OOP theory  Shubham   L102

-- ---------- 4. Full MCA-B timetable ----------
INSERT INTO timetable (batch_id, subject_id, faculty_id, classroom_id, day_of_week, start_time, end_time) VALUES
(2,17,19,2,1,'09:00:00','10:00:00'),  -- Mon 09:00 OOP theory  Shubham   L102
(2,10,12,4,1,'10:00:00','11:00:00'),  -- Mon 10:00 AI theory   Vishwajeet L201
(2,20,15,5,1,'12:15:00','13:15:00'),  -- Mon 12:15 DA lab      Sharmila  LAB1
(2,19,23,2,2,'09:00:00','10:00:00'),  -- Tue 09:00 Maths       Sujata    L102
(2,14,12,5,2,'10:00:00','11:00:00'),  -- Tue 10:00 DS lab      Vishwajeet LAB1
(2,16,19,5,2,'11:15:00','12:15:00'),  -- Tue 11:15 OOP lab     Shubham   LAB1
(2,11,15,2,3,'09:00:00','10:00:00'),  -- Wed 09:00 SE          Sharmila  L102
(2,18,24,4,3,'10:00:00','11:00:00'),  -- Wed 10:00 German      Dhanshri  L201
(2,10,12,4,3,'11:15:00','12:15:00'),  -- Wed 11:15 AI theory   Vishwajeet L201
(2,17,19,4,4,'09:00:00','10:00:00'),  -- Thu 09:00 OOP theory  Shubham   L201
(2,18,24,4,4,'10:00:00','11:00:00'),  -- Thu 10:00 German      Dhanshri  L201
(2,10,12,1,4,'11:15:00','12:15:00'),  -- Thu 11:15 AI theory   Vishwajeet L101
(2,19,23,1,5,'09:00:00','10:00:00'),  -- Fri 09:00 Maths       Sujata    L101
(2,16,19,5,5,'10:00:00','11:00:00'),  -- Fri 10:00 OOP lab     Shubham   LAB1
(2,15,12,4,5,'14:00:00','15:00:00');  -- Fri 14:00 DS theory   Vishwajeet L201

-- ---------- 5. Exam duties for every faculty member (next week) ----------
-- Sharmila: extend existing Monday duty so it clashes with her 11:15 lecture
UPDATE exam_duties SET start_time='09:00:00', end_time='12:30:00', exam_name='MCA Sem Exam Supervision', venue='A Wing'
WHERE faculty_id = 15 AND duty_date = '2026-12-14';
-- Vishwajeet: Monday duty clashes with Mon 09:00 AI theory (already inserted)
UPDATE exam_duties SET exam_name='MCA Sem Exam Supervision', venue='A Wing'
WHERE faculty_id = 12 AND duty_date = '2026-12-14';
-- Shubham: Wednesday duty clashes with Wed 10:00 OOP theory
INSERT INTO exam_duties (faculty_id, duty_date, start_time, end_time, exam_name, venue) VALUES
(19,'2026-12-16','09:30:00','12:30:00','MCA Sem Exam Supervision','B Wing');
-- Dhanshri: Thursday duty clashes with MCA-B Thu 10:00 German
INSERT INTO exam_duties (faculty_id, duty_date, start_time, end_time, exam_name, venue) VALUES
(24,'2026-12-17','09:00:00','11:00:00','MCA Sem Exam Supervision','B Wing');
-- Sujata: Friday duty clashes with MCA-B Fri 09:00 Maths
INSERT INTO exam_duties (faculty_id, duty_date, start_time, end_time, exam_name, venue) VALUES
(23,'2026-12-18','09:00:00','11:00:00','MCA Lab Evaluation','Computer Lab 3');

-- ---------- 6. Notifications ----------
INSERT INTO notifications (audience, ref_id, title, message, link) VALUES
('faculty',15,'Exam duty assigned','You are on supervision duty for "MCA Sem Exam Supervision" on 2026-12-14 (09:00-12:30) at A Wing.','faculty/duties.php'),
('faculty',12,'Exam duty assigned','You are on supervision duty for "MCA Sem Exam Supervision" on 2026-12-14 (09:00-11:00) at A Wing.','faculty/duties.php'),
('faculty',19,'Exam duty assigned','You are on supervision duty for "MCA Sem Exam Supervision" on 2026-12-16 (09:30-12:30) at B Wing.','faculty/duties.php'),
('faculty',24,'Exam duty assigned','You are on supervision duty for "MCA Sem Exam Supervision" on 2026-12-17 (09:00-11:00) at B Wing.','faculty/duties.php'),
('faculty',23,'Exam duty assigned','You are on supervision duty for "MCA Lab Evaluation" on 2026-12-18 (09:00-11:00) at Computer Lab 3.','faculty/duties.php'),
('batch',1,'Timetable completed','Your weekly timetable now covers Monday to Friday, including new Thursday and Friday lectures.','student/timetable.php'),
('batch',2,'Timetable published','Your MCA-B weekly timetable is now live. Check room numbers and Wi-Fi labs.','student/timetable.php');
