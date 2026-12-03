# Codinity

**Code Together. Grow Together.**

Codinity is a Laravel 10 platform for developers to practice with coding challenges, collaborate on small projects, learn, and share knowledge with the community. The interface supports Uzbek and Russian, with Uzbek as the default language.

## Stack

- PHP 8.1+ and Laravel 10
- MySQL 8 or compatible MariaDB
- Blade, Tailwind CSS, and Vite
- Laravel session authentication with verified email

## Local setup

1. Install PHP, Composer, Node.js, npm, and MySQL/MariaDB.
2. Install project dependencies:

   ```powershell
   composer install
   npm install
   ```

3. Configure the environment and application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

4. Set the database and SMTP details in `.env`, then run:

   ```powershell
   php artisan migrate --seed
   npm run build
   php artisan serve
   ```

The database seeder creates member, expert, moderator, administrator, and premium-access roles, plus initial technology, challenge, Academy, and interview-category catalogs. New registrations receive the member role and a public developer profile. Members can edit their developer profile, choose technologies, add external links, and make the profile private. The challenge catalog supports filtering, participation, GitHub/GitLab submissions, and immutable submission versions. Email verification and password reset links use the configured mail transport.

Experts can create challenge drafts, edit their own drafts, and submit them for moderation. Moderators and administrators can review submissions, publish or return them for changes, and archive existing challenges. Draft and pending-review challenges remain hidden from the public catalog. Challenge authors and moderators can review participant submissions with rubric scores and written feedback. Verified members can publish projects, browse and filter the catalog, and apply to join teams; owners can accept or reject applications, manage capacity, and record project outcomes. In-app notifications inform users when a project application arrives or changes status and when a submission review is completed; users can mark notifications as read. Apply new database changes with `php artisan migrate`; do not use `migrate:fresh` on an existing database.

The Academy catalog organizes published learning materials by category, language, type, and level. The interview-preparation catalog provides categorized questions with answers and explanations. Experts can manage their own materials and questions, administrators can manage all content, and signed-in users can bookmark published items.

When upgrading an existing database, run `php artisan migrate`, then seed the new catalog categories with `php artisan db:seed --class=LearningCategorySeeder` and `php artisan db:seed --class=InterviewCategorySeeder`.

Local development uses Laravel's `log` mailer by default, so verification links are written to `storage/logs/laravel.log` instead of being sent. Configure a reachable SMTP server in `.env` and set `MAIL_MAILER=smtp` when actual email delivery is needed.

Use the language switch in the top navigation to change between Uzbek and Russian. The selection is stored in the session.

## Tests

```powershell
php artisan test
```

Tests use an in-memory SQLite database and do not require a separate test database.
