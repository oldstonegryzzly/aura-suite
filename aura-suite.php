<?php
namespace Grav\Plugin;

use Grav\Common\Data;
use Grav\Common\Data\Blueprint;
use Grav\Common\Grav;
use Grav\Common\Plugin;
use RocketTheme\Toolbox\Event\Event;

class AuraSuitePlugin extends Plugin
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized' => ['onPluginsInitialized', 0],
            'onBlueprintCreated'   => ['onBlueprintCreated', 0],
        ];
    }

    public function onPluginsInitialized(): void
    {
        if (method_exists(Blueprint::class, 'addAllowedDynamicCallable')) {
            Blueprint::addAllowedDynamicCallable(self::class . '::authorOptions');
        }

        if ($this->isAdmin()) {
            return;
        }

        $this->enable([
            'onTwigSiteVariables'    => ['onTwigSiteVariables', 0],
            'onTwigTemplatePaths'    => ['onTwigTemplatePaths', 0],
            'onPageContentProcessed' => ['onPageContentProcessed', 0],
        ]);
    }

    /**
     * Static data provider for the page Author dropdown (works in both Classic Admin and Admin2).
     *
     * @return array<string, string>
     */
    public static function authorOptions(): array
    {
        $authors = Grav::instance()['config']->get('plugins.aura-suite.authors', []);
        $options = [];

        if (is_iterable($authors)) {
            foreach ($authors as $author) {
                $authorArr = (array) $author;
                if (!empty($authorArr['label'])) {
                    $key = (string) $authorArr['label'];
                    $val = (string) ($authorArr['name'] ?? $authorArr['label']);
                    $options[$key] = $val;
                }
            }
        }

        asort($options);

        $grav = Grav::instance();
        $placeholder = isset($grav['language'])
            ? $grav['language']->translate('PLUGIN_AURA.SELECT_AUTHOR')
            : '-- Select Author --';

        if (!is_string($placeholder) || $placeholder === '' || $placeholder === 'PLUGIN_AURA.SELECT_AUTHOR') {
            $placeholder = '-- Select Author --';
        }

        return ['' => $placeholder] + $options;
    }

    /**
     * Dynamically injects the Aura tab into all standalone page blueprints (default, item, blog, etc.).
     */
    public function onBlueprintCreated(Event $event): void
    {
        static $inEvent = false;

        /** @var Blueprint $blueprint */
        $blueprint = $event['blueprint'];
        $type = (string) ($event['type'] ?? '');

        if ($inEvent || !$blueprint->get('form/fields/tabs', null, '/')) {
            return;
        }

        if (str_starts_with($type, 'modular/')) {
            return;
        }

        if (isset($this->grav['pages']) && method_exists($this->grav['pages'], 'modularTypes')) {
            $modularTypes = array_keys((array) $this->grav['pages']->modularTypes());
            if (in_array($type, $modularTypes, true)) {
                return;
            }
        }

        $isPageBlueprint = (bool) (
            $blueprint->get('form/fields/tabs/fields/content/fields/header.title', null, '/')
            || $blueprint->get('form/fields/tabs/fields/options/fields/publishing', null, '/')
        );

        if ($isPageBlueprint) {
            $inEvent = true;
            $blueprints = new Data\Blueprints(__DIR__ . '/blueprints/');
            $extends = $blueprints->get('aura-tab');
            $blueprint->extend($extends, true);
            $inEvent = false;
        }
    }

    public function onTwigSiteVariables(): void
    {
        $twig = $this->grav['twig'];
        $page = $this->grav['page'] ?? null;
        $lang = $this->resolveLanguage($page);
        $authors = $this->config->get('plugins.aura-suite.authors', []);

        $authorsMapped = [];
        foreach ($authors as $auth) {
            $authArr = $this->localizeAuthor((array) $auth, $lang);
            if (isset($authArr['label'])) {
                $authorsMapped[$authArr['label']] = $authArr;
            }
        }
        $twig->twig_vars['authors'] = $authorsMapped;

        if (!$page) {
            return;
        }

        $header = (array) $page->header();
        $aura = (array) ($header['aura'] ?? []);
        $headerMeta = (array) ($header['metadata'] ?? []);
        $authorKey = $aura['author'] ?? null;

        if (is_array($authorKey)) {
            $authorKey = reset($authorKey) ?: null;
        }

        $authorData = ($authorKey !== null) ? ($authorsMapped[$authorKey] ?? null) : null;

        // 1. Risolve la descrizione SEO in ordine di priorità:
        //    aura.description -> metadata.description della pagina -> summary dell'articolo (max 160 caratteri)
        $description = '';
        if (!empty($aura['description'])) {
            $description = $this->cleanPlainText((string) $aura['description']);
        } elseif (!empty($headerMeta['description'])) {
            $description = $this->cleanPlainText((string) $headerMeta['description']);
        } elseif (!$page->home()) {
            $summary = $this->cleanPlainText((string) $page->summary(160), 160);
            if ($summary !== '') {
                $description = $summary;
            }
        }

        // 2. Risolve URL canonico, tipo Schema e prima immagine della pagina
        $pageUrl = $page->url(true, true);
        $pageTitle = $this->cleanPlainText((string) $page->title());
        $siteTitle = $this->cleanPlainText((string) $this->config->get('site.title', ''));

        $allowedArticleTypes = ['Article', 'BlogPosting', 'NewsArticle'];
        $defaultArticleType = (string) $this->config->get('plugins.aura-suite.seo.default_article_type', 'Article');
        if (!in_array($defaultArticleType, $allowedArticleTypes, true)) {
            $defaultArticleType = 'Article';
        }

        $schemaMap = [
            'article'     => 'Article',
            'blogposting' => 'BlogPosting',
            'newsarticle' => 'NewsArticle',
            'webpage'     => 'WebPage',
            'website'     => 'WebSite',
        ];
        $explicitType = strtolower(trim((string) ($aura['pagetype'] ?? '')));

        if ($explicitType !== '' && isset($schemaMap[$explicitType])) {
            $schemaType = $schemaMap[$explicitType];
        } elseif ($page->template() === 'item') {
            $schemaType = $defaultArticleType;
        } else {
            $schemaType = $page->home() ? 'WebSite' : 'WebPage';
        }

        $isArticle = in_array($schemaType, $allowedArticleTypes, true);
        $imageInfo = $this->resolvePrimaryImage($page);
        $imageUrl = $imageInfo['url'] ?? null;

        // 3. Aggiorna i metadati HTML (<meta name="description">, OpenGraph, Twitter/X)
        $meta = $page->metadata();

        if ($description !== '') {
            $meta['description'] = [
                'name'    => 'description',
                'content' => $this->escapeMeta($description),
            ];
        }

        $ogLocaleMap = [
            'it' => 'it_IT',
            'en' => 'en_US',
            'fr' => 'fr_FR',
            'de' => 'de_DE',
            'es' => 'es_ES',
        ];

        $socialMeta = [
            'og:title'       => ['property' => 'og:title', 'content' => $this->escapeMeta($pageTitle)],
            'og:type'        => ['property' => 'og:type', 'content' => $isArticle ? 'article' : 'website'],
            'og:url'         => ['property' => 'og:url', 'content' => $this->escapeMeta($pageUrl)],
            'twitter:card'   => ['name' => 'twitter:card', 'content' => $imageUrl ? 'summary_large_image' : 'summary'],
            'twitter:title'  => ['name' => 'twitter:title', 'content' => $this->escapeMeta($pageTitle)],
        ];

        if ($siteTitle !== '') {
            $socialMeta['og:site_name'] = ['property' => 'og:site_name', 'content' => $this->escapeMeta($siteTitle)];
        }
        if ($lang && isset($ogLocaleMap[$lang])) {
            $socialMeta['og:locale'] = ['property' => 'og:locale', 'content' => $ogLocaleMap[$lang]];
        }
        if ($description !== '') {
            $socialMeta['og:description'] = ['property' => 'og:description', 'content' => $this->escapeMeta($description)];
            $socialMeta['twitter:description'] = ['name' => 'twitter:description', 'content' => $this->escapeMeta($description)];
        }
        if ($imageUrl) {
            $socialMeta['og:image'] = ['property' => 'og:image', 'content' => $this->escapeMeta($imageUrl)];
            $socialMeta['twitter:image'] = ['name' => 'twitter:image', 'content' => $this->escapeMeta($imageUrl)];
            if (!empty($imageInfo['width']) && !empty($imageInfo['height'])) {
                $socialMeta['og:image:width'] = ['property' => 'og:image:width', 'content' => (string) $imageInfo['width']];
                $socialMeta['og:image:height'] = ['property' => 'og:image:height', 'content' => (string) $imageInfo['height']];
            }
        }
        if ($isArticle && $page->date()) {
            $socialMeta['article:published_time'] = ['property' => 'article:published_time', 'content' => date('c', $page->date())];
        }
        if ($isArticle && $page->modified()) {
            $socialMeta['article:modified_time'] = ['property' => 'article:modified_time', 'content' => date('c', $page->modified())];
        }
        if ($authorData && !empty($authorData['person-twitter-user'])) {
            $handle = '@' . ltrim((string) $authorData['person-twitter-user'], '@');
            $socialMeta['twitter:creator'] = ['name' => 'twitter:creator', 'content' => $this->escapeMeta($handle)];
        }

        // Aggiunge solo i tag social non già impostati manualmente sulla pagina
        foreach ($socialMeta as $key => $entry) {
            if (!isset($meta[$key])) {
                $meta[$key] = $entry;
            }
        }

        $page->metadata($meta);

        // 4. Costruisce il JSON-LD Schema.org (se abilitato nelle impostazioni SEO)
        $enableJsonLd = (bool) $this->config->get('plugins.aura-suite.seo.enable_json_ld', true);
        if ($enableJsonLd && (!empty($aura) || $isArticle || $page->home())) {
            $siteUrl = rtrim($this->grav['uri']->rootUrl(true), '/');

            $publisherName = $this->cleanPlainText((string) $this->config->get('plugins.aura-suite.seo.publisher_name', ''));
            if ($publisherName === '') {
                $publisherName = $siteTitle;
            }
            $publisherLogo = $this->sanitizeHttpUrl($this->config->get('plugins.aura-suite.seo.publisher_logo', null));

            $publisher = null;
            if ($isArticle && $publisherName !== '') {
                $publisher = [
                    '@type' => 'Organization',
                    'name'  => $publisherName,
                    'url'   => $siteUrl,
                ];
                if ($publisherLogo !== null) {
                    $publisher['logo'] = [
                        '@type' => 'ImageObject',
                        'url'   => $publisherLogo,
                    ];
                }
            }

            $jsonLd = array_filter([
                '@context'         => 'https://schema.org',
                '@type'            => $schemaType,
                'headline'         => $isArticle ? $pageTitle : null,
                'name'             => !$isArticle ? $pageTitle : null,
                'description'      => $description !== '' ? $description : null,
                'url'              => $pageUrl,
                'mainEntityOfPage' => $isArticle ? ['@type' => 'WebPage', '@id' => $pageUrl] : null,
                'inLanguage'       => $lang,
                'image'            => $imageUrl,
                'datePublished'    => ($isArticle && $page->date()) ? date('c', $page->date()) : null,
                'dateModified'     => ($isArticle && $page->modified()) ? date('c', $page->modified()) : null,
                'publisher'        => $publisher,
            ], static fn($v) => $v !== null && $v !== '');

            if ($authorData) {
                $sameAs = [];
                foreach (['person-mastodon-url', 'person-instagram-url', 'person-facebook-url', 'person-threads-url'] as $socialField) {
                    $socialUrl = $this->sanitizeHttpUrl($authorData[$socialField] ?? null);
                    if ($socialUrl !== null) {
                        $sameAs[] = $socialUrl;
                    }
                }
                if (!empty($authorData['person-twitter-user'])) {
                    $sameAs[] = 'https://x.com/' . rawurlencode(ltrim(trim((string) $authorData['person-twitter-user']), '@'));
                }

                $jsonLd['author'] = array_filter([
                    '@type'       => 'Person',
                    'name'        => $authorData['name'] ?? $authorKey,
                    'description' => !empty($authorData['description']) ? $this->cleanPlainText((string) $authorData['description']) : null,
                    'url'         => $this->sanitizeHttpUrl($authorData['person-website-url'] ?? null),
                    'image'       => $this->resolveAuthorImageUrl($authorData),
                    'sameAs'      => !empty($sameAs) ? $sameAs : null,
                ], static fn($v) => $v !== null && $v !== '');
            }

            $twig->twig_vars['aura_json_ld'] = json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        }
    }

    public function onTwigTemplatePaths(): void
    {
        $this->grav['twig']->twig_paths[] = __DIR__ . '/templates';
    }

    public function onPageContentProcessed(Event $event): void
    {
        /** @var \Grav\Common\Page\Page $page */
        $page = $event['page'];

        if ($this->isAdmin() || $page->isModule()) {
            return;
        }

        $allowedTemplates = $this->config->get('plugins.aura-suite.allowed_templates', []);
        if (is_string($allowedTemplates)) {
            $allowedTemplates = array_filter(array_map('trim', explode(',', $allowedTemplates)));
        }
        if (is_array($allowedTemplates) && !empty($allowedTemplates) && !in_array($page->template(), $allowedTemplates, true)) {
            return;
        }

        if ($this->config->get('plugins.aura-suite.auto_append_author', true)) {
            $header = (array) $page->header();
            $aura = (array) ($header['aura'] ?? []);
            $authorKey = $aura['author'] ?? null;

            if (is_array($authorKey)) {
                $authorKey = reset($authorKey) ?: null;
            }

            if ($authorKey && is_string($authorKey)) {
                $authors = $this->config->get('plugins.aura-suite.authors', []);
                $authorData = null;

                foreach ($authors as $a) {
                    $aArr = (array) $a;
                    if (($aArr['label'] ?? '') === $authorKey) {
                        $authorData = $this->localizeAuthor($aArr, $this->resolveLanguage($page));
                        break;
                    }
                }

                if ($authorData) {
                    $authorHtml = $this->grav['twig']->processTemplate('partials/author-bio.html.twig', [
                        'author'             => $authorData,
                        'social_icons'       => $this->resolveSocialIcons(),
                        'social_icon_size'   => max(16, min(64, (int) $this->config->get('plugins.aura-suite.social_icons.icon_size', 28))),
                    ]);

                    $rawContent = $page->getRawContent();
                    if (!str_contains($rawContent, 'aura-author-bio')) {
                        $page->setRawContent($rawContent . "\n\n" . $authorHtml);
                    }
                }
            }
        }
    }

    private function resolveLanguage($page = null): ?string
    {
        $lang = null;

        if ($page && method_exists($page, 'language')) {
            $lang = $page->language();
        }

        if (!$lang && isset($this->grav['language'])) {
            $lang = $this->grav['language']->getActive();
        }

        if (!$lang) {
            $lang = $this->config->get('system.languages.default_lang');
        }

        return $lang ? strtolower(trim((string) $lang)) : null;
    }

    private function localizeAuthor(array $author, ?string $lang): array
    {
        if ($lang && !empty($author['descriptions']) && is_iterable($author['descriptions'])) {
            foreach ($author['descriptions'] as $translation) {
                $t = (array) $translation;
                $tLang = strtolower(trim((string) ($t['lang'] ?? '')));
                $tText = trim((string) ($t['text'] ?? ''));

                if ($tLang === $lang && $tText !== '') {
                    $author['description'] = $tText;
                    break;
                }
            }
        }

        return $author;
    }

    private function resolvePrimaryImage($page): array
    {
        $images = $page->media()->images();
        if (empty($images)) {
            return [];
        }

        $first = reset($images);
        if (!$first) {
            return [];
        }

        $relUrl = (string) $first->url();
        if ($relUrl === '') {
            return [];
        }

        $width = method_exists($first, 'get') ? (int) ($first->get('width') ?? 0) : 0;
        $height = method_exists($first, 'get') ? (int) ($first->get('height') ?? 0) : 0;

        return [
            'url'    => $this->toAbsoluteUrl($relUrl),
            'width'  => $width > 0 ? $width : null,
            'height' => $height > 0 ? $height : null,
        ];
    }

    private function resolveAuthorImageUrl(array $author): ?string
    {
        $imgPath = $this->extractFilePath($author['image'] ?? null);

        return $imgPath !== null ? $this->toAbsoluteUrl($imgPath) : null;
    }

    /**
     * Resolves configured SVG icon paths for social links.
     *
     * @return array<string, string>
     */
    private function resolveSocialIcons(): array
    {
        $raw = (array) $this->config->get('plugins.aura-suite.social_icons', []);
        $icons = [];

        foreach (['website', 'email', 'mastodon', 'twitter', 'instagram', 'facebook', 'threads'] as $key) {
            $path = $this->extractFilePath($raw[$key] ?? null);
            if ($path !== null && str_ends_with(strtolower($path), '.svg')) {
                $icons[$key] = $path;
            }
        }

        return $icons;
    }

    private function extractFilePath($field): ?string
    {
        if (empty($field)) {
            return null;
        }

        $path = is_array($field) ? (string) array_key_first($field) : (string) $field;
        $path = trim($path);

        return $path !== '' ? $path : null;
    }

    private function toAbsoluteUrl(string $relUrl): string
    {
        if (str_starts_with($relUrl, 'http://') || str_starts_with($relUrl, 'https://')) {
            return $relUrl;
        }

        $rootPath = trim((string) $this->grav['uri']->rootUrl(false), '/');
        $cleanRel = ltrim($relUrl, '/');
        if ($rootPath !== '' && ($cleanRel === $rootPath || str_starts_with($cleanRel, $rootPath . '/'))) {
            $cleanRel = ltrim(substr($cleanRel, strlen($rootPath)), '/');
        }

        $segments = explode('/', $cleanRel);
        $encodedPath = implode('/', array_map(
            static fn(string $seg): string => rawurlencode(rawurldecode($seg)),
            $segments
        ));

        return rtrim($this->grav['uri']->rootUrl(true), '/') . '/' . $encodedPath;
    }

    private function sanitizeHttpUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    private function cleanPlainText(string $text, int $maxLength = 0): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if ($maxLength > 0 && mb_strlen($text, 'UTF-8') > $maxLength) {
            $text = rtrim(mb_substr($text, 0, $maxLength - 1, 'UTF-8')) . '…';
        }

        return $text;
    }

    private function escapeMeta(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
