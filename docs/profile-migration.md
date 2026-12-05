# Upgrading to referenced permission profiles

Keyring stores profiles per CiviCRM domain. Each token belongs to one domain. Its permissions come either from a shared profile or from a list assigned directly to the token by a Keyring administrator. Editing a profile takes effect for all assigned tokens on their next request. The token keeps its existing mode, contact, expiry and revocation history.

## Before the upgrade

On a single-domain installation, run the usual CiviCRM database upgrade after updating the extension files. No token assignments need to be supplied.

On a multisite installation with existing tokens, the legacy snapshot format contains no domain identifier. Identify the owning domain of every existing token and put the mapping in the `civicrm.settings.php` used for the upgrade. For example, if token 41 belongs to domain 2 and token 52 belongs to domain 3:

```php
define('KEYRING_UPGRADE_TOKEN_DOMAINS', [41 => 2, 52 => 3]);
```

Use the actual token and domain IDs for your installation. Keyring stops if an assignment is missing or names an unknown domain. Correct the mapping and rerun the upgrade. Remove the mapping after a successful upgrade.

## What happens to existing tokens

The upgrade imports the configured profiles for each domain and compares each token's effective permissions with its named profile. A match links the token to that profile. A token with individual permissions or a different permission list keeps its own list, including an empty list. This preserves its permissions at the time of the upgrade. Token holders keep using their existing credentials.

Installations already using referenced profiles keep their assignments. The upgrade records the domain of each assigned profile on its token. Existing profile names are preserved.

Open **Administer → Keyring → Permission profiles** to review the imported profiles. To consolidate profiles, compare their permissions and reassign individual tokens under **Administer → Keyring → Tokens**. A profile can be deleted once every token referencing it, including expired and revoked tokens, has been reassigned.

For the packaged token list, the upgrade updates the selected profile field and its display column while preserving local labels and layout. If you also used `scope_profile` in custom SearchKit filters, sorting, rewrites or separate saved searches, change those references to `profile_id.name`.

## Default mode for new tokens

Set the database default for new tokens to `enforce` when upgrading. Existing tokens keep their stored mode and expiry. New report tokens and tokens subsequently switched to report expire within 24 hours. The first diagnostic deadline remains attached to that token across later mode changes. Review existing report tokens and revoke any whose diagnostics are complete. After upgrading, issue a token without specifying a mode and confirm that it uses **Enforce**.

The existing `expires_at` field shows the effective expiry time in both the packaged token list and customized SearchKit displays.
