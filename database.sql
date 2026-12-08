-- ============================================================
-- ClassFlow - Intelligent Campus Lecture Continuity System
-- MySQL schema + realistic MCA demo data
-- Import via phpMyAdmin or: mysql -u root < database.sql
-- ============================================================

-- ---------- Departments ----------
CREATE TABLE departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(10) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- Subjects ----------
CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  department_id INT NOT NULL,
  semester TINYINT NOT NULL,
  is_lab TINYINT NOT NULL DEFAULT 0,
  needs_wifi TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Batches (student groups) ----------
CREATE TABLE batches (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  department_id INT NOT NULL,
  semester TINYINT NOT NULL,
  size INT NOT NULL DEFAULT 60,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Users (admin / faculty / student) ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','faculty','student') NOT NULL,
  department_id INT NULL,
  batch_id INT NULL,
  designation VARCHAR(80) NULL,
  expertise TEXT NULL,               -- JSON array of subject ids (faculty)
  is_active TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Classrooms ----------
CREATE TABLE classrooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_no VARCHAR(20) NOT NULL UNIQUE,
  type ENUM('Lecture','Lab') NOT NULL DEFAULT 'Lecture',
  capacity INT NOT NULL DEFAULT 60,
  has_wifi TINYINT NOT NULL DEFAULT 0,
  equipment VARCHAR(255) NULL,
  is_available TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ---------- Examination supervision duties ----------
CREATE TABLE exam_duties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  duty_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  exam_name VARCHAR(150) NOT NULL,
  venue VARCHAR(80) NOT NULL,
  status ENUM('active','completed') NOT NULL DEFAULT 'active',
  FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Weekly timetable ----------
CREATE TABLE timetable (
  id INT AUTO_INCREMENT PRIMARY KEY,
  batch_id INT NOT NULL,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  classroom_id INT NOT NULL,
  day_of_week TINYINT NOT NULL,      -- 1=Mon .. 5=Fri
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  status ENUM('active','cancelled','rescheduled','completed') NOT NULL DEFAULT 'active',
  note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Lecture changes / recovery tracking ----------
CREATE TABLE lecture_changes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  timetable_id INT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  suggestions JSON NULL,              -- engine output snapshot
  chosen_option JSON NULL,            -- what admin approved
  status ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  new_faculty_id INT NULL,
  new_classroom_id INT NULL,
  new_day TINYINT NULL,
  new_start TIME NULL,
  new_end TIME NULL,
  decided_by INT NULL,
  decided_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (timetable_id) REFERENCES timetable(id) ON DELETE CASCADE,
  FOREIGN KEY (new_faculty_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (new_classroom_id) REFERENCES classrooms(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Notifications ----------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  audience ENUM('all','batch','faculty','student') NOT NULL,
  ref_id INT NULL,                   -- batch id / user id depending on audience
  title VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DEMO DATA
-- Passwords: admin123 / faculty123 / student123
-- ============================================================

INSERT INTO departments (name, code) VALUES
('Master of Computer Applications','MCA'),
('Computer Science & Engineering','CSE');

INSERT INTO subjects (code, name, department_id, semester, is_lab, needs_wifi) VALUES
('MCA201','Advanced Database Management Systems',1,2,0,0),
('MCA202','Computer Networks',1,2,0,0),
('MCA203','Machine Learning',1,2,0,0),
('MCA204','Web Technologies Lab',1,2,1,1),
('MCA205','Operating Systems',1,2,0,0),
('MCA401','Cloud Computing',1,4,0,0),
('MCA402','Data Mining',1,4,0,0);

INSERT INTO batches (name, department_id, semester, size) VALUES
('MCA-A (Sem 2)',1,2,60),
('MCA-B (Sem 2)',1,2,58);

-- users: password admin123
INSERT INTO users (name,email,password,role,department_id,designation) VALUES
('System Administrator','admin@classflow.edu','$2y$10$0DCWjju445SIebUtDclBle98QihXCvnOq9zGiBDxLNKEBuv322Ege','admin',1,'Admin');

-- users: password faculty123
INSERT INTO users (name,email,password,role,department_id,designation,expertise) VALUES
('Dr. Anjali Mehta','anjali.mehta@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Professor','[2,5]'),
('Dr. Rajeev Menon','rajeev.menon@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Associate Professor','[1]'),
('Prof. Sneha Iyer','sneha.iyer@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Assistant Professor','[1,4]'),
('Dr. Vikram Rao','vikram.rao@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Professor','[3]'),
('Prof. Arjun Nair','arjun.nair@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Assistant Professor','[6,7]'),
('Dr. Kavitha Krishnan','kavitha.k@classflow.edu','$2y$10$69/5XcsI/6UuMQgPWyAu1OEsN.l.9IZu1K8MN24JqUkd.HICY1g9i','faculty',1,'Associate Professor','[1,2]');

-- users: password student123
INSERT INTO users (name,email,password,role,batch_id) VALUES
('Aarav Sharma','aarav@student.classflow.edu','$2y$10$Ia83DRo2j9U5LBnhZFRnOum5RIyENRCtNC3Hpx9XMLYrvDHlR0kWq','student',1),
('Priya Nair','priya@student.classflow.edu','$2y$10$Ia83DRo2j9U5LBnhZFRnOum5RIyENRCtNC3Hpx9XMLYrvDHlR0kWq','student',1),
('Rohit Verma','rohit@student.classflow.edu','$2y$10$Ia83DRo2j9U5LBnhZFRnOum5RIyENRCtNC3Hpx9XMLYrvDHlR0kWq','student',2);

INSERT INTO classrooms (room_no, type, capacity, has_wifi, equipment) VALUES
('L101','Lecture',80,1,'Projector, Whiteboard'),
('L102','Lecture',60,1,'Projector, Smart Board'),
('L103','Lecture',50,0,'Whiteboard'),
('L201','Lecture',70,1,'Projector, Whiteboard'),
('LAB1','Lab',60,1,'60 PCs, Internet, Projector'),
('LAB2','Lab',60,0,'60 PCs, No Internet');

-- Timetable. day_of_week: 1=Mon ... 5=Fri
-- Batch 1 (MCA-A)
INSERT INTO timetable (batch_id, subject_id, faculty_id, classroom_id, day_of_week, start_time, end_time) VALUES
(1,5,2,1,1,'09:00:00','10:00:00'),   -- Mon 09:00 OS  Anjali  L101
(1,1,4,5,1,'10:00:00','11:00:00'),   -- Mon 10:00 ADBMS Sneha  LAB1   <-- CONFLICT (duty A)
(1,2,2,1,1,'11:15:00','12:15:00'),   -- Mon 11:15 CN   Anjali  L101
(1,3,5,2,1,'14:00:00','15:00:00'),   -- Mon 14:00 ML   Vikram L102
(1,1,3,4,2,'09:00:00','10:00:00'),   -- Tue 09:00 ADBMS Rajeev L201
(1,4,4,5,2,'10:00:00','11:00:00'),   -- Tue 10:00 WebT  Sneha  LAB1
(1,3,5,2,2,'11:15:00','12:15:00'),   -- Tue 11:15 ML   Vikram L102
(1,5,2,4,2,'12:15:00','13:15:00'),   -- Tue 12:15 OS   Anjali L201
(1,2,7,2,3,'09:00:00','10:00:00'),   -- Wed 09:00 CN   Kavitha L102
(1,5,2,1,3,'10:00:00','11:00:00'),   -- Wed 10:00 OS   Anjali L101   <-- CONFLICT (duty B)
(1,4,4,5,3,'14:00:00','15:00:00'),   -- Wed 14:00 WebT Sneha LAB1
(1,3,5,2,4,'09:00:00','10:00:00'),   -- Thu 09:00 ML   Vikram L102
(1,1,3,4,4,'10:00:00','11:00:00'),   -- Thu 10:00 ADBMS Rajeev L201
(1,2,7,2,4,'14:00:00','15:00:00'),   -- Thu 14:00 CN   Kavitha L102
(1,4,4,5,5,'09:00:00','10:00:00'),   -- Fri 09:00 WebT Sneha LAB1
(1,5,2,1,5,'10:00:00','11:00:00'),   -- Fri 10:00 OS   Anjali L101
(1,1,7,4,5,'11:15:00','12:15:00');   -- Fri 11:15 ADBMS Kavitha L201

-- Batch 2 (MCA-B)
INSERT INTO timetable (batch_id, subject_id, faculty_id, classroom_id, day_of_week, start_time, end_time) VALUES
(2,1,3,4,1,'09:00:00','10:00:00'),   -- Mon 09:00 ADBMS Rajeev L201
(2,5,2,2,1,'10:00:00','11:00:00'),   -- Mon 10:00 OS   Anjali L102
(2,4,4,5,1,'11:15:00','12:15:00'),   -- Mon 11:15 WebT Sneha  LAB1
(2,2,7,1,1,'14:00:00','15:00:00'),   -- Mon 14:00 CN   Kavitha L101
(2,5,2,1,2,'09:00:00','10:00:00'),   -- Tue 09:00 OS   Anjali L101
(2,2,7,2,2,'10:00:00','11:00:00'),   -- Tue 10:00 CN   Kavitha L102
(2,3,5,4,2,'14:00:00','15:00:00'),   -- Tue 14:00 ML   Vikram L201
(2,1,3,4,3,'09:00:00','10:00:00'),   -- Wed 09:00 ADBMS Rajeev L201
(2,3,5,2,3,'10:00:00','11:00:00'),   -- Wed 10:00 ML   Vikram L102
(2,5,2,1,3,'14:00:00','15:00:00'),   -- Wed 14:00 OS   Anjali L101
(2,4,4,5,4,'09:00:00','10:00:00'),   -- Thu 09:00 WebT Sneha LAB1
(2,2,2,2,4,'10:00:00','11:00:00'),   -- Thu 10:00 CN   Anjali L102
(2,1,7,4,4,'11:15:00','12:15:00'),   -- Thu 11:15 ADBMS Kavitha L201
(2,3,5,2,5,'09:00:00','10:00:00'),   -- Fri 09:00 ML   Vikram L102
(2,1,3,4,5,'10:00:00','11:00:00'),   -- Fri 10:00 ADBMS Rajeev L201   <-- CONFLICT (duty C)
(2,4,4,5,5,'14:00:00','15:00:00');   -- Fri 14:00 WebT Sneha LAB1

-- Exam duties (each date always lands on the next upcoming matching weekday,
-- so the demo conflicts are always live no matter which day you run this)
SET @mon = DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY);
SET @d1  = IF(DATE_ADD(@mon, INTERVAL 0 DAY) < CURDATE(), DATE_ADD(@mon, INTERVAL 7 DAY), DATE_ADD(@mon, INTERVAL 0 DAY));
SET @d2  = IF(DATE_ADD(@mon, INTERVAL 2 DAY) < CURDATE(), DATE_ADD(@mon, INTERVAL 9 DAY), DATE_ADD(@mon, INTERVAL 2 DAY));
SET @d3  = IF(DATE_ADD(@mon, INTERVAL 4 DAY) < CURDATE(), DATE_ADD(@mon, INTERVAL 11 DAY), DATE_ADD(@mon, INTERVAL 4 DAY));

INSERT INTO exam_duties (faculty_id, duty_date, start_time, end_time, exam_name, venue) VALUES
(4, @d1, '09:30:00', '12:30:00', 'MCA Mid-Semester Examination', 'Examination Hall A'),  -- Sneha: clashes Mon 10:00 ADBMS (batch 1)
(2, @d2, '09:00:00', '12:00:00', 'MCA Mid-Semester Examination', 'Examination Hall B'),  -- Anjali: clashes Wed 10:00 OS (batch 1)
(3, @d3, '09:00:00', '11:00:00', 'MCA Lab Evaluation', 'Computer Lab 3');                 -- Rajeev: clashes Fri 10:00 ADBMS (batch 2)

-- One already-approved historical change (for recovery + analytics demo)
INSERT INTO lecture_changes (timetable_id, reason, status, new_faculty_id, new_classroom_id, new_day, new_start, new_end, decided_by, decided_at, chosen_option)
VALUES (4, 'Faculty on official training programme', 'completed', NULL, 3, 1, '15:00:00', '16:00:00', 1, NOW(),
'{"type":"slot","label":"Same faculty, Mon 15:00-16:00, Room L201","score":78}');

-- Sample notifications
INSERT INTO notifications (audience, ref_id, title, message, link) VALUES
('batch', 1, 'Lecture rescheduled: Machine Learning',
 'Monday 14:00 ML for MCA-A moved to 15:00-16:00 in L201 due to faculty training.', 'student/timetable.php'),
('all', NULL, 'Mid-semester examination week',
 'Mid-semester examinations run this week. Watch this space for lecture updates.', 'student/timetable.php');
