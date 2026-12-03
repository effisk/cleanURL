# Changelog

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
