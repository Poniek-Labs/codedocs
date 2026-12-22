<?php
require __DIR__ . '/lib.php';
$site = settings();
$docs = documents();
$slug = trim($_GET['page'] ?? '', '/');
$project = trim($_GET['project'] ?? '');
$published = array_values(array_filter($docs, fn($doc) => !empty($doc['published'])));
usort($published, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$projects = [];
foreach ($published as $doc) {
    $group = trim($doc['project'] ?? '') ?: 'General';
    $projects[$group][] = $doc;
}
$current = null;
if ($slug !== '') {
    foreach ($published as $doc) {
        if (($doc['slug'] ?? '') === $slug) { $current = $doc; break; }
    }
}
if (!$current && $project !== '') {
    foreach (($projects[$project] ?? []) as $doc) { $current = $doc; break; }
}
if (!$current && !empty($site['homepage'])) {
    foreach ($published as $doc) {
        if (($doc['slug'] ?? '') === $site['homepage']) { $current = $doc; break; }
    }
}
if (!$current && $published) $current = $published[0];
$colors = $site['colors'];
$font = in_array($site['font'], ['DM Sans', 'Arial', 'Georgia', 'system-ui'], true) ? $site['font'] : 'DM Sans';
$theme = '--green:' . safe_color($colors['accent'], '#b6f36b') . ';--bg:' . safe_color($colors['background'], '#0b0d0c') . ';--panel:' . safe_color($colors['panel'], '#101311') . ';--text:' . safe_color($colors['text'], '#e8eee9') . ';--muted:' . safe_color($colors['muted'], '#89948c') . ';--sans:' . e($font) . ',sans-serif;';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=e($current['description'] ?? $site['description'])?>">
<title><?= $current ? e($current['title'] . ' — ' . $site['name']) : e($site['name']) ?></title>
<link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<style>:root{<?=$theme?>}</style><?php if (!empty($site['custom_css'])): ?><style id="custom-site-css"><?=$site['custom_css']?></style><?php endif; ?></head><body>
<header class="topbar"><a class="brand" href="index.php"><?php if (!empty($site['logo']) && is_file(__DIR__ . '/' . $site['logo'])): ?><img class="site-logo" src="<?=e($site['logo'])?>" alt=""><?php else: ?><span class="brand-mark">//</span><?php endif; ?><?=e($site['name'])?><span class="brand-dot">.</span></a><div class="top-meta"><span class="status-dot"></span> DOCUMENTATION <a href="index.php" class="admin-link">HOME</a><a href="admin.php" class="admin-link">ADMIN ↗</a></div></header>
<div class="layout"><aside class="sidebar"><div class="side-label">// DOCUMENTATION</div><div class="search-wrap"><span>⌕</span><input id="docSearch" type="search" placeholder="Search all docs..." autocomplete="off"><kbd>/</kbd></div><nav id="docNav"><?php foreach ($projects as $group => $items): ?><div class="nav-group"><div class="nav-heading"><?=e($group)?></div><?php foreach ($items as $doc): ?><a class="nav-link <?=($current && $current['slug'] === $doc['slug']) ? 'active' : ''?>" data-search="<?=e(strtolower(($doc['title'] ?? '') . ' ' . $group . ' ' . ($doc['description'] ?? '') . ' ' . ($doc['content'] ?? '')))?>" href="?page=<?=urlencode($doc['slug'])?>"><span class="nav-arrow">›</span><?=e($doc['title'])?></a><?php endforeach; ?></div><?php endforeach; ?><div id="noSearchResults" class="muted search-empty" hidden>No matching pages.</div></nav><div class="sidebar-foot"><span>v1.1.0</span></div></aside>
<main class="content"><div class="breadcrumb"><a href="index.php">HOME</a><span>/</span><span><?=e($current['project'] ?? 'WELCOME')?></span><?php if ($current): ?><span>/</span><span class="crumb-current"><?=e($current['title'])?></span><?php endif; ?></div>
<?php if ($current): ?><article class="markdown-body"><div class="eyebrow">// <?=e(strtoupper($current['project'] ?: 'GENERAL'))?></div><h1><?=e($current['title'])?></h1><?php if (!empty($current['description'])): ?><p class="lead"><?=e($current['description'])?></p><?php endif; ?><div class="article-rule"></div><div id="markdown" class="rendered-md" data-markdown="<?=e(base64_encode($current['content']))?>"></div><div class="page-footer"><span>LAST UPDATED <?=e(date('M j, Y', $current['updated'] ?? time()))?> · <span id="readingTime">READING TIME</span></span><button type="button" id="copyPageLink" class="text-link">COPY PAGE LINK</button></div></article>
<?php else: ?><section class="empty-state"><div class="eyebrow">// GETTING STARTED</div><h1><?=e($site['name'])?></h1><p class="lead"><?=e($site['description'])?></p><div class="article-rule"></div><p>No published documentation yet. Sign in to the admin panel to create your first page.</p><a class="button" href="admin.php">OPEN ADMIN PANEL →</a></section><?php endif; ?></main>
<aside class="toc"><div class="side-label">// ON THIS PAGE</div><div id="tocItems" class="toc-items"><span class="muted">Headings will appear here.</span></div></aside></div>
<footer class="site-footer"><?=e($site['footer'] ?: $site['name'])?></footer>
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script><script src="https://cdn.jsdelivr.net/npm/dompurify@3.1.6/dist/purify.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script><script src="assets/app.js"></script></body></html>
