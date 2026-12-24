# Changelog - subticket-manager

All notable changes to this plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Nothing yet

### Changed
- Nothing yet

### Deprecated
- Nothing yet

### Removed
- Nothing yet

### Fixed
- Nothing yet

### Security
- Nothing yet

## [2.2.0] - 2026-12-24

Base: upstream v2.1.1 (6bd1975)

Merges upstream v2.1.0 and v2.1.1, which fix GHSA-rwj8-69p4-ww6m. This fork had closed the same gaps in 2.0.5 to 2.0.9; where the two versions differed, the stricter rule stays. `scp/subtickets.php` and `scp/ajax-subticket.php` have changed: if `scp/` is not writable for the web server, copy both from `scp-files/`.

### Added
- The child ticket list in the ticket view starts collapsed from four tickets on. The line above it shows how many there are and how many are still open. Uses the browser's own `<details>`, so it works with the keyboard and without JavaScript.

### Changed
- A subticket from the new-ticket form is linked only if the agent's role in the department of the new ticket has the permission `ticket.link`; the permission on the parent alone is no longer enough.
- Both queue indicators (script and queue column) count only subtickets the agent sees in osTicket's ticket lists.
- The panel no longer tells how many child tickets are hidden from the agent, and its badge counts the visible ones only.
- The hierarchy overview applies the agent's ticket visibility in the query, so its limit of 100 covers tickets the agent may see instead of the first 100 of the installation.
- CI: all GitHub actions pinned to commit SHAs instead of tags; actionlint runs from the shared action in `github-config-security-workflow` with checksum check (security workflow v1.2.1).

### Removed
- The `version` action of `scp/ajax-subticket.php`.

### Fixed
- Parent tickets are found by numbers with leading zeros or letters (upstream issue #20).
- The queue indicator script is added to staff HTML pages only: printing a ticket sends a valid PDF again, and exports stay unchanged.
- Browsers load the panel script again after an update.
- Opening the new-ticket form without a parent forgets the parent of an earlier, abandoned subticket form.

### Security
- The batch parent status counted child tickets the agent cannot access.

## [2.0.9] - 2026-10-27

### Changed
- License metadata matches the license grant: `composer.json` and the file header say `GPL-2.0-or-later` (the notice grants "version 2 or (at your option) any later version"; `composer.json` said `GPL-2.0-only`). `LICENSE` keeps the author's notice and now carries the full GPL-2.0 text, which the license requires to accompany the program (upstream issue #8).

### Security
- Linking a ticket that already has a parent moved it away from that parent without checking access to it. Re-parenting now requires the link permission on the current parent as well, the same check unlinking makes (rest of upstream issue #7).
- The batch parent status used by the queue indicator reported child counts for any ticket ID. Counts are now given only for tickets the agent may view; other IDs answer like a ticket without children.
- An unknown parent number in a link request answered differently from a parent the agent cannot access, which told which ticket numbers exist. Both now get the same access-denied message.

## [2.0.8] - 2026-10-26

### Security
- The hierarchy overview (`scp/subtickets.php`) listed up to 100 hierarchies with ticket number, subject and status across all departments to every agent; it only checked `isStaff()`. It now applies the rule of the ticket-view panel: children the agent cannot view are left out, parents the agent cannot view are shown without number, subject or link, and a parent with only hidden children does not appear. The rule lives in `src/UI/OverviewFilter.php`.

### Changed
- The release workflow reads the tag from `env` and accepts `vX.Y.Z` and `vX.Y.Z-rc.N` only, instead of expanding the tag input straight into shell code.

## [2.0.7] - 2026-10-26

### Changed
- `plugin.php` `url` points at this fork. osTicket's *Plugin Update Check* resolves the repository from that field and compares the installed version with the latest GitHub release there; with the upstream URL (latest release v2.0.3) an installation of this fork never saw its own releases.

## [2.0.6] - 2026-10-26

### Added
- `tools/build-zip.sh` builds the release package from `.releaseinclude`. It refuses a `vendor/` from a development install, a class under `src/` that is not listed, and a literal secret or local path in the staged files; the archive is reproducible for a given commit.
- `Release` workflow: runs on a `v*` tag or by hand for an existing tag, checks that `plugin.php` matches the tag, builds the package, takes the release notes from the matching `CHANGELOG.md` section and uploads `subticket-manager-vX.Y.Z.zip`.
- Issue templates (bug, feature, compatibility) with a private security-advisory link, a pull request template, Dependabot for GitHub Actions and the Composer dev dependencies, and `.gitattributes` forcing LF.
- `SECURITY.md` with the in-scope and out-of-scope list of the 2.0.5 audit, `CONTRIBUTING.md` with setup, checks, conventions and the release process, `README.de.md`, and `docs/INSTALL.md` + `docs/INSTALL.de.md` with abort points, kill switch, smoke test and security gate.

### Changed
- README restructured: requirements, short install, testing, known limitations (no auto-close, `scp/` must be writable, JavaScript is served from `include/plugins/` and osTicket's `include/.htaccess` denies it) and a troubleshooting table; the full install guide moved to `docs/`.
- Documentation: the Apache exception for `include/plugins/<dir>/js/` uses `Order allow,deny` + `Allow from all` + `Require all granted`; a bare `Require all granted` does not override osTicket's 2.2-style `Deny from all` (verified on Apache 2.4.69). README and INSTALL state what the live smoke test on osTicket 1.18.4 verified and what remains unverified, and INSTALL has a troubleshooting row for the disabled instance of 2.0.5.
- CI: `ci.yml` is replaced by `validate.yml`. Lint and PHPUnit run on PHP 7.4 to 8.3, `composer validate --strict` and a build of the release package run once, `actionlint` checks the workflows, and a `Gate` job aggregates everything for branch protection. Actions are pinned to major versions, the workflow also runs weekly.

### Fixed
- The plugin instance that `enable()` creates on install stayed **disabled** on osTicket 1.18.4, so the plugin never bootstrapped until an admin enabled the instance by hand under *Instances*. osTicket stores the new instance through the configuration form; that request carries no limit values, and `pre_save()` (introduced in 2.0.5) rejected the empty fields. An empty limit now means the default, and `enable()` passes every option explicitly. Found on a live install, covered by `ConfigPreSaveTest`.
- The queue indicator loader was injected into the **client portal's** `tickets.php` as well, because the staff check relied on `STAFFINC_DIR`, which osTicket defines for every request. The loader is now limited to queue pages under `scp/`. Found on a live install, covered by `QueueIndicatorScopeTest`.

## [2.0.5] - 2026-10-26

### Added
- The hierarchy limits from the plugin configuration are now enforced when tickets are linked: `max_depth`, `max_children`, `require_parent_open` and `allow_nested_subtickets`. Values outside their range are rejected when the configuration is saved.
- `TicketAccessGuard`: one place that answers "may this agent view / link this ticket", backed by osTicket's `Ticket::checkStaffPerm()` and the `ticket.link` role permission.

### Changed
- Linking a ticket now resolves the parent number first and checks the agent's permission on both tickets before anything is written.
- The parent-chain walk refuses a link when the chain revisits a ticket or is longer than 10 levels, instead of treating it as safe.
- `batch_parent_status` is rate limited like the other AJAX actions.
- The debug log (when `SUBTICKET_DEBUG` is on) is written to the system temp directory with mode 0600 and never through a symlink; `SUBTICKET_DEBUG_LOG` overrides the path.
- AJAX errors return a generic message; the exception detail goes to the server error log only (`Throwable`, not just `Exception`).
- CI workflow runs with `contents: read` permissions.

### Removed
- AJAX action `create` and the matching JavaScript method. It bypassed `Ticket::open()` and therefore the agent's create permission and department; the UI never used it (new subtickets go through the regular new-ticket form).
- Configuration options that nothing read: `auto_close_parent`, `cascade_hold`, `cascade_assignment`, `show_children_in_queue`, `notify_on_auto_close` (upstream issue #6). Auto-close is not implemented.
- `scp/apps.php`. It was copied into osTicket's `scp/` directory on every enable but linked from nowhere (the admin overview is registered as `subtickets.php`). Uninstall still removes a copy left by an earlier version.
- German strings in the otherwise English admin overview page.

### Fixed
- All queries respect osTicket's configurable table prefix (`TABLE_PREFIX` in `ost-config.php`) through the new `Table::name()` helper. Installations with a prefix other than `ost_` got "Ticket not found" on every lookup, and `isCompatible()` reported a false negative (upstream PR #5, completed).
- The foreign-key existence check is scoped to the current database schema and the constraint's own name.
- `.releaseinclude` lists `src/Security/TicketAccessGuard.php` and `src/Database/Table.php`, so the release package contains them.
- Uninstall cleanup works on MySQL: `DROP COLUMN IF EXISTS` and `DROP INDEX IF EXISTS` are MariaDB-only and are replaced by an existence check in PHP.
- `js/queue-indicator.js` used `arguments.callee` under `'use strict'`, which throws a `TypeError` whenever jQuery is not loaded yet, so the retry never ran.
- `composer.json` declared MIT while `LICENSE`, the README and the code headers say GPL-2.0 (upstream issue #8). The manifest URL in `plugin.php` pointed to a repository that no longer exists; its description still said "(Phase 3)".
- README: the link to a German version that never existed is gone, the feature list no longer claims an auto-close workflow, the configuration section lists the options that exist, and the troubleshooting entry about closed parents refers to `require_parent_open`.

### Security
- The `subticket_parent` hand-off from the ticket view to the new-ticket form could be set from any page, including the client portal, never expired, and was applied with a raw UPDATE without checking who the agent was or whether the parent was accessible. The candidate is now only accepted from `scp/tickets.php?a=open`, expires after 10 minutes, and is consumed only in a staff request by an agent who may link the parent, through the same checks as a manual link.
- `action=children` returned the children of any ticket id to any agent; it now requires view access to the parent and leaves out children the agent may not view (upstream issue #7).
- `link` and `unlink` checked only the current ticket; the other end of the link is now checked as well (upstream issue #7).
- `canAccessDept()` was called with an integer where osTicket expects a `Dept` object, so it always returned `false` and only admins could link or unlink, and admins could do so across all departments. Replaced by `Ticket::checkStaffPerm()`.
- The ticket-view panel was rendered for the `object.view` signal of the client portal as well, showing parent and child ticket numbers and subjects to clients. The panel is now staff-only, redacts a parent the agent may not view and hides children the agent may not view.
- `action=version` disclosed absolute paths, file sizes and timestamps, the PHP version and OPcache status to every agent; it is admin-only and returns the plugin version only.
- Dev dependency `phpunit/phpunit` updated past CVE-2026-24765 (not part of the release package).

## [2.0.4] - 2026-10-26

### Fixed
- Queue indicator loader is now inserted into `<head>` via an output buffer instead of being echoed during plugin bootstrap. The echo landed in front of `<!DOCTYPE html>`, which put the staff pages into quirks mode and positioned osTicket's dialogs (e.g. the due date editor) off-screen on long ticket pages. PJAX fragments keep receiving the loader at the top, as before.

## [2.0.3] - 2026-05-26

### Changed
- add git workflow files to .gitignore
- untrack .phpunit.result.cache (already in .gitignore)

### Fixed
- resolve plugin directory dynamically instead of hardcoded path (#4)

## [2.0.2] - 2026-02-03

### Changed
- added test file to .gitignore
- add @disregard annotation and return type for IDE compatibility

### Fixed
- accept null changes from Signal::send() in model.updated handler

## [2.0.1] - 2025-12-16

### Fixed
- prevent duplicate event handlers and double AJAX requests
- allow admin users to bypass department access check
- support alphanumeric ticket numbers in parent linking

## [2.0.0] - 2025-12-16

### Changed
- improve vendor section documentation in .releaseinclude
- extract God Class into PSR-4 service architecture
- improve code quality and security

### Fixed
- remove debug logging calls causing production errors

## [1.0.2] - 2025-11-08

### Changed
- Remove console logs and reduce production log noise

## [1.0.1] - 2025-11-06

### Changed
- Add build artifacts to .gitignore

### Fixed
- Load queue indicators on all queue pages, not just tickets.php

## [1.0.0] - 2025-11-06

### Changed
- Add FAQ page reference and fix GitHub links
- Add GitHub Actions workflow for PHP testing
- Initial repository setup for Subticket Manager Plugin

### Fixed
- Update SQL query assertion to match actual implementation
- Update phpunit.xml.dist to match actual project structure
- Lock doctrine/instantiator to 1.x for PHP 7.4/8.0 support
- Make annotate() method static in QueueColumnAnnotation mock
- Add QueueColumnAnnotation mock for PHPUnit tests
- Add missing Queue mock for PHPUnit tests

[2.2.0]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.2.0
[2.0.9]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.9
[2.0.8]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.8
[2.0.7]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.7
[2.0.6]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.6
[2.0.5]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.5
[2.0.4]: https://github.com/studio-prisma/osticket-subticket-manager/releases/tag/v2.0.4
[2.0.3]: https://github.com/markus-michalski/osticket-subticket-manager/releases/tag/v2.0.3
