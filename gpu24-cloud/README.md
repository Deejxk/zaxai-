# GPU24 Cloud (WordPress plugin)

GPU cloud console for gpu24.cloud, powered by the RunPod API.

- **User panel** and **admin panel** are one standalone console at `/gpu24/`, outside wp-admin. The top-bar switch moves between them without a page reload (admin only).
- Sticky header on desktop and mobile, with a dark/light toggle (remembers the choice).
- Mobile bottom tab bar.
- Prepaid credit billing: usage is charged every 5 minutes (WP-Cron); pods stop automatically when the balance runs out.
- Customer REST API at `/wp-json/gpu24/v1` with Bearer API keys (`g24_live_…`).

## Install

1. Upload the `gpu24-cloud` folder to `wp-content/plugins/`.
2. Activate **GPU24 Cloud** in Plugins.
3. Open `/gpu24/` (log in as the administrator). Go to **Settings** and paste the RunPod API key.
4. Review the allowed template images and the markup percentage under **Pricing**.

## Notes

- RunPod endpoints used: REST `https://rest.runpod.io/v1` (pods) and GraphQL `https://api.runpod.io/graphql` (GPU types). Check the field names against the current RunPod docs before going live.
- Customer balances are integer cents in user meta; ledger in `wp_gpu24_transactions`; pods in `wp_gpu24_pods`.
- Payments are not automated: admins add credit under **Users**. Connect a payment provider before launch.
