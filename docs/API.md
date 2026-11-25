# API Reference

## Current status

There is no application API implemented at present. The repository has no `routes/api.php`, API route group, API controller, Form Request, API Resource, or application-defined API response format. API versioning, authentication for API clients, and endpoint authorization are therefore not defined.

The root route is a web page, not an API endpoint. Do not treat Laravel's general capabilities or the existence of a `User` model as an implemented API.

## Base URL and versioning

No API base URL or version prefix is configured. The web application URL is supplied through `APP_URL`; no API-specific URL is present.

## Authentication and authorization

Laravel is configured with a session-based `web` guard and an Eloquent user provider backed by `App\Models\User`. No API guard, token authentication, login route, authorization policy, or API permission requirement is implemented.

## Headers and response conventions

No application API-specific request headers, success response envelope, pagination convention, filtering, or sorting convention is defined.

Exception rendering is configured in `bootstrap/app.php` to return JSON for requests under `/api/*` or requests for which Laravel detects that JSON is expected. No application-specific error body or API error status mapping is defined. Do not rely on an undocumented response schema.

## Routes currently present

| Method | Path | Purpose | Authentication |
| --- | --- | --- | --- |
| `GET` | `/` | Renders the `welcome` view (`home` route) | None specified |
| `GET` | `/up` | Laravel framework health route registered during application bootstrap | No application-specific requirement configured |

`/up` is a framework health check, not a domain API endpoint. Its exact response body is not customized in this application.

## Endpoint documentation status

There are currently no application API endpoints to document, so there are no API request schemas, validation rules, examples, pagination details, or endpoint permissions. Add endpoint documentation here when routes and their implementation exist; verify it against the route definitions, request validation, controller behavior, resources, middleware, and tests.
