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

A permission missing from a scope does not cause an error message. A search simply finds nothing, and a screen stays empty. A guessed scope therefore produces results that look plausible and are wrong. keyring has a report mode so that you can measure the scope instead.

## Permission profiles

A permission profile is a named list shared by the tokens assigned to it.

1. Open **Administer → Keyring → Permission profiles** and create a profile, or open an existing one.
2. Enter a name and select the CiviCRM permissions this integration needs. Search the permission list by name.
3. Before saving, check the number of active tokens that use this profile. From their next request, every assigned token uses the updated list. This also applies to a token in report mode: its denial log uses the updated profile.

![Permission profile with the contact read permission selected and one active token](images/permission-profile.png)

Renaming a profile preserves all assignments. To delete a profile, first switch every token using it to another profile or individual permissions, including expired and revoked tokens.

Two permissions are handled for you. "authenticate with api key" is always part of a scope, because a token cannot log in without it. "all CiviCRM permissions and ACLs" is always removed, because it would allow everything.

## Individual permissions and core ACLs

With **administer keyring tokens**, you can select individual permissions when issuing or editing a token. To change an existing token, open **Administer → Keyring → Tokens** and choose **Edit permissions**. Users with **manage own keyring tokens** choose from the available profiles.

CiviCRM evaluates record access as the account that owns the token. If a contact ACL gives that account access only to a particular group, selecting “view all contacts” on the token does not expand that access. When an administrator issues a token for another account, the account owner's permissions and ACLs apply to its requests. This also applies in **Report only** mode. The Keyring log records permission checks outside the scope. It does not list the individual contacts that a core ACL filters out of a search result.

## Modes

| Mode | Effect |
|---|---|
| Enforce | The token can use only the permissions in its scope. |
| Report only | The token can use everything its contact may do. Every permission outside its scope is recorded as a denial instead of being refused. |

## Finding the right scope

1. Issue a token in report mode with the smallest profile you think is enough.
2. Let the client work for a representative period: a week for a mail add-in, a full cycle for a job that runs monthly.
3. Open **Administer → keyring → Denials**. Each row is one token, one permission and one address, with the number of times it was asked. A permission asked a few times from a single address is as real as one asked thousands of times.
4. Add the permissions you need to the profile.
5. Issue a new token with this profile in enforce mode and revoke the report-mode token.

FormBuilder pages are additionally protected by a permission named `@afform:` followed by the form name. It appears in the denial list like any other permission. Add it to the profile exactly as shown.
