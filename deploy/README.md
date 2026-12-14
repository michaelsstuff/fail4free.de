# Deploy auf Hetzner Webhosting S

Kein SSH auf Webhosting S — Build läuft lokal, Upload per SFTP (FileZilla),
Migrationen laufen über die geschützte Route `/__deploy/{key}`.

## Einmalige Einrichtung in konsoleH

1. Domain `fail4free.de` aufschalten, Let's Encrypt aktivieren, HTTPS erzwingen.
2. PHP-Version auf **8.5** setzen (Settings → PHP-Konfiguration).
3. MySQL-Datenbank anlegen, Zugangsdaten notieren.
4. Mailbox anlegen, z. B. `noreply@fail4free.de` → Passwort notieren
   (SMTP läuft über `mail.your-server.de:587`, STARTTLS).
5. Cronjob anlegen: `php /pfad/zu/laravel/artisan schedule:run` alle 15 Minuten
   (räumt abgelaufene Invites auf — nice-to-have, nicht kritisch für den
   Betrieb).
6. Nach dem ersten Upload (siehe unten): Schreibrechte auf `laravel/storage/`
   und `laravel/bootstrap/cache/` in konsoleHs Dateimanager prüfen, falls
   FileZilla die lokal gesetzten 0775-Rechte beim Upload nicht übernimmt.

## Einmalige `.env` auf dem Server

Es gibt **keinen** Weg, `.env` automatisiert hochzuladen — sie liegt nie im
Repo und wird vom Deploy-Skript bewusst nicht mit hochgeladen. Beim allerersten
Deploy manuell in `~/laravel/.env` anlegen (Basis: `.env.example`):

- `APP_KEY`: lokal mit `php artisan key:generate --show` erzeugen und
  einfügen (nicht auf dem Server generierbar, da kein `artisan` per SSH).
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://fail4free.de`
- `DB_*`: Zugangsdaten aus Schritt 3 oben.
- `ADMIN_EMAIL` / `ADMIN_PASSWORD`: Zugangsdaten für den allerersten Admin —
  `AdminUserSeeder` legt ihn beim ersten `/__deploy`-Aufruf an. Nach dem
  ersten erfolgreichen Login können diese Variablen stehen bleiben, sie haben
  danach keine Wirkung mehr (Seeder legt nur an, wenn noch kein User existiert).
- `DEPLOY_KEY`: langer zufälliger String, z. B. lokal erzeugt mit
  `openssl rand -hex 20`. Ohne diesen Wert registriert sich die
  `/__deploy`-Route gar nicht — leer lassen deaktiviert sie vollständig.
- `MAIL_*`: Werte aus Schritt 4 oben (`MAIL_USERNAME`/`MAIL_PASSWORD` der
  Mailbox), Rest kann von `.env.example` übernommen werden.

## Ablauf für jeden Deploy

1. **Optional für automatischen SFTP-Upload:** `lftp` installieren (`sudo zypper install lftp`).
   Fehlende Zugangsdaten (`SFTP_HOST`, `SFTP_USER`, `SFTP_PASSWORD`) werden beim
   Upload interaktiv abgefragt — oder vorab in `deploy/.env` hinterlegt (siehe `deploy/.env.example`).
2. Lokal ausführen:
   - `bash deploy/deploy.sh --upload` — baut `dist/` und spiegelt es direkt per `lftp`
     (`~/laravel/` und `~/public_html/`, schützt dabei `.env`, `storage/`-Laufzeitdaten
     und `.well-known/`).
   - Alternativ ohne Flag: `bash deploy/deploy.sh` baut nur `dist/`, danach per FileZilla
     `dist/laravel/` → `~/laravel/` und `dist/public_html/` → `~/public_html/` hochladen.

   `.env` auf dem Server wird in beiden Fällen **nicht** überschrieben.
3. Einmal aufrufen: `https://fail4free.de/__deploy/<DEPLOY_KEY>`
   Führt `migrate --force`, den `AdminUserSeeder` sowie `config:cache`,
   `route:cache` und `view:cache` aus. Die Antwort zeigt die Ausgabe jedes
   Schritts als Klartext.

`vendor/` und `node_modules/` ändern sich selten — nach dem ersten Upload
reicht es meist, nur `laravel/app`, `laravel/resources`, `laravel/lang`,
`laravel/routes`, `laravel/config` und `public_html/build` zu synchronisieren,
statt jedes Mal alles hochzuladen.

## Nach dem ersten Deploy prüfen

- `https://fail4free.de/` lädt mit gültigem Zertifikat, kein Directory-Listing.
- `https://fail4free.de/laravel/.env` und
  `https://fail4free.de/laravel/storage/logs/laravel.log` → 404. **Muss
  stimmen** — sonst liegt `laravel/` versehentlich im DocumentRoot statt
  daneben.
- `https://fail4free.de/__deploy/irgendwas-falsches` → 404.
- Kompletten Invite → Registrierung → Login-Durchlauf einmal produktiv
  durchspielen; Zustellung der Invite-Mail prüfen (ggf. im Spam-Ordner,
  SPF/DKIM in konsoleH nachziehen falls nötig).
