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

**Data:** Jam Board stores all app data in one shared PostgreSQL database on Supabase.

**Where XML fits:** an RSS feed per instrument ("new posts wanting a bassist") anyone can subscribe to.

**Demo moment:** one teammate posts "need a bassist" live, and the bassist's account sees it jump to the top of their matches.

**Watch out:** a two-sided board looks dead without people, so seed 20–30 fake profiles. Keep contact info private by default.

**Related websites:** [BandMix](https://www.bandmix.com/) · [Band Finder](https://app.bandfinder.com/) · [Find-a-Musician](https://www.find-a-musician.com/)

## Partners

We're working with KSCU, SCU's student radio station, to make this possible, and we plan to integrate Jam Board with the school soon.

## Current app

The app supports SCU Google sign-in, profiles and musician search, wanted and available posts, events with limited RSVPs, and a ranked home feed. The inbox handles contact requests and private messages. Sending a request approves contact from the sender's side. The recipient's acceptance opens the conversation and shows both people each other's campus email. Instrument RSS feeds are public and list wanted post titles.

It has 8 pages, not the 9 in the proposal, because of what we decided after the wireframes:

- Posts and events share the home feed, so there's no separate Posts board or Events page.
- Login accepts university-managed SCU Google Workspace accounts for students, faculty, and staff. Your first login opens profile setup.
- Matches are a sort option on the home feed instead of their own page.

| File | Page |
| --- | --- |
| `login.php` | Log in with your SCU account (no nav bar) |
| `index.php` | Posts and events feed with filters, match ranking, and RSVP controls |
| `musicians.php` | Browse musicians, with filters |
| `profile.php` | One musician's profile, linked accounts, player, "Send a request" |
| `edit-profile.php` | Set up or edit your name-linked profile and match preferences |
| `new-post.php` | Publish a wanted post, available post, or event |
| `post.php` | Read a post, reply to its author, or RSVP to an event |
| `inbox.php` | Requests (accept / decline) and messages |
| `rss.php?instrument=bass` | Subscribe to wanted posts for an instrument |
| `about.php` | Project overview, who it's for, and the team (public, linked from the footer) |

## How to open it

### Join the existing team setup

1. Clone the repository and install PHP 8.2 or later. Enable the `openssl` and `pdo_pgsql` extensions in `php.ini`.
2. Get the team’s `.env` file from the project owner through a secure file share. Put it next to `router.php`. It contains the Google OAuth credentials and the restricted Supabase login. The team database is already set up.
3. Run this command from the repository folder.

   ```powershell
   php -S localhost:8000 router.php
   ```

4. Open `http://localhost:8000/login.php` and sign in with your SCU Google account.

On Windows you can also enable the extensions for a single run with `php -d extension=openssl -d extension=pdo_pgsql -S localhost:8000 router.php`. Git ignores the real `.env` file. PHP reads `KEY=value` lines, with double quotes around values containing spaces or semicolons. Environment variables take precedence.

**macOS without a working `php`:** Homebrew no longer ships prebuilt PHP for older macOS versions and tries to compile it from source. If you have [MAMP](https://www.mamp.info/), use its PHP binary directly. It already includes `openssl` and `pdo_pgsql`. You don't need to start the MAMP servers.

```bash
/Applications/MAMP/bin/php/php8.4.27/bin/php -S localhost:8000 router.php
```

Run `ls /Applications/MAMP/bin/php/` to see which versions you have. Any 8.2 or later works.

### Set up your own credentials

Use [`.env.example`](.env.example) to create `.env`. Create a **Web application** OAuth client in Google Cloud and register `http://localhost:8000/auth-callback.php` as an authorized redirect URI. Set `JAMBOARD_GOOGLE_CLIENT_ID` and `JAMBOARD_GOOGLE_CLIENT_SECRET`. If you change the port, register the new callback URL and set `JAMBOARD_GOOGLE_REDIRECT_URI` to match. [Google OpenID Connect setup](https://developers.google.com/identity/openid-connect/openid-connect#setup)

### Supabase database setup

1. For a new Supabase database, run [`app/schema.postgres.sql`](app/schema.postgres.sql) followed by [`003-community.postgres.sql`](app/migrations/003-community.postgres.sql) as the database owner. The private `jamboard` schema stores profile fields in `users`, all feed types in `wanted_posts`, and RSVPs, requests, messages, and saves in their own tables. PHP connects directly to PostgreSQL and handles SCU sign-in and sessions. Leave the schema out of the Data API’s exposed schemas.
2. Create a dedicated login role for the PHP app. Run the following SQL as the database owner. Set the role’s password with `\password jamboard_app` in `psql`, and store the password in your server environment or your team’s secret store.

   ```sql
   CREATE ROLE jamboard_app LOGIN;
   GRANT USAGE ON SCHEMA jamboard TO jamboard_app;
   GRANT SELECT, INSERT, UPDATE ON jamboard.users TO jamboard_app;
   GRANT SELECT, INSERT ON jamboard.wanted_posts TO jamboard_app;
   GRANT SELECT, INSERT, DELETE ON jamboard.event_rsvps, jamboard.saved_profiles TO jamboard_app;
   GRANT SELECT, INSERT, UPDATE ON jamboard.contact_requests, jamboard.messages TO jamboard_app;
   GRANT USAGE ON ALL SEQUENCES IN SCHEMA jamboard TO jamboard_app;
   ```

3. Choose a direct connection on IPv6 or the **Session pooler** on IPv4. Set `JAMBOARD_PG_DSN` to a PDO DSN such as `pgsql:host=POOLER_HOST;port=5432;dbname=postgres;sslmode=verify-full`. Jam Board uses the bundled Supabase CA certificate with Supabase hosts. A DSN can specify its own `sslrootcert` if needed. Set `JAMBOARD_PG_USER` to `jamboard_app` for a direct connection or `jamboard_app.PROJECT_REF` for the session pooler. Set `JAMBOARD_PG_PASSWORD` to the role’s password. [Supabase connection settings](https://supabase.com/docs/guides/database/connecting-to-postgres) · [PHP PostgreSQL DSN format](https://www.php.net/manual/en/ref.pdo-pgsql.connection.php)

For an existing Supabase database, apply [`002-profile-preferences.postgres.sql`](app/migrations/002-profile-preferences.postgres.sql) if it still has separate profile tables, then apply [`003-community.postgres.sql`](app/migrations/003-community.postgres.sql). Run migrations as the database owner before starting the new app version.

### Test the bassist matching flow

1. Sign in on one laptop with two real SCU accounts. Use two different browsers, or use one regular window and one Incognito window. Regular tabs in the same browser session share a login.
2. In the bassist’s account, save **Bass**, **Intermediate**, and **Blues** on the profile.
3. In the other account, publish a wanted post for an intermediate blues bassist. Refresh the bassist’s home feed with **Best match for me** selected.
4. To verify the ranking, also publish a newer rock request for bass with the same minimum level. **Newest** should show the rock post first, while **Best match for me** should show the blues post first for the bassist.

## Folder structure

```
jamboard/
  router.php           local dev server router (only listed pages and assets are served)
  .env                 team secrets (git-ignored); copy .env.example to start
  Pages
    login.php  index.php  musicians.php  profile.php
    edit-profile.php  new-post.php  post.php  inbox.php
    rss.php            public RSS feed of wanted posts per instrument
    about.php          public About page (team bios are in the $team array)
  Form handlers (POST only, CSRF-checked)
    auth-start.php  auth-callback.php  logout.php
    rsvp.php  send-request.php  save-musician.php
    photo.php          serves profile photos to signed-in users
  Shared includes
    nav.php            nav bar with inbox badge (every page after login)
    footer.php         shared footer
  app/                 back end, never served directly
    config.php         reads settings from env vars or .env
    database.php       PDO connection to Supabase PostgreSQL
    session.php        sessions, CSRF, escaping, input helpers
    google.php         SCU Google sign-in
    board.php          posts, profiles, match scoring
    people.php         musician directory, links, embeds, photos
    events.php         event dates and RSVP transaction
    contact.php        contact requests and messages
    rsvp-form.php      RSVP button partial
    schema.postgres.sql, migrations/, certs/
  stylesheets/
    style.css          the one stylesheet (Arnon owns it)
  scripts/
    main.js            show/hide event fields, "+ Add another" instrument
```

## How it follows our class code

- Same folders as class: `stylesheets/`, `scripts/`
- Same nav structure: `ul#nav > li.navLi > a.navA`, with `.active` on the current page, in a shared `nav.php` pulled in with `include`
- PHP forms use explicit routes, validate submitted fields on the server, and include a CSRF token for changes
- Required fields use `required` and a red `*` (`<span class="red">`), like the contact form
- The event fields are shown and hidden the same way `show()` works on the contact page: an `onclick`, `.checked`, and `style.display`
- Scripts are linked at the end of `<body>`
- The availability grid is a real `<table>`
- Profile link fields accept HTTPS URLs and PHP checks the expected domain for each service
- Class names use camelCase (`navLi`, `btnPrimary`, `cardTop`), like the class code

## Notes for Arnon (CSS)

`stylesheets/style.css` is my draft so the pages look like the wireframes. Change anything you want: colors, fonts, spacing. If the class names stay the same, the HTML doesn't need to change. The file is split into numbered sections (nav, buttons, forms, cards, each page) so it's easy to find things.

## How the backend works

1. **Google identifies the user.** PHP exchanges the login code directly with Google over HTTPS, checks the identity claims, and only accepts SCU Workspace accounts. [Google’s server-side sign-in flow](https://developers.google.com/identity/openid-connect/openid-connect#obtainuserinfo)
2. **A PHP session keeps the user signed in.** The browser cookie holds a session ID. PHP keeps the account ID and the form token on the server. Signed-in forms check the token before changing data.
3. **Supabase stores app data.** PHP uses PDO to run parameterized SQL against PostgreSQL and renders the results into HTML. PHP ranks wanted posts by instrument, skill, and genre. PostgreSQL handles RSVP transactions so two people can’t take the same last spot.

| Page | Form sends | Field names |
| --- | --- | --- |
| `index.php` | GET to itself | `type`, `instrument`, `genre`, `level`, `sort`, `page` |
| RSVP controls | POST to `rsvp.php` | `post_id`, `action` (join / cancel) |
| `musicians.php` | GET to itself | `q`, `sort`, `instrument[]`, `genre[]`, `level`, `free`, `saved`, `page` |
| Profiles and posts | POST to `send-request.php` | `to_id`, optional `post_id` and `message` |
| `profile.php` | POST to `save-musician.php` | `profile_id`, `action` (save / remove) |
| `edit-profile.php` | POST to itself | `year`, `bio`, `instrument[]`, `level[]`, `genres[]`, `looking_for[]`, `free[]`, `commitment`, `links`, `photo`, `remove_photo` |
| `new-post.php` | POST to itself | `type`, `title`, `instrument`, `min_level`, `genre`, `commitment`, `description`, `clip`, event fields |
| `post.php` | GET | `id` |
| `inbox.php` (requests) | POST to itself | `request_id`, `action` (accept / decline) |
| `inbox.php` (message) | POST to itself | `conversation`, `text` |

`nav.php` shows the signed-in account and counts unread messages and incoming requests. RSS shows titles and links to individual wanted posts. Post details and campus contact information require sign-in.

## Questions for our call

- Are 8 pages right, or do we want a separate Events page back?
- Are we OK with camelCase class names (matches the class code)?
- Who writes the 20–30 sample profiles?
