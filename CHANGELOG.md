# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [v1.5.0](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.4.0...v1.5.0) - 2026-12-11

### Security

- Attachments uploaded through the ticket API are now stored under a generated name, and only the last segment of the client's `file_name` is kept for display. The client name used to go straight into the storage path, so an API client could write outside the ticket folder or overwrite another attachment (path traversal, GHSA-hjqg-5xxv-m3p3).

## [v1.4.0](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.3.1...v1.4.0) - 2026-11-26

### Security

- Inbound email bodies are now reduced to text, escaped and stored with their line breaks, for both new tickets and replies. The text part, or the raw HTML part when there was none, used to be stored as markup (stored XSS, GHSA-vjff-3ffr-6rqc). #60

## [v1.3.1](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.3.0...v1.3.1) - 2026-11-17

- Notification emails no longer show raw translation keys: en and pt_BR now define every line the notifications use (greetings, new comment, status change, department, priority and closing lines).
- Subjects no longer repeat the reference the subject prefix already carries.
- pt_BR translations get their accents back.
- Escalation, approval decision and new comment emails show translated labels for the breach type, action, status and comment type.
- A test fails when a notification uses a key a shipped locale lacks.

## [v1.3.0](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.2.1...v1.3.0) - 2026-11-17

- Operators get an email when the requester opens a ticket or replies to one: the assigned operator, or every operator of the department when nobody is assigned.
- Per-department opt-out through the new `email_notifications` column on `service_desk_department_operator` (publish and run the new migration).
- Closing a ticket now sends the closed notification, once, instead of the status change email.
- Every ticket notification has a View Ticket button; set its link with `Ticket::resolveNotificationUrlUsing(...)` (the Filament plugin does it for its panels).
- The comment listener resolves the requester safely when its stored type no longer exists.

## [v1.2.1](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.0.4...v1.2.1) - 2026-10-28

Tests now load the package migrations with jeffersongoncalves/pest-plugin-database-migrations, in the order declared by the service provider, instead of copying the .php.stub files by hand. No runtime changes.

## [v1.0.4](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.0.3...v1.0.4) - 2026-02-07

### Fixed

- Fix `morphTo()` relationship signature in `Ticket::assignedTo()` and `TicketAttachment::uploadedBy()` to use camelCase method name instead of snake_case

## [v1.0.3](https://github.com/jeffersongoncalves/laravel-service-desk/compare/v1.0.2...v1.0.3) - 2026-02-07

### Added

- GitHub Sponsors funding configuration (`.github/FUNDING.yml`)
- Repository topics/tags for better discoverability on GitHub

## [v1.0.2](https://github.com/jeffersongoncalves/laravel-service-desk/compare/1.0.1...v1.0.2) - 2026-02-06

### Added

- Comprehensive README with installation, configuration, usage examples, events, artisan commands, and email integration documentation
- Translated `label()` method to all 12 enums that were missing it: CommentType, HistoryAction, TicketSource, SlaBreachType, EscalationAction, DayOfWeek, ArticleStatus, ArticleVisibility, ServiceCategoryVisibility, ServiceRequestStatus, ApprovalStatus, FormFieldType

### Fixed

- Translation key mismatches in `history_action` (`commented` renamed to `comment_added`)
- Added missing translation keys `category_changed` and `title_changed` in both English and Portuguese

## [1.0.1](https://github.com/jeffersongoncalves/laravel-service-desk/compare/1.0.0...1.0.1) - 2026-02-06

### Fixed

- Correct translation keys in TicketPriority and TicketStatus enums

## [1.0.0](https://github.com/jeffersongoncalves/laravel-service-desk/releases/tag/1.0.0) - 2026-02-05

### Added

- **Core Module** - Ticket management with full lifecycle (status transitions, priorities, assignments, watchers, auto-generated references)
- **Departments & Categories** - Organization units with operators and hierarchical categories
- **Comments & Notes** - Public replies, internal notes, and system comments with attachment support
- **Tags Module** - Polymorphic tagging system for tickets, articles, and services
- **SLA Management** - Policies with business hours, breach detection, near-breach warnings, pause/resume, and escalation rules
- **Knowledge Base** - Articles with versioning, publishing workflow (Draft/Published/Archived), full-text search, feedback collection, and SEO fields
- **Service Catalog** - Service offerings with dynamic form builder, multi-step approval workflows, and automatic ticket creation
- **Email Integration** - Inbound email processing via IMAP, Mailgun, SendGrid, Resend, and Postmark with thread resolution
- **24 Domain Events** - TicketCreated, TicketStatusChanged, SlaBreached, ArticlePublished, ApprovalRequested, and more
- **10 Notification Classes** - Ticket, SLA, escalation, and approval notifications with queue support
- **6 Artisan Commands** - IMAP polling, SLA breach checking, escalation processing, stale ticket closing, email cleanup, SLA recalculation
- **Translations** - English (en) and Brazilian Portuguese (pt_BR)
- **Webhook Controllers** - Signature-verified endpoints for Mailgun, SendGrid, Resend, and Postmark
- **ServiceDesk Facade** - Clean API for all ticket, comment, department, and attachment operations
- **Traits** - HasTickets, IsOperator, and HasSla for easy model integration
- **Full Test Suite** - 244 tests with Pest framework
- **Static Analysis** - PHPStan/Larastan level configuration
- **Code Style** - Laravel Pint formatting
