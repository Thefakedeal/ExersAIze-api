# Web Authentication Pages

## Status

Completed

## Overview

The application provides responsive web login and registration pages, plus a home-page logout control. The pages use Blade, Tailwind CSS, and client-side JavaScript, and they submit credentials to the existing Laravel Sanctum token API rather than introducing a separate session-based authentication system.

## Motivation

The Sanctum API endpoints already supported token-based registration and login for mobile clients, but there was no browser interface for those endpoints. The web pages give browser users a consistent, accessible way to create an account, sign in, and end their session while reusing the existing backend authentication behavior.

## Objectives

- Provide usable login and registration pages for the web application.
- Reuse the existing `/api/login` and `/api/register` endpoints.
- Keep API communication and credential storage separate from form UI behavior.
- Handle validation errors, API errors, loading states, and successful authentication.
- Provide a way to log out from the home page.

## Requirements

### Functional

- Login with email and password.
- Show and hide password values.
- Provide a "Remember me" option.
- Provide a placeholder "Forgot password?" link.
- Register with name, email, password, and password confirmation.
- Validate required fields, email format, password length, and password confirmation on the client.
- Display server-side validation and authentication errors.
- Disable the submit button and show a loading state while a request is in flight.
- Link the login and registration pages to each other.
- Show a logout control on the home page when an authenticated token exists.
- Revoke the current token and clear browser storage on logout.

### Non-functional

- Responsive across desktop, tablet, and mobile.
- Consistent styling across both pages.
- Accessible labels, focus states, error associations, and status messages.
- Reuse the existing Sanctum API and project dependencies.
- Do not add a second backend authentication implementation.

## Expected Behaviour

- `GET /login` renders the login page.
- `GET /register` renders the registration page.
- Submitting a valid login calls `POST /api/login` and stores the returned token and user.
- Submitting a valid registration calls `POST /api/register` and stores the returned token and user.
- A successful login or registration redirects to the home page.
- A failed request displays the API error, and validation errors are associated with the relevant fields.
- Password visibility buttons toggle the input type and update their accessible labels.
- "Remember me" stores the token in `localStorage`; without it, the token is stored in `sessionStorage`.
- The home page reveals a logout control when a token is present.
- Logging out calls `POST /api/logout`, clears stored authentication data, and redirects to `/login`.
- The "Forgot password?" link displays a placeholder notice because password reset is not implemented.

## Acceptance Criteria

- Both pages render successfully without authentication.
- Login and registration requests reach the existing Sanctum API endpoints.
- Client and server validation errors are visible and accessible.
- Submit buttons expose loading and disabled states during requests.
- Successful authentication stores the token and redirects to the home page.
- The logout control appears only when a token is stored.
- Logout clears browser storage and redirects to the login page.
- The pages render responsively without horizontal overflow.
- The authentication API client can be reused by future authenticated pages.

## Dependencies

- Laravel Sanctum token authentication endpoints in `routes/api.php` and `app/Http/Controllers/AuthController.php`.
- Existing user validation in `LoginRequest` and `RegisterRequest`.
- Tailwind CSS 4 and the Vite asset pipeline.
- Instrument Sans font configured through `vite.config.js`.

## Implementation Plan

1. Add named web routes for the login and registration views.
2. Create a shared authentication layout and reusable Blade components for the card, inputs, password inputs, alerts, and submit button.
3. Add a reusable JavaScript API client for login, registration, logout, token storage, and current-user access.
4. Add form behavior for validation, error rendering, loading states, and password visibility.
5. Add home-page navigation behavior that reveals logout when a token exists.
6. Add feature tests for the rendered pages and logout control markup.
7. Update the API, architecture, development, and changelog documentation.

## API Changes

No backend endpoints or response contracts were added or changed. The web pages consume the existing:

- `POST /api/login`
- `POST /api/register`
- `POST /api/logout`

## Database Changes

None. The feature uses the existing `users` and `personal_access_tokens` tables.

## Technical Decisions

- **Reuse the token API:** The pages call the existing Sanctum endpoints instead of creating web session routes or duplicating controller logic.
- **Reusable auth client:** `resources/js/auth/client.js` owns API requests, error normalization, token storage, and exported login/register/logout helpers. UI concerns remain in `forms.js` and `navigation.js`.
- **Browser storage:** The API issues bearer tokens. The login page stores them in `localStorage` when "Remember me" is selected and in `sessionStorage` otherwise. Registration uses session storage because it has no remember option.
- **Confirm password is a UI concern:** The API does not accept a confirmation field, so the client validates that the two password fields match before sending only the required fields.
- **Safe no-JavaScript fallback:** Forms use `method="post"` and a page action so a submission without JavaScript cannot place credentials in the query string. A `<noscript>` message explains that JavaScript is required.
- **Shared visual system:** The authentication pages use a dedicated layout, Tailwind theme tokens, and reusable components to keep both pages consistent. Dark mode follows the existing `prefers-color-scheme` approach.
- **Home logout redirect:** Logout redirects to the login page because there is no authenticated dashboard yet.

## Implementation Summary

- Added `login` and `register` web routes.
- Added responsive layout and reusable auth components under `resources/views/components/auth/`.
- Added the login and registration pages under `resources/views/auth/`.
- Added shared theme tokens and typography styling in `resources/css/app.css`.
- Added `resources/js/auth/client.js`, `resources/js/auth/forms.js`, and `resources/js/auth/navigation.js`.
- Added a home-page logout control to `resources/views/welcome.blade.php`.
- Added `tests/Feature/AuthPagesTest.php` covering page rendering and the logout control.
- Updated the README, API reference, architecture, development guide, changelog, and feature documentation.

## Testing

- `composer test` passed: Pint, PHPStan, and **20 Pest tests with 116 assertions**.
- `npm run build` completed successfully.
- Headless browser checks confirmed:
  - Login and registration pages render on desktop and mobile.
  - The shared authentication layout renders in dark mode.
  - Client-side validation and server error rendering.
  - Password visibility toggles.
  - Successful token storage and redirect behavior.
  - Home-page logout control visibility with and without a token.
  - `POST /api/logout` sends the stored bearer token.
  - Logout clears browser storage and redirects.

## Known Limitations

- Successful authentication redirects to the existing home page because no authenticated dashboard exists yet.
- Password reset is not implemented; the link only displays a placeholder notice.
- There is no authenticated area that consumes the stored token beyond logout.
- The browser token API remains subject to the security properties of browser storage and should be reviewed before adding sensitive authenticated pages.
- Authentication requires JavaScript.

## Future Improvements

- Implement the password reset flow.
- Add an authenticated dashboard that uses the stored token.
- Add a shared authenticated navigation component with user details and logout.
- Add token expiry, refresh, or re-authentication behavior if the API policy changes.
- Consider automated browser tests if the project adds a browser testing dependency.
