---
title: keyring
routes:
  - civicrm/my-account/api-tokens
  - civicrm/admin/keyring/user-tokens
  - civicrm/admin/keyring/tokens
---

# Keyring

Give each app or script that connects to CiviCRM its own API token. You choose what it can do, see when it last connected, and revoke its access when you stop using it.

For example, a lookup tool might only need to read contacts, while an import script also needs to update them. Both can run under your account with different permissions. Revoking the lookup tool’s token leaves the import running.

![Separate tokens connect an add-in, a script and an integration to CiviCRM](images/cover.png)

**Already using Keyring?** [Issue a token for an app](#issuing-a-token), [check its status](#states), or [revoke it](#revoking).

## How permissions work

In **Enforce** mode, the default, each token can use only the permissions you hold and the token allows. CiviCRM’s rules for which records you can access still apply. When you issue a token, choose a permission profile for the task. An administrator can update that profile for everyone using it or select permissions for an individual token.

If you’re unsure which permissions an app needs, try **Report only** on a test site. The app runs with the account’s full access while Keyring records permission checks outside the selected profile or permissions. The diagnostic token expires within 24 hours. [Find the permissions an app needs](scopes.md#finding-the-right-scope)

## Requirements

keyring needs the extensions authx, FormBuilder and SearchKit, which ship with CiviCRM. The supported CiviCRM and PHP versions are listed in the extension's `info.xml`.

## Install

Moving from v0.1.0-alpha.4 or earlier requires a fresh Keyring installation and reissuing the tokens. Uninstalling the old version deletes its token records and denial history.

Download the release archive from the [releases page](https://github.com/civico-de/keyring/releases), unpack it into your CiviCRM extensions directory and enable it:

```bash
cv ext:enable keyring
```

Then grant the permissions below to the roles that should work with tokens.

## Permissions

| Permission | Allows |
|---|---|
| manage own keyring tokens | Issuing, viewing and revoking one's own tokens |
| administer keyring tokens | The same for every contact, including assigning individual permissions, plus the lists under **Administer → keyring**, the denial list and editing a token |

Under **Administer → Keyring → Settings**, use **Show API tokens on contact records** to show or hide the **API tokens** tab on individual contacts. It defaults to off in Standalone and on in CMS integrations. In Standalone, both account actions are available independently of this setting.

## Issuing a token

1. For your own tokens, open **My Account → API tokens**. For another account in Standalone, open **User Accounts**. At the far right of that user’s row, click the **☰ ▾** menu button and choose **API tokens** (key icon). This requires **administer keyring tokens**.

   ![Open actions menu at the right of a user account row, showing the “API tokens” entry](images/user-account-actions.png)

2. Click **Issue a token**.
3. Enter a label that names the client, for example "Outlook laptop".
4. Select a **Permission profile**. With **administer keyring tokens**, choose **Permission source → Individual permissions** to select rights for this token. Keep **Enforce** for production. To find the permissions the client needs, follow [Finding the right scope](scopes.md#finding-the-right-scope).
5. Optionally enter an expiry date.
6. Click **Create token**.

![Administrator issuing a token with the individual permission “CiviCRM: view all contacts”, Enforce mode and an expiry date](images/issue-token.png)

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

![Active production token with individual permissions, diagnostic token with its expiry time and revoked token using a shared profile](images/account-tokens.png)

An expiry date applies at the end of the selected day in the site timezone. For **Enforce**, leave the field empty if the token should run without an expiry date. A new **Report only** token expires 24 hours after issue, even with the field empty. If the selected day ends sooner, the token expires then.

**Last used** shows when the token last logged in, updated at most once an hour. A token that was never used shows "never". Use it to find tokens nobody needs any more.

## Revoking

Click **Revoke** next to the token on the **API tokens** page and confirm. To revoke several tokens at once, select them under **Administer → keyring → Tokens** and choose **Revoke tokens**.

A revoked token stops working with the client's next request. Tokens cannot be deleted: a token is kept as the reference for its denial history. Deleting the contact removes the contact's tokens.
