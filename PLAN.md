# fail4free.de — Private Community-Seite

## Context

`fail4free.de` soll eine kleine, geschlossene Seite für eine Freundesgruppe werden. Alle Inhalte
liegen hinter einem Login; Registrierung nur per Einladung, die ein Admin per E-Mail verschickt.
Inhalt in v1: TeamSpeak-Adresse, Discord-Invite und eine Übersicht der aktuell laufenden
Dedicated Server. Gepflegt wird alles über eine Admin-Oberfläche im Browser, nicht über Git.

Das Verzeichnis ist leer — das hier ist ein Greenfield-Setup, inklusive Git-Init.

### Hosting-Realität (recherchiert, bestimmt die Architektur)

Ziel ist **Hetzner Webhosting S**. Dessen Limits formen den gesamten Plan:

| Constraint | Wert | Konsequenz |
|---|---|---|
| **SSH** | **nicht verfügbar** (nur L/XL) | Kein `composer`/`artisan`/`npm` auf dem Server. Build passiert lokal, Upload via SFTP. |
| Datenbanken | 1× MySQL/MariaDB | Eine DB für alles. Cache/Session auf Dateien statt DB. |
| Cronjobs | 1 | Reicht für `schedule:run`; kein Queue-Worker → Mails synchron. |
| PHP-Prozesse | 2, 192 MB, 120 s | Für eine Handvoll Leute unkritisch. Kein schwerer Build zur Laufzeit. |
| PHP-Version | bis **8.5** wählbar (verifiziert) | In konsoleH auf **8.5** stellen. |
| Sonstiges | unbegrenzt Mailboxen, Let's Encrypt | Invite-Mails über `mail.your-server.de`, kein Drittanbieter nötig. |

**Entscheidungen des Users:** Laravel · Admin-UI im Browser · Deploy manuell (Skript + FileZilla) ·
UI auf Deutsch, keine Impressum-/Datenschutz-Seiten · keine weiteren Features in v1.

---

## Stack

- **Laravel 13 auf PHP 8.5.** Verifiziert: die konsoleH-Doku listet `.php85 → PHP 8.5`, und
  Laravel 13 unterstützt 8.3 / 8.4 / 8.5. PHP 8.5 ist also über die ganze Kette möglich.
  Lokale Dev-Umgebung und Hetzner-Einstellung müssen auf derselben Minor-Version stehen —
  ohne SSH gibt es auf dem Server kein `php -v` zum Gegenprüfen.
- **Blade + Tailwind CSS + Alpine.js**, gebaut mit Vite. Bewusst **kein** Inertia/React:
  weniger Build-Artefakte, weniger, was beim manuellen Upload schiefgehen kann.
- **Laravel Breeze (Blade-Stack)** als Auth-Grundgerüst — Login, Passwort-Reset, Profil sind
  damit erledigt. Nur die Registrierung wird durch den Invite-Flow ersetzt.
- **MySQL/MariaDB** in Produktion wie lokal — gleiche Engine auf beiden Seiten, damit sich
  Migrationen nicht erst beim Upload anders verhalten.
- Kein Rollen-Package (Spatie o. ä.) — ein `users.is_admin`-Boolean genügt für diese Gruppengröße.

---

## Server-Layout (Kernstück wegen fehlendem SSH)

Laravel erwartet `public/` als DocumentRoot, Hetzner liefert `public_html/`. Ohne SSH gibt es
keinen Symlink, also wird die App **neben** den DocumentRoot gelegt:

```
~/                          (Hetzner-Home, per SFTP)
├── laravel/                ← komplette App, NICHT über Web erreichbar
│   ├── app/ bootstrap/ config/ database/ resources/ routes/ vendor/
│   ├── storage/            ← schreibbar (0755/0775)
│   └── .env                ← nur hier, nie im Repo
└── public_html/            ← DocumentRoot
    ├── index.php           ← gepatcht: Pfade zeigen auf ../laravel/
    ├── .htaccess           ← aus Laravel public/, + noindex-Header
    ├── build/              ← Vite-Output
    └── favicon.ico, robots.txt
```

Der Patch in `public_html/index.php` betrifft genau zwei Zeilen — statt `__DIR__.'/../'` wird
`__DIR__.'/../laravel/'` für `vendor/autoload.php` und `bootstrap/app.php` verwendet. Das
Deploy-Skript nimmt diese Ersetzung automatisch vor, damit sie nie vergessen wird.

**Migrationen ohne SSH:** eine geschützte Route `/__deploy/{key}` (Key aus `DEPLOY_KEY` in `.env`,
Route registriert sich nur wenn der Key gesetzt ist) ruft `migrate --force` plus
`config:cache`/`route:cache`/`view:cache` auf. Zusätzlich Throttling und Logging.

---

## Datenmodell

Bewusst schlank — vier Tabellen zusätzlich zu Laravels Defaults (`users`, `password_reset_tokens`, `sessions`).

**`users`** (erweitert): `+ is_admin` (bool), `+ is_active` (bool), `+ invited_by` (nullable FK).

**`invites`** — der Einladungs-Flow.
`id, email, token_hash, invited_by (FK users), expires_at, accepted_at, created_at, updated_at`
Token wird nur gehasht gespeichert; der Klartext existiert einzig in der versendeten Mail.
Default-Gültigkeit 14 Tage.

**`links`** — deckt TeamSpeak *und* Discord *und* alles Weitere generisch ab, statt drei Sondermodelle.
`id, type (enum: teamspeak|discord|other), label, value, note, sort_order, timestamps`
`value` ist bei TS die Adresse (kopierbar), bei Discord die Invite-URL (klickbar).

**`game_servers`** — die Dedicated Server.
`id, name, game, host, port, password (encrypted cast), description, notes, is_active, sort_order, timestamps`
Das Server-Passwort nutzt Laravels `encrypted`-Cast und wird im Frontend nur auf Klick aufgedeckt.

---

## Seiten & Routen (deutsche URLs)

**Öffentlich**
- `/` — minimale Landing: Logo, Login-Button, Hinweis „Zugang nur per Einladung“. Sonst nichts.
- `/login`, `/passwort-vergessen`, `/passwort-zuruecksetzen/{token}`
- `/einladung/{token}` — Registrierungsformular. E-Mail vorbelegt und gesperrt, User setzt Name
  und Passwort. Danach Invite als `accepted` markieren und direkt einloggen.

**Eingeloggt**
- `/start` — das Dashboard. Oben die „Verbindungen“ (TS/Discord als Karten mit
  Copy-to-Clipboard), darunter die Server-Liste nach Spiel gruppiert.
- `/profil` — Name/E-Mail/Passwort ändern (aus Breeze).

**Admin** (`is_admin`-Middleware)
- `/admin/einladungen` — Liste offener/genutzter Invites, neue verschicken, widerrufen, erneut senden.
- `/admin/server` — CRUD Dedicated Server.
- `/admin/verbindungen` — CRUD Links.
- `/admin/mitglieder` — User-Liste, Admin-Flag setzen, deaktivieren.

---

## Zu erstellende Dateien (die wesentlichen)

```
app/Models/                 Invite.php, Link.php, GameServer.php
app/Http/Controllers/       InviteRegistrationController.php, DashboardController.php
app/Http/Controllers/Admin/ InviteController.php, GameServerController.php,
                            LinkController.php, MemberController.php
app/Http/Middleware/        EnsureUserIsAdmin.php
app/Mail/                   InviteMail.php  (+ resources/views/emails/invite.blade.php)
database/migrations/        4 Migrationen (users-Erweiterung, invites, links, game_servers)
database/seeders/           AdminUserSeeder.php  ← legt den ersten Admin an (Henne-Ei-Problem)
resources/views/            layouts/app.blade.php, dashboard.blade.php,
                            auth/*, admin/*
routes/web.php              alle Routen + die bedingte /__deploy-Route
deploy/deploy.sh            Build-Skript
deploy/README.md            einmalige konsoleH-Schritte
.env.example                inkl. MAIL_*-Defaults für mail.your-server.de
```

**Erster Admin:** Da Registrierung nur per Invite läuft, gibt es sonst keinen Weg hinein.
`AdminUserSeeder` liest Mail/Passwort aus `.env` und wird beim ersten Aufruf von `/__deploy/{key}`
mit ausgeführt (idempotent — legt nur an, wenn noch kein User existiert).

---

## Deploy-Ablauf (manuell, wie gewünscht)

`deploy/deploy.sh` erzeugt lokal einen fertigen `dist/`-Ordner:

1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build`
3. App → `dist/laravel/` kopieren, ohne `node_modules/`, `tests/`, `.git/`, `.env`, `storage/logs/*`
4. `public/*` → `dist/public_html/`, dabei `index.php` auf `../laravel/` umschreiben
5. `noindex`-Header in `.htaccess` ergänzen, `robots.txt` mit `Disallow: /` schreiben

Danach in FileZilla `dist/laravel/` und `dist/public_html/` hochladen und
`https://fail4free.de/__deploy/<key>` einmal aufrufen. Das Skript gibt diese Schritte am Ende aus.

`vendor/` ist ~10 MB und ändert sich selten — nach dem Erstupload reicht es meist,
`laravel/app`, `laravel/resources`, `laravel/routes`, `laravel/config` und `public_html/build`
zu synchronisieren.

---

## Einmalige Einrichtung in konsoleH

1. Domain `fail4free.de` aufschalten, Let's Encrypt aktivieren, HTTPS erzwingen.
2. PHP-Version auf **8.5** setzen (Settings → PHP-Konfiguration).
3. MySQL-Datenbank anlegen → Zugangsdaten in `.env`.
4. Mailbox anlegen, z. B. `noreply@fail4free.de` → SMTP `mail.your-server.de:587`, STARTTLS.
5. Cronjob: `schedule:run` alle 15 Min (räumt abgelaufene Invites auf). Nice-to-have, nicht kritisch.
6. Schreibrechte auf `laravel/storage/` und `laravel/bootstrap/cache/` prüfen.

---

## Umsetzung in Etappen

0. **Lokale Toolchain** — *muss zuerst passieren, ist aktuell komplett leer.* Auf diesem Rechner
   sind weder PHP noch Composer, Node/npm oder MySQL installiert (nur `git`). Ohne PHP + Composer
   lässt sich Laravel nicht einmal scaffolden. Zu entscheiden ist, **wie** installiert wird
   (siehe „Offener Punkt" unten) — danach prüfen: `php -v` meldet 8.5, `composer -V`, `node -v`.
1. **Gerüst** — Git-Repo, Laravel + Breeze, Tailwind, deutsche Übersetzungsdateien, `.gitignore`.
2. **Auth & Invites** — öffentliche Registrierung entfernen, `invites`-Migration, Mail, Registrierungs-Flow, Admin-Middleware, Seeder.
3. **Inhalte** — `links` und `game_servers` inkl. Admin-CRUD und Dashboard.
4. **Deploy-Kette** — `deploy.sh`, `/__deploy`-Route, `.env.example`, `deploy/README.md`.
5. **Politur** — Layout/Design, `noindex`, Login-Throttling, Fehlerseiten.

Nach Etappe 2 lohnt sich ein erster echter Upload — der Deploy ist wegen fehlendem SSH
der riskanteste Teil und sollte früh einmal durchgespielt sein, nicht erst am Ende.

---

## Verifikation

**Lokal** (`php artisan serve` gegen die lokale MySQL/MariaDB):
- `php artisan migrate:fresh --seed` → Admin-User existiert.
- Login als Admin → `/admin/einladungen` erreichbar; als Nicht-Admin → 403.
- Invite an eine Testadresse senden; mit `MAIL_MAILER=log` den Link aus `storage/logs/laravel.log` ziehen.
- Link öffnen → Registrierung, danach eingeloggt auf `/start`.
- Denselben Link erneut öffnen → abgelehnt (bereits genutzt).
- Invite mit `expires_at` in der Vergangenheit → abgelehnt.
- `/start` ohne Login → Redirect zu `/login`.
- Server und Links im Admin anlegen → erscheinen auf `/start`, Server-Passwort ist in der DB
  verschlüsselt, in der UI erst auf Klick sichtbar.

**Produktion** nach dem ersten Upload:
- `https://fail4free.de/` lädt mit gültigem Zertifikat, kein Directory-Listing.
- `https://fail4free.de/laravel/.env` und `/storage/logs/laravel.log` → 404. **Muss stimmen.**
- `/__deploy/<key>` mit falschem Key → 404.
- Echte Invite-Mail an eine externe Adresse; Zustellung und Landen im Spam prüfen
  (ggf. SPF/DKIM in konsoleH nachziehen).
- Kompletten Invite→Registrierung→Login-Durchlauf einmal produktiv machen.

---

## Lokale Toolchain (erledigt — Umzug auf openSUSE Tumbleweed/WSL)

Der ursprüngliche Plan ging von Windows aus (`winget`/Laragon/Docker Desktop, siehe
Git-Historie dieser Datei). Das Verzeichnis wurde stattdessen auf einen Linux-Host
umgezogen — openSUSE Tumbleweed unter WSL. Damit entfällt die Windows-Entscheidung:
Tumbleweed ist Rolling-Release und führt PHP 8.5 bereits als Standardpaket, also direkt
per `zypper` installiert, keine Portable-PHP-Bastelei nötig.

- **PHP 8.5** + Extensions (`openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `zip`,
  `tokenizer`, `dom`, `xmlreader`, `xmlwriter`, `ctype`, `bcmath`, `gd`, `intl`) über
  `zypper install php8-cli php8-…`.
- **Composer 2** über `php-composer2`.
- **MariaDB** über `zypper install mariadb mariadb-client`, als systemd-Service (WSL
  benötigt dafür `systemd=true` in `/etc/wsl.conf` + `wsl --shutdown`, da frische
  WSL-Distros ohne systemd starten).
- **Node/npm** war auf diesem Host bereits vorhanden.

Da Deploy ohnehin manuell per SFTP läuft, bringt Container-Parität (Docker/Sail) hier
weiterhin wenig — das gilt unter Linux genauso wie unter Windows.

---

## Bekannte Reibungspunkte

- **Jeder Deploy ist ein manueller Upload.** Das ist der Preis für Webhosting S. Sollte das
  nerven, gibt es zwei Auswege: Webhosting L (SSH, dann `git pull` + `artisan`) oder ein
  Hetzner-Cloud-CX22 (~4 €/Monat) mit normalem Deploy.
- **Keine Queue-Worker** → Invite-Mails gehen synchron raus. Bei einem lahmen SMTP hängt die
  Admin-Anfrage bis zu 120 s. Für gelegentliche Einladungen unkritisch.
- **2 PHP-Prozesse** — wenn fünf Leute gleichzeitig F5 drücken, wird kurz gewartet. Für eine
  überwiegend statische Info-Seite kein Thema.
- **Keine Impressum-/Datenschutzseite** (so gewünscht). Bei rein privater, nicht-kommerzieller
  Nutzung hinter Login vertretbar — falls die Seite je öffentlich oder kommerziell wird, nachrüsten.
