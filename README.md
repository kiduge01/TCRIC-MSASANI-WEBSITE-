# TCRIC website

The website and admin portal of The City of Refuge International Church, Msasani.
It needs PHP 8.1 or newer and MySQL 5.7 (or MariaDB 10) or newer, on normal cPanel hosting. There is nothing else to install.

## 1. What is in the package

| | |
|---|---|
| `public/` | The website itself. Everything visitors can reach is here. |
| `index.php`, `.htaccess` | They open the website from `public` without showing that word in any address. |
| `.env.example` | The settings of your server. You copy it to `.env` and fill it in. |
| `database/database.sql` | Tables and first content. Import it **once**, for a new website. |
| `database/update.sql` | For a website that is already online: adds what is new and keeps your own changes. Safe to import again. |
| `.cpanel.yml` | Tells cPanel how to put the files online when you use GitHub. |

`robots.txt`, `sitemap.xml`, `manifest.webmanifest`, `favicon.ico` and the app icons are made by the website itself and are always up to date. There is nothing to create on the server.

## 2. Put it online the first time

### Step 1. Check PHP
In cPanel open *MultiPHP Manager* and choose PHP 8.1 or newer. These extensions must be on: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `dom`.

### Step 2. Bring the files, with GitHub or with the zip

**With GitHub**

1. In cPanel open *Git Version Control* and press *Create*. Keep *Clone a Repository* on.
2. Clone URL: `https://github.com/kiduge01/TCRIC-MSASANI-WEBSITE-.git`. Repository path: `repositories/tcric`. **Do not choose `public_html`.** This works without a password while the repository is public. A private repository also needs an SSH key.
3. Open *Manage*, then *Pull or Deploy*, and press **Deploy HEAD Commit**. cPanel copies the website to `public_html`.

If your domain opens another folder than `public_html`, change the folder in the first task of `.cpanel.yml` before you deploy.

**With the zip**

In *File Manager* open `public_html`, upload `tcric-website.zip` and choose *Extract*. The folder `public` and the file `index.php` must be directly inside `public_html`. If the site then shows PHP code or an error, choose the PHP version again in *MultiPHP Manager*.

In both cases, open *Settings* in File Manager and tick **Show Hidden Files**, or you will not see `.htaccess` and `.env`.

### Step 3. Create the database
Open *MySQL Databases*. Create a database, create a user with a strong password, add the user to the database and tick *All Privileges*. Then open *phpMyAdmin*, click the new database, choose *Import* and select `database/database.sql` (it is in the zip). Import it once only: importing again replaces everything with the first content.

**Use a new, empty database.** `database.sql` first deletes tables such as `users`, `events` and `settings`. In the database of another website or of your church management system, it would destroy that data.

### Step 4. Fill in `.env`
In `public_html`, copy `.env.example` and name the copy `.env`. Edit it: the three `DB_` lines, `BASE_URL`, `MAIL_FROM`, and your own `ADMIN_EMAIL` and `ADMIN_PASSWORD`. This file never goes to GitHub.

An `.env` file from an older website works too, if it lies next to the folder `public`. These names mean the same: `DB_SERVER`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `APP_URL` or `SITE_URL` for `BASE_URL`. If something is missing, the website says which line.

Do not type the database details into `public/config/config.php`. If you already did, the deployment from GitHub keeps your old file as `config.server.php` and the website goes on working, but the zip replaces it. Move the details to `.env` as soon as you can.

### Step 5. Sign in
Open `https://yourdomain/tcadmin` and sign in with the email and password you wrote in `.env`. You must choose a new password straight away. Then empty the two `ADMIN_` lines in `.env`.

After five wrong passwords, sign-in stops for 15 minutes. After 30 minutes without activity you are signed out.

### Step 6. Secure address
When the SSL certificate works (cPanel, *SSL/TLS Status*), write `FORCE_HTTPS=yes` in `.env`. Visitors can install the website as an app only with https.

### Step 7. Tell Google
In Google Search Console add your domain and send the address `https://yourdomain/sitemap.xml`. If Google gives you a file to prove that the site is yours, put it in `public_html/public`.

## 3. Later updates from GitHub

1. *Git Version Control*, *Manage*, *Pull or Deploy*: press **Update from Remote**, then **Deploy HEAD Commit**. cPanel does not do this by itself.
2. GitHub changes files only, never the database. When an update says that the database changes, import `database/update.sql` in phpMyAdmin.

Your `.env`, the pictures and PDFs you uploaded, and everything you wrote in the admin stay as they are. Do not edit the website's files on the server: the next deployment replaces them. Use the admin instead.

**If the first version (without the `public` folder) is already online:** make a backup, move everything out of `public_html`, deploy the new version, copy your old `uploads` folder into `public_html/public`, write your database details in `.env`, and import `database/update.sql` instead of `database.sql`. Your sign-in stays the same.

## 4. Before you announce the site

The dashboard has a list called **Before you go live**. It shows what is still starter content, and each line leaves the list when it is done: church history, pastor's profile, leaders, sample events and sample albums. 

Some parts are hidden at the start, so that visitors see only what is real. They come back like this:

- **Events** show on the homepage as soon as one is published. The three samples are drafts.
- **Gallery** appears in the menu as soon as one album is shown.
- **News, Books, Install as an app and Social media** have their own page or links in the menu and footer. To show them on the homepage too, tick them in *Homepage*.
- **Testimonies** show as soon as you approve one.

Please also read the vision, mission and welcome message, which are drafts. What we believe comes from the TAG document "Misingi ya Imani"; its English version is a translation to check.

## 5. Where to change things

| To change | Open in the admin |
|---|---|
| Logo, icon, colours, phone, map, social links, Google text | Site settings |
| Words and pictures of any page: tap them on the page itself, for mobile, tablet and desktop | Page editor |
| Hide or delete a part of a page, or a link in the menu, and bring it back | Page editor: tap the part, then *Hide* or *Delete*. *All boxes* lists what is hidden |
| Large pictures at the top of the homepage | Hero slides |
| Which homepage sections show | Homepage |
| Pastor's photo, welcome message, profile | Pastor |
| Service days and times | Service times |
| Zones, with the names and numbers of their ushers | Zones and ushers |
| Bank account for giving, and the church email | Site settings |
| Online prayer: Google Meet link and times | Page editor, *Prayer*, or Site settings |
| Requests for an appointment, and what visitors can ask for | Appointments, Appointment types |
| How many people visit the website, what they open, where they come from; stop or restart the counting | Website visitors (a summary is on the dashboard) |
| Christmas, a seminar week, a cancelled service | Special dates |
| Menu names, headings, button texts | Text and labels |
| Any picture, everywhere at once | Media library, *Replace* |

Most boxes come in pairs, English and Kiswahili. If the Kiswahili box is empty, visitors see the English text.

**Roles.** *Super Admin* opens everything. *Editor* manages the content, but not settings, users, appointments, visitor numbers, prayer requests, messages or subscribers. *Media* manages sermons, the gallery and pictures only.

**Appointments.** Visitors ask on the Appointments page. Open *Appointments* in the admin, give a day, time and place, or decline. The website then prepares a polite message in the visitor's language. You send it yourself with WhatsApp, SMS, email or a call, then press *I have told them*. The website does not send it by itself.

**The app.** Visitors press *Install app* at the top of every page. Where the browser allows it, the app installs straight away; otherwise a popup shows the steps for computer, Android and iPhone, with a QR code and a link to share. The button goes away on devices that have the app. The QR code is made by the website from `BASE_URL` in `.env`, so fill that in. This works only when the site has a secure address (https), so do step 6 above first.

## 6. Backups and problems

- Back up two things every month: the database (*phpMyAdmin*, *Export*) and the `public/uploads` folder.
- "The website is not available right now": check the `DB_` lines in `.env`. Details are in the `error_log` file.
- Forgot the password and no email arrives: check `BASE_URL` and `MAIL_FROM`.
- `.htaccess` is not visible or not copied: tick *Show Hidden Files* in File Manager. If only the homepage opens and other pages say "not found", `.htaccess` is missing.

## 7. Folders inside `public`

`config` reads `.env`, `includes` shared code, `lang` original wording, `assets` design files, `uploads` your pictures and PDFs, `tcadmin` the admin portal (one file per module in `tcadmin/modules`). Visitors cannot open `config`, `includes` or `lang`.

## 8. Credits

Fonts: Antonio and DM Sans (SIL Open Font License). Text editor: Quill (BSD licence, in `public/tcadmin/assets/vendor`). Temporary photos: Unsplash. Books listed at the start: public-domain texts at Project Gutenberg.
