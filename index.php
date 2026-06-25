<?php
/**
 * SEO Audit Tool — single PHP file for shared hosting (Verpex, cPanel, etc.)
 * 
 * Deploy: upload to any web-accessible directory on Verpex.
 * Usage:  visit https://yoursite.com/seo-audit.php
 *
 * ?url=https://example.com  — returns JSON with fetched HTML (for JS frontend)
 * (no params)               — serves the full audit UI
 */

// ─── CORS headers (allow any origin to fetch from this endpoint) ───
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ─── Proxy mode: ?url=https://... ───
if (!empty($_GET['url'])) {
    $url = trim($_GET['url']);
    
    // Validate
    if (!preg_match('#^https?://#i', $url)) {
        json_response(['ok' => false, 'error' => 'URL must start with http:// or https://'], 400);
    }
    
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) {
        json_response(['ok' => false, 'error' => 'Invalid URL'], 400);
    }

    // Fetch the page
    $result = fetch_url($url);
    
    if ($result['error']) {
        json_response(['ok' => false, 'error' => $result['error']], 502);
    }
    
    json_response([
        'ok' => true,
        'html' => $result['html'],
        'content_length' => strlen($result['html']),
    ]);
}

// ─── Fallback to no-param mode: show error if tool hasn't been initialised ───
// Actually, serve the HTML UI directly when just visiting the page
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SEO Audit Tool</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #0a0a0b;
    --surface: #141416;
    --surface2: #1c1c1f;
    --border: #2a2a2e;
    --text: #e8e8ed;
    --text-dim: #88889a;
    --accent: #6c5ce7;
    --accent-glow: rgba(108,92,231,0.15);
    --green: #00b894;
    --yellow: #fdcb6e;
    --red: #e17055;
    --radius: 10px;
    --font: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
  }
  html { font-size: 15px; }
  body {
    font-family: var(--font);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 40px 16px 80px;
    line-height: 1.6;
  }
  .container { max-width: 820px; width: 100%; }
  header { text-align: center; margin-bottom: 36px; }
  header h1 {
    font-size: 2rem;
    font-weight: 700;
    letter-spacing: -0.02em;
    background: linear-gradient(135deg, #a29bfe, #6c5ce7);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }
  header p { color: var(--text-dim); margin-top: 6px; font-size: 0.92rem; }
  .input-area {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    margin-bottom: 28px;
  }
  .input-row { display: flex; gap: 10px; align-items: center; }
  .input-row input {
    flex: 1;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 12px 16px;
    color: var(--text);
    font-size: 0.95rem;
    outline: none;
    transition: border-color 0.2s;
  }
  .input-row input:focus { border-color: var(--accent); }
  .input-row input::placeholder { color: var(--text-dim); }
  .input-row button {
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 12px 28px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
  }
  .input-row button:hover { background: #7c6df7; transform: translateY(-1px); }
  .input-row button:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
  .input-row button.loading { position: relative; color: transparent; }
  .input-row button.loading::after {
    content: '';
    position: absolute;
    inset: 50% 0 0 50%;
    width: 18px; height: 18px;
    margin: -9px 0 0 -9px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
  }
  @keyframes spin { to { transform: rotate(360deg); } }
  .error-msg { color: var(--red); font-size: 0.88rem; margin-top: 10px; display: none; }
  .error-msg.show { display: block; }

  /* Score Ring */
  .score-section {
    display: flex; align-items: center; gap: 28px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 28px 32px; margin-bottom: 28px;
  }
  .score-ring { position: relative; width: 100px; height: 100px; flex-shrink: 0; }
  .score-ring svg { transform: rotate(-90deg); width: 100px; height: 100px; }
  .score-ring .bg { fill: none; stroke: var(--surface2); stroke-width: 8; }
  .score-ring .arc { fill: none; stroke-width: 8; stroke-linecap: round; transition: stroke-dashoffset 0.8s ease; }
  .score-ring .label {
    position: absolute; inset: 0;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
  }
  .score-ring .label .num { font-size: 1.8rem; font-weight: 700; line-height: 1; }
  .score-ring .label .sub { font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.08em; margin-top: 2px; }
  .score-details { flex: 1; min-width: 0; }
  .score-details .url { font-size: 0.82rem; color: var(--text-dim); word-break: break-all; margin-bottom: 4px; }
  .score-details .grade { font-size: 1.6rem; font-weight: 700; }
  .score-details .grade .tag {
    font-size: 0.75rem; font-weight: 500; padding: 3px 10px;
    border-radius: 20px; margin-left: 8px; vertical-align: middle;
  }
  .score-details .issues-count { font-size: 0.88rem; color: var(--text-dim); margin-top: 4px; }

  /* Category Cards */
  .cat-card {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius); margin-bottom: 14px; overflow: hidden;
  }
  .cat-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 22px; cursor: pointer; user-select: none; transition: background 0.15s;
  }
  .cat-header:hover { background: rgba(255,255,255,0.02); }
  .cat-header-left { display: flex; align-items: center; gap: 12px; }
  .cat-icon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
  .cat-info h3 { font-size: 0.95rem; font-weight: 600; }
  .cat-info .check-count { font-size: 0.78rem; color: var(--text-dim); margin-top: 1px; }
  .cat-score-num { font-weight: 700; font-size: 1.15rem; }
  .cat-arrow { color: var(--text-dim); margin-left: 12px; transition: transform 0.2s; font-size: 0.8rem; }
  .cat-card.open .cat-arrow { transform: rotate(180deg); }
  .cat-body { display: none; padding: 0 22px 18px; border-top: 1px solid var(--border); }
  .cat-card.open .cat-body { display: block; }
  .check-item {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.04);
  }
  .check-item:last-child { border-bottom: none; }
  .check-icon {
    flex-shrink: 0; width: 22px; height: 22px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.7rem; margin-top: 1px;
  }
  .check-icon.pass { background: rgba(0,184,148,0.15); color: var(--green); }
  .check-icon.warn { background: rgba(253,203,110,0.15); color: var(--yellow); }
  .check-icon.fail { background: rgba(225,112,85,0.15); color: var(--red); }
  .check-icon.info { background: rgba(108,92,231,0.15); color: var(--accent); }
  .check-content { flex: 1; min-width: 0; }
  .check-content .label { font-size: 0.88rem; font-weight: 500; }
  .check-content .detail { font-size: 0.8rem; color: var(--text-dim); margin-top: 2px; word-break: break-word; }
  .check-content .rec {
    font-size: 0.8rem; color: var(--accent); margin-top: 4px;
    padding: 6px 10px; background: var(--accent-glow); border-radius: 6px; line-height: 1.4;
  }

  .stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px; margin-bottom: 28px;
  }
  .stat-box {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 16px; text-align: center;
  }
  .stat-box .val { font-size: 1.4rem; font-weight: 700; }
  .stat-box .lbl { font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.06em; margin-top: 3px; }

  .hidden { display: none !important; }
  .priority { display: inline-block; font-size: 0.65rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; padding: 2px 8px; border-radius: 4px; margin-left: 6px; }
  .priority.high { background: rgba(225,112,85,0.2); color: var(--red); }
  .priority.medium { background: rgba(253,203,110,0.2); color: var(--yellow); }
  .priority.low { background: rgba(0,184,148,0.2); color: var(--green); }

  .recs-summary {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 24px; margin-bottom: 28px;
  }
  .recs-summary h2 { font-size: 1rem; font-weight: 600; margin-bottom: 14px; }
  .recs-summary ol { list-style: decimal; padding-left: 20px; }
  .recs-summary li { font-size: 0.88rem; margin-bottom: 8px; padding-left: 4px; color: var(--text-dim); }
  .recs-summary li strong { color: var(--text); }

  .footer-note { text-align: center; font-size: 0.78rem; color: var(--text-dim); margin-top: 32px; opacity: 0.6; }

  @media (max-width: 600px) {
    body { padding: 20px 12px 40px; }
    header h1 { font-size: 1.5rem; }
    .input-row { flex-direction: column; }
    .input-row button { width: 100%; }
    .score-section { flex-direction: column; text-align: center; padding: 20px; }
    .cat-header { padding: 14px 16px; }
    .cat-body { padding: 0 16px 14px; }
    .stats-row { grid-template-columns: repeat(2, 1fr); }
  }
</style>
</head>
<body>
<div class="container">
  <header>
    <h1>SEO Auditor</h1>
    <p>Enter a URL to run a full on-page SEO audit with recommendations</p>
  </header>

  <div class="input-area">
    <div class="input-row">
      <input type="text" id="urlInput" placeholder="https://example.com" spellcheck="false" autofocus>
      <button id="auditBtn">Run Audit</button>
    </div>
    <div class="error-msg" id="errorMsg"></div>
  </div>

  <div id="results" class="hidden">
    <div class="score-section" id="scoreSection"></div>
    <div class="stats-row" id="statsRow"></div>
    <div class="recs-summary" id="recsSummary"></div>
    <div id="categories"></div>
  </div>

  <div class="footer-note">Fetched server-side via PHP. No CORS issues, no public proxies needed.</div>
</div>

<script>
// ─── Use THIS PHP file itself as the proxy ───
const SCRIPT_URL = window.location.href.split('?')[0].split('#')[0];

const el = id => document.getElementById(id);
const urlInput = el('urlInput');
const auditBtn = el('auditBtn');
const errorMsg = el('errorMsg');
const results = el('results');
const scoreSection = el('scoreSection');
const statsRow = el('statsRow');
const categories = el('categories');
const recsSummary = el('recsSummary');

urlInput.addEventListener('keydown', e => { if (e.key === 'Enter') runAudit(); });
auditBtn.addEventListener('click', runAudit);

function normalizeUrl(s) {
  s = s.trim();
  if (!s) return '';
  if (!/^https?:\/\//i.test(s)) s = 'https://' + s;
  try { return new URL(s).href.replace(/\/+$/, ''); } catch { return ''; }
}

function tag(sel, attrs = {}, ...children) {
  const el = document.createElement(sel);
  for (const [k, v] of Object.entries(attrs)) {
    if (k === 'className') el.className = v;
    else if (k.startsWith('on')) el.addEventListener(k.slice(2).toLowerCase(), v);
    else if (v !== undefined && v !== null) el.setAttribute(k, v);
  }
  for (const c of children) {
    if (typeof c === 'string') el.appendChild(document.createTextNode(c));
    else if (c) el.appendChild(c);
  }
  return el;
}

function statusIcon(status) {
  const icons = { pass: '✓', warn: '!', fail: '✕', info: 'i' };
  return tag('div', { className: `check-icon ${status}` }, icons[status] || '?');
}

function escHtml(s) {
  if (!s) return '';
  const d = document.createElement('div');
  d.textContent = String(s).slice(0, 1000);
  return d.innerHTML;
}

// ─── Fetch via PHP backend ───
async function fetchViaProxy(url, signal) {
  const t0 = performance.now();
  const proxyUrl = `${SCRIPT_URL}?url=${encodeURIComponent(url)}`;
  const resp = await fetch(proxyUrl, { signal, cache: 'no-store' });
  const data = await resp.json();
  if (!data.ok) {
    throw new Error(data.error || 'Server error');
  }
  const elapsed = Math.round((performance.now() - t0) / 100) / 10;
  return { html: data.html, loadTime: elapsed };
}

function parseHtml(html, baseUrl) {
  const d = document.implementation.createHTMLDocument('');
  d.write(html);
  d.close();
  return d;
}

// ─── Analysis Engine ───
function analyze(doc, url, loadTime, htmlSize) {
  const checks = [];
  const add = (cat, label, status, detail, rec, priority = 'medium') => {
    checks.push({ cat, label, status, detail, rec, priority });
  };

  const base = new URL(url);
  const title = (doc.querySelector('title') || {}).textContent || '';
  const metaDesc = (doc.querySelector('meta[name="description"]') || {}).content || '';
  const metaKeywords = (doc.querySelector('meta[name="keywords"]') || {}).content || '';
  const canonical = (doc.querySelector('link[rel="canonical"]') || {}).href || '';
  const lang = (doc.documentElement.getAttribute('lang') || '').trim();
  const viewport = (doc.querySelector('meta[name="viewport"]') || {}).content || '';
  const h1s = [...doc.querySelectorAll('h1')].map(h => h.textContent.trim()).filter(Boolean);
  const h2s = [...doc.querySelectorAll('h2')].map(h => h.textContent.trim()).filter(Boolean);
  const imgs = [...doc.querySelectorAll('img')];
  const links = [...doc.querySelectorAll('a[href]')];
  const ogTitle = (doc.querySelector('meta[property="og:title"]') || {}).content || '';
  const ogDesc = (doc.querySelector('meta[property="og:description"]') || {}).content || '';
  const ogImage = (doc.querySelector('meta[property="og:image"]') || {}).content || '';
  const twCard = (doc.querySelector('meta[name="twitter:card"]') || {}).content || '';
  const twTitle = (doc.querySelector('meta[name="twitter:title"]') || {}).content || '';
  const jsonlds = [...doc.querySelectorAll('script[type="application/ld+json"]')];
  const favicon = (doc.querySelector('link[rel="icon"]') || doc.querySelector('link[rel="shortcut icon"]') || {}).href || '';
  const robots = (doc.querySelector('meta[name="robots"]') || {}).content || '';
  const bodyText = (doc.body || {}).textContent || '';
  const words = bodyText.split(/\s+/).filter(Boolean);
  const wordCount = words.length;
  const strongs = [...doc.querySelectorAll('strong, b')];

  // ── TECHNICAL SEO ──
  if (url.startsWith('https://')) {
    add('technical', 'HTTPS / SSL', 'pass', 'Served over secure HTTPS', null, 'low');
  } else {
    add('technical', 'HTTPS / SSL', 'fail', 'Not using HTTPS — security & ranking risk', 'Enable HTTPS with a free SSL certificate (Let\'s Encrypt)', 'high');
  }

  if (loadTime < 1.5) add('technical', 'Load Time', 'pass', `~${loadTime}s — fast`, null, 'low');
  else if (loadTime < 3) add('technical', 'Load Time', 'warn', `~${loadTime}s — acceptable but could improve`, 'Consider caching, CDN, and image optimization', 'medium');
  else add('technical', 'Load Time', 'fail', `~${loadTime}s — slow`, 'Optimise images, enable gzip/brotli, use a CDN, minimise JS/CSS', 'high');

  const sizeKB = Math.round(htmlSize / 1024);
  if (sizeKB < 200) add('technical', 'Page Size', 'pass', `${sizeKB} KB — lightweight`, null, 'low');
  else if (sizeKB < 500) add('technical', 'Page Size', 'warn', `${sizeKB} KB — moderate`, 'Consider code splitting and lazy loading', 'medium');
  else add('technical', 'Page Size', 'fail', `${sizeKB} KB — bloated`, 'Reduce unused CSS/JS, compress images, enable gzip', 'high');

  if (robots) {
    if (robots.includes('noindex')) add('technical', 'Indexing (Robots)', 'warn', `Meta robots: "${robots}" — page may be blocked from search`, 'Remove noindex unless intentionally blocking', 'high');
    else add('technical', 'Indexing (Robots)', 'pass', `Meta robots: "${robots}"`, null, 'low');
  } else {
    add('technical', 'Indexing (Robots)', 'info', 'No meta robots tag — defaults to index, follow', null, 'low');
  }

  if (canonical) {
    try {
      const c = new URL(canonical);
      if (c.href === base.href || c.href === base.href + '/') add('technical', 'Canonical URL', 'pass', canonical, null, 'low');
      else add('technical', 'Canonical URL', 'warn', `Points to different URL: ${canonical}`, 'Ensure canonical matches the preferred URL for this page', 'medium');
    } catch {
      add('technical', 'Canonical URL', 'fail', `Invalid canonical URL: ${canonical}`, 'Fix the canonical URL format', 'high');
    }
  } else {
    add('technical', 'Canonical URL', 'warn', 'No canonical tag — duplicate content risk', 'Add <link rel="canonical"> to prevent duplicate content issues', 'medium');
  }

  if (lang) {
    add('technical', 'Language Attribute', 'pass', `lang="${lang}"`, null, 'low');
  } else {
    add('technical', 'Language Attribute', 'fail', 'Missing <html lang="..."> attribute', 'Add lang attribute to <html> tag for accessibility & SEO', 'high');
  }

  if (viewport) {
    if (viewport.includes('width=device-width')) add('technical', 'Viewport Meta', 'pass', viewport, null, 'low');
    else add('technical', 'Viewport Meta', 'warn', `Non-responsive viewport: "${viewport}"`, 'Use "width=device-width, initial-scale=1"', 'medium');
  } else {
    add('technical', 'Viewport Meta', 'fail', 'Missing — site not mobile-friendly', 'Add <meta name="viewport" content="width=device-width, initial-scale=1">', 'high');
  }

  if (favicon) add('technical', 'Favicon', 'pass', 'Present', null, 'low');
  else add('technical', 'Favicon', 'warn', 'No favicon found', 'Add a favicon for brand recognition in tabs/bookmarks', 'low');

  // ── ON-PAGE SEO ──
  if (title) {
    const tLen = title.length;
    if (tLen >= 30 && tLen <= 60) add('onpage', 'Title Tag', 'pass', `${title} (${tLen} chars)`, null, 'low');
    else if (tLen < 30) add('onpage', 'Title Tag', 'warn', `Too short (${tLen} chars): "${title.slice(0,80)}"`, 'Aim for 30–60 characters with primary keyword near the start', 'medium');
    else add('onpage', 'Title Tag', 'warn', `Too long (${tLen} chars): "${title.slice(0,80)}…"`, 'Keep title under 60 characters to avoid truncation in SERPs', 'medium');
  } else {
    add('onpage', 'Title Tag', 'fail', 'Missing — critical for SEO', 'Every page must have a unique, descriptive <title> tag', 'high');
  }

  if (metaDesc) {
    const mLen = metaDesc.length;
    if (mLen >= 120 && mLen <= 160) add('onpage', 'Meta Description', 'pass', `${metaDesc.slice(0,100)}… (${mLen} chars)`, null, 'low');
    else if (mLen < 120) add('onpage', 'Meta Description', 'warn', `Too short (${mLen} chars)`, 'Aim for 120–160 characters with compelling copy', 'medium');
    else add('onpage', 'Meta Description', 'warn', `Too long (${mLen} chars) — may be truncated`, 'Keep under 160 characters for optimal SERP display', 'medium');
  } else {
    add('onpage', 'Meta Description', 'fail', 'Missing — affects click-through rate', 'Add a compelling meta description (120–160 chars) with target keywords', 'high');
  }

  if (metaKeywords) add('onpage', 'Meta Keywords', 'info', 'Present (largely ignored by Google)', 'Not a ranking factor — focus on content quality instead', 'low');
  else add('onpage', 'Meta Keywords', 'info', 'Not used (modern SEO ignores this)', null, 'low');

  if (h1s.length === 0) {
    add('onpage', 'H1 Heading', 'fail', 'No H1 tag found', 'Each page needs exactly one H1 containing the primary keyword', 'high');
  } else if (h1s.length === 1) {
    const h1 = h1s[0];
    if (h1.length > 5) add('onpage', 'H1 Heading', 'pass', `"${h1.slice(0,80)}"`, null, 'low');
    else add('onpage', 'H1 Heading', 'warn', `H1 seems too short: "${h1}"`, 'Make H1 descriptive and keyword-rich', 'medium');
  } else {
    add('onpage', 'H1 Heading', 'warn', `${h1s.length} H1 tags found`, 'Use only one H1 per page. Convert extras to H2/H3', 'medium');
  }

  if (h2s.length === 0) add('onpage', 'Heading Structure', 'warn', 'No H2 headings — poor content hierarchy', 'Add H2 subheadings to structure content and improve readability', 'medium');
  else add('onpage', 'Heading Structure', 'pass', `${h2s.length} H2 subheadings`, null, 'low');

  if (wordCount < 300) {
    add('onpage', 'Content Length', 'fail', `${wordCount} words — thin content`, 'Aim for at least 300–500 words per page. Add unique, valuable content', 'high');
  } else if (wordCount < 600) {
    add('onpage', 'Content Length', 'warn', `${wordCount} words — could be more substantial`, 'Consider expanding content to 600+ words for better ranking potential', 'medium');
  } else {
    add('onpage', 'Content Length', 'pass', `${wordCount} words`, null, 'low');
  }

  const imgsNoAlt = imgs.filter(img => !img.hasAttribute('alt') || img.getAttribute('alt') === null);
  const imgsEmptyAlt = imgs.filter(img => img.hasAttribute('alt') && img.getAttribute('alt').trim() === '' && !img.closest('[role="presentation"]'));
  const imgsOk = imgs.filter(img => img.hasAttribute('alt') && img.getAttribute('alt').trim() !== '');
  const totalImgs = imgs.length;

  if (totalImgs === 0) {
    add('onpage', 'Image Alt Attributes', 'info', 'No images found on page', null, 'low');
  } else {
    const pctOk = Math.round((imgsOk.length / totalImgs) * 100);
    if (pctOk === 100) add('onpage', 'Image Alt Attributes', 'pass', `All ${totalImgs} images have alt text`, null, 'low');
    else if (pctOk >= 70) add('onpage', 'Image Alt Attributes', 'warn', `${imgsNoAlt.length + imgsEmptyAlt.length}/${totalImgs} images missing or empty alt text`, 'Add descriptive alt text to all images for accessibility & SEO', 'medium');
    else add('onpage', 'Image Alt Attributes', 'fail', `${imgsNoAlt.length + imgsEmptyAlt.length}/${totalImgs} images missing or empty alt text`, 'Every <img> needs meaningful alt text. Mark decorative images with alt=""', 'high');
  }

  if (strongs.length > 0) add('onpage', 'Keyword Emphasis', 'pass', `${strongs.length} <strong>/<b> tags used`, null, 'low');
  else add('onpage', 'Keyword Emphasis', 'info', 'No <strong> or <b> tags', 'Use bold to emphasise key phrases (sparingly) for readability cues', 'low');

  // ── LINKS ──
  const internalLinks = [];
  const externalLinks = [];
  const mailtoLinks = [];
  for (const a of links) {
    const href = a.getAttribute('href').trim();
    if (!href || href.startsWith('#')) continue;
    if (href.startsWith('mailto:')) { mailtoLinks.push(a); continue; }
    try {
      const u = new URL(href, base.href);
      if (u.hostname === base.hostname) internalLinks.push(u.href);
      else externalLinks.push(u.href);
    } catch { /* ignore */ }
  }

  add('links', 'Internal Links', 'pass', `${internalLinks.length} internal link(s)`, null, 'low');
  add('links', 'External Links', 'info', `${externalLinks.length} external link(s)`, externalLinks.length > 0 ? null : 'Consider linking to authoritative external sources for credibility', 'low');

  const nofollowLinks = links.filter(a => (a.getAttribute('rel') || '').includes('nofollow'));
  if (nofollowLinks.length > 0) add('links', 'Nofollow Links', 'info', `${nofollowLinks.length} link(s) with rel="nofollow"`, 'Use nofollow for paid/sponsored links or untrusted content', 'low');

  const badLinkText = links.filter(a => {
    const t = (a.textContent || '').trim().toLowerCase();
    return ['click here', 'read more', 'here', 'this', 'link', 'go'].includes(t) || t === '';
  });
  if (badLinkText.length > 0) add('links', 'Link Anchor Text', 'warn', `${badLinkText.length} link(s) use generic text like "click here"`, 'Use descriptive, keyword-rich anchor text for better context', 'medium');
  else if (links.length > 0) add('links', 'Link Anchor Text', 'pass', 'All links use descriptive anchor text', null, 'low');

  // ── SOCIAL SEO ──
  if (ogTitle) add('social', 'OG Title', 'pass', ogTitle.slice(0, 80), null, 'low');
  else add('social', 'OG Title', 'warn', 'Missing — affects social sharing', 'Add <meta property="og:title"> for better link previews on Facebook/LinkedIn', 'medium');

  if (ogDesc) add('social', 'OG Description', 'pass', ogDesc.slice(0, 80), null, 'low');
  else add('social', 'OG Description', 'warn', 'Missing', 'Add <meta property="og:description"> for rich social previews', 'medium');

  if (ogImage) add('social', 'OG Image', 'pass', 'Present', null, 'low');
  else add('social', 'OG Image', 'warn', 'Missing — no social card image', 'Add <meta property="og:image"> with a 1200×630 image for link previews', 'medium');

  if (twCard) add('social', 'Twitter Card', 'pass', `card="${twCard}"`, null, 'low');
  else add('social', 'Twitter Card', 'warn', 'Missing — affects X/Twitter previews', 'Add <meta name="twitter:card"> (summary_large_image recommended)', 'medium');

  if (twTitle) add('social', 'Twitter Title', 'pass', twTitle.slice(0, 80), null, 'low');
  else add('social', 'Twitter Title', 'warn', 'Missing', 'Add <meta name="twitter:title">', 'medium');

  // ── STRUCTURED DATA ──
  if (jsonlds.length > 0) {
    let validCount = 0;
    for (const s of jsonlds) {
      try { JSON.parse(s.textContent); validCount++; } catch { /* skip */ }
    }
    if (validCount > 0) add('structured', 'JSON-LD Schema', 'pass', `${validCount} valid structured data block(s)`, null, 'low');
    else add('structured', 'JSON-LD Schema', 'warn', `Found ${jsonlds.length} script(s) but none contain valid JSON`, 'Fix JSON syntax in structured data blocks', 'medium');
  } else {
    add('structured', 'JSON-LD Schema', 'warn', 'No structured data found', 'Add JSON-LD structured data (e.g., Organization, WebSite, BreadcrumbList) for rich snippets', 'medium');
  }

  return checks;
}

// ─── Scoring ───
function computeScore(checks) {
  let total = 0, max = 0;
  const scoring = { pass: 100, info: 70, warn: 40, fail: 0 };
  const byCat = {};
  for (const c of checks) {
    if (!byCat[c.cat]) byCat[c.cat] = [];
    byCat[c.cat].push(c);
  }
  const catScores = {};
  for (const [cat, items] of Object.entries(byCat)) {
    let s = 0, m = 0;
    for (const c of items) { s += scoring[c.status] || 50; m += 100; }
    catScores[cat] = Math.round((s / m) * 100);
    total += s; max += m;
  }
  const overall = max > 0 ? Math.round((total / max) * 100) : 0;
  return { overall, catScores, byCat };
}

function grade(score) {
  if (score >= 90) return { letter: 'A', label: 'Excellent', color: '#00b894' };
  if (score >= 75) return { letter: 'B', label: 'Good', color: '#00cec9' };
  if (score >= 55) return { letter: 'C', label: 'Needs Work', color: '#fdcb6e' };
  if (score >= 35) return { letter: 'D', label: 'Poor', color: '#e17055' };
  return { letter: 'F', label: 'Critical', color: '#d63031' };
}

const CAT_ICONS = { technical: '🔧', onpage: '📝', links: '🔗', social: '📱', structured: '🧩' };
const CAT_LABELS = { technical: 'Technical SEO', onpage: 'On-Page SEO', links: 'Links & Navigation', social: 'Social Sharing', structured: 'Structured Data' };
const CAT_ORDER = ['technical', 'onpage', 'links', 'social', 'structured'];

function render(url, checks, score) {
  results.classList.remove('hidden');

  const g = grade(score.overall);
  const circumference = 2 * Math.PI * 38;
  const offset = circumference - (score.overall / 100) * circumference;

  scoreSection.innerHTML = `
    <div class="score-ring">
      <svg viewBox="0 0 100 100">
        <circle class="bg" cx="50" cy="50" r="38"/>
        <circle class="arc" cx="50" cy="50" r="38" stroke="${g.color}" stroke-dasharray="${circumference}" stroke-dashoffset="${offset}"/>
      </svg>
      <div class="label">
        <span class="num" style="color:${g.color}">${score.overall}</span>
        <span class="sub">/ 100</span>
      </div>
    </div>
    <div class="score-details">
      <div class="url">${escHtml(url)}</div>
      <div class="grade" style="color:${g.color}">
        ${g.letter} — ${g.label}
        <span class="tag" style="background:${g.color}22;color:${g.color}">${score.overall}/100</span>
      </div>
      <div class="issues-count">${checks.filter(c => c.status === 'fail' || c.status === 'warn').length} issues found — ${checks.filter(c => c.status === 'fail').length} critical</div>
    </div>
  `;

  const failCount = checks.filter(c => c.status === 'fail').length;
  const warnCount = checks.filter(c => c.status === 'warn').length;
  const passCount = checks.filter(c => c.status === 'pass').length;
  const infoCount = checks.filter(c => c.status === 'info').length;

  statsRow.innerHTML = `
    <div class="stat-box"><div class="val" style="color:var(--green)">${passCount}</div><div class="lbl">Passed</div></div>
    <div class="stat-box"><div class="val" style="color:var(--yellow)">${warnCount}</div><div class="lbl">Warnings</div></div>
    <div class="stat-box"><div class="val" style="color:var(--red)">${failCount}</div><div class="lbl">Failures</div></div>
    <div class="stat-box"><div class="val" style="color:var(--text-dim)">${infoCount}</div><div class="lbl">Info</div></div>
  `;

  const failures = checks.filter(c => c.status === 'fail');
  const warnings = checks.filter(c => c.status === 'warn');
  const topIssues = [...failures, ...warnings].slice(0, 8);
  if (topIssues.length > 0) {
    recsSummary.innerHTML = `<h2>🔍 Top Recommendations</h2><ol>${topIssues.map(i =>
      `<li><strong>${escHtml(i.label)}</strong>${i.rec ? ' — ' + escHtml(i.rec) : ''} <span class="priority ${i.status === 'fail' ? 'high' : 'medium'}">${i.status === 'fail' ? 'critical' : 'improve'}</span></li>`
    ).join('')}</ol>`;
    recsSummary.classList.remove('hidden');
  } else {
    recsSummary.classList.add('hidden');
  }

  categories.innerHTML = CAT_ORDER.map(cat => {
    const items = score.byCat[cat] || [];
    if (items.length === 0) return '';
    const catScore = score.catScores[cat] || 0;
    const catGrade = grade(catScore);
    const failItems = items.filter(i => i.status === 'fail' || i.status === 'warn');
    return `
      <div class="cat-card" data-cat="${cat}">
        <div class="cat-header" onclick="this.closest('.cat-card').classList.toggle('open')">
          <div class="cat-header-left">
            <div class="cat-icon" style="background:${catGrade.color}22">${CAT_ICONS[cat] || '📋'}</div>
            <div class="cat-info">
              <h3>${CAT_LABELS[cat] || cat}</h3>
              <div class="check-count">${items.length} checks · ${failItems.length} issue(s)</div>
            </div>
          </div>
          <div style="display:flex;align-items:center">
            <span class="cat-score-num" style="color:${catGrade.color}">${catScore}</span>
            <span class="cat-arrow">▼</span>
          </div>
        </div>
        <div class="cat-body">
          ${items.map(i => `
            <div class="check-item">
              ${statusIcon(i.status).outerHTML}
              <div class="check-content">
                <div class="label">
                  ${escHtml(i.label)}
                  ${i.status === 'fail' ? '<span class="priority high">critical</span>' : i.status === 'warn' ? '<span class="priority medium">improve</span>' : ''}
                </div>
                ${i.detail ? `<div class="detail">${escHtml(i.detail)}</div>` : ''}
                ${i.rec ? `<div class="rec">💡 ${escHtml(i.rec)}</div>` : ''}
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    `;
  }).join('');

  const firstIssue = CAT_ORDER.find(cat => {
    const items = score.byCat[cat] || [];
    return items.some(i => i.status === 'fail' || i.status === 'warn');
  });
  if (firstIssue) {
    const card = categories.querySelector(`[data-cat="${firstIssue}"]`);
    if (card) card.classList.add('open');
  }

  results.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function runAudit() {
  const raw = urlInput.value.trim();
  const url = normalizeUrl(raw);
  if (!url) {
    errorMsg.textContent = 'Please enter a valid URL';
    errorMsg.classList.add('show');
    return;
  }
  errorMsg.classList.remove('show');
  auditBtn.disabled = true;
  auditBtn.classList.add('loading');
  auditBtn.textContent = 'Auditing…';
  results.classList.add('hidden');

  try {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 30000);
    const { html, loadTime } = await fetchViaProxy(url, controller.signal);
    clearTimeout(timeout);

    if (!html || html.length < 100) throw new Error('Empty or too-small response');
    const doc = parseHtml(html, url);
    const checks = analyze(doc, url, loadTime, html.length);
    const score = computeScore(checks);
    render(url, checks, score);
  } catch (err) {
    if (err.name === 'AbortError') {
      errorMsg.textContent = 'Request timed out after 30s. Try a simpler/faster website.';
    } else {
      errorMsg.textContent = err.message || 'Something went wrong. Check the URL and try again.';
    }
    errorMsg.classList.add('show');
  } finally {
    auditBtn.disabled = false;
    auditBtn.classList.remove('loading');
    auditBtn.textContent = 'Run Audit';
  }
}

urlInput.focus();
</script>
</body>
</html>
<?php

// ─── Helper: fetch URL via PHP ───
function fetch_url($url) {
    $result = ['html' => '', 'error' => null];
    
    // Try cURL first (most common on shared hosting)
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9',
            ],
        ]);
        
        $html = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($errno !== 0) {
            $result['error'] = "cURL error ($errno): $error";
            return $result;
        }
        
        if ($httpCode >= 400) {
            $result['error'] = "HTTP $httpCode";
            return $result;
        }
        
        if (strlen($html) < 50) {
            $result['error'] = 'Response too short or empty';
            return $result;
        }
        
        $result['html'] = $html;
        return $result;
    }
    
    // Fallback: file_get_contents with stream context
    if (ini_get('allow_url_fopen')) {
        $opts = [
            'http' => [
                'method' => 'GET',
                'timeout' => 25,
                'follow_location' => true,
                'max_redirects' => 5,
                'header' => [
                    'User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/537.36',
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ],
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ];
        $context = stream_context_create($opts);
        $html = @file_get_contents($url, false, $context);
        
        if ($html === false) {
            $result['error'] = 'Failed to fetch URL via file_get_contents';
            return $result;
        }
        
        if (strlen($html) < 50) {
            $result['error'] = 'Response too short or empty';
            return $result;
        }
        
        $result['html'] = $html;
        return $result;
    }
    
    $result['error'] = 'No fetch method available (cURL and allow_url_fopen both disabled)';
    return $result;
}

function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
