# WorkSphere

WorkSphere is a self-hosted PHP and MySQL work management application for XAMPP. The current deliverable implements an installable, database-backed first release with authentication, projects, work items, statuses, workflow transitions, comments, basic work logging, user administration, and a drag-and-drop board.

## Requirements

- Windows with XAMPP (Apache and MySQL)
- PHP 8.0 or later with `pdo_mysql`, `mbstring`, `fileinfo`, and `openssl`
- MySQL 5.7+ or MariaDB 10.4+
- No Node.js, Docker, build tools, or internet connection required

## Install in XAMPP

1. Copy the complete `worksphere` folder into `C:\xampp\htdocs\worksphere`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open `http://localhost/worksphere/`.
4. Enter a MySQL host, port, database name, and credentials. `127.0.0.1:3306`, database `worksphere`, user `root`, and an empty password are suggested values, not assumptions; enter the credentials configured for your MySQL installation.
5. Create the administrator account. Use a password of at least 12 characters.
6. Sign in. Create a project, then create work items from its board.

The installer creates the database when the configured account is allowed to do so, installs `database/schema.sql`, seeds initial work types, priorities, statuses, and workflow transitions, and writes `config/config.php`. That configuration file is excluded from source control practices and contains the database password and application secret. Protect it and do not publish it. The wizard is locked once the file exists. For a fresh install, back up any needed data, remove `config/config.php`, and use a new/empty database.

If the database account cannot create databases, create an empty `worksphere` database in phpMyAdmin, then run the installer using that database and an account with table creation permissions. For a fully manual schema import, select the database in phpMyAdmin and import `database/schema.sql`. To complete the installation and seed required records, use the installer with the same database afterward; it uses `CREATE TABLE IF NOT EXISTS`.

## Permissions and workflow

Global roles in this initial release are Administrator, Member, and Viewer. Administrators can create accounts and projects. Project membership gates access to private projects; internal and public projects are viewable by signed-in users. A project manager or member can create and update work. Status changes are checked against the configured transition table on the server; administrators can edit transitions at **Statuses & workflow**. Five failed password attempts temporarily lock an account for 15 minutes. Passwords are stored with PHP's password hashing; login regenerates the session ID and all forms use CSRF tokens.


## Recurring work

Project managers can schedule a work item from its board card. Choose a cadence, start date, and either an end date or an occurrence limit. Due copies are generated when an authenticated request reaches WorkSphere, so no cron service or separate worker is required; generation can be delayed while the app is not being used. Pausing a schedule keeps existing copies. Removing a schedule does not delete work already created.

## Backups

Back up the MySQL database using phpMyAdmin's Export function or `mysqldump`, and separately back up `config/config.php`. This release does not yet include an in-app backup or restore screen. There are no file attachments yet.

## Current feature scope

Implemented: first-run installer; PDO schema setup and seed data; login/logout, throttling, forced password changes, CSRF and session protections; admin-created users with profile detail and role editing, deactivate/reactivate and forced password reset; groups with member administration and project-level viewer/member/manager grants; server-enforced direct and group project access across boards, search, reports and calendar; multiple configurable project boards with status-column names/order and soft WIP limits; project settings for name, key, description, color, and visibility; multiple project boards with Kanban/Scrum styles, named/reordered status columns, and visual WIP limits; administrator-managed project templates that snapshot project settings and up to 100 starter work items with labels and non-user custom values; configurable work type, status, priority and custom field setup (including text, numeric, date/time, select/radio, user, phone, labels, URL and email types); application name and core branding colors with live preview; eight shared color presets (Ocean Blue, Emerald, Violet, Slate, Midnight, Sunset, Crimson and Teal), plus per-user light, dark or system appearance preference; project boards; create/edit/clone/delete work items; workflow-checked drag-and-drop status transitions; comments with project-checked @mentions, personal work item watches with comment/status alerts, work item links, labels, recent field history, and private attachments; configurable personal and shared dashboards with reorderable work/status/deadline/activity gadgets; month/week/day calendar with project, assignee, work type and status filters; manual work logs and one-active-timer-per-user with date-range timesheets; recurring work schedules for daily, weekly, monthly, yearly and custom day intervals, with end-date or occurrence-count limits; status/overdue reports with spreadsheet-safe CSV export; access-aware visual work search with project/status/priority/type/assignee/due-date criteria, private/shared saved filters, private recent search history with one-click reuse and clear, and bulk status, priority, assignee, and work type changes; in-app notifications for assignment, status changes, watched items, and mentions, with per-user event preferences and mark-as-read controls; read-only paginated audit log with actor/action/entity/date filters and spreadsheet-safe CSV export; responsive local interface.

Still incomplete: remember-me and email/password-reset flow; editable custom RBAC roles and fine-grained permission schemes; project template schemes for workflows/boards/roles (templates currently copy project settings and starter data); deleting work types or statuses; visual workflow editor and transition conditions/validators/actions; rich text/formula custom field types, configurable screens and field contexts; reactions; advanced query support for custom fields and broader date functions, plus saved-filter editing/permissions/history; board quick filters, source-filter integration, Scrum sprint/backlog behavior, and swimlanes; calendar drag-to-reschedule; workload/trend reports; due date notifications and email/SMTP; automation; schedule timezone preferences (recurring schedules run when an authenticated request reaches the app); in-app backup/restore; REST API and tokens; automated test suite. The UI does not present these as implemented.

## Manual database setup

`database/schema.sql` can be imported from phpMyAdmin. The installer is recommended because it also seeds required status, transition, priority, work type data, creates the administrator, and writes the application configuration.

On an existing installation, numbered SQL updates in `database/migrations` are applied automatically on the next request. Keep the database account configured for the application able to create tables so future updates can install their schema changes.

The CSS and JavaScript are also mirrored into the web-root assets folder so XAMPP serves the installer correctly even when Apache ignores .htaccess.

Work tracking also supports a single active timer per user; stopping it records one work log entry. Timer-based and manual work logs appear in the date-range time report.

Search results support server-checked bulk changes to status (workflow-validated), priority, and assignee, with each selected item authorized separately.
