=== zaxmultispace (ZaxMS) ===
Contributors: zaxms
Tags: remote browser, workspace, proxy, social media
Requires at least: 6.2
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.6.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ZaxMS provides separate, persistent remote-browser workspaces with one optional proxy configuration per social account.

== Description ==

ZaxMS is the WordPress control-plane component of a remote-browser system. Users organize authorized social accounts into separate workspaces, assign a proxy to each workspace, and launch an isolated browser session supplied by a connected HTTPS backend.

Version 0.6.0 adds an administrator-only GeeLark Android phone pilot. Connect a GeeLark Bearer token in the ZaxMS Settings panel. Android phones use the provider directly for streaming and require a separate proxy. Existing browser workspaces continue using the companion backend.

The plugin does not store social-media passwords. Users enter those credentials directly in their remote browser session. Proxy usernames, proxy passwords, and the backend API token are encrypted at rest with authenticated AES-256-GCM encryption derived from the WordPress authentication salt.

ZaxMS does not include fingerprint spoofing, automated engagement, CAPTCHA bypassing, or platform-limit evasion.

== Installation ==

1. Upload `zaxmultispace.zip` from Plugins > Add New > Upload Plugin.
2. Activate zaxmultispace (ZaxMS).
3. Activation creates the unified `/zaxms/` application and separate ZaxMS sign-in, registration, recovery, and reset pages.
4. Open `/zaxms/` while signed in as an administrator, then use the panel-switch icon to enter administration.
5. Enter the HTTPS URL and bearer token of a backend that implements `docs/backend-api.md`.
6. Send users to `/zaxms-sign-in/`. They never need to visit the WordPress sign-in or dashboard.

The single `[zaxms]` shortcode serves both interfaces. It shows the user panel by default. Administrators can switch to the protected admin interface in the same tab.

The same shortcode also powers the branded account pages with `auth="login"`, `auth="register"`, `auth="forgot"`, or `auth="reset"`. Registration can be opened or closed from the ZaxMS Settings page.

== Frequently Asked Questions ==

= Does the plugin create a real Android or iPhone virtual machine? =

Desktop, mobile, and tablet browser options are website views, not Android or iPhone virtual machines. The separate Android phone option connects to GeeLark cloud phones for native Android apps. It is administrator-only during this pilot; no iPhone emulator is included. App and camera compatibility require live testing.

= Does opening an Android phone cost money? =

GeeLark usage charges or plan minutes apply when a phone starts. Saving a ZaxMS device form does not create or start a remote phone. Close the viewer and use Stop phone when finished. The scheduled session duration uses WordPress cron and is not a guaranteed billing cap. A server-driven cron is recommended before wider use.

= Can I use a webcam or phone camera? =

GeeLark documents Camera controls for a computer webcam and More > Mirror for a physical phone camera, with your permission. The pilot preserves the standard provider viewer. Camera compatibility through a ZaxMS-launched session has not yet been live-tested.

= Can every workspace use a different proxy? =

Yes. HTTP, HTTPS, and SOCKS5 proxy settings are stored separately for each workspace.

= Where are social account passwords stored? =

They are not stored in WordPress. Sign-in happens inside the remote browser profile controlled by the backend.

= Why is a backend required? =

Shared WordPress hosting is not a safe or suitable place to run interactive browsers. The backend provides process/container isolation, persistent browser storage, proxy routing, session streaming, and cleanup.

== Changelog ==

= 0.6.3 =
* Enlarged new phone launches using the measured 2:1 screen ratio and smaller header/tool margins. The phone fills available height when width permits, within provider limits (200–600px).
* Added private 7/30-day session-time charts and device breakdowns to user Home and admin Overview.
* Recorded confirmed stop observations and prevented Resume from creating another local usage clock.
* Counted each provider lease once, split time across UTC dates, and labeled estimates and unavailable historic stop times. These are session-duration statistics, not provider invoices or focused screen time.
* Reports are scoped to the signed-in user; the all-member report requires administrator access. A 5,000-row safety limit is explicitly disclosed when reached.

= 0.6.2 =
* Prevented inherited WordPress typography from enlarging device controls.
* Made phone launch and Stop controls wrap within their device card on narrow screens.

= 0.6.1 =
* Selects the new Android phone display width from the available browser viewport instead of always using the 600px maximum.
* Adds clearer ZaxMS device labels, page titles, and a ZaxMS favicon across the application.
* Adds the official OEM branding action in administrator settings, without purchasing or upgrading a plan. GeeLark requires 50 or more profiles for this feature.
* Keeps the standard phone viewer direct: it sends X-Frame-Options: SAMEORIGIN and is not embedded in an unsupported iframe. Camera and other native tools remain available.
* Sizing applies to newly started sessions; stop and reopen old sessions. Very short landscape windows should be made taller or used in portrait orientation because the provider requires at least 200px phone width.

= 0.6.0 =
* Added an administrator-only GeeLark Android phone pilot with encrypted token storage and read-only connection testing.
* Added persistent per-workspace phones and HTTP, HTTPS, and SOCKS5 proxy mapping.
* Added explicit usage-charge confirmation, concurrency limits, scheduled shutdown, and confirmed stop handling.
* Retained ownership and capacity reservations on ambiguous provider responses instead of blindly repeating resource creation.
* Preserved existing browser service settings, branded panels, and the unified shortcode.

= 0.5.2 =
* Simplified user-facing labels and guidance throughout the browser, account, and security screens.

= 0.5.1 =
* Replaced the remaining workspace labels with clearer browser terminology.
* Clarified browser, proxy, and user information throughout the admin control center.

= 0.5.0 =
* Replaced technical workspace language with a guided Create browser flow.
* Added a clear optional proxy switch and explained that each proxy belongs to one browser only.
* Made user/admin panel labels and the same-tab panel switch visible on desktop and mobile.
* Added an easy three-step quick-start guide for first-time users.

= 0.4.1 =
* Added persistent light and dark appearance controls to the remote browser, user panel, and administrator panel.
* Kept the theme control touch-friendly and visible across desktop, tablet, and mobile headers.

= 0.4.0 =
* Introduced the midnight-indigo ZaxMS brand system across account, user, and administrator interfaces.
* Rebuilt the live workspace as a professional edge-to-edge browser window for desktop, tablet, and mobile.
* Added responsive browser chrome, touch input, an on-screen keyboard bridge, and device-aware live-session details.

= 0.3.3 =
* Added an atomic upgrade lock and canonical-page recovery to prevent duplicate generated pages during concurrent requests.

= 0.3.2 =
* Prevented long account names and email addresses from creating horizontal overflow on narrow mobile screens.

= 0.3.1 =

* Delayed upgrade migrations until WordPress has registered its page types.

= 0.3.0 =

* Added separate full-screen ZaxMS sign-in, registration, password recovery, and password reset pages.
* Added front-end authentication endpoints with nonce verification and rate limiting.
* Added an administrator control for public ZaxMS registration.
* Preserved the single `[zaxms]` shortcode across the application and account pages.

= 0.2.0 =

* Consolidated the user and administrator interfaces under the single `[zaxms]` shortcode.
* Added secure same-tab panel switching for administrators.

= 0.1.0 =

* Initial MVP.
* Separate edge-to-edge user and administrator panels.
* Five-page user application: Home, Spaces, Sessions, Security, and Profile.
* Six-page administrator application: Overview, Users, Spaces, Sessions, Settings, and Security.
* Fixed mobile footer navigation with custom icons on both panels.
* Per-workspace proxy configuration.
* Encrypted secrets.
* Persistent remote-profile and session lifecycle API.