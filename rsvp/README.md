# Karl & Princess wedding invitation

This is a responsive PHP wedding invitation with a MySQL-backed RSVP endpoint. Wedding details, entourage, and the guest limit are maintained in `config/wedding.php`. Replace the clearly marked placeholders there when the couple provides confirmed information. Ceremony and reception addresses are used for their Google Maps directions links.

## Local setup (XAMPP)

1. Copy the project into `C:\xampp\htdocs\rsvp` and start Apache and MySQL from the XAMPP control panel.
2. Import `database/schema.sql` in phpMyAdmin or run it with the MySQL command-line client.
3. Configure these environment variables for the Apache/PHP process. Keep these values server-side and out of JavaScript and source control:
   - `DB_HOST` (for example `127.0.0.1`)
   - `DB_PORT` (defaults to `3306`)
   - `DB_NAME` (default: `princess_mark_rsvp`)
   - `DB_USER`
   - `DB_PASSWORD`
   - `APP_ENCRYPTION_KEY` (exactly 64 hexadecimal characters, used to encrypt optional contact details)
4. Open `http://localhost/rsvp/`.

Generate a contact-encryption key with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. The database account should have access only to the `princess_mark_rsvp` database and should be configured with a strong password. Do not use a privileged MySQL account in production. For local Apache, configure environment variables in the Apache service or a server-only configuration file outside the public web root, then restart Apache.

The RSVP endpoint returns an error and does not claim success if the database or encryption configuration is missing. RSVP data is never exposed by a public listing endpoint. Contact details are encrypted with AES-256-GCM before being stored. Use HTTPS for any deployment that collects real guest information.

## RSVP approval monitor

Guest submissions enter the couple's private monitor as pending guest names. Open `http://localhost/rsvp/admin/` (or use the Couple RSVP monitor link on the invitation), sign in, and accept or decline each name independently. Only individually accepted names appear on the public guest list; pending and rejected names remain private.

Set these additional server-side environment variables for Apache:

- `RSVP_ADMIN_USERNAME` — the username the couple will use to sign in.
- `RSVP_ADMIN_PASSWORD_HASH` — a `password_hash()` hash of the chosen password. Generate one with `php -r "echo password_hash('choose-a-strong-password', PASSWORD_DEFAULT), PHP_EOL;"`, then set the resulting hash as the environment variable. Do not put the plain password or hash in a publicly served file.

There is no default username or password in the project; choose both and set them in the Apache environment. In XAMPP, you can add `SetEnv RSVP_ADMIN_USERNAME "your-chosen-username"` and `SetEnv RSVP_ADMIN_PASSWORD_HASH "paste-generated-hash"` to the Apache configuration, then restart Apache.

For an existing database, apply `database/migrations/20261030_rsvp_approval.sql` once if it has not already been applied, then apply `database/migrations/20261030_individual_guest_approval.sql` once in phpMyAdmin or the MySQL command-line client. The individual-approval migration preserves existing accepted and rejected decisions for each name in previously reviewed RSVP parties. For a fresh database, import the updated `database/schema.sql` instead.

## Updating the invitation

Edit `config/wedding.php` to update the couple's names, date, ceremony and reception locations/times, entourage, attire, reminders, and maximum party size. The RSVP currently records guest requests, allows up to 10 guests, and asks for each attendee's name. The opening screen uses a gradient background; framed invitation photos use `image/576656030_25350771071226568_6641457840060743725_n.jpg`.

## Wedding music

The invitation screen includes a music disc. Tapping the disc toggles playback of the wedding song; while it plays, the disc spins. The song lives in `image/music/` and is configured with the `music` key (`title` and `file`) in `config/wedding.php`. Point `music.file` at another track to play a different song.
