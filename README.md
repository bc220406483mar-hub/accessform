# AccessForm — Setup Guide

## Requirements
- **XAMPP / WAMP** (PHP 8.0+, MySQL 8.0+, Apache)
- **Browser:** Chrome (for voice input), any modern browser for all other features

---

## Installation Steps

### 1. Copy Project
Place the `accessform/` folder inside your XAMPP web root:
```
C:\xampp\htdocs\accessform\
```

### 2. Import Database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Create a new database named `accessform_db`
3. Click **Import** → select `accessform/schema.sql` → click **Go**

### 3. Configure Database (if needed)
Edit `config/database.php` if your MySQL credentials differ:
```php
define('DB_USER', 'root');
define('DB_PASS', '');        // Add your MySQL password here
```

### 4. Start XAMPP
Start **Apache** and **MySQL** services from the XAMPP Control Panel.

### 5. Open in Browser
```
http://localhost/accessform/
```

---

## Demo Login Accounts

| Role       | Email                       | Password   |
|------------|-----------------------------|------------|
| Admin      | admin@accessform.com        | `password` |
| Creator    | creator@accessform.com      | `password` |
| Respondent | respondent@accessform.com   | `password` |

---

## Project Structure

```
accessform/
├── index.php                    ← Landing page
├── schema.sql                   ← Database schema + seed data
├── config/
│   └── database.php             ← PDO DB connection
├── auth/
│   ├── login.php                ← Login page
│   ├── register.php             ← Registration page
│   └── logout.php               ← Logout handler
├── admin/
│   ├── dashboard.php            ← Admin overview
│   ├── users.php                ← User management
│   └── surveys.php              ← Survey monitoring
├── creator/
│   ├── dashboard.php            ← My surveys list
│   ├── builder.php              ← Drag-drop form builder
│   └── analytics.php            ← Survey analytics + charts
├── respondent/
│   └── form.php                 ← Accessible survey form
├── api/
│   ├── save_form.php            ← AJAX save survey/questions
│   └── export.php               ← CSV + PDF export
├── includes/
│   ├── header.php               ← HTML head + skip nav
│   ├── navbar.php               ← Accessible navbar
│   ├── footer.php               ← Footer + A11y toolbar
│   └── auth_check.php           ← Session guard + CSRF
└── assets/
    ├── css/
    │   ├── main.css             ← Design system (WCAG tokens)
    │   ├── themes.css           ← High contrast, dyslexia, large text
    │   └── builder.css          ← Form builder styles
    └── js/
        ├── main.js              ← Theme, A11y toolbar, toast, keyboard nav
        ├── builder.js           ← Drag-drop builder logic
        └── voice.js             ← Web Speech API voice input
```

---

## Accessibility Features Implemented

| Feature | WCAG Criterion |
|---|---|
| Skip Navigation link | 2.4.1 Bypass Blocks |
| All images have alt text | 1.1.1 Non-text Content |
| High Contrast theme (7:1) | 1.4.3 Contrast Minimum |
| Dyslexia-friendly font | 1.4.8 Visual Presentation |
| Large Text mode | 1.4.4 Resize Text |
| Reduced Motion mode | 2.3.3 Animation from Interactions |
| Keyboard-only navigation | 2.1.1 Keyboard |
| Visible focus indicator | 2.4.7 Focus Visible |
| ARIA labels on all inputs | 4.1.2 Name, Role, Value |
| ARIA live regions for errors | 4.1.3 Status Messages |
| Voice input (Speech API) | 2.5.1 Pointer Gestures alt |
| Chart data table fallbacks | 1.1.1 / 1.3.1 |
| Captioned video embed | 1.2.2 Captions |
| Lang attribute on HTML | 3.1.1 Language of Page |
| 44px minimum touch targets | 2.5.5 Target Size |
| CSRF protection | Security |

---

## Technologies Used
- **PHP 8** — Backend, session management, CRUD
- **MySQL 8** — Relational database with PDO
- **HTML5** — Semantic markup, ARIA
- **Vanilla CSS3** — Design system, glassmorphism, animations
- **Vanilla JavaScript** — Builder, voice, themes
- **Web Speech API** — Voice input
- **Chart.js 4** — Accessible analytics charts
- **Font Awesome 6** — Accessible icons (aria-hidden)
- **Google Fonts** — Inter + Atkinson Hyperlegible

---

## Browser Support
| Browser | Support | Voice Input |
|---|---|---|
| Chrome 90+ | ✅ Full | ✅ Yes |
| Firefox 90+ | ✅ Full | ⚠️ Limited |
| Edge 90+ | ✅ Full | ✅ Yes |
| Safari 15+ | ✅ Full | ✅ Yes |
