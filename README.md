# Aura Suite Plugin for Grav CMS

**Aura Suite** is an advanced evolution of the original [Aura Authors](https://github.com/matt-j-m/grav-plugin-aura-authors) plugin for **Grav CMS**.

Built natively for **PHP 8** and **Grav 2.0+**, the plugin centralizes author profiles and automatically injects author bio blocks and structured data optimized for search engines.

---

## 🚀 Key Features

* **Backward Compatible**: Full support for legacy *Aura Authors* YAML configurations alongside modern Grav 2.0 / PHP 8 architecture.
* **Centralized Author Management**: Easily configure multilingual author profiles via the Admin panel or direct YAML editing (`user/config/plugins/aura-suite.yaml`).
* **Open Graph & Twitter Cards**: Automatically populates social sharing metadata (`og:*`, `twitter:*`, `article:*`) without overriding manual page tags.
* **Advanced SEO & Schema.org (JSON-LD)**: Toggle JSON-LD output, choose Schema types (`Article`, `BlogPosting`, `NewsArticle`, `WebPage`, `WebSite`) globally or per page, and configure Publisher organization name and logo (`ImageObject`).
* **Dynamic Bio Injection**: Automatically appends customizable author bio templates to page content (with optional template filtering).
* **Grav 2.0 & Admin2 Native**: Dynamically extends standalone page blueprints via `onBlueprintCreated` and resolves author options through an approved static data provider.

---

## 📦 Installation

### Via GPM (Recommended)

Install directly via Grav Package Manager:

```bash
bin/gpm install aura-suite
```

Or search for **Aura Suite** in the Grav Admin panel under **Plugins → Add**.

### Via Git

Navigate to your Grav installation's plugin directory and clone the repository:

```bash
cd user/plugins
git clone https://github.com/oldstonegryzzly/aura-suite.git aura-suite
```

### Manual Installation
Download the ZIP package from the repository.

Extract the contents into `user/plugins/aura-suite`.

Clear the Grav cache:

```bash
bin/grav clear-site-cache
```

## ⚙️ Configuration

Create or edit the configuration file at `user/config/plugins/aura-suite.yaml`:

```yaml
enabled: true
auto_append_author: true
allowed_templates:
  - item
seo:
  enable_json_ld: true
  default_article_type: Article
  publisher_name: ''
  publisher_logo: ''
```

### Theme Integration (JSON-LD)

Add the following snippet inside your theme's `<head>` block (e.g. `templates/partials/base.html.twig`):

```twig
{% if aura_json_ld %}
    <script type="application/ld+json">{{ aura_json_ld|raw }}</script>
{% endif %}
```

## 🔄 Backward Compatibility & Migration

**Aura Suite** is designed to be a drop-in replacement for the original `aura-authors` plugin.

To migrate from **Aura Authors** to **Aura Suite**, simply copy your existing configuration file:

```bash
cp user/config/plugins/aura-authors.yaml user/config/plugins/aura-suite.yaml
```

All existing author profiles, descriptions, and page frontmatter (`aura.author`, `aura.pagetype`, `aura.description`) will work immediately without additional steps.

## TODO

- [x] **Page Template Filtering**: Add configuration options to restrict automatic author bio injection only to specific page templates (e.g., `item`, `blog`), leaving other templates untouched.
- [x] **Advanced SEO & Schema.org Configuration**: Enhance the SEO section in the plugin settings to allow toggling JSON-LD output, selecting custom Schema types (`Article`, `BlogPosting`, `NewsArticle`, `WebSite`), and managing Publisher details (organization name and logo URL).

## 👨‍💻 Credits & Acknowledgments
Original Plugin & Concept: Based on grav-plugin-aura-authors created by Matt Mulhall (@matt-j-m).

Aura Suite Evolution & Maintenance: OldstoneGryzzly (@oldstonegryzzly).

Environment: Developed on Linux (Kubuntu / KDE Plasma) for Grav CMS.

## 📄 License
This project is licensed under the MIT License. See the LICENSE file for details.
