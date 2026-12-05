# FeelTok

FeelTok is a mobile app for sending short, positive messages linked to six values: Love, Gratitude, Apology, Appreciation, Mindfulness and Thank you. Admins keep the content on these values. This is the prototype for SWE6301 Agile Programming (Team 2).

Repository: https://github.com/Akshat-G-Dev/feeltok

## Technology

- PHP 8.2 without a framework, Apache and MariaDB 10.4, all from XAMPP 8.2.12
- Bootstrap 5 for pages that fit phones and laptops
- SB Admin (Start Bootstrap, MIT licence) for the admin panel

## Run it on your computer

1. Install XAMPP 8.2.12 and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Put the project in `C:\xampp\htdocs\feeltok`, for example with Git Bash:
   ```
   cd /c/xampp/htdocs
   git clone https://github.com/Akshat-G-Dev/feeltok.git
   ```
3. Open http://localhost/phpmyadmin, choose **Import**, select `database/feeltok.sql` and click **Import** (importing again resets the data to the test accounts).
4. Open http://localhost/feeltok
5. Open http://localhost/feeltok/tests/tests.php - every line must say **PASS** (80 checks in release v2.0).

## Test accounts (prototype only)

Every password is `Test@1234`.

| Role | Email |
|---|---|
| Super admin | superadmin@feeltok.test |
| Admin | admin@feeltok.test |
| User | sara@feeltok.test, omar@feeltok.test, lina@feeltok.test, adam@feeltok.test |

## Releases

- v1.0 (25/11/2026, end of Sprint 1): welcome page, registration, log in and log out, home page, pages for each role, the super admin adds admins, admin dashboard and Users page, basic security.
- v2.0 (05/12/2026, end of Sprint 2): find friends, friend requests and the friends list; Hi Six posts with a value; the feed; reactions with the six value emojis; the positive content check; notifications; the daily mood question and the Happiness Calendar; the admin Activity page with deleting off-topic posts; faster pages (database indexes).

## Project structure

```
feeltok/
├── index.php            welcome page
├── register.php         create an account
├── login.php            log in (a user answers the mood question first each day)
├── logout.php           log out
├── home.php             home page with the feed and reactions
├── post.php             write a Hi Six post
├── friends.php          search, friend requests and friends list
├── notifications.php    notifications
├── mood.php             the daily mood question
├── calendar.php         Happiness Calendar (last 14 days)
├── admin/               admin panel (SB Admin layout): dashboard, users, admins, activity
├── includes/            config.php, db.php, header.php, footer.php, admin_header.php, admin_footer.php, values.php, users.php, validation.php, auth.php, security.php, friends.php, posts.php, reactions.php, blocked_words.php, notifications.php, moods.php
├── assets/              css, images, Bootstrap, SB Admin (with its MIT licence)
├── database/feeltok.sql tables, indexes and test accounts
├── tests/tests.php      automatic checks
└── README.md
```

## How we work

- Jira (Scrum) for the backlog and the sprints; Zephyr for the test cases.
- One branch per story (for example `ft-02-welcome-page`). A pull request is reviewed and merged by the other team member.
- Each release is tagged: `v1.0` at the end of Sprint 1, `v2.0` at the end of Sprint 2.

## Team

- Ahmad - GitHub: ahmad-as-dev
- Akshat - GitHub: Akshat-G-Dev
