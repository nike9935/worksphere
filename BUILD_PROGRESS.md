# WorkSphere build progress

## Completed in this workspace

- Created a PHP front controller with a lightweight routing/core layer.
- Added MySQL/PDO schema and an installation wizard that creates the database, schema, seed statuses/workflow/priorities/types, first administrator, random application secret, and local config.
- Implemented sign-in/out, password hashing, lockout throttling, session regeneration, CSRF checks, role checks, forced password change, security headers, and project membership access checks.
- Implemented project creation, project overview, work item creation/editing, project boards, workflow-validated drag-and-drop, comments, work logs, basic access-aware search, and administration for users, statuses and transitions.
- Added an offline, responsive UI using system fonts and local CSS/JavaScript.
- Configured PHP sessions to use WorkSphere's writable `storage/sessions` directory for XAMPP environments where the global PHP temp directory is inaccessible.
- Implemented private work item attachment uploads, permission-checked downloads and deletion, with randomized disk names, extension/MIME validation, size limits, and non-public storage.
- Fixed XAMPP asset delivery by mirroring local CSS/JavaScript at the requested web-root `/assets` URL and verifying actual CSS/JS MIME responses.
- Added XAMPP setup, operational guidance, implemented scope, and known gaps to README.md.

## Next implementation phases

1. Finish first-release access model: project role management, deactivation/reset, login history, and permission scheme tables/service.
2. Add work item detail/history/relations, attachments, labels, watchers, and audit records.
3. Add administration for types, priorities, schemes, workflows, screens, and custom fields.
4. Add configurable boards, filters, and safe advanced search.
5. Add timers, timesheets, reports, dashboards, and calendar.
6. Add notifications, automation, recurring and bulk operations, branding, backup/restore, and API.
7. Add automated integration and authorization tests and run against a configured local MySQL instance.

## Verification status

- PHP syntax checks: all current PHP files passed `php -l` after custom fields, reports and audit additions.
- HTTP smoke check: Apache serves the installer over HTTP 200 with real CSS/JavaScript content types; private storage paths return 403.
- End-to-end integration check: installed against a temporary database, then verified login, project/work creation, workflow transition, comments, timer start/stop, custom field persistence, work links, bulk update, search, reports, time report, calendar, and audit viewer. Removed the temporary database and test configuration afterward; the user's application database remains untouched.
- Automated test suite: not yet implemented.

- Added user deactivation/reactivation with last-admin/self-protection, immediate inactive-session enforcement, administrator password reset with forced change, and configurable work type creation/listing.

- Added project member management with manager/member/viewer roles; managers can add users and remove access while preserving a manager. Added administrator deactivation/reactivation, password reset, last-admin safeguards, and immediate session invalidation for deactivated users. Added work type administration.

- Added configurable custom fields (text, textarea, numeric, date, checkbox, select, URL, email) with required/options validation and flexible persisted values; added them to work creation and card details.
- Added access-aware work status and overdue reports plus date-range work-log report and CSV export with formula-injection protection.
- Added immutable audit events for project/work/user/status/type/custom-field creation, user changes, work transitions and edits, plus a paginated administrator audit viewer.
- Added administrator priority creation and editing, including active/inactive controls enforced by work item creation.
- Added work item relationship links (blocks, blocked by, relates, duplicates, inverse duplicate) with access checks and history entries; related private project content is hidden when the viewer loses access.

- Integration check: connected with local PDO MySQL, created an isolated temporary verification database, installed every schema statement successfully, and removed the temporary database. No application database was created or modified.

- Added start/stop timers with one active timer per user and transactional work-log creation on stop, plus per-card timer controls.
- Added an in-app notification center with mark-read and mark-all-read; assignment and status change events notify relevant users, with project permissions enforced when rendering.

- Added a responsive month calendar for due dates with accessible-project filtering; selecting a project allows creating a work item from a calendar day with that due date prefilled.

- Added edit/delete controls for work logs, restricted to the log author, project manager or system administrator, with audit records and field/date validation.
- Added search-result bulk updates for status, priority and assignee; every work item and workflow transition is validated before a single transaction is committed.

- Added bulk status, priority and assignee updates from search results; the server validates every selected item and every workflow transition before the transaction commits.

- Added persisted application name and primary/sidebar/background/accent color settings, with a live preview and theme variables applied across pages.

- Added work type edit/activate/deactivate controls; inactive types remain linked to existing work but are excluded from new work items.

- Added status rename/color/category and active controls while preserving used statuses; inactive status items stay visible and can transition only to active statuses.
- Fixed and verified installer workflow seeding: status lookup now maps status name to ID correctly.

- Added custom field definition editing and deactivate/reactivate controls; existing values stay in the flexible values table when field settings are changed.

- Added configurable personal and shared dashboards, including default selection, gadget add/remove/reorder, access-scoped assigned work, status totals, due dates, overdue items, and recent notifications.
- PHP syntax check passed for every project PHP file after dashboard changes.

- Extended search bulk operations to change work type as well as status, priority, and assignee. The change validates active work types for every selected item and records per-item history and audit events.


- Added project manager work item cloning and deletion. Clones receive a new project sequence number, retain the source fields and custom values, clear the assignee, and record the clone origin. Deletion is limited to project managers and administrators, requires confirmation, records an audit event, and removes associated attachment files after the database delete succeeds.


- Custom field values are now included in the work item edit dialog for all active field types. Updates validate against field definitions, support clearing optional values, preserve checkboxes and multi-selects, and add history/audit entries for changed values.


- Overview now opens the signed-in user's chosen default dashboard when one is set.
- Read-only comparison of the installed MySQL database against database/schema.sql found all 21 current tables present.


- Added administrator editing for user display name, email, and global role. Role changes are audited, session details refresh for self-profile edits, and safeguards prevent self-demotion or demoting the last active administrator.


- Added administrator-managed groups, group membership, and per-project viewer/member/manager access grants. Central project authorization now combines direct and group roles; project lists, boards, search, reports, calendar, dashboard gadgets, and assignee eligibility account for group access.
- Added a numbered SQL migration runner for installed databases. The group tables were created on the configured XAMPP database through the app's migration path.
- Transactional permission verification passed for private project denial and all three group grant levels. Test records were rolled back.


- Added a project settings screen for authorized project managers and administrators. It updates name, project key, description, color and visibility, prevents duplicate keys, and records old/new values in the audit log.
- PHP syntax checks and XAMPP HTTP checks passed after syncing the settings screen.
- Extended the due date calendar to month, week, and day views with project, assignee, work type, and status filters. Range navigation preserves the active view and filters.

- Calendar month, week, and day views rendered against the installed database; filter controls and the combined filtered query rendered successfully.

- Added a parameterized visual work search builder for text, project, status, priority, work type, assignee/unassigned, and due-date range criteria. Search scope honors direct and group project access.
- Added private and shared saved filters, owner-only deletion, filter visibility checks, and migration 002. Search criteria are validated and all SQL values are bound parameters; field names come from a fixed server-side map.


- Confirmed migration 002 created saved_filters in the installed database. A render check passed for shared filters and denied private filters to a different user; combined filter criteria and quote-containing search text execute safely. Test rows were rolled back.
- Confirmed the served local CSS includes the new search builder styles.


- Added a safe advanced query language for project, work type, status/category, priority, assignee/reporter, summary/description, and created/updated/due dates. Supports boolean operators, parentheses, comparisons, IN, CONTAINS, empty checks, currentUser(), today(), and relative dates; fields are allow-listed and values parameterized.
- Parser checks passed for mixed boolean expressions, IN lists, date offsets, text/empty checks, and rejection of malformed syntax. PHP syntax checks passed across all application and view files.
- Remaining advanced-search scope: custom fields/labels, richer date functions, and saved-filter editing, permissions, and history.

- After syncing to D:\\xampp\\htdocs\\worksphere, all 32 installed PHP files passed syntax checks. The local login route and stylesheet both returned HTTP 200.
- Three advanced search expressions rendered successfully against the configured installed database using read-only queries; no records were created or changed.

- Added paginated audit log filters for actor, action, entity, and inclusive date range, plus CSV export using identical filters. CSV cells beginning with spreadsheet formula characters are escaped.
- Read-only integration checks against the installed database passed for filtered page rendering and CSV header delivery; no records were changed.

- Added labels to work item create/edit, board cards, cloning, database persistence, change history, and audit records. Validation limits each item to 20 unique labels of 50 characters each.
- Advanced query search now supports exact/contains/IN/NOT IN/empty label checks through correlated, parameterized queries. Migration 003 creates the label table on existing installations.
- Label query parser checks passed for all supported operators and rejected unsupported range comparisons.

- Installed-database checks confirmed migration 003 ran, label-based advanced search returned a matching temporary work item, and the board rendered its label. Verification fixtures were enclosed in transactions and rolled back.

- Expanded custom fields with date/time, radio options, single/multiple project-member pickers, phone, and label types. Server validation checks dates, option membership, phone format, and active project membership for user pickers; the database enum update is migration 004.
- The installed database applied migration 004. Transaction-only integration checks covered all six new field types, rejected an invalid phone, and rendered the new board inputs. Test project and field records were rolled back.

- Added administrator-managed project templates: save a snapshot from an existing project, edit template name/description, and delete templates. Project creation now accepts a template and copies its description/color/visibility in the form plus up to 100 starter work items, parent links, labels, and non-user custom values; assignees and user-picker values are intentionally not copied.
- Added migration 005 and project-template navigation/admin UI. The installed database applied the migration.
- Transactional integration checks passed for snapshot creation, project starter-data copying, parent-child links, labels/custom values, and both management/selection UI. All fixtures rolled back.
- Template boundary still remaining: project-specific workflows, boards, role memberships, and reusable configuration schemes are not captured because those are not project-scoped configuration in the current application.

- Added project-manager recurring schedules for daily, weekly, monthly, yearly, and custom day intervals. Rules require an end date or occurrence limit, can be paused/resumed/deleted, and preserve labels/custom values while creating new work with a To Do status. Existing assignees are kept only while they remain active project members; copied due dates move to each scheduled date.
- Due occurrences are generated transactionally on authenticated requests, with row locks, a per-rule catch-up cap, and a per-request generation cap. This avoids a separate worker but means generation waits while the app is idle.
- Migration 006, schedule creation controls, and management page added. Installed-database integration checks passed for due occurrence generation, occurrence limit completion, due dates, labels, and both board/management UI. Temporary records were removed after verification.

- Added eight selectable workspace color presets with live color inputs and preview; custom color choices are validated and persisted separately as the custom preset.
- Added per-user system/light/dark appearance preference, accessible in the workspace header and retained in the user record. Added migration 007.
- Verified all 34 source PHP files and all 35 installed PHP files pass syntax checks. The installed login endpoint returned HTTP 200, migration 007 was applied, and the authenticated branding page rendered with the appearance control and presets.
- Confirmed the installed root page responds with HTTP 200 and the CSS asset URL serves the stylesheet as `text/css` (HTTP 200), addressing the unstyled-page symptom in the screenshot.

- Added personal work item watch lists with unique per-user subscriptions and comment/status notifications. Watch actions require view access and use CSRF protection.
- Added @username comment mentions, capped at 20 unique usernames per comment. Mention notifications are sent only to active users who can see that project, including private-project membership and group access; unauthorized users do not receive private-project content.
- Added migration 008 and board controls for watching/unwatching. PHP syntax checks passed for all 34 source files. Transactional installed-database checks passed for migration, watcher uniqueness, private-project visibility, authorized mentions, and notification persistence; all fixtures rolled back. The real board renderer showed the watcher and mention controls.

- Added per-user in-app notification preferences for assignment, watched-item status changes, watched-item comments, and @mentions. Preferences default to enabled until changed, are stored per account, and are enforced by the notification service. The notification center now includes the controls and retains mark-one/all-read actions. Added migration 009.

- Added private per-user recent search history with one-click reuse and clear controls. Queries are stored as normalized JSON parameters, never executed from the history record, and retained to the latest 50 per user. Added migration 010.
- Migration 009 is active on the installed database. Transactional checks confirmed disabled notification events are suppressed, enabled events are stored, and the authenticated notification center renders its preference controls.
- Added private recent-search history as migration 010. A real `SearchController` render stored the validated query as normalized JSON and displayed its reusable link; test data was rolled back. All 35 installed PHP files passed syntax checks; the local login and stylesheet returned HTTP 200.

- Added migration 011 for multiple boards per project. Existing projects receive a default board, and newly created projects start with one. Project managers can create, rename, select a default, and remove boards; choose Kanban/Scrum style; rename/reorder status columns; and set soft WIP limits. Board views switch between configurations and show WIP counts; card movement still uses the existing workflow-checked status transitions.
- Migration 011 is applied on the installed database and all existing projects have a board. Transactional checks created a temporary project and alternate Scrum-labeled board, rendered its board selector, custom column label, WIP count, and board-management controls, then rolled back the fixture. All 36 installed PHP files passed syntax checks; login and CSS endpoints returned HTTP 200.
