---
title: keyring
routes:
  - civicrm/my-account/api-tokens
  - civicrm/admin/keyring/user-tokens
  - civicrm/admin/keyring/tokens
---

# keyring

![keyring: tokens for an add-in, a script or an integration call the API as their contact](images/cover.png)

> **Status: alpha.** Settings, APIs and stored data can still change between releases. Try it on a test site before you use it in production.

keyring gives a contact several API tokens instead of the one API key CiviCRM provides. Each token has its own permission list, an optional expiry date and a record of when it was last used, and each can be revoked on its own. A token logs in as its contact, so everything done with it is attributed to that person. There is no extra user account and no shadow contact.

Use it for clients that talk to CiviCRM on a person's behalf, such as a mail add-in on a laptop. The client gets only the permissions it needs, and a lost device costs one token, not the person's whole access.

## Requirements

keyring needs the extensions authx, FormBuilder and SearchKit, which ship with CiviCRM. The supported CiviCRM and PHP versions are listed in the extension's `info.xml`.

## Install

Download the release archive from the [releases page](https://github.com/civico-de/keyring/releases), unpack it into your CiviCRM extensions directory and enable it:

```bash
cv ext:enable keyring
```

Then grant the permissions below to the roles that should work with tokens.

## Permissions

| Permission | Allows |
|---|---|
| manage own keyring tokens | Issuing, viewing and revoking one's own tokens |
| administer keyring tokens | The same for every contact, plus the lists under **Administer → keyring**, the denial list and editing a token |

Under **Administer → Keyring → Settings**, use **Show API tokens on contact records** to show or hide the **API tokens** tab on individual contacts. It defaults to off in Standalone and on in CMS integrations. In Standalone, both account actions are available independently of this setting.

## Issuing a token

1. Open **My Account → API tokens**. To manage another user’s tokens, open **User Accounts** and choose **API tokens** in that user’s actions. This requires **administer keyring tokens**.
2. Click **Issue a token**.
3. Enter a label that names the client, for example "Outlook laptop".
4. Choose a scope profile. Select **Enforce** to apply its permission limits. **Report only** keeps the contact’s full permissions and logs what the profile would deny. See [Scopes](scopes.md).
5. Optionally enter an expiry date.
6. Click **Create token**.

![Issue a token with a label, scope profile, enforced permissions and an expiry date](images/issue-token.png)

The token appears once, right after it is issued. Copy it into the client then. CiviCRM stores only a fingerprint of the token, so a lost token cannot be shown again. Revoke it and issue a new one.

## What the client sends

The client sends the token in a request header:

```
X-Civi-Auth: Bearer kr_…
```

`Authorization: Bearer kr_…` works the same way. A token in the address or in a form field is refused, because addresses end up in browser histories and server logs.

## States

The **API tokens** page and the list under **Administer → keyring → Tokens** show the state of each token:

| State | Meaning |
|---|---|
| Active | The token works. |
| Expired | The expiry date has passed. |
| Revoked | The token was revoked. It never works again. |

![Account tokens with their scopes, expiry dates and active or revoked state](images/account-tokens.png)

An expiry date is a day, not a time: a token that expires on 31 December works until the end of that day. A date in the past is refused. Leave the field empty for a token that does not expire; its expiry then shows "never".

**Last used** shows when the token last logged in, updated at most once an hour. A token that was never used shows "never". Use it to find tokens nobody needs any more.

## Revoking

Click **Revoke** next to the token on the **API tokens** page and confirm. To revoke several tokens at once, select them under **Administer → keyring → Tokens** and choose **Revoke tokens**.

A revoked token stops working with the client's next request. Tokens cannot be deleted: a token is kept as the reference for its denial history. Deleting the contact removes the contact's tokens.
