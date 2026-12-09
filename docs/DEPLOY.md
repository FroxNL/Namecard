# Deploy Namecard on cPanel shared hosting

These files go straight into the document root of the domain or subdomain you
use for the app, for example `public_html/cards.example.com`. Do not create a
`public/` folder and do not change the document root. No SSH is needed; cPanel
File Manager is enough.

## Requirements

- PHP 8.0 or newer (8.1+ recommended) with PDO MySQL, GD, mbstring, and fileinfo.
  The exif extension is optional (used to rotate phone photos).
- MySQL 5.7+ or MariaDB 10.3+.
- Apache with `.htaccess` support (standard on cPanel).

## After upload

1. In cPanel → MySQL Databases, create a database and a user, and give
   that user All Privileges on the database. Host is `localhost`.
   Write down the database name, username, and password.
   cPanel usually prefixes them with your account name, for example:
   `cpaneluser_namecard`.

2. File Manager → the document root for this domain or subdomain
   (for example `public_html/cards.example.com`).
   Upload the release archive here. The folder should be empty apart from
   any default `cgi-bin` or placeholder page.
   Select the archive → Extract. Files such as `index.php`, `app`, and `storage`
   should appear in this folder, not inside another folder.
   Delete the archive from the server after it extracts.

3. Copy `config.sample.php` to `config.php` (Copy, same folder).
   Edit `config.php`. Set:

   ```
   db.host       localhost
   db.port       3306
   db.name       the database name from step 1
   db.user       the database user from step 1
   db.pass       that user's password
   db.charset    utf8mb4

   app.timezone     your time zone, e.g. Asia/Seoul or Europe/Amsterdam
   app.debug        false
   app.session_name NAMECARDSESSID
   app.session_days 30
   app.setup_key    a private phrase, at least 8 characters
                    (not the sample text change-me-before-setup)
   ```

   Save. Permissions on `config.php`: 640.

4. Permissions on these folders: 755.
   If setup later says it cannot write, change them to 775.

   ```
   storage
   storage/uploads
   storage/sessions
   storage/logs
   ```

   PHP runs as the cPanel user, so 755 is enough when that user owns
   the folders. Do not use 777.

5. In MultiPHP Manager, set this domain to PHP 8.0 or newer.
   `.user.ini` asks for 12 MB uploads. If a photo is rejected as too large,
   raise `upload_max_filesize` and `post_max_size` for this domain in cPanel.

6. Confirm `https://cards.example.com` has a certificate (AutoSSL).
   Use the https address from here on.

7. Open `https://cards.example.com/setup.php`
   - If it asks for `config.php`, step 3 was skipped or the file is in
     the wrong folder. `config.php` must sit next to `index.php`.
   - If it asks you to change the setup key, `app.setup_key` is still
     the sample sentence.
   - When the form appears, type the setup key, then the first account
     (this person is the admin: a display name, a username of letters
     and numbers, and a password of at least 10 characters, twice).
     A second account is optional. Leave it blank to skip it.
   - Submit. The page says setup is finished and this address locks.
     Opening `/setup.php` again should say it is already finished (403).

8. Sign in at `https://cards.example.com/login.php`.
   On an iPhone: Share → Add to Home Screen.
   The first time you tap the text-recognition button, the phone downloads the
   Korean and English reader. That needs a network once.

## Later, another login

File Manager → storage → + File → name it `unlock-users` (empty).
Open `/setup.php`, enter the setup key, add the account, submit.
The empty file is deleted when the account is saved.

## Backups

Export CSV from the app, and also keep cPanel backups of the database and the
`storage/uploads` folder.

Do not delete `.htaccess`. It is what keeps `app/`, `storage/`, `config.php`,
`schema.sql`, and the docs off the public web.
