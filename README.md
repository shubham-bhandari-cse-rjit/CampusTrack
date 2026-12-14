# CampusTrack 🏫

**CampusTrack** is a web-based campus complaint management and automated branch-routing system built using **Core PHP**, **MySQL**, **HTML5**, and **CSS3**. It allows students to report classroom and campus issues and automatically assigns those complaints to the respective **Head of Department (HOD)** based on the student's academic branch.

---

## ✨ Key Features

- **Role-Based Authentication & Routing:**
  - Separate registration and login workflows for **Students**, **Faculty**, **HODs**, and **Admins**.
  - Automatic dashboard redirection based on user role and faculty designation (`student/dashboard.php`, `hod/dashboard.php`, etc.).
- **Multi-Branch & HOD Mapping:**
  - Supports 9 engineering branches mapped via `branches` and `branch_hods` relational tables.
- **Automated Complaint Assignment:**
  - When a student submits a classroom complaint, the system automatically identifies the student's branch and assigns the complaint directly to that branch's HOD.
- **Evidence Upload & Validation:**
  - Supports optional image attachments (`JPG`, `PNG`, `WEBP` up to 5 MB) with server-side MIME-type verification.
- **Security Best Practices:**
  - Password hashing (`password_hash` / `password_verify`), session regeneration (`session_regenerate_id`), CSRF token validation, XSS output escaping (`htmlspecialchars`), and SQL injection prevention via **MySQLi Prepared Statements**.

---

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox, Responsive Cards & Sidebar Layout)
- **Backend:** Core PHP
- **Database:** MySQL (via Object-Oriented MySQLi)
- **Local Server & Tools:** XAMPP (Apache, phpMyAdmin), VS Code, Git & GitHub

---

## 📂 Project Structure

```text
CampusTrack/
│
├── student/
│   ├── dashboard.css          # Styling for student dashboard
│   ├── dashboard.php          # Student home dashboard
│   └── submit_complaint.php   # Complaint form & automated HOD routing logic
│
├── hod/
│   └── dashboard.php          # HOD dashboard displaying branch-assigned complaints
│
├── campustrack.sql            # Complete MySQL database dump (schema + sample data)
├── db.php                     # MySQLi database connection file
├── login.php                  # Multi-role login & session routing
├── logout.php                 # Session destruction & logout
├── register.php               # Student, Faculty & HOD registration
└── README.md                  # Project documentation