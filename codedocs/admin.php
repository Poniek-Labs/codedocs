<?php
require __DIR__ . '/lib.php';
$setup = !is_file(STORE . '/admin.json');
$error = '';
$notice = '';
if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'setup' && $setup) {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        if (strlen($user) < 3 || strlen($pass) < 12) $error = 'Use a username of at least 3 characters and a password of at least 12 characters.';
        else {
            write_json('admin.json', ['username' => $user, 'password' => password_hash($pass, PASSWORD_DEFAULT)]);
            write_json('settings.json', settings()); write_json('documents.json', []);
            $_SESSION['admin'] = true; header('Location: admin.php'); exit;
        }
    } elseif ($action === 'login' && !$setup) {
        $account = read_json('admin.json', []);
        if (hash_equals($account['username'] ?? '', trim($_POST['username'] ?? '')) && password_verify($_POST['password'] ?? '', $account['password'] ?? '')) {
            session_regenerate_id(true); $_SESSION['admin'] = true; header('Location: admin.php'); exit;
        }
        $error = 'Incorrect username or password.';
    } elseif (logged_in()) {
        $docs = documents();
        if ($action === 'save') {
            $id = $_POST['id'] ?? ''; $title = trim($_POST['title'] ?? '');
            $slug = slugify(trim($_POST['slug'] ?? '') ?: $title);
            if ($title === '') $error = 'A page title is required.';
            else {
                $found = false;
                foreach ($docs as &$doc) {
                    if (($doc['id'] ?? '') === $id) {
                        $doc = array_merge($doc, ['title' => $title, 'slug' => $slug, 'project' => trim($_POST['project'] ?? 'General') ?: 'General', 'description' => trim($_POST['description'] ?? ''), 'content' => $_POST['content'] ?? '', 'published' => isset($_POST['published']), 'updated' => time()]);
                        $found = true; break;
                    }
                }
                unset($doc);
                if (!$found) $docs[] = ['id' => bin2hex(random_bytes(6)), 'title' => $title, 'slug' => $slug, 'project' => trim($_POST['project'] ?? 'General') ?: 'General', 'description' => trim($_POST['description'] ?? ''), 'content' => $_POST['content'] ?? '', 'published' => isset($_POST['published']), 'order' => count($docs), 'updated' => time()];
                write_json('documents.json', $docs); $notice = 'Page saved successfully.';
            }
        } elseif ($action === 'delete') {
            $docs = array_values(array_filter($docs, fn($doc) => ($doc['id'] ?? '') !== ($_POST['id'] ?? '')));
            write_json('documents.json', $docs); $notice = 'Page deleted.';
        } elseif ($action === 'settings') {
            $old = settings();
            $fonts = ['DM Sans', 'Arial', 'Georgia', 'system-ui'];
            $next = [
                'name' => trim($_POST['name'] ?? '') ?: 'CODE//DOCS',
                'description' => trim($_POST['description'] ?? ''),
                'custom_css' => substr((string)($_POST['custom_css'] ?? ''), 0, 50000),
                'logo' => $old['logo'] ?? '',
                'homepage' => trim($_POST['homepage'] ?? ''),
                'footer' => trim($_POST['footer'] ?? ''),
                'font' => in_array($_POST['font'] ?? '', $fonts, true) ? $_POST['font'] : 'DM Sans',
                'colors' => [
                    'accent' => safe_color($_POST['color_accent'] ?? '', '#b6f36b'),
                    'background' => safe_color($_POST['color_background'] ?? '', '#0b0d0c'),
                    'panel' => safe_color($_POST['color_panel'] ?? '', '#101311'),
                    'text' => safe_color($_POST['color_text'] ?? '', '#e8eee9'),
                    'muted' => safe_color($_POST['color_muted'] ?? '', '#89948c')
                ]
            ];
            if (!empty($_POST['remove_logo'])) {
                $next['logo'] = '';
                if (!empty($old['logo']) && is_file(__DIR__ . '/' . $old['logo'])) @unlink(__DIR__ . '/' . $old['logo']);
            }
            if (isset($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['logo'];
                if ($file['error'] !== UPLOAD_ERR_OK) $error = 'Logo upload failed. Please try again.';
                elseif ($file['size'] > 2 * 1024 * 1024) $error = 'Logo must be 2 MB or smaller.';
                else {
                    $info = @getimagesize($file['tmp_name']); $mime = $info['mime'] ?? '';
                    $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'][$mime] ?? '';
                    if (!$ext) $error = 'Use a PNG, JPG, GIF, or WebP image (maximum 2 MB).';
                    else {
                        $dir = __DIR__ . '/uploads'; if (!is_dir($dir)) mkdir($dir, 0755, true);
                        $filename = 'logo-' . bin2hex(random_bytes(8)) . '.' . $ext;
                        if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
                            $next['logo'] = 'uploads/' . $filename;
                            if (!empty($old['logo']) && is_file(__DIR__ . '/' . $old['logo'])) @unlink(__DIR__ . '/' . $old['logo']);
                        } else $error = 'Could not save the uploaded logo.';
                    }
                }
            }
            if (!$error) { write_json('settings.json', $next); $notice = 'Site settings saved.'; }
        } elseif ($action === 'password') {
            $account = read_json('admin.json', []);
            if (!password_verify($_POST['current'] ?? '', $account['password'] ?? '')) $error = 'Current password is incorrect.';
            elseif (strlen($_POST['new'] ?? '') < 12) $error = 'New password must be at least 12 characters.';
            else { $account['password'] = password_hash($_POST['new'], PASSWORD_DEFAULT); write_json('admin.json', $account); $notice = 'Password updated.'; }
        }
    }
}
$docs = documents();
$edit = null;
if (isset($_GET['edit'])) foreach ($docs as $doc) if (($doc['id'] ?? '') === $_GET['edit']) $edit = $doc;
$site = settings();
$published = array_values(array_filter($docs, fn($doc) => !empty($doc['published'])));
$colors = $site['colors'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin — <?=e($site['name'])?></title><link rel="stylesheet" href="assets/style.css"></head><body class="admin-page">
<header class="topbar"><a class="brand" href="index.php"><?php if (!empty($site['logo']) && is_file(__DIR__ . '/' . $site['logo'])): ?><img class="site-logo" src="<?=e($site['logo'])?>" alt=""><?php else: ?><span class="brand-mark">//</span><?php endif; ?><?=e($site['name'])?><span class="brand-dot">.</span></a><div class="top-meta"><a href="index.php">VIEW SITE ↗</a></div></header>
<main class="admin-shell">
<?php if ($error): ?><div class="alert error" role="alert"><?=e($error)?></div><?php endif; ?><?php if ($notice): ?><div class="alert success" role="status"><?=e($notice)?></div><?php endif; ?>
<?php if ($setup): ?><section class="login-card"><div class="eyebrow">// FIRST-TIME SETUP</div><h1>Initialize admin.</h1><p class="muted">Create your administrator account. Choose a strong password and keep it safe.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="setup"><label>USERNAME</label><input name="username" required minlength="3" autocomplete="username"><label>PASSWORD <small>(12+ characters)</small></label><input type="password" name="password" required minlength="12" autocomplete="new-password"><button class="button" type="submit">CREATE ADMIN ACCOUNT →</button></form></section>
<?php elseif (!logged_in()): ?><section class="login-card"><div class="eyebrow">// RESTRICTED ACCESS</div><h1>Admin login.</h1><p class="muted">Sign in to manage your documentation.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login"><label>USERNAME</label><input name="username" required autocomplete="username"><label>PASSWORD</label><input type="password" name="password" required autocomplete="current-password"><button class="button" type="submit">SIGN IN →</button></form></section>
<?php else: ?>
<div class="admin-heading"><div><div class="eyebrow">// CONTROL PANEL</div><h1>Documentation admin<span class="brand-dot">.</span></h1><p class="muted">A single place to publish pages and shape your site.</p></div><a class="text-link" href="?logout=1">SIGN OUT ↗</a></div>
<div class="admin-stats"><div><strong><?=count($docs)?></strong><span>Total pages</span></div><div><strong><?=count($published)?></strong><span>Published</span></div><div><strong><?=count($docs)-count($published)?></strong><span>Drafts</span></div></div>
<nav class="admin-nav" aria-label="Admin sections"><a href="#pages">Pages</a><a href="#appearance">Appearance</a><a href="#css">Custom CSS</a><a href="#security">Account</a></nav>
<?php if (isset($_GET['new']) || $edit): ?><section class="panel editor-panel" id="editor"><div class="panel-head"><h2><?=$edit ? 'Edit page' : 'Create page'?></h2><a class="text-link" href="admin.php">CLOSE ×</a></div><form method="post" class="editor-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>"><div class="form-two"><div><label>PAGE TITLE</label><input name="title" required value="<?=e($edit['title'] ?? '')?>" placeholder="Getting started"></div><div><label>URL SLUG <small>(optional)</small></label><input name="slug" value="<?=e($edit['slug'] ?? '')?>" placeholder="getting-started"></div></div><div class="form-two"><div><label>PROJECT / GROUP</label><input name="project" value="<?=e($edit['project'] ?? 'General')?>" placeholder="API Reference"></div><div><label>SHORT DESCRIPTION</label><input name="description" value="<?=e($edit['description'] ?? '')?>" placeholder="A quick introduction..."></div></div><label>MARKDOWN CONTENT</label><div class="editor-tabs"><span class="editor-hint">WRITE IN MARKDOWN</span><button type="button" class="text-link" id="previewToggle">LIVE PREVIEW ↗</button></div><div class="editor-workspace"><textarea id="markdownSource" class="markdown-editor" name="content" rows="20" spellcheck="false" placeholder="# Heading&#10;&#10;Write your documentation in Markdown...&#10;&#10;```php&#10;echo 'Hello world';&#10;``` "><?=e($edit['content'] ?? '')?></textarea><div id="markdownPreview" class="markdown-preview rendered-md"><p class="muted">Your formatted documentation preview will appear here.</p></div></div><div class="editor-actions"><label class="check-label"><input type="checkbox" name="published" <?=!$edit || !empty($edit['published']) ? 'checked' : ''?>> Publish page</label><button class="button" type="submit">SAVE PAGE →</button></div></form><?php if ($edit): ?><form method="post" onsubmit="return confirm('Delete this page permanently?')" class="delete-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=e($edit['id'])?>"><button class="text-link danger-link" type="submit">DELETE THIS PAGE</button></form><?php endif; ?></section><?php endif; ?>
<section class="panel" id="pages"><div class="panel-head"><div><div class="eyebrow">// CONTENT</div><h2>Pages <span class="count"><?=count($docs)?></span></h2></div><a class="button small" href="admin.php?new=1#editor">+ NEW PAGE</a></div><?php if (!$docs): ?><p class="muted">No pages yet. Create your first documentation page.</p><?php else: ?><div class="page-list"><?php foreach ($docs as $doc): ?><div class="page-row"><div class="page-row-main"><strong><?=e($doc['title'])?></strong><div class="row-meta"><?=e($doc['project'] ?? 'General')?> · <span class="page-status <?=!empty($doc['published']) ? 'is-published' : ''?>"><?=!empty($doc['published']) ? 'PUBLISHED' : 'DRAFT'?></span></div></div><a class="text-link" href="?edit=<?=e($doc['id'])?>#editor">EDIT →</a></div><?php endforeach; ?></div><?php endif; ?></section>
<form method="post" enctype="multipart/form-data" id="siteSettings"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="settings">
<section class="panel settings-panel" id="appearance"><div class="eyebrow">// BRAND & LAYOUT</div><h2>Appearance</h2><p class="muted">Set the identity, starting page, colors, and typography of your documentation.</p><div class="form-two"><div><label>SITE NAME</label><input name="name" value="<?=e($site['name'])?>" required></div><div><label>HOMEPAGE</label><select name="homepage"><option value="">First published page (automatic)</option><?php foreach ($published as $doc): ?><option value="<?=e($doc['slug'])?>" <?=($site['homepage'] ?? '') === $doc['slug'] ? 'selected' : ''?>><?=e($doc['title'])?><?=empty($doc['published']) ? ' (draft)' : ''?></option><?php endforeach; ?></select><small class="muted">Visitors see this page when they open the site root.</small></div></div><label>SITE DESCRIPTION</label><textarea name="description" rows="3"><?=e($site['description'])?></textarea><div class="form-two"><div><label>FOOTER TEXT <small>(optional)</small></label><input name="footer" value="<?=e($site['footer'] ?? '')?>" placeholder="© 2026 Acme Docs"></div><div><label>BASE FONT</label><select name="font"><?php foreach (['DM Sans', 'Arial', 'Georgia', 'system-ui'] as $font): ?><option value="<?=e($font)?>" <?=($site['font'] ?? 'DM Sans') === $font ? 'selected' : ''?>><?=e($font)?></option><?php endforeach; ?></select></div></div>
<label>LOGO <small>(PNG, JPG, GIF or WebP · max 2 MB)</small></label><?php if (!empty($site['logo']) && is_file(__DIR__ . '/' . $site['logo'])): ?><div class="logo-preview"><img src="<?=e($site['logo'])?>" alt="Current logo"><label class="check-label"><input type="checkbox" name="remove_logo"> Remove current logo</label></div><?php endif; ?><input type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp">
<h3 class="subsection-title">Site color palette</h3><p class="muted help-text">Pick a color with the wheel or enter a six-digit hex value. Changes apply to the public site.</p><div class="color-grid"><?php foreach (['accent' => 'Accent', 'background' => 'Background', 'panel' => 'Panels', 'text' => 'Main text', 'muted' => 'Muted text'] as $key => $label): $fallback = ['accent'=>'#b6f36b','background'=>'#0b0d0c','panel'=>'#101311','text'=>'#e8eee9','muted'=>'#89948c'][$key]; $color = safe_color($colors[$key] ?? '', $fallback); ?><div class="color-control"><label for="hex-<?=$key?>"><?=e($label)?></label><div class="color-inputs"><input type="color" data-color-picker="<?=$key?>" value="<?=e($color)?>" aria-label="Choose <?=e(strtolower($label))?> color"><input id="hex-<?=$key?>" type="text" name="color_<?=$key?>" data-color-hex="<?=$key?>" value="<?=e($color)?>" pattern="#[0-9a-fA-F]{6}" maxlength="7" aria-label="<?=e($label)?> hex code"></div></div><?php endforeach; ?></div><button class="button" type="submit">SAVE APPEARANCE →</button></section>
<section class="panel settings-panel" id="css"><div class="eyebrow">// ADVANCED STYLING</div><h2>Custom CSS</h2><p class="muted">CSS is loaded after the built-in theme on public pages. Use it for fine-grained overrides; custom styles are trusted and can affect the full site.</p><label for="cssTemplate">START FROM A CSS TEMPLATE</label><div class="template-row"><select id="cssTemplate"><option value="">Choose a template…</option><option value="soft">Soft cards</option><option value="sharp">Sharp monochrome</option><option value="blue">Ocean accent</option><option value="reading">Reading focus</option></select><button class="button secondary small" type="button" id="applyCssTemplate">INSERT TEMPLATE</button></div><label for="customCss">CUSTOM CSS RULES</label><textarea id="customCss" name="custom_css" rows="15" spellcheck="false" placeholder="/* Overrides load after assets/style.css */&#10;.topbar { border-bottom-color: var(--green); }&#10;.markdown-body h1 { letter-spacing: -0.04em; }" ><?=e($site['custom_css'] ?? '')?></textarea><p class="muted help-text">Use the preview below to check the selected template and your overrides before saving. CSS is saved with the other site settings.</p><div class="css-preview-wrap"><iframe id="cssPreview" title="Isolated custom CSS preview" sandbox="allow-same-origin" src="about:blank"></iframe></div><button class="button" type="submit">SAVE CSS & SETTINGS →</button></section>
</form>
<section class="panel settings-panel" id="security"><div class="eyebrow">// SECURITY</div><h2>Change password</h2><p class="muted">Use a unique password with at least 12 characters.</p><form method="post" class="password-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="password"><div class="form-two"><div><label>CURRENT PASSWORD</label><input type="password" name="current" autocomplete="current-password" required></div><div><label>NEW PASSWORD</label><input type="password" name="new" minlength="12" autocomplete="new-password" required></div></div><button class="button secondary" type="submit">UPDATE PASSWORD →</button></form></section>
<?php endif; ?></main>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script><script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script><script>
(function(){
 const source=document.getElementById('markdownSource'),preview=document.getElementById('markdownPreview'),toggle=document.getElementById('previewToggle');
 if(source&&preview){function render(){preview.innerHTML=window.marked&&window.DOMPurify?DOMPurify.sanitize(marked.parse(source.value||'_Nothing to preview yet._')):source.value;}source.addEventListener('input',render);toggle.addEventListener('click',function(){preview.classList.toggle('preview-hidden');source.classList.toggle('source-wide');toggle.textContent=preview.classList.contains('preview-hidden')?'SHOW PREVIEW ↗':'LIVE PREVIEW ↗';});render();}
 document.querySelectorAll('[data-color-picker]').forEach(function(picker){const key=picker.dataset.colorPicker,hex=document.querySelector('[data-color-hex="'+key+'"]');picker.addEventListener('input',()=>{hex.value=picker.value;});hex.addEventListener('input',()=>{if(/^#[\da-f]{6}$/i.test(hex.value))picker.value=hex.value;});});
 const templateSelect=document.getElementById('cssTemplate'),templateButton=document.getElementById('applyCssTemplate'),css=document.getElementById('customCss'),frame=document.getElementById('cssPreview');
 const templates={soft:'/* Soft cards: rounded surfaces and gentle borders. */\n.panel, .search-wrap, .markdown-body pre { border-radius: 12px; }\n.panel { background: var(--panel); }',sharp:'/* Sharp monochrome: crisp edges and quiet accent. */\n:root { --green: #d8d8d8; }\n.panel, .search-wrap, .markdown-body pre { border-radius: 0; }\n.topbar { border-bottom-width: 2px; }',blue:'/* Ocean accent: a cool blue-green highlight. */\n:root { --green: #73d9e6; --green2: #43aab7; }\n.status-dot { box-shadow: 0 0 10px #73d9e666; }',reading:'/* Reading focus: a narrower text measure and airy paragraphs. */\n.markdown-body { max-width: 780px; }\n.rendered-md p { line-height: 1.85; }\n.rendered-md h2 { margin-top: 2.5em; }'};
 function updateFrame(){if(!frame||!css)return;const rules=css.value.replace(/<\/style/gi,'<\\/style');frame.srcdoc='<!doctype html><html><head><link rel="stylesheet" href="assets/style.css"><style>body{padding:24px}.layout{display:none}.css-sample{max-width:600px;margin:20px auto;padding:24px;border:1px solid var(--line);background:var(--panel);color:var(--text)}.css-sample h2{color:var(--green)}'+rules+'</style></head><body><div class="css-sample"><div class="eyebrow">// CSS PREVIEW</div><h2>Documentation heading</h2><p>Sample paragraph showing your custom typography, surfaces, and colors.</p><a class="button" href="#">Example button</a></div></body></html>';}
 if(templateButton)templateButton.addEventListener('click',function(){const value=templates[templateSelect.value];if(!value)return;css.value=(css.value.trim()?css.value.trim()+'\n\n':'')+value+'\n';css.dispatchEvent(new Event('input'));});if(css){css.addEventListener('input',updateFrame);updateFrame();}
})();
</script></body></html>
