# v1.1.0-beta.1
## 2026-12-10

1. [](#new)
    * Added **SEO & Schema.org** settings section: toggle JSON-LD output (`seo.enable_json_ld`), choose default article Schema type (`Article`, `BlogPosting`, `NewsArticle`), and configure Publisher organization name and logo URL (`ImageObject`)
    * Added per-page Schema type selection (`Article`, `BlogPosting`, `NewsArticle`, `WebPage`, `WebSite`) in the `Aura` tab
    * Automatically emit `WebSite` JSON-LD on the homepage when JSON-LD output is enabled
    * Added **Instagram**, **Facebook**, and **Threads** URL fields to author profiles (rendered in the author bio box and included in Schema.org `author.sameAs`)
    * Added **Social Icons (SVG)** settings section to upload custom SVG icons for each social channel (automatically replacing text labels when an icon is uploaded)

# v1.0.2
## 2026-12-10

1. [](#bugfix)
    * Prepended the empty placeholder option inside `AuraSuitePlugin::authorOptions()` so selected authors can be cleared in Admin2
    * Fixed duplicate base path when resolving primary media URLs on Grav installations hosted in a subdirectory
2. [](#improved)
    * Skipped modular page types (`modular/*`) in `onBlueprintCreated()` so the `Aura` tab only appears on standalone pages
    * Updated `README.md` with official GPM installation instructions

# v1.0.1
## 2026-12-08

1. [](#bugfix)
    * Fixed empty Author dropdown in Admin2 by replacing `onAdminSave`/`authors_list` with a static `AuraSuitePlugin::authorOptions()` data provider registered via `Blueprint::addAllowedDynamicCallable()`
    * Added original MIT copyright notice (`Copyright (c) 2020 Matt Mulhall`) to `LICENSE`
2. [](#improved)
    * Added the `Aura` tab dynamically via `onBlueprintCreated` so it appears on all page templates (including `item`, `blog`, and `default`)
    * Enforced `type: url` validation on author Website and Mastodon fields and restricted link output (HTML and JSON-LD) to `http://` / `https://` URLs
    * Simplified migration steps in `README.md` (no longer requires saving plugin settings once to populate `authors_list`)

# v1.0.0
## 2026-12-05

1. [](#new)
    * Initial release built natively for Grav 2.0 and PHP 8
    * Centralized multilingual author profiles with automatic bio injection and `allowed_templates` filtering
    * Automatic SEO metadata (`description`, Open Graph, Twitter/X Cards, `article:*` timestamps) without overriding manual page tags
    * Schema.org JSON-LD output (`Article`, `WebSite`, `WebPage`) with `Person`, `Organization`, `mainEntityOfPage`, `datePublished`, and `dateModified`
    * Drop-in YAML migration compatibility with legacy `aura-authors` configurations
