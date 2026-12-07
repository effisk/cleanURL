# Changelog

## 1.0.3 (2026-12-07)

- The plugin is now called SupaCleanURL (it was called Clean URL), so it is not mistaken for another Dotclear plugin with a similar name. Nothing else changes: same plugin ID, same settings, same behaviour.
- README: a note that SupaCleanURL is not the cleanURLs plugin.

## 1.0.2 (2026-12-04)

- Fix: on MySQL and MariaDB, creating an entry through another plugin (an API, an import…) failed with "Table '…setting' was not locked with LOCK TABLES (1100)" on blogs where Clean URL's settings had never been saved. Dotclear locks the entries table while it creates an entry, and Clean URL read its settings from the database at that moment. It now uses the settings Dotclear has already loaded, and stays off when none are saved. Entries created in the admin were not affected.

## 1.0.1 (2026-12-03)

Security review.

- Security: the "&" word setting was shown back in the settings form without escaping, so HTML saved there by a blog administrator could run in the browser of whoever opened the blog parameters next (for example a super administrator). It is now escaped, and only letters, digits, spaces and dashes are kept when it is saved. Update recommended.
- A URL is never longer than 240 characters (Dotclear's URL column holds 255): a URL typed with many parts no longer fails to save on MySQL or PostgreSQL.

## 1.0 (2026-12-03)

First version.

- Clean URLs for new entries and pages: lowercase letters, digits and dashes; accents become plain letters; `&` becomes the blog language's word for "and"; apostrophes removed or replaced with a dash.
- Own duplicate check: `-2`, `-3`… (instead of Dotclear's numbering without a dash).
- URLs typed by hand cleaned too (option). On edits, only a URL changed or cleared by hand is touched.
- Title part cut between words at a chosen length (80 by default).
- Preview of the URL under the title in the post and page editors.
- Settings per blog in the blog parameters; off after install.
- French translation.
