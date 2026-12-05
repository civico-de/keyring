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

Fehlt eine Berechtigung im Scope, gibt es keine Fehlermeldung. Eine Suche findet einfach nichts, und eine Seite bleibt leer. Ein geschätzter Scope liefert deshalb Ergebnisse, die plausibel aussehen und falsch sind. Mit dem Report-Modus messen Sie den Scope, statt ihn zu schätzen.

## Berechtigungsprofile

Ein Berechtigungsprofil ist eine benannte Liste von CiviCRM-Rechten. Mehrere Tokens können dasselbe Profil verwenden.

1. Öffnen Sie **Administer → Keyring → Permission profiles** und legen Sie ein Profil an oder öffnen Sie ein vorhandenes.
2. Geben Sie einen Namen ein und wählen Sie die Berechtigungen für die Integration aus. Die Liste lässt sich nach Namen durchsuchen.
3. Prüfen Sie vor dem Speichern, wie viele aktive Tokens das Profil verwenden. Ab ihrer nächsten Anfrage verwenden alle zugeordneten Tokens die aktualisierten Rechte. Bei Tokens im Modus „Report only“ gilt das geänderte Profil für das Protokoll.

![Berechtigungsprofil mit ausgewähltem Kontakt-Leserecht und einem aktiven Token](images/permission-profile.png)

Beim Umbenennen bleiben alle Zuordnungen erhalten. Zum Löschen müssen Sie zuerst alle zugeordneten Tokens auf ein anderes Profil oder auf individuelle Rechte umstellen, auch abgelaufene und widerrufene.

Zwei Berechtigungen regelt keyring selbst. „authenticate with api key“ gehört immer zum Scope, weil sich ein Token ohne sie nicht anmelden kann. „all CiviCRM permissions and ACLs“ wird immer entfernt, weil sie alles erlauben würde.

## Individuelle Rechte und Core-ACLs

Mit **administer keyring tokens** können Sie beim Ausstellen oder Bearbeiten eines Tokens einzelne Berechtigungen auswählen. Bei einem bestehenden Token öffnen Sie **Administer → Keyring → Tokens** und wählen **Edit permissions**. In der Selbstverwaltung mit **manage own keyring tokens** stehen die vorbereiteten Profile zur Wahl.

CiviCRM prüft den Datenzugriff für das Konto, dem das Token gehört. Darf dieses Konto anhand einer Kontakt-ACL nur die Kontakte einer bestimmten Gruppe sehen, erweitert die Auswahl von „view all contacts“ im Token diesen Zugriff nicht. Ein Admin kann ein Token für ein anderes Konto ausstellen. Für dessen Anfragen gelten dann die Rechte und ACLs des anderen Kontos. Das gilt auch im Modus **Report only**. Das Keyring-Protokoll zeigt dabei Berechtigungsprüfungen außerhalb des Scopes. Welche einzelnen Kontakte eine Core-ACL aus einem Suchergebnis filtert, steht dort nicht.

## Modi

| Modus | Wirkung |
|---|---|
| Enforce | Das Token kann nur die Berechtigungen aus seinem Scope nutzen. |
| Report only | Das Token kann alles, was sein Kontakt darf. Jede Berechtigung außerhalb des Scopes wird als Verweigerung festgehalten, statt abgelehnt zu werden. |

## Den passenden Scope finden

1. Stellen Sie ein Token im Modus „Report only“ mit dem kleinsten Profil aus, das Ihnen ausreichend erscheint.
2. Lassen Sie das Programm einen repräsentativen Zeitraum arbeiten: eine Woche bei einem Mail-Add-in, einen ganzen Zyklus bei einem monatlichen Job.
3. Öffnen Sie **Administer → keyring → Denials**. Jede Zeile ist ein Token, eine Berechtigung und eine Adresse, mit der Zahl der Anfragen. Eine Berechtigung, die nur ein paar Mal von einer einzigen Adresse angefragt wurde, ist so echt wie eine mit Tausenden Anfragen.
4. Tragen Sie die benötigten Berechtigungen in das Profil ein.
5. Stellen Sie mit diesem Profil ein neues Token im Modus „Enforce“ aus und widerrufen Sie das Report-Token.

FormBuilder-Seiten sind zusätzlich durch eine Berechtigung geschützt, die `@afform:` gefolgt vom Formularnamen heißt. Sie erscheint in der Liste der Verweigerungen wie jede andere Berechtigung. Tragen Sie sie genau so in das Profil ein.
