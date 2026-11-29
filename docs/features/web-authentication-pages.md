# Web Authentication Pages

## Status

Completed

## Overview

The application provides responsive web login and registration pages, plus a home-page logout control. The pages use Blade, Tailwind CSS, and a small amount of client-side JavaScript for progressive enhancements such as password visibility toggles. Authentication is handled through Laravel's session-based `web` guard, not through Sanctum bearer tokens.

## Motivation

Browser users need a consistent, accessible way to create an account, sign in, and end their session. Using Laravel's session guard for the web frontend follows Laravel conventions, gives server-side control over authentication state, and keeps the Sanctum token API available for mobile and API consumers.

## Objectives

- Provide usable login and registration pages for the web application.
- Authenticate web users through Laravel session cookies.
- Keep the existing Sanctum token API intact for mobile/API clients.
- Handle validation errors, authentication failures, loading states, and successful authentication.
- Provide a way to log out from the home page.

## Requirements

### Functional

- Login with email and password.
- Show and hide password values.
- Provide a "Remember me" option.
- Provide a placeholder "Forgot password?" link.
- Register with name, email, password, and password confirmation.
- Validate required fields, email format, password length, and password confirmation on the server.
- Display server-side validation and authentication errors.
- Disable the submit button and show a loading state while a request is in flight.
- Link the login and registration pages to each other.
- Show a logout control on the home page when an authenticated session exists.
- Invalidate the session and CSRF token on logout.

### Non-functional

- Responsive across desktop, tablet, and mobile.
- Consistent styling across both pages.
- Accessible labels, focus states, error associations, and status messages.
- Reuse the existing `User` model and project dependencies.
- Rate-limit login and registration attempts.

## Expected Behaviour

- `GET /login` renders the login page.
- `GET /register` renders the registration page.
- Submitting a valid login posts to `POST /login` and creates an authenticated session.
- Submitting a valid registration posts to `POST /register`, creates the user, and creates an authenticated session.
- A successful login or registration redirects to the home page or the originally requested URL.
- A failed submission redirects back, preserves old input, and displays errors associated with the relevant fields.
- Password visibility buttons toggle the input type and update their accessible labels.
- "Remember me" controls session lifetime through Laravel's remember cookie.
- The home page shows a logout control when a session exists.
- Logging out posts to `POST /logout`, invalidates the session, regenerates the CSRF token, and redirects to the home page.
- The "Forgot password?" link displays a placeholder notice because password reset is not implemented.

Redirect destinations were later made role-aware by [Role-based home routing](role-based-home-routing.md): users with the `dashboard` permission now land on the dashboard, while other signed-in users stay on the user home screen.

## Acceptance Criteria

- Both pages render successfully without authentication.
- Login and registration requests create a server-side session.
- Server validation errors are visible and accessible.
- Submit buttons expose loading and disabled states during requests.
- Successful authentication redirects to the home page.
- The logout control appears only when a session exists.
- Logout invalidates the session and redirects.
- The pages render responsively without horizontal overflow.
- Authenticated users are redirected away from login and registration pages.

## Dependencies

- Laravel session-based `web` guard configured in `config/auth.php`.
- `App\Http\Controllers\WebAuthController` for session login, registration, and logout.
- Tailwind CSS 4 and the Vite asset pipeline.
- Instrument Sans font configured through `vite.config.js`.

## Implementation Plan

1. Add named web routes for the login and registration views and their POST handlers.
2. Create a shared authentication layout and reusable Blade components for the card, inputs, password inputs, and submit button.
3. Add server-side validation and error display to the login and registration forms.
4. Add a small JavaScript module for password visibility toggles and the forgot-password placeholder.
5. Add a server-rendered home-page logout control visible only to authenticated users.
6. Add a rate limiter for the login and registration routes.
7. Add feature tests for page rendering, authentication flows, validation, redirects, and logout.

## API Changes

No API endpoints or response contracts were added or changed. The mobile/API consumers continue to use:

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`

The web frontend now uses these new routes:

- `POST /login`
- `POST /register`
- `POST /logout`

## Database Changes

None. The feature uses the existing `users` table and Laravel session storage.

## Technical Decisions

- **Session over token storage for the web:** The web pages use Laravel's session guard so authentication state lives on the server. This avoids storing bearer tokens in browser storage and follows Laravel conventions for server-rendered pages.
- **Sanctum API remains unchanged:** The existing token-based endpoints in `routes/api.php` and `AuthController` are kept intact for mobile clients.
- **Reusable auth components:** Blade components under `resources/views/components/auth/` share markup and styling between the login and registration pages.
- **Server-side validation:** All validation runs in `WebAuthController`. Client-side enhancements remain limited to password toggles and the placeholder forgot-password note.
- **Remember me:** The login form includes a remember checkbox; Laravel handles the remember cookie lifetime through `Auth::attempt($credentials, $remember)`.
- **Rate limiting:** A `login` rate limiter allows five attempts per minute per IP and is applied to the `POST /login` and `POST /register` routes.
- **Logout security:** `logout()` calls `Auth::logout()`, invalidates the session, and regenerates the CSRF token.
- **Shared visual system:** The authentication pages use a dedicated layout, Tailwind theme tokens, and reusable components to keep both pages consistent. Dark mode follows the existing `prefers-color-scheme` approach.
- **Home logout redirect:** Logout redirects to the home page.

## Implementation Summary

- Added `login`, `register`, and `logout` web routes protected by `guest` and `auth` middleware.
- Added `app/Http/Controllers/WebAuthController.php` for session-based authentication.
- Added a `login` rate limiter in `App\Providers\AppServiceProvider`.
- Updated the login and registration pages to post to the new web routes with `@csrf` and server-side error display.
- Updated `resources/views/components/auth/input.blade.php` and `password-input.blade.php` to render validation errors.
- Updated `resources/views/welcome.blade.php` to render the logout control only for authenticated users via an `@auth` form.
- Simplified `resources/js/auth/forms.js` to keep only password toggles and the forgot-password note.
- Removed `resources/js/auth/client.js` and `resources/js/auth/navigation.js`, which were only used for token-based web auth.
- Added `tests/Feature/WebAuthenticationTest.php` covering login, registration, logout, validation, and redirects.
- Updated `tests/Feature/AuthPagesTest.php` to assert the new form actions and server-side logout visibility.

## Testing

- `composer test` passed: Pint, PHPStan, and **30 Pest tests with 163 assertions**.
- `npm run build` completed successfully.
- Feature tests verify:
  - Login and registration pages render for guests.
  - Valid credentials create a session and redirect home.
  - Invalid credentials or missing fields redirect back with errors and old input.
  - Registration creates a user and signs them in.
  - Logout invalidates the session and redirects.
  - Authenticated users are redirected away from login and register pages.
  - The home-page logout control is shown only to authenticated users.

## Known Limitations

- At the time of this feature, successful authentication redirected to the home page because no dashboard existed. Role-based home routing now sends permitted users to the dashboard instead.
- Password reset is not implemented; the link only displays a placeholder notice.
- At the time of this feature, the only authenticated area was the home-page logout control. The user home and dashboard were added later by [Role-based home routing](role-based-home-routing.md).

## Future Improvements

- Implement the password reset flow.
- Add an authenticated dashboard.
- Add a shared authenticated navigation component with user details and logout.
- Consider automated browser tests if the project adds a browser testing dependency.
