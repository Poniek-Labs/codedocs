CODE//DOCS — cPanel installation

REQUIREMENTS
- PHP 7.4+ (PHP 8.1+ recommended)
- Apache hosting with .htaccess support
- Writable storage/ directory
- No MySQL database required

INSTALL
1. In cPanel > File Manager, open public_html (or the folder for your subdomain).
2. Upload codedocs.zip and extract it. Move the contents of the codedocs folder into the web root you want to use.
3. In cPanel > File Manager, set storage/ permissions to 755. If the host requires it, use 775. Do not use 777 unless your host specifically instructs you to.
4. Visit your domain in a browser. Then open /admin.php.
5. On first visit, create your admin username and a strong password (12+ characters).
6. Sign in, create a page, write Markdown, and tick Publish page.
7. In Admin > Identity, upload your logo and add custom CSS to brand the public documentation site.

UPDATING CONTENT
Use yourdomain.com/admin.php to create, edit, publish, unpublish, and delete pages. No cPanel access is needed for routine documentation updates.



BRANDING AND CUSTOM CSS
- Use the sticky Admin section menu to switch between Pages, Appearance, Custom CSS, and Account.
- Open Admin > Appearance to change the site name, description, homepage, optional footer, base font, and five theme colors.
- Upload a PNG, JPG, GIF, or WebP logo (maximum 2 MB). The logo appears in the public site header.
- Use the color picker or enter a six-digit hex code (for example, #73d9e6) for each color. Save Appearance to apply.
- Add CSS in Admin > Custom CSS. It loads after the built-in stylesheet on public pages. Four starter templates can be inserted without replacing existing CSS, and the isolated preview provides a quick visual check.
- Built-in CSS variables: --green (accent), --bg (background), --panel, --text, --muted, --green2, --line, --panel2, --mono, and --sans.
- Example: .topbar { border-bottom-color: var(--green); } .markdown-body h1 { letter-spacing: -0.04em; }
- Custom CSS is trusted code. Broken rules can hide or distort the site; remove or fix them in Admin if necessary.

PAGES AND HOMEPAGE
- Use the Pages section to create, edit, publish, unpublish, or delete documentation.
- Group related pages by entering the same Project / Group. The Markdown editor supports headings, lists, links, tables, quotes, and fenced code blocks (for example, ```php).
- Set the Homepage in Appearance to any published page. Direct page links keep working. If the selection is empty or unpublished, the site falls back to the first published page.
- Public sidebar search matches titles, project names, descriptions, and page text. Press / to focus search.
- Pages show estimated reading time and have a Copy Page Link button. Headings build the table of contents automatically.

DATA AND SECURITY
- storage/settings.json contains appearance and CSS settings; storage/documents.json contains pages; storage/admin.json contains the username and password hash. Uploads are stored in uploads/.
- Keep storage and backups private. Back up storage/ and uploads/ together. Use HTTPS and a unique administrator password.
- The application uses CDN-hosted Marked, DOMPurify, and Highlight.js. Browsers need internet access to load Markdown and highlighting.

BACKUP
Periodically download the storage/ directory. It contains admin credentials (hashed password), site settings, and all documentation content. Keep this directory private; the included .htaccess denies direct web access.

SECURITY NOTES
- Use HTTPS and a strong unique administrator password.
- Keep PHP updated through your hosting control panel.
- The Markdown renderer uses Marked, DOMPurify, and Highlight.js from public CDNs. An internet connection is needed in the visitor's browser for Markdown rendering and syntax highlighting.
- If your host does not support Apache .htaccess, configure storage/ as a private directory outside the public web root before using this app.
- For production, consider adding host-level login rate limiting and automated backups.
