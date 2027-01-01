# M9 — Editorial MCP development pilot
Canonical issue: #165. Owner-approved development-only freeze exception, 2027-01-01. Baseline 790c17ccfeaf. Production activation explicitly excluded.

## Requirements and acceptance
- An owner-authorized non-admin editorial identity can discover only bounded Article tools through an official Laravel MCP HTTP server. No generic database, filesystem, shell, publish, delete, media, settings, legal-page or partner-review tools.
- Authenticate OAuth authorization-code + PKCE via Passport, validate exact redirect URI, audience, client, scopes and current identity on each call; reject anonymous, revoked, wrong-client and wrong-scope requests. No public account registration or grant escalation. Explicit owner consent, revocation, short-lived tokens, no tokens/body content in audit logs. Disable all pilot endpoints (including OAuth) outside isolated development and when the feature is off. No global admin guard or proxy/CSRF relaxation.
- Read list/detail/slug availability with bounded pagination and explicit field selection. Treat stored editorial text and tool results as untrusted data. Only create and update never-published Article drafts, with strict field allowlist, plain text, valid unique slug (including historical aliases), immutable slug on update, no scheduled publication or media manipulation. Reject stale snapshots under row lock; duplicate slug fails without overwrite. Reuse Article model and escaped Blade rendering; preserve public and admin routes.
- Before enabling transport, resolve actual Composer lock for patched stable laravel/mcp and supported laravel/passport, review dependencies and licenses, audit and platform checks. Do not hand-edit generated lock. Existing CI remains mandatory. No production secrets, deployment, migrations or paid services.
- Test tool discovery, HTTP/OAuth metadata and actual authorization flow, read/write scopes, disabled/production route denial, revocation, rate limits, concurrency and audit metadata. Test PostgreSQL draft privacy and stored XSS. Owner connects Plus to an isolated development instance using an approved transport; observe actual read and write calls, not merely UI availability.
- Go/no-go: if Plus cannot call write tools, evaluate approved content import instead. Production activation is a separate owner decision with security review, backup, rollback and UAT.

## Implementation plan
1. Internal Article draft operation contract and PostgreSQL tests (this slice); no endpoint or dependencies. Existing ArticleResource requires title/slug/summary/body, optional SEO; body is escaped plain text, not rendered Markdown. Explicit MCP-only input size limits.
2. Resolve packages on isolated WSL checkout and integrate OAuth/guard and disabled-by-default MCP server; use separate non-admin identity. Review Passport route registration even with MCP disabled. Do not expose transport before complete authorization tests. Do not use dev data copied from production unless explicitly approved.
3. Add bounded read tools and adapters for the internal draft operations. Audit principal/client/action/record/outcome without tokens or content; verify failure handling and retry behavior.
4. Existing full CI and security gates; real ChatGPT Plus development connection/read/write test; review, then merge only if accepted. No new workflow or production activation.

## References
- https://laravel.com/docs/13.x/mcp
- https://laravel.com/docs/13.x/passport
- https://github.com/laravel/mcp/security/advisories/GHSA-m25c-38v7-94p8
- https://help.openai.com/en/articles/12584461-connecting-custom-mcp-servers-in-chatgpt

This is a feature specification, not a parallel roadmap. Issue #165 tracks implementation and evidence. Live Spec Kit agent invocation is not established by authoring this document.
