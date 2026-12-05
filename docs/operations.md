# Operating keyring

Everything here is a supported path through the UI or APIv4. Nothing needs
database access.

Install this version on a fresh Keyring schema. Tokens from alpha versions that stored permission lists in `scope` must be reissued.

## What the client must send

```
X-Civi-Auth: Bearer kr_<the token>
```

`Authorization: Bearer kr_<token>` works identically. Both flows are enabled in
authx out of the box.

A token sent as `?api_key=…` (the legacy REST flow) or `?_authx=…` (the param
flow) is **refused**, with:

> A keyring token must be sent as a request header ("X-Civi-Auth: Bearer
> \<token>" or "Authorization: Bearer \<token>"), never as a URL or form
> parameter.

The site key is optional. `authx_guards` is `["site_key","perm"]` and the guards
are OR'd; every keyring scope implicitly contains `authenticate with api key`,
so the perm guard is always satisfied.

## Issuing a token

Under **Administer → Keyring → Settings**, use **Show API tokens on contact records** to show or hide the **API tokens** tab on individual contacts. It defaults to off in Standalone and on in CMS integrations. In Standalone, both account actions are available independently of this setting.

Open **My Account → API tokens** for your own tokens. To manage another user's tokens, choose **API tokens** in that user's actions under **User Accounts**. Choose *Issue a token*, pick a label, a scope
profile and a mode, optionally an expiry date. The plaintext appears once, in a
block that takes focus and announces itself; copy it then. Only its SHA-256
digest is stored, so a lost token is replaced, never recovered.

Through APIv4:

```php
\Civi\Api4\KeyringToken::create()
  ->setContactId($contactId)
  ->setLabel('Outlook laptop')
  ->setProfileId($profileId)
  ->execute()->single()['token'];
```

Supply the ID of an existing profile. With `administer keyring tokens`, you can select rights for this token by calling `setPermissions(['access CiviCRM'])` in place of `setProfileId($profileId)`. An empty list is a valid direct selection. To find it, select `id` and `name` from
`KeyringProfile.get` in the current domain. Two permissions are handled for you: `authenticate
with api key` is always added, `all CiviCRM permissions and ACLs` is always
removed.

`manage own keyring tokens` covers tokens for oneself; issuing for somebody else
needs `administer keyring tokens`.

## Diagnosing the permissions an integration needs

New tokens default to **Enforce**. Use **Report only** on a test site to discover which permissions a specific action checks. The diagnostic token retains all permissions of its account, including write access. It expires within 24 hours.

1. Issue a **Report only** token with a small scope to a test account that has the same permissions as the integration account.
2. Perform one action against known test records. In **Administer → Keyring → Denials**, find the token and request path to see the permission checks outside the scope.
3. Add the necessary permissions to the scope. Verify that an **Enforce** token returns the expected records or completes the intended write. Repeat for the other actions.
4. Revoke the diagnostic token when the test ends. Issue the production token in **Enforce** mode with the verified scope.

Two permissions have special handling:

- **Afform pages** are additionally gated by a synthetic `@afform:<form name>`
  permission. It appears in the denial list like any other; add it verbatim.
- **`authenticate with api key`** never appears, because it is always in scope.

## Revoking

Per token: the **Revoke** button on the account’s token screen, which names the token it
revokes and asks for confirmation.

In bulk: select rows on **Administer → keyring → Tokens** and run *Revoke
tokens*.

Through APIv4:

```php
\Civi\Api4\KeyringToken::revoke()->addWhere('id', '=', $tokenId)->execute();
```

Revocation is enforced at authentication, so it takes effect on the client's
very next request. A revoked token fails with exactly the same message as an
unknown one.

**There is no delete.** `KeyringToken.delete` and `KeyringDenial.delete` are
refused for every permission, so the SearchKit lists offer no Delete task: the
row is the anchor of the denial history and the audit trail. Deleting the
contact still removes their tokens, through the foreign key. A token that is
finished is revoked, not removed.

## Expiry

Enter an optional expiry date as `YYYY-MM-DD`. It applies at the end of that day in the site timezone. The API refuses past dates and inputs with a time of day. For **Enforce**, leave the date empty for a token without an expiry date.

A newly issued **Report only** token expires 24 hours after issue. Switching an existing token to **Report only** starts the same 24-hour limit. An earlier expiry takes precedence. The deadline stays with the token even if an administrator switches it back to **Enforce**, changes the selected date, or clears it. Issue a separate **Enforce** token for production. Tokens already in report mode when the extension is upgraded keep their existing expiry.

An expired token is refused at authentication, identically to a revoked one.
Expiry is not a substitute for revocation — it is what limits the damage of a
token nobody remembers.

The account screen and the admin list show a **state** the server computes:

| State | Meaning |
| --- | --- |
| Active | usable right now |
| Expired | its expiry time has been reached |
| Revoked | revoked, whatever the expiry says |

Through APIv4 it is the `state` field on `KeyringToken.get`, with `state:label`
for the translated text. It is read-only and cannot be set.

## What an administrator may change

`label`, `profile_id` or `permissions`, `mode` and `expires_at` (as a date, see above). Fixed at issue and refused on every
write path, `checkPermissions => FALSE` included: `domain_id`, `contact_id` (the identity the
token authenticates as), `token_hash`, `token_prefix`, `created_id` and
`created_date`. Reissue rather than edit.

## Reading who still uses what

`last_used_at` is written at most once per hour, which is enough to answer "is
this token still in use, can I revoke it". A token with no last use has never
authenticated. A revoked token stops being stamped, so its last use is the last
time it actually worked.

## Visibility

A holder of `manage own keyring tokens` sees only their own tokens and denials.
Because `KeyringToken.contact_id` is a contact reference, core's own ACL applies
first: a caller who cannot see the contact sees none of its tokens either.
`administer keyring tokens` bypasses both.
