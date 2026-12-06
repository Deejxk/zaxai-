# ZaxMS browser-backend contract

ZaxMS is a control plane. The backend is the data plane that creates and streams isolated browser sessions. Configure its base URL and bearer token in the front-end ZaxMS admin panel.

## Transport and authentication

- Use HTTPS with a publicly resolvable hostname and a valid certificate.
- Every request contains `Authorization: Bearer <token>`.
- Every request and response uses `Content-Type: application/json`.
- Do not log the authorization header, proxy passwords, session URLs, or browser cookies.
- Return a non-2xx status and a short `{ "message": "..." }` error when a request fails.

## Start or resume a workspace

`POST /v1/sessions`

Example request:

```json
{
  "external_id": "stable-sha256-reference",
  "workspace_name": "Brand support",
  "platform": "instagram",
  "account_label": "@brand_support",
  "device_type": "mobile",
  "profile_id": "provider-profile-id-or-null",
  "proxy": {
    "scheme": "socks5",
    "host": "proxy.example.com",
    "port": 1080,
    "username": "proxy-user",
    "password": "proxy-password"
  },
  "ttl_seconds": 3600
}
```

`proxy` is `null` when the backend's default network should be used. On the first launch, `profile_id` is `null`. Create a persistent browser profile, then return its identifier. On later launches, reuse the supplied profile so cookies and permitted site storage persist.

Successful response (`200` or `201`):

```json
{
  "session_id": "provider-session-id",
  "session_url": "https://browser.example.com/live/one-time-token",
  "profile_id": "provider-profile-id",
  "expires_at": "2026-08-27T00:30:00Z"
}
```

The `session_url` must use HTTP or HTTPS. Treat it as a short-lived secret. The browser view should require its own high-entropy one-time token, expire at the requested time, and refuse framing by unrelated origins.

## Stop a browser session

`POST /v1/sessions/{session_id}/stop`

Stop the running browser process, flush the persistent profile safely, invalidate the live-view URL, and release resources. Return any 2xx response with a JSON object.

```json
{ "stopped": true }
```

The operation should be idempotent.

## Delete a persistent profile

`DELETE /v1/profiles/{profile_id}`

Terminate active processes for the profile and permanently delete its browser storage. Return any 2xx response with a JSON object.

```json
{ "deleted": true }
```

The operation should be idempotent.

## Isolation requirements

Each profile must have its own browser user-data directory or container volume. Never share cookies, local storage, cache, downloads, proxy credentials, or process namespaces between users. Apply the proxy at browser startup and fail closed if the proxy is unavailable; do not silently fall back to the host network for a workspace that specifies a proxy.

The backend should also:

- run browser workers as an unprivileged user;
- enforce CPU, memory, process, and session-time limits;
- prevent access to cloud metadata and private infrastructure networks;
- encrypt persistent profile storage;
- keep a security audit trail without recording secrets or page contents;
- validate that the authenticated ZaxMS tenant owns every supplied profile ID;
- patch the browser and base image regularly;
- permit only intended browser launch flags;
- avoid fingerprint spoofing or features intended to evade a platform's safety systems.

## Recommended provider-adapter shape

If a hosted browser vendor uses a different API, place a small adapter service between WordPress and the vendor. The adapter owns the vendor token, translates these three endpoints, enforces tenant ownership, and returns only the normalized fields above. Do not expose a powerful vendor administration token to the browser client.