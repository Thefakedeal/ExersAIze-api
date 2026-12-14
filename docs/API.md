# API Reference

## Overview

The application exposes a JSON API for mobile clients under the `/api` prefix. Authentication uses Laravel Sanctum personal access tokens sent as bearer tokens. The API is token-only: Sanctum stateful (cookie/SPA) authentication is disabled, and there is no `/sanctum/csrf-cookie` requirement.

The API provides registration, login, logout, current-user endpoints, public read-only endpoints for system exercises and routines, and authenticated CRUD endpoints for user-owned custom exercises and routines. System exercise and routine creation, update, and deletion are not available through the API.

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

The system exercise and routine read endpoints are public and do not require a bearer token. Custom exercise and routine endpoints and the remaining protected API endpoints listed below use `auth:sanctum`.

## Authorization

The application includes role-based access control using Spatie Laravel Permission. Users can receive roles, and roles can receive permissions. See [Roles and permissions](AUTHORIZATION.md) for the data model, superuser command, and middleware examples.

The system exercise and routine read endpoints are public. Custom exercise and routine endpoints require authentication but no staff permission; owner scoping restricts every result and action to the authenticated user's records. Routine permissions are used by the staff system routine web UI; they do not protect public routine reads or custom routine CRUD. Authentication responses do not include roles or permissions, and the `GET /api/user` response remains the hidden-field-filtered user model. Permission-protected routes use the Spatie `permission` middleware, which honors the superuser gate bypass.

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

Exercises are either system content or user-owned custom content. Public exercise endpoints expose system exercises only. Custom exercise endpoints require a bearer token and return only the authenticated user's records.

Every exercise is identified externally by its `uuid`. Numeric exercise IDs and `user_id` are not included in exercise resources. The `is_custom` field distinguishes the two kinds.

### Exercise resource

```json
{
  "uuid": "018f2b5c-6a7f-7b12-9d6f-2f8a4e0c9c11",
  "is_custom": false,
  "name": "Bench Press",
  "description": "Barbell horizontal press on a flat bench.",
  "exercise_type": "weighted",
  "category": "strength",
  "track_options": ["reps"],
  "primary_muscle": "chest",
  "secondary_muscles": ["triceps", "shoulders"],
  "equipment": [
    { "id": 2, "name": "Barbell" },
    { "id": 8, "name": "Bench" }
  ],
  "created_at": "2026-11-29T10:00:00.000000Z",
  "updated_at": "2026-11-29T10:00:00.000000Z"
}
```

`exercise_type` is one of `bodyweight`, `weighted`, or `assisted`. `category` is a single value: `cardio`, `stretching`, or `strength`. `primary_muscle` is required and `secondary_muscles` may be empty. `equipment` lists the equipment items attached to the exercise (each with `id` and `name`); it is an empty array when the loaded exercise has no equipment. The `equipment` key is omitted when the relation is not eager loaded (for example, exercises nested inside routine resources).

List responses wrap resources in `data`. Single-resource responses wrap one resource in `data`.

### List system exercises

`GET /api/exercises`

Returns all system exercises at once, ordered by name. Custom exercises are excluded. No authentication is required, and pagination parameters are ignored.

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
      "uuid": "018f2b5c-6a7f-7b12-9d6f-2f8a4e0c9c11",
      "is_custom": false,
      "name": "Bench Press",
      "description": "Barbell horizontal press on a flat bench.",
      "exercise_type": "weighted",
      "category": "strength",
      "track_options": ["reps"],
      "primary_muscle": "chest",
      "secondary_muscles": ["triceps", "shoulders"],
      "equipment": [
        { "id": 2, "name": "Barbell" },
        { "id": 8, "name": "Bench" }
      ],
      "created_at": "2026-11-29T10:00:00.000000Z",
      "updated_at": "2026-11-29T10:00:00.000000Z"
    }
  ]
}
```

### Retrieve a system exercise

`GET /api/exercises/{uuid}`

Returns one system exercise by UUID. No authentication is required.

- `200 OK` returns the exercise resource.
- `404 Not Found` is returned when the UUID does not exist or belongs to a custom exercise.
- The endpoint remains read-only; no system exercise write routes are exposed.

## Custom exercises

All custom exercise endpoints require `Authorization: Bearer <token>`. They do not require an `exercises.*` staff permission. A request for a system exercise or another user's custom exercise returns `404 Not Found`, which avoids revealing that the resource exists.

### List custom exercises

`GET /api/custom-exercises`

Returns the authenticated user's custom exercises, paginated and ordered by name. System exercises and other users' records are excluded.

- `200 OK` returns `data`, `links`, and `meta` using Laravel's paginated resource structure.
- `401 Unauthorized` is returned when the bearer token is missing or invalid.

### Create a custom exercise

`POST /api/custom-exercises`

Creates an exercise owned by the authenticated user and returns `201 Created` with its resource. Ownership always comes from the authenticated token. A client-supplied `user_id` is ignored.

#### Request parameters

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | Yes | Maximum 255 characters; unique among the authenticated user's custom exercises |
| `description` | string | No | Nullable string |
| `exercise_type` | string | Yes | `bodyweight`, `weighted`, or `assisted` |
| `category` | string | Yes | One of `cardio`, `stretching`, or `strength` |
| `track_options` | array | Yes | At least one of `reps`, `time`, or `distance`; duplicates are rejected |
| `primary_muscle` | string | Yes | A supported muscle value (for example `chest`, `back`, `quads`) |
| `secondary_muscles` | array | No | Supported muscle values; may be empty; duplicates are rejected |
| `equipment` | array | No | Equipment IDs from the seeded catalog; duplicates are rejected |

Different users may use the same custom exercise name. Reusing a name already owned by the requester returns `422 Unprocessable Entity`.

#### Example request

```http
POST /api/custom-exercises HTTP/1.1
Content-Type: application/json
Accept: application/json
Authorization: Bearer 1|plain-text-token

{
  "name": "My Bench Press",
  "description": "My preferred bench variation.",
  "exercise_type": "weighted",
  "category": "strength",
  "track_options": ["reps"],
  "primary_muscle": "chest",
  "secondary_muscles": ["triceps", "shoulders"],
  "equipment": [2, 8]
}
```

The created resource has `is_custom: true` and includes its generated `uuid`.

### Retrieve a custom exercise

`GET /api/custom-exercises/{uuid}`

Returns one of the authenticated user's custom exercises.

- `200 OK` returns the custom exercise resource.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned for an unknown UUID, a system exercise, or another user's custom exercise.

### Update a custom exercise

`PUT /api/custom-exercises/{uuid}`

Updates one of the authenticated user's custom exercises using the same request fields as creation. The current record is ignored by the per-owner name uniqueness check, so a request may keep its existing name. Ownership cannot be changed; a supplied `user_id` is ignored.

- `200 OK` returns the updated resource.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned before validation for a system exercise or another user's custom exercise.
- `422 Unprocessable Entity` is returned when the owned exercise's input is invalid.

### Delete a custom exercise

`DELETE /api/custom-exercises/{uuid}`

Deletes one of the authenticated user's custom exercises.

- `204 No Content` is returned after deletion.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned for an unknown UUID, a system exercise, or another user's custom exercise; the record is left unchanged.

## Routines

Routines are either system content or user-owned custom content. Public routine endpoints expose system routines only and remain read-only. Custom routine endpoints provide authenticated CRUD for the requester's own records.

Routine member routes use `uuid`. Routine resources include `uuid` and `is_custom`, retain the existing numeric `id` field for compatibility, and never expose `user_id`. A routine can contain zero or more exercises in a saved order. Public system routine list and detail responses include `exercise_count`. Detail and custom write responses include the ordered `exercises` list; list responses omit it.

### Routine resource

```json
{
  "id": 1,
  "uuid": "018f2b5c-6a7f-7b12-9d6f-2f8a4e0c9c11",
  "is_custom": false,
  "name": "Full Body",
  "description": "A balanced routine.",
  "exercise_count": 3,
  "created_at": "2026-12-02T10:00:00.000000Z",
  "updated_at": "2026-12-02T10:00:00.000000Z"
}
```

### List system routines

`GET /api/routines`

Returns system routines only, ordered by name and paginated at 15 routines per page. Custom routines are excluded. No authentication or permission is required. Each item includes `exercise_count` but omits the full `exercises` payload.

#### Success response

`200 OK`

```json
{
  "data": [
    {
      "id": 1,
      "uuid": "018f2b5c-6a7f-7b12-9d6f-2f8a4e0c9c11",
      "is_custom": false,
      "name": "Full Body",
      "description": "A balanced routine.",
      "exercise_count": 3,
      "created_at": "2026-12-02T10:00:00.000000Z",
      "updated_at": "2026-12-02T10:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/routines?page=1",
    "last": "http://localhost:8000/api/routines?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  }
}
```

### Retrieve a system routine

`GET /api/routines/{uuid}`

Returns one system routine and its ordered exercises. No authentication or permission is required.

- `200 OK` returns the routine resource with `exercise_count` and ordered `exercises`.
- `404 Not Found` is returned when the UUID does not exist or belongs to a custom routine.
- The endpoint remains read-only; no system routine write routes are exposed. Staff manage system routines through the permission-protected web UI.

## Custom routines

All custom routine endpoints require `Authorization: Bearer <token>` and no `routines.*` staff permission. A request for a system routine or another user's custom routine returns `404 Not Found`, which avoids revealing that the resource exists.

### List custom routines

`GET /api/custom-routines`

Returns the authenticated user's custom routines, paginated and ordered by name. System routines and other users' records are excluded.

- `200 OK` returns `data`, `links`, and `meta` using Laravel's paginated resource structure.
- `401 Unauthorized` is returned when the bearer token is missing or invalid.

### Create a custom routine

`POST /api/custom-routines`

Creates a routine owned by the authenticated user, syncs its exercises in the supplied order, and returns `201 Created` with the routine and exercises. Ownership always comes from the authenticated token. A client-supplied `user_id` is ignored.

#### Request parameters

| Field | Type | Required | Rules |
| --- | --- | --- | --- |
| `name` | string | Yes | Maximum 255 characters; unique among the authenticated user's custom routines |
| `description` | string | No | Nullable string |
| `exercises` | array | No | Non-duplicate numeric exercise IDs; array order becomes routine order |
| `exercises.*` | integer | Yes when supplied | Must identify a system exercise or one of the authenticated user's custom exercises |

Different users may use the same custom routine name. Reusing a name already owned by the requester returns `422 Unprocessable Entity`. Another user's custom exercise cannot be linked and also returns `422`.

#### Example request

```http
POST /api/custom-routines HTTP/1.1
Content-Type: application/json
Accept: application/json
Authorization: Bearer 1|plain-text-token

{
  "name": "Morning Strength",
  "description": "My weekday routine.",
  "exercises": [1, 8, 3]
}
```

The created resource has `is_custom: true`, includes its generated `uuid`, and returns exercises in the order `1`, `8`, `3`.

### Retrieve a custom routine

`GET /api/custom-routines/{uuid}`

Returns one of the authenticated user's custom routines with its ordered exercises.

- `200 OK` returns the custom routine resource.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned for an unknown UUID, a system routine, or another user's custom routine.

### Update a custom routine

`PUT /api/custom-routines/{uuid}`

Updates one of the authenticated user's custom routines using the same request fields as creation and replaces its exercise links in the supplied order. The current record is ignored by the per-owner name uniqueness check, so a request may keep its existing name. Ownership cannot be changed; a supplied `user_id` is ignored.

- `200 OK` returns the updated resource with its ordered exercises.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned before validation for a system routine or another user's custom routine.
- `422 Unprocessable Entity` is returned when the owned routine's input is invalid.

### Delete a custom routine

`DELETE /api/custom-routines/{uuid}`

Deletes one of the authenticated user's custom routines. Its `exercise_routine` links are removed by the existing cascading foreign key.

- `204 No Content` is returned after deletion.
- `401 Unauthorized` is returned without valid authentication.
- `404 Not Found` is returned for an unknown UUID, a system routine, or another user's custom routine; the record is left unchanged.

## Routes

| Method | Path | Purpose | Authentication |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Register a user and issue an access token | None |
| `POST` | `/api/login` | Authenticate a user and issue an access token | None |
| `POST` | `/api/logout` | Revoke the current access token | Bearer token |
| `GET` | `/api/user` | Return the authenticated user | Bearer token |
| `GET` | `/api/exercises` | List system exercises | None |
| `GET` | `/api/exercises/{uuid}` | Retrieve a system exercise by UUID | None |
| `GET` | `/api/custom-exercises` | List the user's custom exercises with pagination | Bearer token |
| `POST` | `/api/custom-exercises` | Create a custom exercise owned by the user | Bearer token |
| `GET` | `/api/custom-exercises/{uuid}` | Retrieve one of the user's custom exercises | Bearer token |
| `PUT` | `/api/custom-exercises/{uuid}` | Update one of the user's custom exercises | Bearer token |
| `DELETE` | `/api/custom-exercises/{uuid}` | Delete one of the user's custom exercises | Bearer token |
| `GET` | `/api/routines` | List system routines with pagination (`api.routines.index` route) | None |
| `GET` | `/api/routines/{uuid}` | Retrieve a system routine with its exercises (`api.routines.show` route) | None |
| `GET` | `/api/custom-routines` | List the user's custom routines with pagination | Bearer token |
| `POST` | `/api/custom-routines` | Create a custom routine owned by the user | Bearer token |
| `GET` | `/api/custom-routines/{uuid}` | Retrieve one of the user's custom routines | Bearer token |
| `PUT` | `/api/custom-routines/{uuid}` | Update one of the user's custom routines | Bearer token |
| `DELETE` | `/api/custom-routines/{uuid}` | Delete one of the user's custom routines | Bearer token |
| `GET` | `/` | Render the public welcome page for guests, or the user home for signed-in users; users with dashboard access are redirected to `/dashboard` (`home` route) | Session (optional) |
| `GET` | `/dashboard` | Render the permission-gated dashboard (`dashboard` route) | Session + `dashboard` permission |
| `GET` | `/exercises` | Render the exercise index (`exercises.index` route) | Session + `exercises.view` permission |
| `GET` | `/exercises/create` | Render the create exercise form (`exercises.create` route) | Session + `exercises.create` permission |
| `GET` | `/exercises/{exercise}` | Render the exercise detail (`exercises.show` route) | Session + `exercises.view` permission |
| `GET` | `/exercises/{exercise}/edit` | Render the edit exercise form (`exercises.edit` route) | Session + `exercises.update` permission |
| `GET` | `/custom-routines` | Render the user's custom routine index | Session |
| `GET` | `/custom-routines/create` | Render the custom routine creation form | Session |
| `GET` | `/custom-routines/{uuid}` | Render one of the user's custom routines | Session + ownership |
| `GET` | `/custom-routines/{uuid}/edit` | Render one of the user's custom routine edit forms | Session + ownership |
| `GET` | `/routines` | Render the system routine index (`routines.index` route) | Session + `routines.view` permission |
| `GET` | `/routines/create` | Render the create system routine form (`routines.create` route) | Session + `routines.create` permission |
| `GET` | `/routines/{uuid}` | Render the system routine detail (`routines.show` route) | Session + `routines.view` permission |
| `GET` | `/routines/{uuid}/edit` | Render the edit system routine form (`routines.edit` route) | Session + `routines.update` permission |
| `GET` | `/login` | Render the web login page (`login` route) | None |
| `GET` | `/register` | Render the web registration page (`register` route) | None |
| `GET` | `/up` | Framework health check | None |

The `/api` prefix is registered in `bootstrap/app.php` when loading `routes/api.php`.
