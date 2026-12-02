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

**Data (MySQL / Supabase / Firebase, to decide):** users, instruments, genres, user-instrument links, posts, messages, events, RSVPs

**Where XML fits:** an RSS feed per instrument ("new posts wanting a bassist") anyone can subscribe to.

**Demo moment:** one teammate posts "need a bassist" live, and the bassist's account sees it jump to the top of their matches.

**Watch out:** a two-sided board looks dead without people, so seed 20–30 fake profiles. Keep contact info private by default.

**Related websites:** [BandMix](https://www.bandmix.com/) · [Band Finder](https://app.bandfinder.com/) · [Find-a-Musician](https://www.find-a-musician.com/)

## Partners

We're working with KSCU, SCU's student radio station, to make this possible, and we plan to integrate Jam Board with the school soon.

## This draft

First draft of the HTML skeleton, for the group to review. The layout follows the simple wireframes we agreed on. Everything on the pages is sample content, so it looks real before the back end exists.

It has 8 pages, not the 9 in the proposal, because of what we decided after the wireframes:

- Posts and events share the home feed, so there's no separate Posts board or Events page.
- Login is SCU accounts only, so there's no Register page. Your first login opens the profile setup.
- Matches are a sort option on the home feed instead of their own page.

| File | Page |
| --- | --- |
| `login.php` | Log in with your SCU account (no nav bar) |
| `index.php` | Home: posts and events in one feed, with tabs, filters and RSVP |
| `musicians.php` | Browse musicians, with filters |
| `profile.php` | One musician's profile, linked accounts, player, "Send a request" |
| `edit-profile.php` | Set up / edit your profile. Add `?welcome=1` to see the first-login message |
| `new-post.php` | Create a post or event (picking "Event" shows the event fields) |
| `post.php` | One post and the reply form |
| `inbox.php` | Requests (accept / decline) and messages |

## How to open it

The nav bar and footer are added with PHP `include`, like `nav.php` in our class code, so the pages need PHP to run. Double-clicking a file won't work.

- **XAMPP:** copy the `jamboard` folder into `htdocs`, start Apache, open `http://localhost/jamboard/login.php`
- **Terminal:** in the `jamboard` folder run `php -S localhost:8000`, then open `http://localhost:8000/login.php`

Start at the login page and click through: login, then profile setup, then the feed.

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
| `edit-profile.php` | POST to itself, with file upload | `photo`, `year`, `bio`, `instrument[]`, `level[]`, `genres[]`, `looking_for[]`, `commitment`, `links[instagram]` (and spotify, youtube, soundcloud, tiktok, other), `free[]` (like `tue_evening`) |
| `new-post.php` | POST to itself | `type` (wanted / available / event), `title`, `event_date`, `event_time`, `event_place`, `event_spots`, `instrument`, `min_level`, `genre`, `commitment`, `description`, `clip` |
| `post.php` | POST to itself | `post_id`, `message`, `clip` |
| `inbox.php` (requests) | POST to itself | `request_id`, `action` (accept / decline) |
| `inbox.php` (message) | POST to itself | `conversation`, `text` |

`nav.php` has placeholders for the logged-in name, initials and unread count. Those come from the session after login. The login button in `login.php` should point to the real SCU sign-in once it exists.

## Questions for our call

- Are 8 pages right, or do we want a separate Events page back?
- Are we OK with camelCase class names (matches the class code)?
- Database: MySQL (what class uses), Firebase or Supabase?
- Real SCU sign-in, or a demo login for the presentation?
- Who writes the 20–30 sample profiles?
