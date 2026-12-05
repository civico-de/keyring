# keyring

**Each CiviCRM API token can use a shared permission profile. Administrators can also choose permissions for a single token.** Tokens sharing a profile use its current permissions on every new request. A direct selection belongs only to its token. For example, the same contact can issue a token for a lookup tool that reads contacts and another for an integration that also edits them.

In **Enforce** mode, a token can use a permission only if its scope includes it and its contact holds it. **Report only** keeps the contact’s permissions and logs permission checks outside the scope.

![keyring: tokens for an add-in, a script or an integration call the API as their contact](docs/handbook/images/cover.png)

> **Status: alpha.** Settings, APIs and stored data can still change between releases. Try it on a test site before you use it in production.

Each token can expire or be revoked independently. Requests run as the contact who owns the token, and the token list shows when it was last used.

## Install and try a token

1. Download the archive from the [releases page](https://github.com/civico-de/keyring/releases),
   unpack it into your extensions directory and enable `keyring`. It requires
   authx, FormBuilder and SearchKit, which ship with CiviCRM.
2. Grant `manage own keyring tokens` to the role that should issue tokens.
   Under **Administer → Keyring → Permission profiles**, create a profile with the
   permissions the client needs.
3. Under **My Account → API tokens**, choose **Issue a token**, enter a
   label, select the profile and choose **Enforce**. This mode limits the
   client to permissions both the profile and the contact allow. **Report only**
   keeps the contact's full permissions and logs what the profile would deny.
4. Set an expiry date if needed, then choose **Create token**. Copy the token
   when it appears and store it in the client. The plaintext is shown once.

For a first read, set `KEYRING_TOKEN` to the issued token in your shell and
replace `example.org` with your site. This request asks for one contact ID
visible to the caller. The result can be empty if the token or contact lacks
the necessary permissions.

```bash
curl --get 'https://example.org/civicrm/ajax/api4/Contact/get' \
  --header "X-Civi-Auth: Bearer ${KEYRING_TOKEN}" \
  --data-urlencode 'params={"select":["id"],"limit":1}'
```

Send the token in the request header. To retire it, choose **Revoke** under **My Account → API tokens**. Administrators can open **User Accounts**,
choose **API tokens** in a user’s actions and manage that user’s tokens. Revocation takes effect on the next request.

Under **Administer → Keyring → Settings**, use **Show API tokens on contact records** to show or hide the **API tokens** tab on individual contacts. It defaults to off in Standalone and on in CMS integrations. In Standalone, both account actions are available independently of this setting.

![Account token list with one active integration and one revoked laptop token](docs/handbook/images/account-tokens.png)

## Documentation

The user manual is at <https://civico-de.github.io/keyring/>; its source is in
`docs/handbook/`.

| Document | What it covers |
| --- | --- |
| [docs/operations.md](docs/operations.md) | Issuing a token, deriving a scope profile from report mode, revoking, what the client must send |
| [docs/architecture.md](docs/architecture.md) | Architecture: schema, APIv4 surface, scope enforcement, report mode, account screens, tests |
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
is the UI's job, and the token manager does it with `_.escape()` before a label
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
