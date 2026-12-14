---
title: Scopes
order: 10
routes:
  - civicrm/admin/keyring/denials
  - civicrm/admin/keyring/profiles
  - civicrm/admin/keyring/profile
---

# Scopes

A token’s scope lists its CiviCRM permissions. In **Enforce** mode, each permission must be in the scope and held by the contact. In **Report only** mode, the contact’s permissions apply and Keyring logs checks outside the scope.

A missing permission can leave a search result empty. Exercise each integration action with known test records so you can check which records should be returned.

## Permission profiles

A permission profile is a named list shared by the tokens assigned to it.

1. Open **[Administer → Keyring → Permission profiles](civicrm:civicrm/admin/keyring/profiles)** and create a profile, or open an existing one.
2. Enter a name and select the CiviCRM permissions this integration needs. Search the permission list by name.
3. Before saving, check the number of active tokens that use this profile. From their next request, every assigned token uses the updated list. This also applies to a token in report mode: its denial log uses the updated profile.

![Permission profile with the contact read permission selected and one active token](images/permission-profile.png)

Renaming a profile preserves all assignments. To delete a profile, first switch every token using it to another profile or individual permissions, including expired and revoked tokens.

Two permissions are handled for you. "authenticate with api key" is always part of a scope, because a token cannot log in without it. "all CiviCRM permissions and ACLs" is always removed, because it would allow everything.

## Individual permissions and core ACLs

With **administer keyring tokens**, you can select individual permissions when issuing or editing a token. To change an existing token, open **[Administer → Keyring → Tokens](civicrm:civicrm/admin/keyring/tokens)** and choose **Edit permissions**. Users with **manage own keyring tokens** choose from the available profiles.

CiviCRM evaluates record access as the account that owns the token. If a contact ACL gives that account access only to a particular group, selecting “view all contacts” on the token does not expand that access. When an administrator issues a token for another account, the account owner's permissions and ACLs apply to its requests. This also applies in **Report only** mode. The Keyring log records permission checks outside the scope. It does not list the individual contacts that a core ACL filters out of a search result.

## Modes

| Mode | Effect |
|---|---|
| Enforce (default) | Use in production. The scope limits the permissions the token can use. |
| Report only | Use on a test site to discover permission checks. The account retains its full access and Keyring logs checks outside the scope. |

## Finding the right scope

1. On a test site, issue a **Report only** token for an account with the same permissions as the production integration. Start with a small scope. The token expires within 24 hours. Switching it back to **Enforce** preserves that deadline.
2. Run one action, such as looking up a known contact with an add-in. Test writes using disposable records because the token can make real changes.
3. Open **[Administer → Keyring → Denials](civicrm:civicrm/admin/keyring/denials)**. Find the token and request path for the action. Each entry identifies a permission that CiviCRM checked outside the scope.
4. Add the permissions the action needs and verify the expected result with an **Enforce** token. Repeat for each action the integration will use.
5. Revoke the diagnostic token when the test ends. Issue an **Enforce** token with the verified scope for production.

![Report-only token form showing the test-site guidance and 24-hour limit](images/report-only.png)

FormBuilder pages are additionally protected by a permission named `@afform:` followed by the form name. It appears in the denial list like any other permission. Add it to the profile exactly as shown.
