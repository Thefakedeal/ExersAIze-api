# Mobile App Authentication

This guide shows a mobile client how to authenticate against the Exersaize API. For full request and response details, see [API.md](API.md).

## The flow

1. Send `POST /api/register` or `POST /api/login` with the user's details.
2. Read the plain-text `token` from the response and store it securely.
3. Send the token on every authenticated request as `Authorization: Bearer <token>`.
4. Send `POST /api/logout` when the user signs out, then discard the token.

## Storing the token

- The token is returned exactly once, at registration or login. The server stores only its hash and cannot return it again.
- Store it in the platform's secure storage: the iOS Keychain, or Android Keystore-backed storage. Do not use plain preferences or logs.
- Tokens do not expire by default. They stay valid until the user logs out or the token is deleted on the server.

## Sending the token

Send these headers on every request:

| Header | Value |
| --- | --- |
| `Accept` | `application/json` |
| `Authorization` | `Bearer <token>` (authenticated requests only) |

## Client example

Keep one HTTP client that adds the token automatically and signs the user out on a `401`.

```text
token = secureStore.read("token")

function send(method, path, body):
    headers = { "Accept": "application/json" }
    if token exists:
        headers["Authorization"] = "Bearer " + token

    response = http.request(method, baseUrl + path, headers, body)

    if response.status == 401:
        # Token is missing, revoked, or invalid. Sign out locally.
        secureStore.delete("token")
        token = null
        showLogin()

    return response
```

Register and login both return the token in `response.token`:

```text
function login(email, password):
    response = send("POST", "/login", { "email": email, "password": password })
    if response.status == 200:
        token = response.token
        secureStore.write("token", token)
```

## Restoring a session on launch

If a token is already stored, call `GET /api/user`. A `200` response means the user is still signed in; a `401` means the token is no longer valid, so clear it and show the login screen.

## Endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/api/register` | Create a user and return a token |
| `POST` | `/api/login` | Verify credentials and return a token |
| `POST` | `/api/logout` | Revoke the token used for the request |
| `GET` | `/api/user` | Return the authenticated user |

`/api/logout` and `/api/user` require the bearer token. The custom exercise and routine endpoints also require it; see [API.md](API.md).
