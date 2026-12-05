---
title: keyring
routes:
  - civicrm/my-account/api-tokens
  - civicrm/admin/keyring/user-tokens
  - civicrm/admin/keyring/tokens
---

# keyring

**Jedes API-Token kann ein gemeinsames Berechtigungsprofil verwenden. Administratoren können die Rechte auch für ein einzelnes Token auswählen.** Änderungen an einem Profil gelten ab der nächsten Anfrage für alle zugeordneten Tokens. Eine direkte Auswahl gilt nur für dieses Token. Diese Rechte bilden den *Scope*. So kann ein Kontakt ein Token für ein Suchwerkzeug ausstellen, das Kontakte liest, und ein zweites für eine Integration, die Kontakte auch bearbeitet.

**Enforce** ist die Voreinstellung für neue Tokens. Verwenden Sie diesen Modus im Produktivbetrieb. Das Token kann damit nur Rechte nutzen, die im Scope stehen und die sein Kontakt besitzt. Mit **Report only** finden Sie auf einer Testinstanz heraus, welche Rechte eine Integration bei einer bestimmten Aktion prüft. Während des Tests hat das Token alle Rechte seines Kontakts und läuft spätestens nach 24 Stunden ab.

![keyring: Tokens für ein Add-in, ein Skript oder eine Integration rufen die API als ihr Kontakt auf](images/cover.png)

Jedes Token lässt sich einzeln widerrufen und mit einem Ablaufdatum versehen. Anfragen laufen unter dem zugehörigen Kontakt. In der Tokenliste sehen Sie, wann ein Token zuletzt verwendet wurde.

Die Oberfläche von keyring ist englisch; die Beschriftungen unten sind so zitiert, wie sie auf dem Bildschirm stehen.

## Voraussetzungen

keyring braucht die Extensions authx, FormBuilder und SearchKit, die mit CiviCRM ausgeliefert werden. Die unterstützten CiviCRM- und PHP-Versionen stehen in der `info.xml` der Extension.

## Installation

Für den Wechsel von v0.1.0-alpha.4 oder älter benötigen Sie eine frische Keyring-Installation und müssen die Tokens neu ausstellen. Bei der Deinstallation der alten Version werden deren Token-Datensätze und die protokollierten Berechtigungsprüfungen gelöscht.

Laden Sie das Release-Archiv von der [Release-Seite](https://github.com/civico-de/keyring/releases), entpacken Sie es in das Extension-Verzeichnis von CiviCRM und aktivieren Sie es:

```bash
cv ext:enable keyring
```

Geben Sie danach den Rollen, die mit Tokens arbeiten sollen, die Berechtigungen unten.

## Berechtigungen

| Berechtigung | Erlaubt |
|---|---|
| manage own keyring tokens | Eigene Tokens ausstellen, ansehen und widerrufen |
| administer keyring tokens | Dasselbe für alle Kontakte, dazu die Listen unter **Administer → keyring**, die Liste der Verweigerungen und das Bearbeiten eines Tokens |

## Ein Token ausstellen

Unter **Administer → Keyring → Settings** können Sie mit **Show API tokens on contact records** den Tab **API tokens** für Personenkontakte ein- oder ausblenden. In Standalone ist der Tab standardmäßig aus, bei CMS-Integrationen ist er an. In Standalone stehen beide Kontoaktionen unabhängig davon zur Verfügung.

1. Für eigene Tokens öffnen Sie **My Account → API tokens**. Für ein anderes Konto öffnen Sie in Standalone **User Accounts**. Klicken Sie ganz rechts in der Zeile des gewünschten Benutzers auf die Menüschaltfläche **☰ ▾**. Wählen Sie **API tokens** (Schlüsselsymbol). Dafür benötigen Sie **administer keyring tokens**.

   ![Geöffnetes Aktionsmenü rechts in der Benutzerzeile mit dem Eintrag „API tokens“](images/user-account-actions.png)

2. Klicken Sie auf **Issue a token**.
3. Geben Sie eine Bezeichnung ein, die das Programm nennt, zum Beispiel „Outlook Laptop“.
4. Wählen Sie unter **Permission profile** ein Berechtigungsprofil. Mit **administer keyring tokens** können Sie unter **Permission source → Individual permissions** einzelne Rechte für dieses Token auswählen. Behalten Sie für den Produktivbetrieb **Enforce** bei. Wie Sie die benötigten Rechte auf einer Testinstanz ermitteln, steht unter [Den passenden Scope finden](scopes.md#den-passenden-scope-finden).
5. Geben Sie bei Bedarf ein Ablaufdatum ein.
6. Klicken Sie auf **Create token**.

![Admin stellt ein Token mit dem Einzelrecht „CiviCRM: view all contacts“, Enforce und Ablaufdatum aus](images/issue-token.png)

Das Token erscheint ein einziges Mal, direkt nach dem Ausstellen. Kopieren Sie es dann in das Programm. CiviCRM speichert nur einen Fingerabdruck des Tokens; ein verlorenes Token lässt sich nicht noch einmal anzeigen. Widerrufen Sie es und stellen Sie ein neues aus.

## Was das Programm sendet

Das Programm schickt das Token in einem Request-Header:

```
X-Civi-Auth: Bearer kr_…
```

`Authorization: Bearer kr_…` funktioniert genauso. Ein Token in der Adresse oder in einem Formularfeld wird abgelehnt, weil Adressen in Browser-Verläufen und Server-Logs landen.

## Zustände

Die Seite **API tokens** und die Liste unter **Administer → keyring → Tokens** zeigen den Zustand jedes Tokens:

| Zustand | Bedeutung |
|---|---|
| Active | Das Token funktioniert. |
| Expired | Das Ablaufdatum ist überschritten. |
| Revoked | Das Token wurde widerrufen. Es funktioniert nie wieder. |

![Aktives Produktiv-Token mit Einzelrechten, Diagnose-Token mit genauer Ablaufzeit und widerrufenes Token mit gemeinsamem Profil](images/account-tokens.png)

Ein eingetragenes Ablaufdatum gilt bis zum Ende des gewählten Tages in der Zeitzone der Site. Bei **Enforce** können Sie das Feld leer lassen, wenn das Token dauerhaft gelten soll. Ein neues **Report only**-Token läuft auch bei leerem Feld 24 Stunden nach dem Ausstellen ab. Endet der gewählte Tag früher, läuft das Token schon dann ab.

**Last used** zeigt, wann sich das Token zuletzt angemeldet hat, höchstens einmal pro Stunde aktualisiert. Bei einem Token, das nie benutzt wurde, steht „never“. So finden Sie Tokens, die niemand mehr braucht.

## Widerrufen

Klicken Sie auf der Seite **API tokens** des Kontos neben dem Token auf **Revoke** und bestätigen Sie. Um mehrere Tokens auf einmal zu widerrufen, markieren Sie sie unter **Administer → keyring → Tokens** und wählen Sie **Revoke tokens**.

Ein widerrufenes Token funktioniert ab der nächsten Anfrage des Programms nicht mehr. Tokens lassen sich nicht löschen: Ein Token bleibt als Bezug für seine Verweigerungen erhalten. Wird der Kontakt gelöscht, verschwinden seine Tokens mit.
