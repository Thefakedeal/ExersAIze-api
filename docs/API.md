# API Reference

## Overview

The application exposes a JSON API for mobile clients under the `/api` prefix. Authentication uses Laravel Sanctum personal access tokens sent as bearer tokens. The API is token-only: Sanctum stateful (cookie/SPA) authentication is disabled, and there is no `/sanctum/csrf-cookie` requirement.

The API provides registration, login, logout, current-user endpoints, and public, read-only exercise endpoints. Domain-specific exercise endpoints are read-only and require no authentication; create, update, and delete are only available through the web dashboard.

The application also provides `/login` and `/register` web pages. Their client-side JavaScript submits to `POST /api/login` and `POST /api/register`; the pages do not add session-based web authentication.

## Base URL

Requests are relative to the application URL configured in `APP_URL`. With the default local configuration:

```
http://localhost:8000/api
```

Send `Accept: application/json` on every request. Send `Content-Type: application/json` on requests with a JSON body.

## Authentication

- `POST /api/register` and `POST /api/login` return a plain-text access token. Store it securely on the device. The web authentication pages store it in `localStorage` when "Remember me" is selected and in `sessionStorage` otherwise.
- Protected endpoints require the header `Authorization: Bearer <token>`.
- Tokens are stored as SHA-256 hashes in the `personal_access_tokens` table. The plain-text token is returned only once, when it is issued.
- `POST /api/logout` revokes only the token used for the current request. Tokens issued to other devices remain valid.
- Tokens use the default `['*']` abilities and do not expire by default (`sanctum.expiration` is `null`). They remain valid until revoked.
- No cookie-based or stateful SPA authentication is configured.

The exercise endpoints are public and do not require a bearer token. All other API endpoints listed below are protected by `auth:sanctum`.

## Authorization

The application includes role-based access control using Spatie Laravel Permission. Users can receive roles, and roles can receive permissions. See [Roles and permissions](AUTHORIZATION.md) for the data model, superuser command, and middleware examples.

The exercise endpoints are public. The remaining API endpoints require only a valid Sanctum token; no endpoint currently requires a specific role or permission. Authentication responses do not include roles or permissions, and the `GET /api/user` response remains the hidden-field-filtered user model. Future permission-protected routes should use the `permission`, `role`, `role_or_permission`, or built-in `can` middleware, or a policy that calls `$user->can()`.

## Response conventions

Success responses are JSON objects. Authentication responses share this shape:

```json
{
  "message": "Login successful.",
  "user": {
    "id": 1,
    "name": "Jane Doe",
    "email": "jane@example.com"
  },
  "token": "1|plain-text-token",
  "token_type": "Bearer"
}
```

The `user` object contains only `id`, `name`, and `email`. Passwords, password hashes, remember tokens, and other internal fields are never returned.

Errors use the corresponding HTTP status code and a JSON body:

- **422 Unprocessable Entity**: request validation failed.
- **401 Unauthorized**: credentials are incorrect, or the bearer token is missing or invalid.

Validation errors use Laravel's default error structure:

```json
{
  "message": "The email field is required. (and 1 more error)",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

Authentication errors return a `message` field:

```json
{
  "message": "The provided credentials are incorrect."
}
```

```json
{
  "message": "Unauthenticated."
}
```

## Endpoints

### Register

`POST /api/register`

Creates a user, hashes the password, and issues an access token. No authentication is required.

#### Request parameters

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | Yes | Maximum 255 characters |
| `email` | string | Yes | Valid email address, maximum 255 characters, not already registered |
| `password` | string | Yes | Uses the application's default password rule; minimum 8 characters outside production, stronger requirements in production |
| `device_name` | string | No | Maximum 255 characters; stored as the token name. Defaults to `mobile` |

#### Example request

```http
POST /api/register HTTP/1.1
Content-Type: application/json
Accept: application/json

{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "correct-horse-battery",
  "device_name": "iPhone"
}
```

#### Success response

`201 Created`

```json
{
  "message": "Registration successful.",
  "user": {
    "id": 1,
    "name": "Jane Doe",
    "email": "jane@example.com"
  },
  "token": "1|plain-text-token",
  "token_type": "Bearer"
}
```

#### Validation error

`422 Unprocessable Entity`

```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

---

### Login

`POST /api/login`

Validates the supplied credentials and issues a new access token. No authentication is required. An incorrect email or password returns the same generic error to avoid revealing whether an account exists.

#### Request parameters

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `email` | string | Yes | Valid email address, maximum 255 characters |
| `password` | string | Yes | Non-empty string |
| `device_name` | string | No | Maximum 255 characters; stored as the token name. Defaults to `mobile` |

#### Example request

```http
POST /api/login HTTP/1.1
Content-Type: application/json
Accept: application/json

{
  "email": "jane@example.com",
  "password": "correct-horse-battery",
  "device_name": "Pixel"
}
```

#### Success response

`200 OK`

```json
{
  "message": "Login successful.",
  "user": {
    "id": 1,
    "name": "Jane Doe",
    "email": "jane@example.com"
  },
  "token": "2|plain-text-token",
  "token_type": "Bearer"
}
```

#### Incorrect credentials

`401 Unauthorized`

```json
{
  "message": "The provided credentials are incorrect."
}
```

---

### Logout

`POST /api/logout`

Revokes the access token used to authenticate the request. Requires the `auth:sanctum` guard and a valid bearer token. The request has no body.

#### Example request

```http
POST /api/logout HTTP/1.1
Accept: application/json
Authorization: Bearer 1|plain-text-token
```

#### Success response

`200 OK`

```json
{
  "message": "Logged out successfully."
}
```

#### Missing or invalid token

`401 Unauthorized`

```json
{
  "message": "Unauthenticated."
}
```

---

### Current user

`GET /api/user`

Returns the authenticated user. Requires the `auth:sanctum` guard and a valid bearer token.

The response is the user model without hidden fields; it is not wrapped in a `data` key and is not identical to the `user` object returned by the authentication endpoints.

#### Example response

`200 OK`

```json
{
  "id": 1,
  "name": "Jane Doe",
  "email": "jane@example.com",
  "email_verified_at": null,
  "created_at": "2026-11-28T10:00:00.000000Z",
  "updated_at": "2026-11-28T10:00:00.000000Z"
}
```

The `password` and `remember_token` attributes are hidden.

## Exercises

The exercise endpoints provide a public, read-only catalog of exercises for mobile/API clients. The list endpoint returns every exercise at once, ordered by name. No bearer token is required.

### List exercises

`GET /api/exercises`

Returns the full list of exercises ordered by name. No authentication is required.

#### Example request

```http
GET /api/exercises HTTP/1.1
Accept: application/json
```

#### Success response

`200 OK`

```json
{
  "data": [
    {
      "id": 1,
      "name": "Bench Press",
      "description": "Barbell horizontal press on a flat bench.",
      "exercise_type": "strength",
      "categories": ["chest", "triceps"],
      "track_options": ["reps"],
      "created_at": "2026-11-29T10:00:00.000000Z",
      "updated_at": "2026-11-29T10:00:00.000000Z"
    }
  ]
}
```

### Retrieve an exercise

`GET /api/exercises/{exercise}`

Returns a single exercise by ID. No authentication is required.

#### Example request

```http
GET /api/exercises/1 HTTP/1.1
Accept: application/json
```

#### Success response

`200 OK`

```json
{
  "data": {
    "id": 1,
    "name": "Bench Press",
    "description": "Barbell horizontal press on a flat bench.",
    "exercise_type": "strength",
    "categories": ["chest", "triceps"],
    "track_options": ["reps"],
    "created_at": "2026-11-29T10:00:00.000000Z",
    "updated_at": "2026-11-29T10:00:00.000000Z"
  }
}
```

#### Missing exercise

- `404 Not Found` when the exercise does not exist.

## Routes

| Method | Path | Purpose | Authentication |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Register a user and issue an access token | None |
| `POST` | `/api/login` | Authenticate a user and issue an access token | None |
| `POST` | `/api/logout` | Revoke the current access token | Bearer token |
| `GET` | `/api/user` | Return the authenticated user | Bearer token |
| `GET` | `/api/exercises` | List all exercises | None |
| `GET` | `/api/exercises/{exercise}` | Retrieve an exercise | None |
| `GET` | `/` | Render the public welcome page for guests, or the user home for signed-in users; users with dashboard access are redirected to `/dashboard` (`home` route) | Session (optional) |
| `GET` | `/dashboard` | Render the permission-gated dashboard (`dashboard` route) | Session + `dashboard` permission |
| `GET` | `/exercises` | Render the exercise index (`exercises.index` route) | Session + `exercises.view` permission |
| `GET` | `/exercises/create` | Render the create exercise form (`exercises.create` route) | Session + `exercises.create` permission |
| `GET` | `/exercises/{exercise}` | Render the exercise detail (`exercises.show` route) | Session + `exercises.view` permission |
| `GET` | `/exercises/{exercise}/edit` | Render the edit exercise form (`exercises.edit` route) | Session + `exercises.update` permission |
| `GET` | `/login` | Render the web login page (`login` route) | None |
| `GET` | `/register` | Render the web registration page (`register` route) | None |
| `GET` | `/up` | Framework health check | None |

The `/api` prefix is registered in `bootstrap/app.php` when loading `routes/api.php`.
