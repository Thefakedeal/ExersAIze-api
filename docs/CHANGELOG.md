# Changelog

Notable project changes are recorded here. This document follows the Keep a Changelog style; it does not attempt to list every file change.

## [Unreleased]

### Added

- Added initial project documentation covering setup, the current API surface, architecture, development workflow, and feature-documentation guidance.
- Added Sanctum token-based API authentication endpoints for registration, login, logout, and the authenticated user, with token-only Sanctum configuration.
- Added feature tests for API registration, login, logout, validation, and token revocation.
- Added API authentication documentation with request parameters and example responses.
- Added Spatie Laravel Permission role-based access control, superuser gate bypass, and permission middleware aliases.
- Added the `users:create-superuser` Artisan command with argument and interactive prompt support.
- Added tests for role and permission checks and superuser creation behavior.
- Added roles and permissions documentation, including CLI usage examples.
- Added responsive web login and registration pages backed by the existing Sanctum token API, with shared client-side authentication, validation, loading, and error-handling logic.
- Added a home-page logout control that revokes the current token and clears the stored browser session.
- Replaced the web authentication mechanism with Laravel session-based authentication via `WebAuthController`, while preserving the Sanctum token API for mobile/API clients.
- Added rate limiting for web login and registration attempts.
- Added feature tests for session-based web authentication, validation, redirects, and logout.
- Added role-based home routing: a public welcome screen for guests, a personalized home screen for signed-in users, and a permission-gated dashboard at `/dashboard`.
- Added the `dashboard` permission, seeded idempotently and assigned to the `superuser`, `admin`, and `moderator` roles, with the superuser gate bypass preserved.
- Added the `permission_redirect` middleware for gate-checked web routes that redirect unauthorized users instead of returning a 403.
- Added dashboard, welcome, and user-home Blade views with an extensible dashboard layout.
- Added feature tests for home routing, dashboard access control, seeder behavior, and invalid API tokens.
