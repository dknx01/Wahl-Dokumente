# Wahl-Dokumente
Eine Anwendung, um Wahldokumente oder ähnliches zu verwalten und online zur verfügung zu stellen.

Damit kann man z.B. Unterschützungsunterschriften für Wahlen oder Abstimmungen online stellen.

## Status:
Pre-Release: Noch in Entwicklung

## Requirements:
* Docker (empfohlen)
* PHP 8.5+, MariaDB/MySQl/PostgrSQL, Nginx/Apache

## Installation
1) Projekt auschecken
2) .env.dist kopieren nach .env und ausfüllen
3) Im Docker oder lokal
```shell
composer install
```
4) Datenbank vorbereiten importieren
```shell
bin/console doctrine:migrations:migrate -n
bin/console wsa:install:states
```
5) Super-Admin User anlegen (ROLE_SUER_ADMIN)
```shell
bin/console wsa:user:add
```
6) Konfiguration anlegen und anpassen
Kopiere alle notwendigen Bilder nach `assets/custom` und eventuell eigene FAQ-Templates nach `templates/custom`

Kopiere `wsa.config.php.dist` nach `wsa.config.php`und passe die notwendigen Felder an:
|Key|Typ|Beschreibung|
|-|-|-|
|pageTitle| String|Title der gesamten Seite|
|impress| String|Title der Impressum-Seite|
|logoPath| String|Pfad zum Logo der Seite|
|organisationLogoPath| String|Pfad zum Logo der Organisation, unten rechts|
|uuHelpWk| String|Pfad zu einem Bild zur Ausfüllhilfe eines Wahlkreises|
|uuHelpLl| String|Pfad zu einem Bild zur Ausfüllhilfe einer Landesliste|
|privacy| String|Text für Datenschutz|
|resultAsStart| [Array]|Null oder Array mit Umgebungen (dev, prod), wo überall als erstes die Ergebnisseite angezeigt werden soll. Null bedeutet überall die gleiche Einstellung|
|rsl|Array|Array mit der Konfiguration für die RSL Datei|
|faq|String|Pfad zu einer eigene FAQ-Seite|

## Login
### Via Form lokal
Defaultmäßig ist eine lokale Anmeldung vorgesehen. Dazu in der `.env` den Wert __AUTH_MODE__ einstellen:
```dotenv
AUTH_MODE=form
```
### Via SSO
Eine Anmeldung via SSO ist möglich. Dazu in der `.env` den Wert __AUTH_MODE__ einstellen:
```dotenv
AUTH_MODE=oidc
```
Dabei wird ein neuer User in der Datenbank angelegt, wenn es noch keinen mit der E-Mail-Adresse gibt. Dieser Benutzer muss dann noch aktiviert werden im Admin-Bereich von einem Superadmin.

## Benutzung
### Dokumententyp erstellen
Jedes Dokument braucht einen Typen. Dieser kann z.B. eine Wahl sein oder eine Abstimmung.

Beispiel: Landratwahl 2099

### Dokument hinzufügen
Ein Dokument kann hinzugefügt werden. Dazu muss ein Dokumententyp ausgewählt werden, eine Datei hochgeladen werden und eventuell weitere Informationen eingegeben werden. Dabei kann auch ein Schwellwert eingegeben werden, ab wann erforderliche Unterschriften erreicht ist.

### Unterstützungsunterschriften hinzufügen
Es können sowohl unbestätigte als auch bestätigte Unterstützungsunterschriften erfasst werden. Alle Änderungen an einem Eintrag werden protokolliert und damit sind Veränderungen nachträglich nachvollzogen worden.

## Tracking:
Eingebaut ist das serverseitige Tracking via Matomo. Es kann wie folgt konfiguriert werden.
|Env-Var|Beschreibung|
|-|-|
|MATOMO_API_TOKEN|API Token zur Matomo-Instanz|
|MATOMO_DOMAIN|Url zur Matomo-Instanz|
|MATOMO_ENABLED|Ist das Tracking aktiviert? Default: disabled|


## Geplante Features:
* mehrere Sprachen
* API für eigene Anwendungen
