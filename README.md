# Namecard

Namecard is a private, mobile-first name-card book for Korean and English
business cards. Photograph a card on your phone, let the browser read the
Korean and English text, correct the suggested fields before saving, and keep
track of when to follow up with each person.

It runs on ordinary cPanel shared hosting: PHP 8 and MySQL or MariaDB. There is
no Node server and no build step on the host.

## What it does

- Photograph or upload the front of a card, and an optional back.
- Read the card in the browser with Tesseract.js (Korean + English). The photo is scaled down and, when it is flat, contrast-stretched before recognition.
- Suggest name, Revised Romanization, company, title, category, email, phone (including `010` and `+82`), website, and social handles. The spelling printed on the card wins. Chips offer the passport-style romanization and a hyphenated given name.
- Keep the raw OCR text with the contact.
- Search Korean and English, and filter by tag, category, company, the date you met, and follow-ups that are due, overdue, or upcoming.
- Edit, delete, and export CSV. The file is UTF-8 with a BOM so Excel opens Korean correctly.
- Korean interface by default, with an English toggle.
- Login on every page, including photos. Passwords are hashed, sessions are HttpOnly and SameSite, forms use CSRF tokens, and login attempts are rate-limited.

Nothing here calls a paid OCR API. The only reader is the browser engine in
`assets/js/ocr.js`. A second engine can be added beside `engines.tesseract`
later. Do not put an API key in that file.

## Requirements

- PHP 8.0 or newer with PDO MySQL, GD, mbstring, and fileinfo (exif optional).
- MySQL 5.7+ or MariaDB 10.3+.
- Apache with `.htaccess` support for shared hosting.

## Deploy on shared hosting (cPanel)

The full step-by-step guide is in [docs/DEPLOY.md](docs/DEPLOY.md). In short:

1. In cPanel → MySQL Databases, create a database and a user with all privileges on it. The host is `localhost`. Note the real names. cPanel usually prefixes them with your account name.
2. Upload the release archive to the document root of your domain or subdomain (for example `public_html/cards.example.com`) with File Manager and Extract. `index.php`, `app`, and `storage` should land in that folder, not inside another folder. Delete the archive afterwards.
3. Copy `config.sample.php` to `config.php` in that same folder. Set `db.host` `localhost`, `db.port` `3306`, `db.name`, `db.user`, `db.pass`, and `db.charset` `utf8mb4`. Set `app.timezone` to your time zone, keep `app.debug` false, and replace `app.setup_key` with a private phrase of at least 8 characters. The sample phrase is rejected. Permissions on `config.php`: 640.
4. Permissions on `storage`, `storage/uploads`, `storage/sessions`, and `storage/logs`: 755. If setup says it cannot write, use 775. Do not use 777.
5. Open `https://cards.example.com/setup.php`. Enter the setup key, create the first account (the admin), and optionally a second. The page then locks and later visits return 403.
6. Sign in. On iPhone, Share → Add to Home Screen.

`.htaccess` in the document root denies `app/`, `storage/`, `docs/`, `config.php`, `config.sample.php`, `schema.sql`, `README.md`, `docs/DEPLOY.md`, `boot.php`, and dotfiles. Do not delete it. Photos in `storage/uploads/` are served only by `photo.php` after login.

### Another account later

Create an empty file named `storage/unlock-users` in File Manager, open `/setup.php`, add the person, and submit. The file is deleted when the account is saved. You will need the setup key from `config.php`.

### Backups

Export CSV from the app, and also keep backups of the database and the `storage/uploads` folder.

## Run it locally

```bash
cp config.sample.php config.php
# fill in db.* and a setup_key
mysql -e "CREATE DATABASE namecard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php -d upload_max_filesize=12M -d post_max_size=16M -S localhost:8741
```

Open `http://localhost:8741/setup.php`, create an account, and sign in.

## Phone notes

- The first time you tap the text-recognition button (글자 인식), the phone downloads the Korean and English recognition data from jsDelivr and tessdata.projectnaptha.com. Later runs use the browser cache. Reading does not work offline until that download has succeeded once.
- Recognition is a suggestion. Fix the fields before saving. The raw text is kept either way.
- iPhone photos are usually JPEG from the picker. HEIC is stored if the phone sends it, and Safari can show it. Chrome may not preview HEIC.
- Inputs use 16px type so iOS does not zoom the page.

## Layout

```
index.php, *.php      pages, at the document root
api/                  JSON endpoints used by the browser
app/                  application code and templates (blocked by .htaccess)
assets/               CSS, JavaScript, icons
docs/DEPLOY.md        deployment guide (blocked by .htaccess)
storage/              uploads, sessions, logs (blocked by .htaccess)
config.sample.php     copy to config.php and fill in (blocked by .htaccess)
schema.sql            database schema, run by the installer
```

`boot.php` finds `app/bootstrap.php` either next to itself or in a parent
folder, so the same files also work when the pages sit in a `public/`
subfolder.

## Notes

- Everyone who can log in sees the same address book. That suits one owner and one helper. Separate private books would be a different design.
- Marking a follow-up done clears the date. Past follow-ups are not kept as a history.
- The reader is good on a clean card and still makes small mistakes in the raw text. The form is the place to correct them. A paid cloud reader is not wired up.

## License

MIT. See [LICENSE](LICENSE).
