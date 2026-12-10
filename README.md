# IOPN Branding (OJS 3.5 / OMP 3.5 generic plugin)

University of Illinois and Illinois Open Publishing Network (IOPN) branding for
every journal and press on an OJS 3.5 or OMP 3.5 site, in **one site-wide plugin**.

It replaces the local patches IOPN used to carry in OJS core, `lib/pkp` and
four themes, so that core, `lib/pkp` and the themes can run **stock upstream
tags** and patch upgrades become a plain checkout.

What it does on public (frontend) pages:

- Adds the university header (Block I, "University of Illinois Urbana-Champaign",
  parent unit, and the IOPN wordmark as the site name) above the active theme's
  own header.
- Adds the university footer (IOPN unit section and link columns, the
  required university section, and privacy/copyright/accessibility links) below
  the active theme's own footer. The theme's footer, including each journal's or
  press's own "page footer" content, is left as it is.
- Keeps the university footer at the bottom of the window on short pages.
- Sets the favicon, unless the journal or press uploaded its own.
- Optionally hides the "About this Publishing System" (OJS/OMP) logo in theme footers.

It also optionally restricts public self-registration to `.edu` email addresses.

Editorial, management and administration pages are never changed.

## Requirements

- OJS 3.5.0-x or OMP 3.5.0-x (developed against `3_5_0-6`), PHP 8.2+.
- Browsers fetch the Illinois brand CDN (`cdn.brand.illinois.edu`) and, in the
  default rendering mode, the Illinois Web Toolkit CDN
  (`cdn.toolkit.illinois.edu`) and `api.brand.illinois.edu`.
- The server makes one outbound request to `https://api.brand.illinois.edu/footer`,
  cached for 24 hours, for the no-JavaScript version of the university footer.

## Installation

The plugin directory **must** be named `iopnBranding`.

```sh
cd /path/to/ojs   # or omp
git clone https://github.com/UIUCLibrary/iopnBranding.git plugins/generic/iopnBranding
php lib/pkp/tools/installPluginVersion.php plugins/generic/iopnBranding/version.xml
```

Then, as a **site administrator**: Administration → Site Settings → Plugins →
Generic Plugins → enable **IOPN Branding**, and use its **Settings** link. It
is a site plugin, so the settings apply to every journal or press on the
install. Journal and press managers cannot change them.

### Retiring the old local patches

Once the plugin is enabled, the following can be removed by checking out stock
upstream tags:

| Old customisation | Replaced by |
|---|---|
| OJS: `plugins/themes/default/styles/iopn.css` and loading it in `DefaultThemePlugin.php` | `css/iopnBranding.css`, loaded by the plugin for every theme |
| OJS: `templates/images/structure/iopn`, `.../library` (header images) | Toolkit header, or the plugin's inline SVG Block I and wordmark |
| pkp-lib: IOPN header block in `templates/frontend/components/header.tpl` | Plugin `templates/header.tpl`, injected after `<body>` |
| pkp-lib: IOPN footer in `templates/frontend/components/footer.tpl` | Plugin `templates/footer.tpl`, injected before `</body>`; theme footer and `{$pageFooter}` untouched |
| pkp-lib: favicon in `templates/frontend/components/headerHead.tpl` (and `iopnfavicon-32x32.png` in the web root) | Favicon setting (bundled IOPN icon kept as an option) |
| pkp-lib (uncommitted): `.edu` check in `classes/user/form/RegistrationForm.php` plus `user.register.form.eduEmailRequired` | `registrationform::validate` hook plus the "Only allow .edu" setting |
| bootstrap3 and immersion: `iopn.css`, header/footer template overrides | Same plugin; no theme changes |

## Settings

| Setting | Default | Notes |
|---|---|---|
| Rendering | Illinois Web Toolkit components | Alternatives: hand-coded header/footer served by the plugin (no third-party JS), or no header/footer. |
| Themes that always use the hand-coded header and footer | `bootstrap3` | See [Toolkit isolation](#toolkit-isolation). |
| Site name / URL | Illinois Open Publishing Network, `https://iopn.library.illinois.edu/` | The name is also the wordmark's alternative text. |
| Show the IOPN wordmark in place of the site name | on | The full-colour wordmark (`images/iopn-wordmark-color.svg`) directly on the white header, linked to the site URL. `images/iopn-wordmark-white.svg` is kept for dark backgrounds. |
| Parent unit / URL | University Library, `https://www.library.illinois.edu/` | Shown in the header. In the footer it is dropped when the Library's own details are shown, because the footer heading already names the Library. |
| Footer link columns | IOPN's current four columns (About, Publishing Without Walls, Windsor & Downs, IOPN Journals) | Plain text: `# Heading` lines, then `Label \| https://...` lines. Only http(s) and mailto URLs are accepted. |
| Contact details to show | University Library | **University Library** shows the Library's own address, telephone number and social accounts, and names the footer "Main Library Information". **Custom** uses the three fields below instead. See [University Library details](#university-library-details). |
| Mailing address, email, phone | `1408 W. Gregory Dr., Urbana, IL 61801`; no email; `217-333-2290` | Custom mode only. Each is omitted when blank. |
| Social media links | Facebook, Instagram, TikTok, Reddit (`https://www.facebook.com/uillinoislibrary` and the Library's other accounts) | `Label \| https://...` per line. The label picks the Toolkit's icon, so use the service's name (`Facebook`, `Mastodon`, ...). Custom mode only. |
| Show the campus cookie notice (OneTrust) | on | Toolkit rendering only. The Toolkit footer loads the campus OneTrust notice unless this is turned off. |
| Hide the "About this Publishing System" logo | on | Matches production, where the logo was removed from every theme. |
| Favicon | University Block I | Or the bundled IOPN favicon, or unchanged. A favicon uploaded by a journal or press always wins, as it did on production. |
| Only allow self-registration with a .edu email | on | Matches production. |

Settings are stored as site-level plugin settings (`context_id` NULL).

### University Library details

"University Library" is the default because IOPN sits inside the Library, so a
site needs no contact details of its own. In this mode the footer:

- is headed **Main Library Information**, linked to `https://www.library.illinois.edu/`;
- shows `1408 W. Gregory Dr., Urbana, IL 61801` and `217-333-2290`;
- lists the Library's Facebook, Instagram, TikTok and Reddit accounts, each
  with the Toolkit's round icon.

The header is unaffected: it keeps the site's own name, which labels the IOPN
wordmark. Selecting "Custom" restores the three contact fields and the social
links below, and the footer is headed with the site name.

The social icon comes from the Toolkit, which draws a round icon for any link
carrying a `data-service` attribute naming a service it knows. The plugin sets
that attribute from the link's label, so write `Facebook`, not `Our Facebook`.
A label the Toolkit doesn't recognise still renders, as a plain link.

## Design

### Why an output filter instead of template overrides

All four themes in use (default, Bootstrap 3, Immersion, Health Sciences) write
their own header and footer templates, and none of them has a template hook in
the header. Overriding `header.tpl`/`footer.tpl` per theme is exactly what
re-coupled IOPN to theme versions before. Instead, the plugin:

1. On `TemplateManager::display` for a page request, registers its stylesheets,
   scripts and favicon with `addStyleSheet`/`addJavaScript`/`addHeader` for the
   `frontend` context only. Every theme prints those through
   `{load_stylesheet}`/`{load_header}`/`{load_script}`; backend layouts print the
   `backend` context and never see them.
2. Renders its own `header.tpl` and `footer.tpl`.
3. Registers a Smarty output filter that inserts the header right after the
   opening `<body>` tag and the footer right before `</body>`, once per request,
   and only when the document contains the plugin's frontend stylesheet link
   (proof that it is a complete, themed frontend page).

The plugin does nothing on backend pages: it listens for
`TemplateManager::setupBackendPage` (called by every editorial, management and
admin page in 3.5) and skips those. It also skips non-page requests (API, AJAX
components) and the full-window file viewers (`pdfJsViewer`,
`htmlArticleGalley`, `htmlMonographFile`), which would break if wrapped.

`Templates::Common::Footer::PageFooter` exists in every theme, but there is no
header equivalent. Using two different mechanisms would also fire the footer
hook in places the header couldn't follow.

### Toolkit isolation

The Illinois Web Toolkit is used, but only the pieces that can't restyle OJS/OMP:

- **Loaded:** `illinois.css` from the brand CDN (38 `@font-face` rules and one
  `:root` block of `--il-*` custom properties; no element selectors), plus the
  `ilw-header` and `ilw-footer` component modules and their companion CSS
  (`cdn.toolkit.illinois.edu/<component>/1/`). Every rule in the companion CSS
  is scoped to `ilw-header …`/`ilw-footer …`, apart from `:root` blocks that
  only declare `--ilw-*` custom properties. The components render in shadow DOM.
- **Not loaded:** `toolkit.css`, `toolkit.js` and `ilw-global.css`. These style
  bare elements (`body`, `a`, headings…) and would change the themes.
- The global Toolkit variables the components expect (`--ilw-link--focus-*`,
  `--ilw-margin--side`) are declared on the plugin's own wrapper, not on `:root`.
  All of the plugin's CSS is under `.iopn-brand` and uses `px` rather than `rem`,
  so it doesn't depend on the theme's root font size.
- The Toolkit's own shadow CSS sizes some footer text in `rem`. Bootstrap 3 sets
  `html { font-size: 10px }`, which shrinks that text to 10–11px, so themes listed
  in the "hand-coded" setting (default `bootstrap3`) automatically get the
  plugin's hand-coded markup instead.

Without JavaScript (or if the Toolkit CDN is blocked), a `<noscript>` copy of
the hand-coded header and footer is shown. The hand-coded footer's university
links come from the server-side cached copy of `api.brand.illinois.edu/footer`,
with privacy/copyright/accessibility fallbacks built in.

### Sticky footer

The old default-theme CSS (`.pkp_structure_content { min-height: 70vh }`) kept
the footer from ending mid-window on short pages. The plugin does this for every
theme without touching theme elements: on pages it injected a footer into,
`body` becomes a `min-height: 100vh` flex column and the plugin's footer gets
`margin-top: auto`. Any spare space therefore appears between the theme's own
footer and the university footer.

Measured against the plugin disabled, with the logo option off so only this
rule differs, in all four themes and OMP:

- No native element's position or size changed, apart from the cases below.
- `html` and `body` heights and the `body` flex properties differ, as intended.
- Direct children of `body` report `min-height: auto` instead of `0px`, the
  default for flex items, with no layout effect.
- Flex items don't let a child's top margin collapse through them. On the
  Immersion and Health Sciences search pages, the transparent, borderless main
  container box therefore starts 56px or 19px higher and is that much taller.
  Its contents don't move, so nothing changes visibly.

### Accessibility

- A "Skip to main content" link is the first focusable element on the page. With
  JavaScript it targets the theme's `main`/`[role=main]` element. Without it, the
  link skips the university header and lands on the theme's own skip links.
- The header and footer are each wrapped in a labelled region ("University of
  Illinois header" / "… footer"). This keeps the Toolkit's internal
  `<header>`/`<footer>` from duplicating the theme's banner and contentinfo
  landmarks.
- The Block I and university wordmark are inline SVG marked `aria-hidden`; the
  link carries the accessible name. The IOPN wordmark image has the site name as
  its alt text. Its letters (`#0d182e`) on white have a contrast ratio of
  17.7:1 and the orange ring (`#f16624`) 3.15:1. The pale dashes are
  decorative, and logotypes are exempt from WCAG text contrast in any case.
- Focus styles are visible on both the light (header/unit) and dark (campus)
  sections.

### Registration restriction

`registrationform::validate` is fired by `PKP\form\Form::validate()` for
`PKP\user\form\RegistrationForm`. That class is used unchanged by both OJS and
OMP 3.5 for the journal/press and site-wide self-registration pages. The plugin
adds an error to the `email` field when the address doesn't match
`/@([a-z0-9-]+\.)+edu$/i`, the same expression as the old patch. Empty or
malformed addresses are left to the core "valid email required" message. Users
created by editors or administrators, or through invitations, are not affected.

The message is deliberately vague, like the old one: "Please contact this site's
technical support contact." (It previously said "the journal's", which was wrong
on OMP.)

## Releases

Releases follow PKP's plugin versioning convention:

- `version.xml` `<release>` is `<line>.N` (for example `3.4.0.0` or `3.5.0.2`),
  and each release is tagged for its line: `v3_4_0-N` or `v3_5_0-N`.
- Development happens on `main`. Each line that needs fixes after a newer line
  exists gets its own branch: `stable-3_4_0` currently carries the 3.4
  compatibility fixes, and a `stable-3_5_0` branch is created when 3.6 work
  starts. The code is the same on both lines; only the tag and `<release>`
  differ.
- One tag covers both OJS and OMP on the same line.
- Release notes state the exact OJS/OMP patch release tested (for example
  `3.5.0-6`).
- Deployment pins the release tarball and its sha256 in the PKP plugin
  manifest in `UIUCLibrary/ansible-nix`.

To release: bump `<release>` in `version.xml`, merge to `main`, then tag and
push (`git tag v3_4_0-N && git push origin v3_4_0-N`). The `Release` workflow
runs the tests, builds `iopnBranding-v3_4_0-N.tar.gz` with `tools/package.sh`,
and attaches it and its `.sha256` to the GitHub release. Edit the release
notes to record the OJS/OMP patch release tested.

### Pinning the new release in ansible-nix

A tag does not deploy anything by itself. Until the bump described below is
automated (see "Automated pinning" at the end of this section), a human has to
do it in a PR to `UIUCLibrary/ansible-nix`:

In `vars/pkp-releases.yml`, find the `iopnBranding` entry under
`pkp_plugin_manifests.ojs` (search for `name: iopnBranding`) and update three
lines:

```yaml
      - name: iopnBranding
        category: generic
        source: url
        url: https://github.com/UIUCLibrary/iopnBranding/releases/download/v3_5_0-N/iopnBranding-v3_5_0-N.tar.gz
        sha256: <the sha256 from the release's .sha256 asset, or `PKP_UPGRADE_CHECKSUM`>
```

All three move together. The tag in the URL path and the tag in the filename
must match, or the download 404s — and a hand edit is an easy place to get one
of them wrong, so re-read the entry after editing. The sha256 comes from the
`.sha256` asset on the GitHub release. The upgrade play compares it when it
downloads the tarball; if it disagrees, the run stops before touching the
site. Check the YAML still parses (`python -c 'import yaml,sys;
yaml.safe_load(open(sys.argv[1]))' vars/pkp-releases.yml`) before opening the
PR. `main` is never tracked — only tags are deployed.

Keep the comments above the entry: they explain why the plugin is installed
but disabled by default.

**Automated pinning** is planned but not built. Nothing in `Release` contacts
`ansible-nix` today: the bump is a manual PR, as described above. When the
automation lands it will post a `repository_dispatch`
(`event_type: iopn-plugin-release`) with `plugin`, `tag`, `url` and `sha256`,
and a receiver in `ansible-nix` will open (never merge) the PR. Wiring it up
needs a GitHub App with write access to `ansible-nix`, which is an IMS
decision. Tracked in this repo's issue #2.

`tools/package.sh <tag>` can also be run locally; the tarball goes to `dist/`.
It uses `git archive`, so the contents come from the tag (only runtime
files; see `.gitattributes`), and the script fails if the tag and `version.xml`
disagree.

The `.tar` inside is reproducible, but **the `.tar.gz` is not**. `gzip -n` omits
the timestamp, yet GNU gzip (the release runner) and Apple/BSD gzip still
produce different deflate output from the same input. Running
`tools/package.sh` locally therefore yields a different sha256 from the
published `.sha256`, even though every file inside is identical. Always take
the hash from the release's `.sha256` asset, never from a local build.

## Upgrading OJS/OMP

Patch upgrades no longer touch this plugin. After a minor or major upgrade,
check that these core APIs still exist (all present in `3_5_0-6`):

- Hooks `TemplateManager::display`, `TemplateManager::setupBackendPage`,
  `registrationform::validate`.
- `TemplateManager::addStyleSheet/addJavaScript/addHeader` with `contexts`, and
  Smarty `registerFilter('output', …)`.

Then run `php plugins/generic/iopnBranding/tests/run.php` and spot-check a
frontend page, a backend page and the registration form.

## Testing

`tests/run.php` covers the logic that doesn't need OJS: link-list parsing and
URL allow-listing, the `.edu` rule, HTML injection, and campus-footer
normalisation and UTM handling, and that every setting has a form field.

The plugin was also exercised end-to-end on local installs of OJS 3.5.0-6 and
OMP 3.5.0-6 (PHP 8.2, MySQL 5.7) with the default, Bootstrap 3, Immersion and
Health Sciences themes:

- With the plugin enabled, each frontend page's HTML equalled the disabled
  page's HTML plus only the injected header, footer and asset tags.
- Computed styles and positions of every theme element matched the disabled
  run, except the hidden PKP logo and the sticky-footer effects described above.
- Backend pages contained nothing from the plugin.
- The registration rule, its toggle and the settings form worked.
- axe-core 4.10 reported no WCAG 2.2 A/AA or best-practice violations from the
  injected markup.

## Credits and licence

GPL-3.0 (see `LICENSE`). The Block I and wordmark SVG paths in
`templates/partials/` are taken from the Illinois Web Toolkit
[`ilw-header`](https://github.com/web-illinois/ilw-header) component (MIT). The
marks themselves are University of Illinois trademarks, used per
[brand.illinois.edu](https://brand.illinois.edu/). The IOPN wordmark
(`images/iopn-wordmark-color.svg`, `images/iopn-wordmark-white.svg`) belongs
to the Illinois Open Publishing Network and is used with its approval.

## Notes

- **Contact details.** IOPN's mailing address, email and phone (and any social
  accounts) are blank until IOPN supplies them through the settings. The brand
  standard expects contact information in the footer.
- **Favicon.** The default is the Block I, as the brand asks. The IOPN favicon
  is still available as a setting.
- **Cookie notice.** The campus OneTrust notice is on, as the Toolkit footer
  does by default.
- **Footer headings.** The link-column headings use title case rather than the
  old upper case.
