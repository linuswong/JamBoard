# Jam Board: find bandmates on campus

CSEN 161 group project.

| Team member | Role |
| --- | --- |
| Arnon Guo | Styling / CSS |
| Linus Wong | Back end / PHP |
| Pedro Emilio Westermann | Skeleton / HTML |

## About the project

**Idea:** A board for SCU musicians to find people to play with, post jam sessions and open mics, and fill a band's missing spot ("need a drummer for a blues trio").

**Why it's useful:** Campus musicians find each other by word of mouth, and clubs and Greek life need bands for events. Filtering by instrument, genre, skill and availability fixes that.

**Core features**

- Musician profiles: instruments, genres, skill level, weekly availability grid, an embedded clip of you playing
- "Looking for" posts filtered by instrument, genre and level
- Matches: PHP scores each post by overlap with your profile and ranks the best fits first (the "Best match for me" sort on the home feed)
- Events with RSVP and a capacity cap (jam nights, open mics)
- Simple inbox: contact requests, and campus email is revealed only after both sides accept

**Data:** Jam Board uses PostgreSQL on Supabase for the shared database. The original SQLite setup is available for local development and importing existing records.

**Where XML fits:** an RSS feed per instrument ("new posts wanting a bassist") anyone can subscribe to.

**Demo moment:** one teammate posts "need a bassist" live, and the bassist's account sees it jump to the top of their matches.

**Watch out:** a two-sided board looks dead without people, so seed 20–30 fake profiles. Keep contact info private by default.

**Related websites:** [BandMix](https://www.bandmix.com/) · [Band Finder](https://app.bandfinder.com/) · [Find-a-Musician](https://www.find-a-musician.com/)

## Partners

We're working with KSCU, SCU's student radio station, to make this possible, and we plan to integrate Jam Board with the school soon.

## Current app

The app supports Google sign-in for SCU accounts, PHP sessions, saved profiles and wanted posts, and a ranked home feed. The musician directory, public profiles, inbox, events, and RSS are planned features. The directory, public profile, and inbox pages are prototype screens.

It has 8 pages, not the 9 in the proposal, because of what we decided after the wireframes:

- Posts and events share the home feed, so there's no separate Posts board or Events page.
- Login accepts university-managed SCU Google Workspace accounts for students, faculty, and staff. Your first login opens profile setup.
- Matches are a sort option on the home feed instead of their own page.

| File | Page |
| --- | --- |
| `login.php` | Log in with your SCU account (no nav bar) |
| `index.php` | Home feed with saved wanted posts, filters and match ranking |
| `musicians.php` | Browse musicians, with filters |
| `profile.php` | One musician's profile, linked accounts, player, "Send a request" |
| `edit-profile.php` | Set up or edit your name-linked profile and match preferences |
| `new-post.php` | Publish a wanted post |
| `post.php` | Read a saved wanted post |
| `inbox.php` | Requests (accept / decline) and messages |

## How to open it

### Join the existing team setup

1. Clone the repository and check out the backend branch from the pull request, or pull `main` after it merges. Install PHP 8.2 or later with OpenSSL and `pdo_pgsql` enabled. Install [Composer](https://getcomposer.org/download/) and run `composer install` from the repository folder.
2. Get the team’s `.env` file from the project owner through a secure file share. Place it in the repository folder next to `composer.json`. The file contains Jam Board’s OAuth credentials and the restricted database login. The shared schema is already set up, and the repository includes the public Supabase certificate.
3. Start PHP with the Jam Board router:

   ```powershell
   php -S localhost:8000 router.php
   ```

4. Open `http://localhost:8000/login.php` and sign in with your own SCU Google account. Save a profile and publish a post with a clearly marked test title. A teammate should be able to see that post from their own local copy after refreshing. Both copies run on separate laptops and share the same Supabase database.

Git ignores the real `.env` file. For a new setup, use [`.env.example`](.env.example) as a template. Environment variables override values in `.env`. If you change the port, register the exact Google callback URL and update `JAMBOARD_GOOGLE_REDIRECT_URI` in your local configuration.

### Local PHP and Google sign-in

1. Install PHP 8.2 or newer with OpenSSL and the PDO driver for your database. Enable `pdo_pgsql` for Supabase or `pdo_sqlite` for local SQLite. Install [Composer](https://getcomposer.org/download/) and run `composer install` in this folder. On Windows you can enable installed extensions in `php.ini` or pass `-d extension=openssl -d extension=pdo_pgsql` when running PHP with Supabase.
2. Set up a **Web application** OAuth client for Jam Board. Register `http://localhost:8000/auth-callback.php` as an authorized redirect URI. Configure the Google app audience so both SCU demo accounts can use the client. [Google OpenID Connect setup](https://developers.google.com/identity/openid-connect/openid-connect#setup)
3. In the same terminal you will use to start PHP, set `JAMBOARD_GOOGLE_CLIENT_ID` and `JAMBOARD_GOOGLE_CLIENT_SECRET`. Keep the secret out of Git. If you change the local URL, set `JAMBOARD_GOOGLE_REDIRECT_URI` to the exact registered callback URL.
4. Follow the Supabase setup below for the shared database. Run `php -S localhost:8000 router.php` and open `http://localhost:8000/login.php`. The router serves the app pages and static assets. With no `JAMBOARD_PG_DSN`, PHP uses SQLite and initializes it on first sign-in.

To set the credentials for the current PowerShell session and start the demo server:

```powershell
$env:JAMBOARD_GOOGLE_CLIENT_ID = Read-Host 'Google OAuth client ID'
$jamBoardClientSecret = Read-Host 'Google OAuth client secret' -AsSecureString
$env:JAMBOARD_GOOGLE_CLIENT_SECRET = [System.Net.NetworkCredential]::new('', $jamBoardClientSecret).Password
php -d extension=openssl -S localhost:8000 router.php
```

On Windows the database defaults to `%LOCALAPPDATA%\JamBoard\jamboard.sqlite`. On other systems it uses `$XDG_DATA_HOME/JamBoard/jamboard.sqlite` or `~/.local/share/JamBoard/jamboard.sqlite`. Set `JAMBOARD_DB_PATH` to use a different absolute path outside the served directory.

On Windows, you can also keep the Google Web application credentials JSON at `%LOCALAPPDATA%\JamBoard\google-oauth.json`. Jam Board reads this file if neither credential environment variable is set. Set `JAMBOARD_GOOGLE_REDIRECT_URI` when running on a port other than 8000.

### Supabase database setup

1. For a new Supabase database, run [`app/schema.postgres.sql`](app/schema.postgres.sql) as the database owner. The private `jamboard` schema contains `users`, with instruments and genres stored in profile fields, and `wanted_posts`. PHP connects directly to PostgreSQL and handles SCU sign-in and sessions. Leave the schema out of the Data API’s exposed schemas.
2. Create a dedicated login role for the PHP app. Run the following SQL as the database owner. Set the role’s password with `\password jamboard_app` in `psql`, and store the password in your server environment or your team’s secret store.

   ```sql
   CREATE ROLE jamboard_app LOGIN;
   GRANT USAGE ON SCHEMA jamboard TO jamboard_app;
   GRANT SELECT, INSERT, UPDATE ON jamboard.users TO jamboard_app;
   GRANT SELECT, INSERT ON jamboard.wanted_posts TO jamboard_app;
   GRANT USAGE ON ALL SEQUENCES IN SCHEMA jamboard TO jamboard_app;
   ```

3. Choose a direct connection on IPv6 or the **Session pooler** on IPv4. Set `JAMBOARD_PG_DSN` to a PDO DSN such as `pgsql:host=POOLER_HOST;port=5432;dbname=postgres;sslmode=verify-full`. Jam Board uses the bundled Supabase CA certificate with Supabase hosts. A DSN can specify its own `sslrootcert` if needed. Set `JAMBOARD_PG_USER` to `jamboard_app` for a direct connection or `jamboard_app.PROJECT_REF` for the session pooler. Set `JAMBOARD_PG_PASSWORD` to the role’s password. [Supabase connection settings](https://supabase.com/docs/guides/database/connecting-to-postgres) · [PHP PostgreSQL DSN format](https://www.php.net/manual/en/ref.pdo-pgsql.connection.php)

On a Windows laptop with an encrypted `supabase-runtime.clixml` configuration in the JamBoard data directory, load it and start PHP from the repository folder:

```powershell
$jamBoardDb = Import-Clixml "$env:LOCALAPPDATA\JamBoard\supabase-runtime.clixml"
$env:JAMBOARD_PG_DSN = $jamBoardDb.dsn
$env:JAMBOARD_PG_USER = $jamBoardDb.credential.UserName
$env:JAMBOARD_PG_PASSWORD = $jamBoardDb.credential.GetNetworkCredential().Password
php -d extension=openssl -d extension=pdo_pgsql -S localhost:8000 router.php
```

### Import an existing SQLite database

Before switching the running app, use the database owner’s connection variables in a separate terminal. Stop writes to the SQLite instance and run the importer against a newly initialized, empty `jamboard` schema. PHP needs both PDO drivers for this one-time import.

```powershell
php -d extension=pdo_pgsql scripts/import-sqlite.php "$env:LOCALAPPDATA\JamBoard\jamboard.sqlite"
```

The import preserves account IDs, profile preferences, post authors, and timestamps. It copies data in one transaction and keeps the SQLite file available for rollback. Verify the reported row counts, restart PHP with the runtime role credentials, and sign back in.

For a Supabase database that already has separate profile tables, back up the database and run [`002-profile-preferences.postgres.sql`](app/migrations/002-profile-preferences.postgres.sql) as the database owner during the app update. It copies and verifies the saved preferences before removing the old tables. Existing SQLite databases upgrade to the same layout on first use.

### Test the bassist matching flow

1. Sign in on one laptop with two real SCU accounts. Use two different browsers, or use one regular window and one Incognito window. Regular tabs in the same browser session share a login.
2. In the bassist’s account, save **Bass**, **Intermediate**, and **Blues** on the profile.
3. In the other account, publish a wanted post for an intermediate blues bassist. Refresh the bassist’s home feed with **Best match for me** selected.
4. To verify the ranking, also publish a newer rock request for bass with the same minimum level. **Newest** should show the rock post first, while **Best match for me** should show the blues post first for the bassist.

## Folder structure

```
jamboard/
  login.php  index.php  musicians.php  profile.php
  edit-profile.php  new-post.php  post.php  inbox.php
  nav.php              shared nav bar (included on every page after login)
  footer.php           shared footer
  stylesheets/
    style.css          the one stylesheet (draft, Arnon owns it)
  scripts/
    main.js            show/hide event fields, "+ Add another" instrument
  README.md
```

## How it follows our class code

- Same folders as class: `stylesheets/`, `scripts/`
- Same nav structure: `ul#nav > li.navLi > a.navA`, with `.active` on the current page, in a shared `nav.php` pulled in with `include`
- Forms post back to their own page with `$_SERVER['PHP_SELF']`, like `page2.php`, wrapped in `htmlspecialchars()` so nobody can inject code through the address bar
- Required fields use `required` and a red `*` (`<span class="red">`), like the contact form
- The event fields are shown and hidden the same way `show()` works on the contact page: an `onclick`, `.checked`, and `style.display`
- Scripts are linked at the end of `<body>`
- The availability grid is a real `<table>`
- Link fields use regex `pattern`s, like our regex validation exercises
- Class names use camelCase (`navLi`, `btnPrimary`, `cardTop`), like the class code

Every file has comments explaining what each part does and who fills in what next.

## Notes for Arnon (CSS)

`stylesheets/style.css` is my draft so the pages look like the wireframes. Change anything you want: colors, fonts, spacing. If the class names stay the same, the HTML doesn't need to change. The file is split into numbered sections (nav, buttons, forms, cards, each page) so it's easy to find things.

## Notes for Linus (PHP)

Every repeated item has a comment saying "repeats once per post" (or per musician, request and so on). That's where a `foreach` loop goes. The HTML inside stays the same.

| Page | Form sends | Field names |
| --- | --- | --- |
| `index.php` | GET to itself | `type`, `instrument`, `genre`, `sort`, `page` |
| `index.php` (RSVP button) | POST to `rsvp.php` | `post_id` |
| `musicians.php` | GET to itself | `q`, `sort`, `instrument[]`, `genre[]`, `level`, `page` |
| `profile.php` | POST to `send-request.php` | `to_id` |
| `edit-profile.php` | POST to itself | `csrf`, `year`, `bio`, `instrument[]`, `level[]`, `genres[]` |
| `new-post.php` | POST to itself | `csrf`, `title`, `instrument`, `min_level`, `genre`, `commitment`, `description` |
| `post.php` | GET | `id` |
| `inbox.php` (requests) | POST to itself | `request_id`, `action` (accept / decline) |
| `inbox.php` (message) | POST to itself | `conversation`, `text` |

`nav.php` shows the signed-in account and sends sign-out through a protected POST. The RSVP, contact request, and inbox form routes above describe the prototype features.

## Questions for our call

- Are 8 pages right, or do we want a separate Events page back?
- Are we OK with camelCase class names (matches the class code)?
- Which database should we use when we deploy the site?
- Who writes the 20–30 sample profiles?
