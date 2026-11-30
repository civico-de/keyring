![keyring: tokens for an add-in, a script or an integration call the API as their contact](docs/handbook/images/cover.png)

# keyring

> **Status: alpha.** Settings, APIs and stored data can still change between releases. Try it on a test site before you use it in production.

Scoped, revocable API tokens per contact for CiviCRM Standalone.

CiviCRM gives a contact exactly one `api_key`, and it carries the full scope of
that person's role. A client on a user device — the Outlook 365 add-in, for
instance — therefore runs with a credential that can do everything its owner
can do in the UI. keyring issues several tokens per person instead, each with a
permission allowlist, an expiry and a last-use timestamp, each revocable on its
own, and all of them still attributed to the person: no shadow contact, no
second user account.

## How a token flows through a request

1. The client sends `X-Civi-Auth: Bearer kr_…` (or `Authorization: Bearer`).
   A token in a URL or form parameter is refused with an error naming the
   header — a token must not land in browser history, proxy logs or an access
   log.
2. `Civi\Keyring\Authx\TokenSubscriber` runs on `civi.authx.checkCredential` at
   priority **-250** — above core's `api_key` resolver (-300), below its Basic
   listener (-200). Only `kr_`-prefixed credentials are touched; everything
   else falls through to core untouched.
3. The token is looked up by the SHA-256 of its plaintext. Unknown, revoked and
   expired all fail with the same words. `last_used_at` is refreshed at most
   once an hour.
4. On success the subscriber accepts the principal
   (`credType: api_key`, the contact's id), so authx logs in as the person and
   every write is attributed to them.
5. `Civi\Keyring\Permission\ScopeSubscriber` runs on
   `hook_civicrm_permission_check` at `PHP_INT_MIN` and takes away every
   permission outside the token's scope — or, in report mode, records it
   instead. It never grants anything.

A permission missing from a scope is not an error: a read simply returns no
rows. That is why report mode exists, and why no scope profile is guessed.

## Documentation

The user manual is at <https://civico-de.github.io/keyring/>; its source is in
`docs/handbook/`.

| Document | What it covers |
| --- | --- |
| [docs/operations.md](docs/operations.md) | Issuing a token, deriving a scope profile from report mode, revoking, what the client must send |
| [docs/architecture.md](docs/architecture.md) | Architecture: schema, APIv4 surface, scope enforcement, report mode, contact tab, tests |
| [docs/measurements.md](docs/measurements.md) | What was measured on CiviCRM 6.17.3 Standalone: authx listener priorities and flows, how far `hook_civicrm_permission_check` reaches, attribution of token-authenticated writes |
| [docs/contracts.md](docs/contracts.md) | The contracts every change must preserve |

## Permissions

| Permission | Grants |
| --- | --- |
| `manage own keyring tokens` | Issue, read and revoke tokens for oneself |
| `administer keyring tokens` | The same for anybody, plus the admin lists, the denial trail, and editing a stored token |

`manage own keyring tokens` covers `create`, `get` and `revoke` and nothing
else: the generic APIv4 `update` and `save` need `administer keyring tokens`,
and `replace` is always denied. A token's `contact_id` is immutable after issue
for every caller, administrators included — it is the identity the token
authenticates as.

## Known gap

Token labels are free text and are stored and returned verbatim; escaping them
is the UI's job, and the contact tab does it with `_.escape()` before a label
reaches `CRM.confirm`, which inserts its message with jQuery `.html()`. There is
**no browser test** proving that escaping holds — the repository has no
JavaScript test runner, and adding one for a single call is not worth the build
step. What is tested is the layer below: `tests/e2e/measure/40-escaping.sh`
issues a token labelled `<img src=x onerror="alert(1)">` over HTTP and asserts
`get` returns it byte-for-byte, which is what makes the UI's escaping load-
bearing. Re-check the escaping by hand when touching `ang/keyringTokens/`.

## Development

`ck ci` runs every in-container gate of the shared CI workflow, in the same
order and with the same arguments. The lifecycle check, the template drift check
and the end-to-end suite run outside it:

```bash
cd .docker && docker compose up -d      # CiviCRM on http://keyring.localhost (admin/admin)

ckx=/path/to/civikitchen/scaffold/ckx
$ckx ck ci --extra-phpunit-config phpunit-unit.xml.dist   # what CI runs in the container
$ckx cklifecycle                                          # install/disable/enable/uninstall
/path/to/civikitchen/scaffold/ckinit.php --check .        # template drift
bash tests/e2e/measure/run.sh                             # end-to-end, local only
```

The end-to-end suite runs against the dev stack and is not part of CI.

`ckfmt` without `--check` writes the formatting the gate asks for; re-run the
linters afterwards, because it moves code.

maildev is on http://mail.keyring.localhost, phpMyAdmin on http://pma.keyring.localhost. The
compose project is named `keyring`; `docker compose down -v && up -d` re-runs
provisioning from scratch, which is what a schema change needs.

`.docker/fetch-ext.sh` clones the Outlook 365 add-in and its dependencies into
`~/.cache/keyring-ext/` for source reading — outside the repository, and
deliberately **not** mounted into the stack. See `docs/measurements.md`.

## License

Licensed under AGPL-3.0-or-later, see [LICENSE.txt](LICENSE.txt). Copyright (C)
2026 civico GmbH. Report bugs in the
[issue tracker](https://github.com/civico-de/keyring/issues). Report security
issues by email to security@civico.de, not in a public issue; see
[SECURITY.md](SECURITY.md).
