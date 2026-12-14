---
title: Scopes
order: 10
routes:
  - civicrm/admin/keyring/denials
  - civicrm/admin/keyring/profiles
  - civicrm/admin/keyring/profile
---

# Scopes

Der Scope eines Tokens enthält seine CiviCRM-Berechtigungen. Im Modus **Enforce** muss jede Berechtigung im Scope stehen und dem Kontakt selbst zustehen. Im Modus **Report only** gelten die Rechte des Kontakts und Keyring protokolliert Berechtigungsprüfungen außerhalb des Scopes.

Fehlt eine Berechtigung, kann eine Suche leer bleiben. Führen Sie die einzelnen Aktionen mit bekannten Testdatensätzen aus, damit Sie das Ergebnis prüfen können.

## Berechtigungsprofile

Ein Berechtigungsprofil ist eine benannte Liste von CiviCRM-Rechten. Mehrere Tokens können dasselbe Profil verwenden.

1. Öffnen Sie **[Administer → Keyring → Permission profiles](civicrm:civicrm/admin/keyring/profiles)** und legen Sie ein Profil an oder öffnen Sie ein vorhandenes.
2. Geben Sie einen Namen ein und wählen Sie die Berechtigungen für die Integration aus. Die Liste lässt sich nach Namen durchsuchen.
3. Prüfen Sie vor dem Speichern, wie viele aktive Tokens das Profil verwenden. Ab ihrer nächsten Anfrage verwenden alle zugeordneten Tokens die aktualisierten Rechte. Bei Tokens im Modus „Report only“ gilt das geänderte Profil für das Protokoll.

![Berechtigungsprofil mit ausgewähltem Kontakt-Leserecht und einem aktiven Token](images/permission-profile.png)

Beim Umbenennen bleiben alle Zuordnungen erhalten. Zum Löschen müssen Sie zuerst alle zugeordneten Tokens auf ein anderes Profil oder auf individuelle Rechte umstellen, auch abgelaufene und widerrufene.

Zwei Berechtigungen regelt keyring selbst. „authenticate with api key“ gehört immer zum Scope, weil sich ein Token ohne sie nicht anmelden kann. „all CiviCRM permissions and ACLs“ wird immer entfernt, weil sie alles erlauben würde.

## Individuelle Rechte und Core-ACLs

Mit **administer keyring tokens** können Sie beim Ausstellen oder Bearbeiten eines Tokens einzelne Berechtigungen auswählen. Bei einem bestehenden Token öffnen Sie **[Administer → Keyring → Tokens](civicrm:civicrm/admin/keyring/tokens)** und wählen **Edit permissions**. In der Selbstverwaltung mit **manage own keyring tokens** stehen die vorbereiteten Profile zur Wahl.

CiviCRM prüft den Datenzugriff für das Konto, dem das Token gehört. Darf dieses Konto anhand einer Kontakt-ACL nur die Kontakte einer bestimmten Gruppe sehen, erweitert die Auswahl von „view all contacts“ im Token diesen Zugriff nicht. Ein Admin kann ein Token für ein anderes Konto ausstellen. Für dessen Anfragen gelten dann die Rechte und ACLs des anderen Kontos. Das gilt auch im Modus **Report only**. Das Keyring-Protokoll zeigt dabei Berechtigungsprüfungen außerhalb des Scopes. Welche einzelnen Kontakte eine Core-ACL aus einem Suchergebnis filtert, steht dort nicht.

## Modi

| Modus | Wirkung |
|---|---|
| Enforce (Standard) | Für den Produktivbetrieb. Der Scope begrenzt die Berechtigungen des Tokens. |
| Report only | Für die Diagnose auf einer Testinstanz. Das Konto behält seine vollen Rechte. Keyring protokolliert Prüfungen außerhalb des Scopes. |

## Den passenden Scope finden

1. Stellen Sie auf einer Testinstanz ein Token im Modus **Report only** aus. Das Testkonto sollte dieselben Rechte wie das Konto der produktiven Integration haben. Beginnen Sie mit einem kleinen Scope. Das Token läuft spätestens nach 24 Stunden ab. Auch beim Zurückschalten auf **Enforce** gilt diese Frist weiter.
2. Führen Sie eine einzelne Aktion aus, beispielsweise die Suche nach einem bekannten Kontakt über ein Add-in. Verwenden Sie für Schreibvorgänge Testdatensätze, denn das Token kann Daten tatsächlich ändern.
3. Öffnen Sie **[Administer → Keyring → Denials](civicrm:civicrm/admin/keyring/denials)**. Suchen Sie nach dem Token und dem Anfragepfad der Aktion. Jeder Eintrag nennt eine Berechtigung, die CiviCRM außerhalb des Scopes geprüft hat.
4. Ergänzen Sie die benötigten Rechte und prüfen Sie das erwartete Ergebnis mit einem **Enforce**-Token. Wiederholen Sie das für jede Aktion der Integration.
5. Widerrufen Sie das Diagnose-Token nach dem Test. Stellen Sie für den Produktivbetrieb ein **Enforce**-Token mit dem geprüften Scope aus.

![Token im Diagnosemodus mit Hinweis auf den Testbetrieb und die maximale Laufzeit von 24 Stunden](images/report-only.png)

FormBuilder-Seiten sind zusätzlich durch eine Berechtigung geschützt, die `@afform:` gefolgt vom Formularnamen heißt. Sie erscheint in der Liste der Verweigerungen wie jede andere Berechtigung. Tragen Sie sie genau so in das Profil ein.
