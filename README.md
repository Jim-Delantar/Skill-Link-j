# SkillLink

**SkillLink** is a web-based study group platform for students. Students list the skills they can teach and want to learn, get placed in **study groups** by field (Programming, Graphic Design, ...), and are **separated by expertise level** (Beginner, Intermediate, Advanced). Mentors host **group study sessions** for many learners at once, prove their expertise with **credentials** that an admin verifies, and get **rated** after every session.

Made by **Colarina, Delantar, Mercado** (BSIT, PUP Calauan) using Laravel 12, Blade, Tailwind CSS, and Alpine.js.

---

## Features

### For students
- **My Skills**: list skills you can teach or want to learn, with your level in each.
- **Study Groups**: one group per field. Members are shown by level, and mentors are marked.
- **Group sessions**: mentors host sessions for a chosen level with limited slots. Students join or leave, the meeting link is shown only after joining, and learners rate the mentor afterward.
- **Mentor credentials**: upload a certificate, portfolio, grades, or experience. Once an admin approves it, you get a **Verified** badge.
- **One-on-one help**: find a partner, send a learning request, and schedule a private session.
- **Notifications**: a bell icon for joins, cancellations, rating reminders, requests, and credential reviews.
- **Home and Sessions**: every group and one-on-one session in one place.

### For admins
- **Overview**: students, group sessions, verified mentors, average rating, and each group's members by level (groups with no mentors are highlighted).
- **Group Sessions**: search, filter, see who joined, and cancel sessions that break the rules.
- **Credentials**: approve or reject mentor proof (a reason is required when rejecting).
- **Ratings**: remove offensive comments, delete fake ratings, and see mentors with low ratings.
- **Students**: view each student's skills, credentials, sessions, and ratings, or remove an account.
- **Skills**: manage categories (study groups) and skills.

---

## Requirements

- PHP 8.2 or newer, with the `pdo_sqlite` (or `pdo_pgsql`) extension
- Composer
- Node.js and npm
- Git

---

## Setup (first time)

```bash
git clone https://github.com/Jim-Delantar/Skill-Link-j.git
cd Skill-Link-j

composer install            # download Laravel's PHP packages
npm install                 # download the CSS/JS build tools
npm run build               # build the maroon & gold design

cp .env.example .env        # on Windows: copy .env.example .env
php artisan key:generate    # create the app's secret key

php artisan migrate         # create the tables (answer "yes" to create the SQLite file)
php artisan db:seed         # add demo accounts, groups, and sessions

php artisan serve           # start the site, then open the address it prints
```

The project uses **SQLite** by default (`database/database.sqlite`), so no database server is needed. To use **PostgreSQL** instead, change the `DB_` lines in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=skilllink
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

## Updating after a `git pull`

```bash
composer install
npm install
npm run build
php artisan migrate
php artisan view:clear
```

---

## Demo accounts

All passwords are `password`.

| Email | Role | Good for showing |
|---|---|---|
| `admin@skilllink.test` | Admin | Admin panel, reviewing credentials, moderating ratings |
| `student1@skilllink.test` | Student One | Verified mentor, hosting group sessions |
| `student3@skilllink.test` | Student Three | Rating a mentor after a session |
| `student4@skilllink.test` | Student Four | Beginner who joined sessions (and is blocked from an intermediate one) |
| `student5@skilllink.test` | Student Five | Mentor whose credential is waiting for review |

---

## Running the tests

```bash
php artisan test
```

---

## Project structure (main parts)

| Folder / file | What it holds |
|---|---|
| `app/Http/Controllers/` | Student pages: groups, group sessions, credentials, requests, notifications |
| `app/Http/Controllers/Admin/` | Admin pages: overview, students, skills, group sessions, credentials, ratings |
| `app/Models/` | `User`, `Category` (study group), `Skill`, `UserSkill`, `GroupSession`, `MentorCredential`, `Rating`, ... |
| `app/Notifications/SkillLinkNotification.php` | The single notification type shown under the bell |
| `database/migrations/` | Table definitions |
| `database/seeders/` | Demo data |
| `resources/views/` | Blade pages and components (`components/level-badge`, `verified-badge`, `notification-bell`, ...) |
| `routes/web.php` | All page addresses, split into shared, student-only, and admin-only |
| `tests/Feature/` | Automated tests |
