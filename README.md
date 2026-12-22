
# CODE//DOCS

CODE//DOCS is a lightweight, self-hosted documentation site for standard PHP hosting and cPanel. Write and publish Markdown pages, group them into projects, and customize the public site from a browser-based admin panel. It uses JSON files rather than a database.

## Requirements

- PHP 7.4 or newer (PHP 8.1+ recommended).
- Apache hosting with `.htaccess` support, or equivalent rules to protect private storage.
- Permission for PHP to write to the `storage/` directory and to receive logo uploads in `uploads/`.
- A browser with internet access for the CDN-hosted Markdown renderer and syntax highlighter.

## Install

1. Upload the contents of the `codedocs/` application folder into your web root or the target subdirectory.
2. Confirm `storage/` and `uploads/` are writable by PHP. Start with permissions `755`; use `775` only if your host requires it. Never use `777` unless your host explicitly requires it.
3. Visit the site, then open `/admin.php`.
4. Create the administrator account with a unique password of at least 12 characters.
5. Use **+ New Page** to add documentation and select **Publish page** when ready.

The first setup creates the JSON data files under `storage/`. No database or package installation is needed.

## Admin panel

The admin page has a sticky section menu for **Pages**, **Appearance**, **Custom CSS**, and **Account**.

### Pages and Markdown

- Create, edit, publish, unpublish, and delete pages.
- A page has a title, URL slug, project/group, short description, Markdown body, and publication status.
- Pages in the same project appear together in the public sidebar. Unassigned projects are grouped as General.
- The editor includes a live Markdown preview. Common Markdown works, including headings, lists, links, blockquotes, tables, and fenced code blocks.
- Page headings automatically produce a table of contents. Code blocks are highlighted in the browser.

### Appearance and homepage

Open **Appearance** to configure:

- Site name and description (also used as page metadata when no page description is available).
- Homepage: choose a published page to display at the site root. **First published page (automatic)** restores the default behavior. Direct page links continue to open the requested page.
- Optional footer text and the base font (DM Sans, Arial, Georgia, or system UI).
- A logo in PNG, JPG, GIF, or WebP format, up to 2 MB.
- The five site color tokens: accent, background, panels, main text, and muted text.

Each palette color can be selected with a color wheel or entered as a six-digit hex code such as `#73d9e6`. Save Appearance to publish the changes.

### Custom CSS and templates

Custom CSS is saved in the site settings and included after the built-in stylesheet on public pages, so its selectors and variable overrides take precedence. The CSS section offers four insertable starting templates (soft cards, sharp monochrome, ocean accent, and reading focus) and an isolated preview. Inserting a template appends it to the current CSS rather than replacing your existing rules.

The built-in theme variables are:

| Variable | Admin color control | Default |
| --- | --- | --- |
| `--green` | Accent | `#b6f36b` |
| `--bg` | Background | `#0b0d0c` |
| `--panel` | Panels | `#101311` |
| `--text` | Main text | `#e8eee9` |
| `--muted` | Muted text | `#89948c` |
| `--green2` | Secondary accent | `#8fca4d` |
| `--line` | Borders | `#252c27` |
| `--panel2` | Raised panels | `#151a16` |
| `--mono` | Monospace font | `'DM Mono', monospace` |
| `--sans` | Base font | Configured in Appearance |

Example override:

```css
.topbar {
	border-bottom-color: var(--green);
}

.markdown-body h1 {
	letter-spacing: -0.04em;
}
```

Custom CSS is trusted, powerful input. A broken rule can hide or distort site content; remove or correct the CSS in Admin if that happens. Do not paste CSS obtained from an untrusted source. The preview is sandboxed from the admin application's scripts, but it is only a visual sample, not a complete reproduction of every public page.

### Account and security

Change the administrator password in the **Account** section. Use HTTPS and a unique strong password. The app includes CSRF protection for forms and stores a password hash, not the plaintext password. For production, consider host-level login rate limiting and routine backups.

## Public documentation features

1. **Full-text page search:** the sidebar search matches page titles, project names, descriptions, and Markdown text. Press `/` to focus it.
2. **Reading time:** each published page shows an estimated reading time based on rendered words.
3. **Copy page link:** use the page footer button to copy a direct URL to the current page.

The public page also includes project navigation, heading-based table of contents, syntax highlighting, responsive layouts, and the configurable homepage and footer.

## Data and backups

- `storage/settings.json` — site identity, theme colors, homepage, logo path, footer, font, and custom CSS.
- `storage/documents.json` — page records and Markdown content.
- `storage/admin.json` — administrator username and password hash.
- `uploads/` — uploaded logo files.

Back up the complete `storage/` directory and `uploads/` directory regularly, and keep backups private. Restore by uploading the files to the same paths with appropriate permissions. The included storage `.htaccess` blocks direct requests on Apache; for another web server, configure equivalent access restrictions or place storage outside the public web root.

## Troubleshooting

- **Changes do not appear:** save the relevant section and hard-refresh the browser to clear cached assets.
- **Custom CSS has no effect:** verify it was saved under Admin → Custom CSS, inspect the rule for typos, and ensure the selector matches the public page. The custom stylesheet loads after the base stylesheet.
- **Homepage falls back to another page:** the configured homepage must currently be published. Choose a published page again in Appearance.
- **Logo upload fails:** confirm the file is a valid PNG, JPG, GIF, or WebP image under 2 MB and that `uploads/` is writable.
- **Markdown or highlighting is unavailable:** the visitor's browser needs access to the configured public CDNs.

## License

Distributed under the GNU General Public License, version 3 or later. See [LICENSE](LICENSE).
