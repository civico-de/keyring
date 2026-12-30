# Changelog

## [Unreleased]

## [0.1.2] - 2026-12-30

### Security

- Token and denial records now follow the permissions of the contact being checked. A contact without a linked user account no longer inherits permissions from the active session during token enforcement.

## [0.1.1] - 2026-12-14

### Changed

- The handbook links the CiviCRM screens it names, such as **Administer → Keyring → Tokens**, so readers open them in one click (needs Handbook 1.1.0).

## [0.1.0] - 2026-12-05

### Changed

- New tokens default to Enforce. Use Report only on test sites to identify the permissions checked by a specific integration action. New report tokens and tokens switched to report expire within 24 hours.

- This version requires a fresh installation when moving from the legacy alpha token schema. Tokens reference centrally managed permission profiles. Profile edits apply on the next authenticated request. Administrators can also assign individual permissions. API callers supply either `profileId` or an administrator-selected `permissions` list.

- Manage personal tokens from My Account. Administrators can manage another user’s tokens from the User Accounts row actions. The contact tab defaults to off in Standalone and on in CMS integrations.

- The manual lives in `docs/handbook/`. CiviCRM shows it with handbook 0.5.0 or newer.

## [0.1.0-alpha.4] - 2026-11-14

### Changed

- Requires CiviCRM 6.16 or newer.

## [0.1.0-alpha.3] - 2026-11-07

### Added

- A user manual in English and German, shown by the handbook extension and published at
  https://civico-de.github.io/keyring/.

### Changed

- Licensed under AGPL-3.0-or-later instead of as proprietary software.

## [0.1.0-alpha.2] - 2026-10-22

### Changed

- Require PHP 8.2 or later (previously 8.3).

### Fixed

- A token now grants an in-scope permission that its contact holds only through an implying
  permission or the `all CiviCRM permissions and ACLs` super-permission, so a superuser's token
  is no longer denied everything.

## [0.1.0-alpha.1] - 2026-09-13

### Changed

- Internal maintenance; no change for sites.

## [0.1.0-alpha] - 2026-09-07

### Added

- Scoped, revocable API tokens per contact: several tokens per person, each with a permission
  allowlist, an expiry and a last-use timestamp, all attributed to the person.
- Token authentication through the authx header flows only (`X-Civi-Auth: Bearer` or
  `Authorization: Bearer`); tokens in URLs or form parameters are refused.
- Scope enforcement that removes every permission outside the token's scope, with a report mode
  that records denials instead of enforcing them.
- APIv4 entities for tokens and recorded denials, with the permissions `manage own keyring
  tokens` and `administer keyring tokens`.
- A contact tab for issuing and revoking tokens, admin searches, and scope profile settings.

[Unreleased]: https://github.com/civico-de/keyring/compare/v0.1.2...HEAD
[0.1.2]: https://github.com/civico-de/keyring/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/civico-de/keyring/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/civico-de/keyring/compare/v0.1.0-alpha.4...v0.1.0
[0.1.0-alpha.4]: https://github.com/civico-de/keyring/compare/v0.1.0-alpha.3...v0.1.0-alpha.4
[0.1.0-alpha.3]: https://github.com/civico-de/keyring/compare/v0.1.0-alpha.2...v0.1.0-alpha.3
[0.1.0-alpha.2]: https://github.com/civico-de/keyring/compare/v0.1.0-alpha.1...v0.1.0-alpha.2
[0.1.0-alpha.1]: https://github.com/civico-de/keyring/compare/v0.1.0-alpha...v0.1.0-alpha.1
[0.1.0-alpha]: https://github.com/civico-de/keyring/releases/tag/v0.1.0-alpha
