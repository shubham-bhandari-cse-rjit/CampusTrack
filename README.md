# CampusTrack 🏫

**CampusTrack** is a web-based campus complaint management and automated branch-routing system built using **Core PHP**, **MySQL**, **HTML5**, and **CSS3**. It allows students to report classroom and campus issues, automatically routes academic issues to their branch **Head of Department (HOD)** (and campus/office issues to the **Admin** queue), and tracks live status updates (`Pending`, `Seen`, `Completed`) along with HOD remarks.

---

## ✨ Key Features

- **Role-Based Authentication & Routing:**
  - Separate workflows and dashboards for **Students** (`student/dashboard.php`), **HODs** (`hod/dashboard.php`), **Faculty** (`faculty/dashboard.php`), and **Admins** (`admin/dashboard.php`), plus a landing page (`index.html`).
  - Proper session destruction and cookie cleanup on logout (`logout.php`).
- **Authorized RJIT College Email & OTP Verification:**
  - **Students** can register and log in only with a college enrollment email matching `0902<branch><digits>@rjit.ac.in` (for example, `0902cs241173@rjit.ac.in`).
  - **Faculty & HODs** can register and log in only with a name-based `@rjit.ac.in` email (for example, `yograj.sharma@rjit.ac.in`), rejecting student `0902...` IDs and external email domains.
  - New accounts receive a 6-digit email OTP (`verify_otp.php`, `email_otps`) valid for 10 minutes with resend cooldown and attempt limits before login is allowed.
- **Multi-Branch & Automated Complaint Routing:**
  - Supports 9 engineering branches (`CSE`, `IT`, `ME`, `ECE`, `EE`, `MCA`, `AU`, `AIML`, `DS`) mapped via `branches` and `branch_hods`.
  - **Academic / Classroom** complaints automatically route to the student's branch HOD (with fallback to the Admin queue if a branch has no assigned HOD).
  - **Administration, Hostel, Mess, IT / Network, and Maintenance** complaints route to the Admin/department queue.
- **HOD Complaint Detail View & Remarks History:**
  - Each complaint on `hod/dashboard.php` links to `hod/complaint_details.php`, where the HOD can inspect full complaint details, student details, and uploaded evidence, post timestamped remarks (`complaint_remarks`), and update the status to **Pending**, **Seen**, or **Completed**.
- **Live Status & Remark Tracking for Students:**
  - `student/dashboard.php` and `student/my_complaints.php` display summary counters, status filter tabs, a 3-step progress tracker (`Pending → Seen → Completed`), an explicit indicator showing whether the HOD has seen the complaint, and full HOD remark history.
- **Evidence Upload & Security Best Practices:**
  - Optional image attachments (`JPG`, `PNG`, `WEBP` up to 5 MB) with server-side MIME verification and `realpath` traversal checks.
  - Password hashing (`password_hash` / `password_verify`), session regeneration (`session_regenerate_id`), CSRF tokens across auth and action forms, XSS escaping (`htmlspecialchars`), prepared statements, and `try/catch` database error handling.

---

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox, CSS Grid, Responsive Cards & Sidebar Layout)
- **Backend:** Core PHP (PHP 8+ compatible)
- **Database:** MySQL / MariaDB (Object-Oriented MySQLi with strict exception handling)
- **Local Server & Tools:** XAMPP (Apache, phpMyAdmin), VS Code, Git & GitHub

---

## 📂 Project Structure

```text
CampusTrack/
│
├── admin/
│   └── dashboard.php              # Admin dashboard for campus/department complaints & remarks
│
├── faculty/
│   └── dashboard.php              # Faculty dashboard for assigned complaints
│
├── hod/
│   ├── complaint_details.php      # Detailed complaint view, remarks history & status updates
│   ├── complaint_helpers.php      # HOD auth and status update helpers
│   ├── dashboard.php              # HOD dashboard with summary stats & complaint links
│   └── style.css                  # Shared styling for HOD, Faculty & Admin dashboards
│
├── includes/
│   ├── complaint_helpers.php      # Shared CSRF, schema, status, email, date & upload helpers
│   ├── mailer.php                 # Lightweight Core PHP SMTP client for OTP emails
│   └── otp_helpers.php            # OTP generation, hashing, cooldown & verification helpers
│
├── student/
│   ├── dashboard.css              # Styling for student dashboard, tracker & complaints table
│   ├── dashboard.php              # Student dashboard with live status & latest HOD remarks
│   ├── my_complaints.php          # Filterable student complaints list & 3-step detail tracker
│   ├── student_helpers.php        # Student auth & complaint query helpers
│   └── submit_complaint.php       # Complaint form & automated branch/department routing
│
├── campustrack.sql                # Complete MySQL schema (CREATE DATABASE/USE + seed data)
├── config.example.php             # Sample SMTP config (copy to config.local.php for OTP emails)
├── db.php                         # MySQLi connection with exception handling
├── index.html                     # Public landing page linking to Login & Registration
├── login.php                      # Multi-role login, CSRF check & email/OTP verification
├── logout.php                     # Session & cookie cleanup, redirect to login
├── register.php                   # Student/Faculty/HOD registration + OTP dispatch
├── verify_otp.php                 # 6-digit email OTP verification & resend page
└── README.md                      # Project documentation
```

---

## 🚀 Local Setup (XAMPP)

1. Place the `CampusTrack` folder inside your XAMPP `htdocs/` directory.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `campustrack.sql` (it includes `CREATE DATABASE IF NOT EXISTS campustrack` and `USE campustrack;`).
4. Copy `config.example.php` to `config.local.php` and fill in your SMTP credentials (for example, Gmail SMTP + App Password) so OTP verification emails can be sent.
5. Verify database credentials in `db.php` (defaults to `localhost`, user `root`, empty password, database `campustrack`).
6. Open `http://localhost/CampusTrack/` in your browser.
