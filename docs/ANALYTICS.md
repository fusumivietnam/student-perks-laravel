# Optional Google Analytics 4

Disabled by default. RC2 remains unchanged. Enable only on approved production HTTPS with a published, reviewed privacy policy and confirmed legal basis. Set GA4_ENABLED=true and GA4_MEASUREMENT_ID to the real web stream ID in the untracked production environment. Disable by setting false and recreating the app container.

Before enabling, turn OFF Enhanced Measurement (including site search, outbound clicks, page changes and other automatic collection), Google signals, ads personalization and advertising links in the GA4 property. Verify the actual network payload in a real browser. The integration sends a single manual page_view with a query-free canonical URL, generic title and empty referrer; it does not implement custom offer events, affiliate attribution or user IDs. Google may process IP/device/network metadata; do not claim anonymous tracking.

Consent is stored locally per measurement ID. Rejecting or withdrawing prevents tag loading on subsequent pages; withdrawal sets the Google opt-out flag and reloads the page. Withdrawal also expires accessible _ga and _ga_* cookies at the root path, including parent-domain variants. Cookies with other paths or inaccessible attributes may remain; verify actual cookie behavior and retention before activation. No Google requests are intended before consent. Verify with blocked/accepted/revoked network tests, browser storage restrictions and multiple tabs. No real Google property or traffic is needed for CI.

Do not enable in preview, admin or development. This feature is not legal approval. Real GA4 property configuration, legal copy, consent retention/cookie handling and production network verification remain owner launch gates.
