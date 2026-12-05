# Keyring

Keyring gives each app or script its own API token for CiviCRM. You can decide what each integration may do, see when it last connected, and revoke its token independently.

For example, a contact lookup tool and an import script can both connect as the same user. Give the lookup tool permission to read contacts and the import script permission to update them. If you retire the lookup tool, revoke its token and the import keeps running.

![Separate tokens connect an add-in, a script and an integration to CiviCRM](docs/handbook/images/cover.png)

## How permissions work

Every request runs as the person who owns the token. CiviCRM applies that person's permissions and record-level access rules (ACLs). In **Enforce** mode, the default, the token further limits which of those permissions the integration can use.

Administrators can create **permission profiles** for common tasks. Users choose a profile when issuing a token. If an administrator edits a profile, every token using it picks up the change on its next request. Administrators can also select permissions for an individual token.

To discover which permissions a task needs, use **Report only** on a test site. The integration runs with the owner's full access while Keyring records permission checks outside the selected scope. Diagnostic tokens expire within 24 hours. [Guide to permissions and diagnostic mode](docs/handbook/scopes.md)

## Get started

1. Download the [latest release](https://github.com/civico-de/keyring/releases/latest), unpack it in your CiviCRM extensions directory and enable **Keyring**.
2. As an administrator, create a profile under **Administer → Keyring → Permission profiles**. Grant **manage own keyring tokens** to the roles that should issue tokens.
3. In Standalone, open **My Account → API tokens**. On a CMS site, open the **API tokens** tab on your contact record. Choose **Issue a token**, select the profile and copy the token into your application when it appears. Keyring shows the secret only once.

**Coming from an alpha release?** Version 0.1.0 requires a fresh installation and new tokens. Uninstalling the alpha deletes its tokens and denial history. [Installation notes](docs/handbook/index.md#install)

## Documentation

| If you want to… | Read |
| --- | --- |
| Issue or revoke a token, or manage tokens for another user | [English handbook](docs/handbook/index.md) · [Deutsches Handbuch](docs/handbook/index.de.md) |
| Connect an API client and test its permissions | [Operations guide](docs/operations.md) |
| Understand how Keyring authenticates requests and enforces permissions | [Architecture](docs/architecture.md) · [Contracts](docs/contracts.md) |
| Run the tests locally with Docker | [Development](docs/development.md) |

The [online handbook](https://civico-de.github.io/keyring/) includes screenshots.

## License and support

Keyring is licensed under [AGPL-3.0-or-later](LICENSE.txt). Report bugs in the [issue tracker](https://github.com/civico-de/keyring/issues). To report a security issue privately, follow the [security policy](SECURITY.md).
