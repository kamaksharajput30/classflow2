# ClassFlow — Intelligent Campus Lecture Continuity System

> Every Lecture Matters. Every Classroom Counts.

ClassFlow keeps lectures running when faculty are pulled onto examination supervision duties. It detects the clash automatically, finds a qualified substitute faculty member and a suitable Wi-Fi-enabled classroom (or an alternate slot), ranks the options with reasons, and publishes the change to students only after admin approval.

## Tech stack

- PHP 8+ (PDO, prepared statements, `password_hash` / `password_verify`)
- MySQL (XAMPP)
- HTML5, CSS3, vanilla JavaScript

## Install with XAMPP

1. **Copy the project** into `C:\xampp\htdocs\classflow` (create a folder named `classflow` inside `htdocs` and copy all project files into it).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin> → **Import** → choose `database.sql` → **Go**. This creates the `classflow` database with schema and demo data.
   (Or from a terminal: `C:\xampp\mysql\bin\mysql.exe -u root < database.sql`)
4. If your MySQL root has a password, edit `config/db.php` (`DB_PASS`).
5. Open <http://localhost/classflow/>

## Demo credentials

| Role    | Email                            | Password     |
|---------|----------------------------------|--------------|
| Admin   | admin@classflow.edu               | admin123     |
| Faculty | sneha.iyer@classflow.edu          | faculty123   |
| Student | aarav@student.classflow.edu      | student123   |

The login page's role tabs auto-fill these.

## The built-in demo scenario

Prof. **Sneha Iyer** is on MCA mid-semester invigilation duty Monday 09:30–12:30, which clashes with her **Advanced DBMS (MCA201)** lecture for **MCA-A** on Monday 10:00 in **LAB1**. Two more clashes exist for Dr. Anjali Mehta (Wednesday) and Dr. Rajeev Menon (Friday).

1. Sign in as **Admin** → *Conflicts & Suggestions*.
2. For the ADBMS clash, the smart scheduler proposes e.g. **Dr. Kavitha Krishnan** (has ADBMS expertise, free at that slot, same department) taking the lecture in **LAB1** (Wi-Fi enabled, capacity 60 = batch size) — scored and explained.
3. Click **Approve & publish**. The timetable is updated and notifications go to the batch and both faculty members.
4. Sign in as **Student (aarav)** → the timetable and notifications show the new arrangement.
5. Admin → *Lecture Recovery* → **Mark delivered** to close the loop; analytics update.

Duties are seeded on the **current week's** Monday/Wednesday/Friday, so the demo always shows live conflicts.

## Modules

- **Auth** — role-based login (admin / faculty / student), secure sessions, CSRF protection.
- **Admin** — dashboard, conflicts & suggestions, timetable (add/edit/remove lectures, weekly grid), exam duty assignment, faculty & student management, subjects, classrooms, lecture recovery, analytics.
- **Faculty** — dashboard, weekly schedule, exam duties (with self-clash warnings), notifications.
- **Student** — dashboard, weekly timetable with room/faculty changes, notifications.
- **Smart scheduling engine** (`engine/scheduler.php`) — conflict detection, substitute-faculty ranking by expertise/availability/department, alternate-slot search, room capacity & Wi-Fi constraints, batch/faculty/room clash avoidance, admin approval gate, MySQL notifications.
- **Security** — PDO prepared statements everywhere, output escaping (`e()`), password hashing, role checks on every page, CSRF tokens on all POST forms.

## Project structure

```
├── index.php            # login
├── logout.php
├── database.sql         # schema + demo data
├── config/db.php        # PDO connection
├── includes/            # auth, helpers, layout
├── engine/scheduler.php # smart scheduling engine
├── admin/               # admin dashboard pages
├── faculty/             # faculty pages
├── student/             # student pages
└── assets/              # CSS + JS
```
