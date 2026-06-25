<div align="center">

# ✦ SEO Audit Tool

### *A complete on‑page SEO analyzer — server‑side fetch, client‑side analysis, no CORS proxies needed.*

[![License: MIT](https://img.shields.io/badge/License-MIT-f43f5e.svg?style=flat-square)](LICENSE)
[![Built by Ottomate](https://img.shields.io/badge/Built%20by-Ottomate-1c1917?style=flat-square)](https://ottomate.space)

<br>

<img src="https://github.com/tawandajosephmutsena/seo-audit-tool/raw/main/preview.png" alt="SEO Audit Tool preview" width="620" style="border-radius: 24px; box-shadow: 0 4px 24px rgba(244,114,182,.15);">

</div>

---

## ✦ Overview

A single‑file PHP tool that runs a comprehensive on‑page SEO audit on any public URL. The backend fetches the target page **server‑side** (cURL or `file_get_contents`), so there are **no CORS issues, no public proxy dependency, and no browser restrictions**. All analysis runs in JavaScript on the frontend.

**20+ checks** across Technical SEO, On‑Page SEO, Links & Navigation, Social Sharing, and Structured Data — each with a pass/warn/fail status, detailed context, and actionable recommendations.

Built on the [Sovereign Web](https://ottomate.space) philosophy — small, fast, and owned by the people who use it.

---

## ✦ Features

| Feature | Description |
|---------|-------------|
| **Server‑side fetch** | PHP fetches the target URL via cURL — works on any hosting that has curl enabled |
| **20+ SEO checks** | Technical (HTTPS, load time, page size, robots, canonical, lang, viewport, favicon), On‑Page (title, meta description, H1, H2, content length, image alt text, keyword emphasis), Links (internal/external count, anchor text quality, nofollow), Social (OG tags, Twitter cards), Structured Data (JSON‑LD validation) |
| **A–F score** | Weighted scoring with colour‑coded grade ring and percentage |
| **Priority recommendations** | Aggregated list of critical and warning-level issues with specific advice |
| **Collapsible categories** | Expandable section groups sorted by severity |
| **Zero dependencies** | One PHP file — upload and use. No npm, no build, no API keys |
| **CORS‑free** | Fetch happens server‑side, so no public proxy fallbacks needed |

---

## ✦ Quick Start

```bash
# Deploy to any PHP‑enabled web host (shared hosting, cPanel, Verpex, etc.)
# 1. Upload index.php to any directory
# 2. Visit it in your browser
# 3. Enter any URL and hit "Run Audit"
```

No npm install. No build step. No API keys. Upload the file and go.

### Local development

```bash
# PHP has a built‑in dev server:
php -S localhost:8080
# Then visit http://localhost:8080
```

---

## ✦ Usage

1. **Enter a URL** — paste any public URL (with or without `https://`)
2. **Click Run Audit** — the PHP backend fetches the page server‑side, returns its HTML
3. **Review your score** — overall A–F grade with percentage, stats summary, and top recommendations
4. **Expand categories** — click any section to see individual checks with pass/warn/fail status
5. **Follow recommendations** — each failing check includes a specific fix suggestion

### What it checks

| Category | Checks |
|----------|--------|
| **Technical SEO** | HTTPS, load time, page size, robots meta, canonical URL, language attribute, viewport meta, favicon |
| **On‑Page SEO** | Title tag (length), meta description (length), meta keywords, H1 heading (count + quality), heading structure (H2s), content length, image alt attributes, keyword emphasis |
| **Links & Navigation** | Internal links, external links, nofollow links, anchor text quality |
| **Social Sharing** | OG title, OG description, OG image, Twitter card, Twitter title |
| **Structured Data** | JSON‑LD Schema presence and syntax validity |

---

## ✦ Philosophy

This tool is part of the **Sovereign Web** — small, purpose‑built applications that run on your own infrastructure without surveillance, without bloated dependencies, and without gatekeepers.

No analytics. No cookies. No trackers. The page data you analyse hits your server and your browser — nothing in between.

> *"The web should be a canvas, not a toll booth."*

---

## ✦ License

Licensed under the [MIT License](LICENSE) — free to use, modify, and distribute. Attribution appreciated but not required.

---

<div align="center" style="margin-top: 40px;">
  <img src="https://raw.githubusercontent.com/tawandajosephmutsena/email-signature-generator/main/preview.png" alt="" width="1" height="1">
  <br>
  <sub>Built with ✦ by <a href="https://ottomate.space"><strong>Ottomate</strong></a></sub>
  <br>
  <sub>Harare, Zimbabwe</sub>
</div>
