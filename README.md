# SupaCleanURL

A Dotclear 2 plugin that gives new entries and pages **clean URLs**: lowercase letters, digits and dashes only, and never a URL that another entry already has.

This plugin was developed with the help of AI.

**Not to be confused with [cleanURLs](https://github.com/JcDenis/cleanURLs)**, another Dotclear plugin with a similar name and purpose. They are two separate plugins, by different authors. Until version 1.0.2, SupaCleanURL was called Clean URL; its plugin ID is still `cleanUrl`.

| Title | Dotclear's URL | With SupaCleanURL |
|---|---|---|
| `Crème Brûlée: Don't Panic & More — Part 2!` | `Crème-Brûlée:-Don-t-Panic-More-—-Part-2!` | `creme-brulee-dont-panic-and-more-part-2` |
| `Straße, Œuvre & Łódź` | `Straße,-Œuvre-Łódź` | `strasse-oeuvre-and-lodz` |
| A second `Hello world` | `Hello-world2` | `hello-world-2` |
| A second `Part 2`, when `Part 3` exists | `Part-3` (already taken: the entry can't be saved) | `part-2-2` |

- Requires Dotclear 2.36 or later.
- Off after install: each blog turns it on in its own parameters.
- Existing URLs are never changed.

## Install

1. Install the zip from *System settings → Plugins → Add plugins from a package*, or copy the `cleanUrl` folder into your `plugins` folder.
2. In *Blog → Blog parameters*, open **SupaCleanURL**, tick *Give new entries and pages clean URLs* and save.

## What it does

When an entry or a page is created:

- The title part of the URL is made from the title: accents become plain letters (`é` → `e`, `ß` → `ss`, `œ` → `oe`, `ł` → `l`…), letters become lowercase, `&` becomes "and" (or the blog language's word: "et" in French…), apostrophes are removed (or replaced with a dash, if you prefer), and everything else that isn't a letter or a digit (spaces, punctuation, symbols) becomes a dash. Repeated dashes are merged and dashes at the start or end removed.
- Long titles are cut between two words at the length you choose (80 characters by default).
- The rest of the blog's URL format is kept: with `{y}/{m}/{d}/{t}`, the date stays and only `{t}` is cleaned. Pages get a URL made from the title alone, as usual.
- If another entry or page of the blog already has the URL, `-2`, `-3`… is added. Dotclear's own numbering adds a digit without a dash (`hello-world2`) and fails when the title ends with a number whose next number is taken; the plugin checks the URL itself.
- If nothing is left (a title made only of symbols, or in a non-Latin script), the URL is `post-<id>` (or `page-<id>`).
- A URL typed by hand in the URL field is cleaned the same way (slashes are kept), unless you untick *Also clean URLs typed by hand*.

When an entry is edited, its URL changes **only** if someone changes the URL field (the new URL is cleaned) or clears it (a new URL is made from the title). Editing the title alone never changes the URL, so links and search rankings are kept.

It applies to entries created anywhere: the admin, imports, or other plugins and tools that create entries through Dotclear.

In the post and page editors, the URL the entry will get is shown under the title as you type, with `-2` if it is already taken.

## Settings

In *Blog → Blog parameters → SupaCleanURL*, per blog:

| Setting | Default |
|---|---|
| Give new entries and pages clean URLs | Off |
| Also clean URLs typed by hand | On |
| Longest title part of a URL, in characters (0 = no limit, up to 200) | 80 |
| Apostrophes become: removed (`dont-stop`) or a dash (`don-t-stop`) | removed |
| "&" becomes | the blog language's word for "and" |

## Limits

- Edits made through other plugins (not the admin's editors) keep Dotclear's own URL rules.
- Letters outside the Latin alphabets (Greek, Cyrillic, Chinese…) are not transliterated: a title written only in them gets `post-<id>`.

## License

AGPL-3.0. See [LICENSE](LICENSE).

---

## En français

Plugin Dotclear 2 qui donne aux nouveaux billets et pages des **URL propres** : uniquement des minuscules, des chiffres et des tirets, et jamais une URL déjà utilisée.

- Désactivé après installation : on l'active blog par blog dans *Blog → Paramètres du blog → SupaCleanURL*.
- Les accents disparaissent (`é` → `e`, `ß` → `ss`…), `&` devient « et » (selon la langue du blog), les apostrophes sont supprimées ou remplacées par un tiret, tout le reste devient un tiret. Les titres longs sont coupés entre deux mots (80 caractères par défaut, réglable).
- Une URL déjà prise reçoit `-2`, `-3`… Les URL saisies à la main sont nettoyées aussi (option).
- Les URL existantes ne changent jamais, sauf si quelqu'un modifie ou vide le champ URL d'un billet.
- L'URL prévue s'affiche sous le titre pendant la saisie.
- S'applique aussi aux billets créés par d'autres plugins ou outils (imports…).

**À ne pas confondre avec [cleanURLs](https://github.com/JcDenis/cleanURLs)**, un autre plugin Dotclear au nom et au but proches. Ce sont deux plugins distincts, d'auteurs différents. Jusqu'à la version 1.0.2, SupaCleanURL s'appelait Clean URL ; son identifiant reste `cleanUrl`.

Plugin développé avec l'aide de l'IA.
