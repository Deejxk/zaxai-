# ZaxMS security notes

## Stored data

ZaxMS stores workspace labels, platform names, device-view preferences, proxy endpoints, encrypted proxy credentials, provider profile IDs, and provider session IDs in dedicated WordPress tables. It stores the backend bearer token as an encrypted WordPress option.

It intentionally does not store social-media usernames or passwords. An account label such as `@brand_support` is descriptive metadata only.

## Encryption

Proxy credentials and the backend token use AES-256-GCM with a fresh 96-bit nonce. The encryption key is derived from the site's WordPress authentication salt. Back up `wp-config.php`; changing the salts makes existing encrypted secrets unreadable, after which they must be re-entered.

## Authorization

All user API calls require an authenticated WordPress session and a REST nonce. Every workspace and session query is scoped to the current user ID. Admin API calls additionally require the `manage_options` capability.

The unified `/zaxms/` page can show the protected admin panel without entering `/wp-admin/`, but it still relies on WordPress roles and authentication. This is deliberate: it keeps one secure identity system instead of creating a second password database.

## Operational guidance

- Serve WordPress and the browser backend over HTTPS.
- Disable shared or generic administrator accounts.
- Use short backend session lifetimes and one-time live-view URLs.
- Rotate the backend token periodically.
- Keep WordPress, PHP, this plugin, and the browser backend patched.
- Give users only the accounts and proxies they are authorized to operate.
- Follow each social platform's terms, access rules, and automation policies.