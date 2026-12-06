# Aura Suite Plugin for Grav CMS

**Aura Suite** is an advanced evolution of the original [Aura Authors](https://github.com/matt-j-m/grav-plugin-aura-authors) plugin for **Grav CMS**.

Built natively for **PHP 8** and **Grav 2.0+**, the plugin centralizes author profiles and automatically injects author bio blocks and structured data optimized for search engines.

---

## 🚀 Key Features

* **Backward Compatible**: Full support for legacy *Aura Authors* YAML configurations alongside modern Grav 2.0 / PHP 8 architecture.
* **Centralized Author Management**: Easily configure author profiles via the Admin panel or direct YAML editing (`user/config/plugins/aura-suite.yaml`).
* **Open Graph & Twitter Cards**: Automatically populates social sharing metadata (`og:*`, `twitter:*`, `article:*`) without overriding manual page tags.
* **Structured Data (SEO / JSON-LD)**: Automatically generates Schema.org markup (`Article` / `WebSite` / `WebPage`) ready for search engines.
* **Dynamic Bio Injection**: Automatically appends customizable author bio templates to page content (with optional template filtering).
* **Grav 2.0 & Flex Objects Native**: Utilizes `config-options@` binding for maximum responsiveness in the Admin panel.

---

## 📦 Installation

### Via Git (Recommended)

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

To migrate from **Aura Authors** to **Aura Suite**, you simply need to copy your existing configuration file:

```bash
cp user/config/plugins/aura-authors.yaml user/config/plugins/aura-suite.yaml
```
* **Important Step:** Log in to the Grav Admin panel, open the Aura Suite plugin settings, and click Save at least once.

Note: Saving the configuration triggers the automatic generation of `authors_list` (required for dropdown selection in page blueprints). After this single save, all existing profiles, descriptions, and custom fields will be fully functional across your site.

## TODO

- [x] **Page Template Filtering**: Add configuration options to restrict automatic author bio injection only to specific page templates (e.g., `item`, `blog`), leaving other templates untouched.
- [ ] **Advanced SEO & Schema.org Configuration**: Enhance the SEO section in the plugin settings to allow toggling JSON-LD output, selecting custom Schema types (`Article`, `BlogPosting`, `NewsArticle`, `WebSite`), and managing Publisher details (organization name and logo URL).
- [ ] **Expanded Social Media Support**: Add support for additional social platforms and networks in author profiles (e.g., Facebook, Bluesky, LinkedIn, GitHub, YouTube, Threads), with the option to define custom social links.
- [ ] **Social & Profile Icons**: Implement icon rendering for author social links, supporting lightweight inline SVG icons alongside optional Font Awesome (or custom icon set) integration.

## 👨‍💻 Credits & Acknowledgments
Original Plugin & Concept: Based on grav-plugin-aura-authors created by Matt J M (@matt-j-m).

Aura Suite Evolution & Maintenance: OldstoneGryzzly (@oldstonegryzzly).

Environment: Developed on Linux (Kubuntu / KDE Plasma) for Grav CMS.

## 📄 License
This project is licensed under the MIT License. See the LICENSE file for details.
