# Orshe Primary School Examination Results Management System

A high-performance, single-administrator, and mobile-first responsive web application for managing students, examination cycles, mark entries, automated ranking calculations, and printing official landscape A4 master tabulation sheets.

---

## 🌟 Key System Capabilities

### 1. Strictly Single Administrator
- **Single-Admin Architecture**: Only the school administrator can log in, enter marks, adjust parameters, and publish results.
- **No Teacher Accounts**: Teacher registration, teacher dashboards, and extraneous user roles have been completely omitted.
- **Enterprise-Grade Password Security**: Passwords are encrypted using PHP's native `password_hash()` with `PASSWORD_DEFAULT` (bcrypt). No passwords are ever stored or hardcoded in plain text.
- **Brute-Force & Session Protection**: Automatic login attempt throttling, session fixation prevention via `session_regenerate_id()`, and CSRF protection tokens on all POST requests.
- **Admin Security & Profile**: Administrator can update username, email, and securely change their password directly from `profile.php`.

### 2. Fully Responsive Mobile & Laptop Architecture
- **Desktop & Laptop Experience**: Spacious layout with statistical summary cards, performance charts, and wide results tables making effective use of 1080p, 2K, and 4K displays.
- **Android, iPhone & Tablet Experience**: 
  - Mobile off-canvas drawer navigation with touch targets exceeding 44px.
  - Large touch-friendly input fields that automatically open the numeric keyboard on smartphones (`type="number" inputmode="decimal"`).
  - Clean viewports preventing unwanted horizontal page jumping.
- **Mobile Pinned Table Scrolling**:
  - The wide master tabulation result sheet includes sticky columns (`.sticky-col-roll` and `.sticky-col-name`). As you scroll horizontally through curriculum subjects on mobile devices, the student's name and roll number remain locked in view.

### 3. Responsive Marks Entry Page
- Accessible at `marks_entry.php`.
- Filter by **Examination**, **Class**, and **Subject**.
- **Real-Time Auto-Save**: Submits marks via background AJAX as you type or change fields, giving instant visual feedback ("Saved ✓").
- **Keyboard Navigation**: Press **Enter** or **Down Arrow** to instantly move focus to the next student.
- **Absent Handling**: Check "Absent" to mark the student as absent (score = 0) with automatic disabling of the mark field.
- **Fallback Batch Save**: A prominent "Save All Marks" button validates and saves all students in one step, preserving inputs if any validation error occurs.

### 4. Official Orshe Primary School Master Result Sheets & Print/PDF
- Accessible at `result_sheet.php`.
- Displays the official **Orshe Primary School Crest**, academic year, term, class name, and date generated.
- Complete tabulation table with all curriculum subjects (Somali, Arabic, Islamic Studies, Mathematics, English, Science, Social Studies).
- Automated totals, percentages, letter grades (A, B, C, D, E), and standard competition rankings (1st, 2nd, 3rd, etc.).
- Summary statistics box: Class average, highest score, lowest score, students evaluated, pass rate %.
- Formal signature blocks for Class Teacher, Headmaster, and Official Stamp.
- **Landscape A4 Print / PDF**: One-click "Print / PDF" button automatically switches to landscape A4 orientation (`@page { size: A4 landscape; margin: 8mm; }`), hiding sidebars and headers for clean, professional paper printouts.
- **CSV Export**: One-click download of the complete class tabulation sheet into CSV format for Excel.
- **Individual Student Report Cards**: One-click link to `student_report.php` formatted for portrait A4 printing with complete performance metrics.

---

## 🚀 Quick Start & Access Instructions

### 1. Ensure Services are Running in XAMPP
- Start **Apache** and **MySQL** in your XAMPP Control Panel.
- Database: `orshe_school_db` (Runs on `localhost:3306`).

### 2. Access the System
Open any browser on your computer or mobile device:
- **Local Laptop / Desktop**: [http://localhost/system](http://localhost/system)
- **Mobile Phone / Tablet (same Wi-Fi)**: `http://<your-computer-ip>/system` (e.g. `http://192.168.1.50/system`)

### 3. Administrator Login Credentials
- **Username**: `admin`
- **Initial Password**: `Admin@Orshe2026!`
> *Tip: After your first login, visit **Admin Profile & Security** (`profile.php`) to change your password.*

---

## 📁 System Architecture

```text
c:\xampp\htdocs\system\
├── api/
│   └── save_mark.php          # AJAX endpoint for instant mark saving & auto-ranking
├── assets/
│   ├── css/
│   │   └── style.css          # Mobile-first responsive stylesheet & landscape A4 print rules
│   └── js/
│       └── app.js             # Mobile drawer navigation, keyboard shortcuts, auto-save
├── includes/
│   ├── header.php             # Responsive top navbar, mobile drawer, crest SVG, flash alerts
│   └── footer.php             # Footer copyright, system notices, and scripts
├── calculate_results.php      # Standalone & embeddable ranking and results calculation engine
├── classes.php                # Class and stream management
├── config.php                 # Database connection, auth helpers, CSRF tokens, session config
├── dashboard.php              # Spacious laptop & mobile dashboard with KPI metrics
├── examinations.php           # Examination cycles, terms, and status publishing
├── index.php                  # Root redirector
├── install.php                # Database installer and sample data seeder
├── login.php                  # Secure administrator login portal
├── logout.php                 # Secure logout handler
├── marks_entry.php            # Mobile-friendly mark entry with auto-save
├── profile.php                # Admin profile & secure password changer
├── README.md                  # System documentation
├── result_sheet.php           # Official Master Tabulation Sheet (Landscape A4 print/PDF)
├── settings.php               # School settings, motto, contacts & grading thresholds
├── student_report.php         # Individual student terminal report card (Portrait A4)
├── students.php               # Student roster management (Add, Edit, Delete, Filter)
├── subjects.php               # Curriculum subjects configuration
└── test_system.php            # Automated verification test suite
```

---

## 🔒 Security Standards Implemented
1. **Single-Admin Enforcement**: No secondary roles or registration doors exist.
2. **Prepared Statements**: All database operations use PDO prepared statements with parameter binding to prevent SQL injection.
3. **Cross-Site Scripting (XSS) Prevention**: All dynamic values are sanitized through `htmlspecialchars()` with UTF-8 encoding.
4. **CSRF Protection**: High-entropy cryptographically secure CSRF tokens validate all state-changing POST requests.
5. **Secure Sessions**: HTTP-only cookies with `samesite = Lax` and automatic session ID regeneration on login.
