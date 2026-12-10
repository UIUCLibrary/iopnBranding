<?php

/**
 * @file IopnBrandingPlugin.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class IopnBrandingPlugin
 *
 * @brief Site-wide University of Illinois / IOPN branding for OJS 3.5 and OMP 3.5.
 *
 * Replaces the local patches previously carried in OJS/OMP core, pkp-lib and
 * the themes. Nothing in this plugin overrides a theme or core template:
 *
 *  - The university header and footer are rendered from this plugin's own
 *    templates and inserted into complete frontend pages by a Smarty output
 *    filter (right after <body> and right before </body>).
 *  - Stylesheets, scripts and favicons are registered with the
 *    TemplateManager for the "frontend" context only.
 *  - The optional .edu-only self-registration rule is enforced through the
 *    "registrationform::validate" hook.
 */

namespace APP\plugins\generic\iopnBranding;

use APP\core\Application;
use APP\notification\NotificationManager;
use APP\plugins\generic\iopnBranding\classes\BrandingInjector;
use APP\plugins\generic\iopnBranding\classes\CampusFooter;
use APP\plugins\generic\iopnBranding\classes\LinkListParser;
use APP\plugins\generic\iopnBranding\classes\RegistrationEmailPolicy;
use APP\template\TemplateManager;
use PKP\core\JSONMessage;
use PKP\core\PKPPageRouter;
use PKP\core\PKPRequest;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\AjaxModal;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\security\Validation;
use PKP\user\form\RegistrationForm;
use ReflectionClass;

class IopnBrandingPlugin extends GenericPlugin
{
    public const MODE_TOOLKIT = 'toolkit';
    public const MODE_STATIC = 'static';
    public const MODE_NONE = 'none';

    /**
     * The "no journal or press" context id for a site-level plugin setting.
     *
     * 3.5 renamed this to Application::SITE_CONTEXT_ID (null) from 3.4's
     * CONTEXT_SITE (0). Referring to the 3.5 name on 3.4 is a fatal
     * "undefined constant" that breaks every page, so resolve it by version.
     */
    public static function siteContextId(): ?int
    {
        // reflection is required: defined() does not report class constants.
        return (new ReflectionClass(Application::class))->hasConstant('SITE_CONTEXT_ID')
            ? constant(Application::class . '::SITE_CONTEXT_ID')
            : constant(Application::class . '::CONTEXT_SITE');
    }

    public const FAVICON_ILLINOIS = 'illinois';
    public const FAVICON_IOPN = 'iopn';
    public const FAVICON_APP = 'app';

    /** Brand CDN stylesheet: --il-* custom properties and brand fonts only. */
    public const BRAND_STYLESHEET_URL = 'https://cdn.brand.illinois.edu/illinois.css';

    public const BRAND_FAVICON_LINKS = '<link rel="icon" href="https://cdn.brand.illinois.edu/icons/favicon.ico" sizes="32x32">'
        . '<link rel="icon" href="https://cdn.brand.illinois.edu/icons/icon.svg" type="image/svg+xml">'
        . '<link rel="apple-touch-icon" href="https://cdn.brand.illinois.edu/icons/touch-icon.png">';

    /**
     * Individual Web Toolkit components. The global toolkit.css / ilw-global.css
     * are deliberately not loaded: they restyle bare elements (body, a, h1...)
     * and would change OJS/OMP's own pages.
     */
    public const TOOLKIT_BASE_URL = 'https://cdn.toolkit.illinois.edu';
    public const TOOLKIT_MAJOR_VERSION = '1';
    public const TOOLKIT_COMPONENTS = ['ilw-header', 'ilw-footer'];

    /** utm_source sent with links back to illinois.edu, as the Toolkit components do. */
    public const UTM_SOURCE = 'IOPN';

    public const CONTACT_LIBRARY = 'library';
    public const CONTACT_CUSTOM = 'custom';
    public const CONTACT_SOURCES = [self::CONTACT_LIBRARY, self::CONTACT_CUSTOM];

    /** The Library's own footer details, matching library.illinois.edu. */
    public const LIBRARY_ADDRESS = "1408 W. Gregory Dr.\nUrbana, IL 61801";
    public const LIBRARY_PHONE = '217-333-2290';
    public const LIBRARY_SITE_NAME = 'Main Library Information';
    public const LIBRARY_SITE_URL = 'https://www.library.illinois.edu/';

    /** The Library's own social accounts, as library.illinois.edu lists them. */
    public const LIBRARY_SOCIAL_LINKS = <<<'LINKS'
Facebook | https://www.facebook.com/uillinoislibrary
Instagram | https://www.instagram.com/uillinoislibrary/
TikTok | https://www.tiktok.com/@uillinoislibrary
Reddit | https://www.reddit.com/user/UIllinoisLibrary
LINKS;

    /** Full-window file viewers that must not be wrapped in the university header/footer. */
    public const EXCLUDED_TEMPLATE_PATTERN = '/-(?:pdfJsViewer|htmlArticleGalley|htmlMonographFile):display\.tpl$/i';

    /** Selector that hides the "About this Publishing System" logo in every bundled theme's footer. */
    public const HIDE_PKP_LOGO_CSS = 'div:has(> a[href*="aboutThisPublishingSystem"] > img){display:none !important}';

    public const DEFAULT_FOOTER_LINKS = <<<'LINKS'
        # About
        About IOPN | https://iopn.library.illinois.edu/iopn-mission/
        Advisory Board | https://iopn.library.illinois.edu/advisory-board/
        Policies | https://iopn.library.illinois.edu/policies/
        IOPN News | https://iopn.library.illinois.edu/news/
        Contact | https://iopn.library.illinois.edu/contact/
        Accessibility | https://iopn.library.illinois.edu/policies/#accessibility
        # Publishing Without Walls
        About PWW | https://iopn.library.illinois.edu/publishing-without-walls/
        PWW Catalog | https://iopn.library.illinois.edu/books/pww/catalog
        AFRO-PWW Project | https://pww.afro.illinois.edu
        # Windsor & Downs
        About Windsor and Downs | https://iopn.library.illinois.edu/windsor-downs-press/
        Windsor and Downs Catalog | https://iopn.library.illinois.edu/books/windsor-downs/catalog
        # IOPN Journals
        About IOPN Journals | https://iopn.library.illinois.edu/iopn-journals/
        IOPN Journals Catalog | https://iopn.library.illinois.edu/journals/
        LINKS;

    /** Settings whose blank values mean "use the default". */
    public const BLANK_FALLBACK_SETTINGS = ['contactSource', 'contactAddress', 'contactPhone', 'socialLinks'];

    public const DEFAULT_SETTINGS = [
        'brandMode' => self::MODE_TOOLKIT,
        // Bootstrap 3 sets html { font-size: 10px }, which shrinks the Toolkit components' rem-based text.
        'staticThemes' => 'bootstrap3',
        'siteName' => 'Illinois Open Publishing Network',
        'siteUrl' => 'https://iopn.library.illinois.edu/',
        'showSiteMark' => true,
        'primaryUnitName' => 'University Library',
        'primaryUnitUrl' => 'https://www.library.illinois.edu/',
        'footerLinks' => self::DEFAULT_FOOTER_LINKS,
        'contactSource' => self::CONTACT_LIBRARY,
        'contactAddress' => self::LIBRARY_ADDRESS,
        'contactEmail' => '',
        'contactPhone' => self::LIBRARY_PHONE,
        'socialLinks' => self::LIBRARY_SOCIAL_LINKS,
        'cookieConsent' => true,
        'hidePkpBrandLogo' => true,
        'favicon' => self::FAVICON_ILLINOIS,
        'restrictRegistrationToEdu' => true,
    ];

    private const SKIP_TARGET_ID = 'iopn-brand-skip-target';

    private bool $isBackendPage = false;
    private bool $outputFilterRegistered = false;
    private bool $injected = false;
    private ?string $pendingHeader = null;
    private ?string $pendingFooter = null;

    /**
     * @copydoc Plugin::register()
     *
     * @param null|mixed $mainContextId
     */
    public function register($category, $path, $mainContextId = null): bool
    {
        $success = parent::register($category, $path, $mainContextId);
        if (!$success || Application::isUnderMaintenance()) {
            return $success;
        }

        // Site plugin: enabled state lives at the site level regardless of $mainContextId.
        if ($this->getEnabled()) {
            Hook::add('TemplateManager::setupBackendPage', $this->markBackendPage(...));
            Hook::add('TemplateManager::display', $this->handleTemplateDisplay(...));
            Hook::add('registrationform::validate', $this->validateRegistration(...));
        }

        return $success;
    }

    /**
     * @copydoc Plugin::isSitePlugin()
     */
    public function isSitePlugin(): bool
    {
        return true;
    }

    /**
     * @copydoc Plugin::getDisplayName()
     */
    public function getDisplayName(): string
    {
        return __('plugins.generic.iopnBranding.displayName');
    }

    /**
     * @copydoc Plugin::getDescription()
     */
    public function getDescription(): string
    {
        return __('plugins.generic.iopnBranding.description');
    }

    /**
     * Get a site-level plugin setting, falling back to the plugin default.
     */
    public function getBrandSetting(string $name): mixed
    {
        $value = $this->getSetting(self::siteContextId(), $name);

        // Blank contact fields fall back to the defaults, so sites that saved the
        // settings form before the Library defaults existed still get them.
        if (in_array($name, self::BLANK_FALLBACK_SETTINGS, true) && $value === '') {
            $value = null;
        }

        return $value ?? (self::DEFAULT_SETTINGS[$name] ?? null);
    }

    /**
     * Backend (editorial/admin) pages are never touched.
     */
    public function markBackendPage(string $hookName): bool
    {
        $this->isBackendPage = true;
        return Hook::CONTINUE;
    }

    /**
     * Register frontend assets and pre-render the header and footer for the page being displayed.
     *
     * The header and footer are carried on $output (a by-reference argument of
     * the TemplateManager::display hook) and emitted here. The output filter is
     * registered for the page being displayed; the final chunk of the rendered
     * document carries the branding.
     */
    public function handleTemplateDisplay(string $hookName, array $args): bool
    {
        /** @var TemplateManager $templateMgr */
        $templateMgr = $args[0];
        $template = $args[1];
        $request = Application::get()->getRequest();

        $this->pendingHeader = $this->pendingFooter = null;
        $this->injected = false;

        if (
            $this->isBackendPage
            || !($request->getRouter() instanceof PKPPageRouter)
            || !is_string($template)
            || preg_match(self::EXCLUDED_TEMPLATE_PATTERN, $template)
        ) {
            return Hook::CONTINUE;
        }

        $mode = $this->getMode($request);

        if ($mode === self::MODE_NONE) {
            $this->registerAssets($templateMgr, $request, $mode);
            return Hook::CONTINUE;
        }

        $templateMgr->assign('iopnBranding', $this->getTemplateData($mode));
        $header = $templateMgr->fetch($this->getTemplateResource('header.tpl'));
        $footer = $templateMgr->fetch($this->getTemplateResource('footer.tpl'));

        if ($header === '' || $footer === '') {
            $this->registerAssets($templateMgr, $request, $mode);
            return Hook::CONTINUE;
        }

        $this->registerAssets($templateMgr, $request, $mode);
        $this->pendingHeader = $header;
        $this->pendingFooter = $footer;

        if (!$this->outputFilterRegistered) {
            $templateMgr->registerFilter('output', [$this, 'injectBranding'], 'iopnBrandingInjectBranding');
            $this->outputFilterRegistered = true;
        }

        return Hook::CONTINUE;
    }

    /**
     * Smarty output filter. Only the document chunk that printed this plugin's
     * frontend stylesheet is modified, and only once per request.
     *
     * @param mixed $smartyTemplate
     */
    public function injectBranding(string $output, $smartyTemplate = null): string
    {
        if ($this->injected || $this->pendingHeader === null) {
            return $output;
        }

        $result = BrandingInjector::inject(
            $output,
            $this->pendingHeader,
            (string) $this->pendingFooter,
            $this->getPluginPath() . '/css/iopnBranding.css'
        );

        if ($result !== $output) {
            $this->injected = true;
        }

        return $result;
    }

    /**
     * Enforce the optional .edu-only rule on self-registration.
     */
    public function validateRegistration(string $hookName, array $args): bool
    {
        $form = $args[0];
        if (!($form instanceof RegistrationForm) || !$this->getBrandSetting('restrictRegistrationToEdu')) {
            return Hook::CONTINUE;
        }

        // Leave empty/malformed addresses to the core validators so users see the most specific message.
        $email = trim((string) $form->getData('email'));
        if ($email === '' || array_key_exists('email', $form->getErrorsArray())) {
            return Hook::CONTINUE;
        }

        if (!RegistrationEmailPolicy::isEduEmail($email)) {
            $form->addError('email', __('plugins.generic.iopnBranding.registration.eduEmailRequired'));
            $form->addErrorField('email');
        }

        return Hook::CONTINUE;
    }

    /**
     * @copydoc Plugin::getActions()
     */
    public function getActions($request, $actionArgs): array
    {
        $actions = parent::getActions($request, $actionArgs);
        if (!$this->getEnabled() || !Validation::isSiteAdmin()) {
            return $actions;
        }

        $router = $request->getRouter();
        $url = $router->url($request, null, null, 'manage', null, ['verb' => 'settings', 'plugin' => $this->getName(), 'category' => 'generic']);
        array_unshift($actions, new LinkAction('settings', new AjaxModal($url, $this->getDisplayName()), __('manager.plugins.settings')));
        return $actions;
    }

    /**
     * @copydoc Plugin::manage()
     */
    public function manage($args, $request): JSONMessage
    {
        if ($request->getUserVar('verb') !== 'settings') {
            return parent::manage($args, $request);
        }
        if (!Validation::isSiteAdmin()) {
            return new JSONMessage(false);
        }

        $form = new IopnBrandingSettingsForm($this);
        if (!$request->getUserVar('save')) {
            $form->initData();
            return new JSONMessage(true, $form->fetch($request));
        }

        $form->readInputData();
        if (!$form->validate()) {
            return new JSONMessage(true, $form->fetch($request));
        }

        $form->execute();
        $notificationManager = new NotificationManager();
        $notificationManager->createTrivialNotification($request->getUser()->getId());
        return new JSONMessage(true);
    }

    /**
     * The configured rendering, except that Toolkit rendering falls back to the
     * hand-coded markup for themes listed in the "staticThemes" setting.
     */
    private function getMode(PKPRequest $request): string
    {
        $mode = $this->getBrandSetting('brandMode');
        if (!in_array($mode, [self::MODE_TOOLKIT, self::MODE_STATIC, self::MODE_NONE], true)) {
            $mode = self::MODE_TOOLKIT;
        }

        if ($mode === self::MODE_TOOLKIT) {
            $contextOrSite = $request->getContext() ?? $request->getSite();
            $activeTheme = (string) $contextOrSite?->getData('themePluginPath');
            if ($activeTheme !== '' && in_array($activeTheme, self::parseThemeList((string) $this->getBrandSetting('staticThemes')), true)) {
                return self::MODE_STATIC;
            }
        }

        return $mode;
    }

    /**
     * @return string[] Theme directory names from a comma/space separated list.
     */
    public static function parseThemeList(string $value): array
    {
        return array_values(array_filter(preg_split('/[\s,]+/', $value) ?: [], fn ($theme) => $theme !== ''));
    }

    /**
     * Everything is registered for the "frontend" context only, so backend
     * pages ({load_stylesheet context="backend"}) never receive it.
     */
    private function registerAssets(TemplateManager $templateMgr, PKPRequest $request, string $mode): void
    {
        $pluginUrl = $request->getBaseUrl() . '/' . $this->getPluginPath();

        if ($mode !== self::MODE_NONE) {
            $templateMgr->addStyleSheet('iopnBrandingIllinois', self::BRAND_STYLESHEET_URL, ['contexts' => 'frontend']);

            if ($mode === self::MODE_TOOLKIT) {
                foreach (self::TOOLKIT_COMPONENTS as $component) {
                    $base = self::TOOLKIT_BASE_URL . "/{$component}/" . self::TOOLKIT_MAJOR_VERSION . "/{$component}";
                    $templateMgr->addStyleSheet("iopnBranding-{$component}", "{$base}.css", ['contexts' => 'frontend']);
                    $templateMgr->addHeader(
                        "iopnBranding-{$component}-script",
                        '<script type="module" async src="' . htmlspecialchars("{$base}.js") . '"></script>',
                        ['contexts' => 'frontend']
                    );
                }
                // Without JavaScript the components never upgrade; show the hand-coded markup instead.
                $templateMgr->addHeader(
                    'iopnBrandingNoscript',
                    '<noscript><style>.iopn-brand ilw-header,.iopn-brand ilw-footer{display:none !important}</style></noscript>',
                    ['contexts' => 'frontend']
                );
            }

            $templateMgr->addStyleSheet('iopnBranding', "{$pluginUrl}/css/iopnBranding.css", [
                'contexts' => 'frontend',
                'priority' => TemplateManager::STYLE_SEQUENCE_LATE,
            ]);
            $templateMgr->addJavaScript('iopnBranding', "{$pluginUrl}/js/iopnBranding.js", ['contexts' => 'frontend']);
        }

        if ($this->getBrandSetting('hidePkpBrandLogo')) {
            $templateMgr->addStyleSheet('iopnBrandingHidePkpLogo', self::HIDE_PKP_LOGO_CSS, [
                'contexts' => 'frontend',
                'inline' => true,
                'priority' => TemplateManager::STYLE_SEQUENCE_LATE,
            ]);
        }

        // A favicon uploaded by a journal/press manager takes precedence, as it did on production.
        $favicon = $this->getBrandSetting('favicon');
        $context = $request->getContext();
        if ($favicon !== self::FAVICON_APP && !($context && $context->getLocalizedFavicon())) {
            $links = $favicon === self::FAVICON_IOPN
                ? '<link rel="icon" type="image/png" sizes="32x32" href="' . htmlspecialchars("{$pluginUrl}/images/iopn-favicon-32x32.png") . '">'
                    . '<link rel="apple-touch-icon" href="' . htmlspecialchars("{$pluginUrl}/images/iopn-favicon-32x32.png") . '">'
                : self::BRAND_FAVICON_LINKS;
            $templateMgr->addHeader('iopnBrandingFavicon', $links, ['contexts' => 'frontend']);
        }
    }

    private function getTemplateData(string $mode): array
    {
        $campus = CampusFooter::get();
        foreach ($campus['sections'] as &$section) {
            foreach ($section['links'] as &$link) {
                $link['href'] = CampusFooter::withUtm($link['href'], self::UTM_SOURCE, 'Footer');
            }
            unset($link);
        }
        unset($section);
        foreach ($campus['legal'] as &$link) {
            $link['href'] = CampusFooter::withUtm($link['href'], self::UTM_SOURCE, 'Footer');
        }
        unset($link);

        $phone = trim((string) $this->getBrandSetting('contactPhone'));
        $useLibraryContact = $this->getBrandSetting('contactSource') === self::CONTACT_LIBRARY;

        return [
            'mode' => $mode,
            'skipTargetId' => self::SKIP_TARGET_ID,
            'siteName' => (string) $this->getBrandSetting('siteName'),
            'siteUrl' => (string) $this->getBrandSetting('siteUrl'),
            // The footer names the Library while its own details are shown, as library.illinois.edu does.
            // The header keeps the site's own name, which labels the IOPN wordmark.
            'footerSiteName' => $useLibraryContact
                ? self::LIBRARY_SITE_NAME
                : (string) $this->getBrandSetting('siteName'),
            'footerSiteUrl' => $useLibraryContact
                ? self::LIBRARY_SITE_URL
                : (string) $this->getBrandSetting('siteUrl'),
            'useLibraryContact' => $useLibraryContact,
            'siteMarkUrl' => $this->getBrandSetting('showSiteMark')
                ? Application::get()->getRequest()->getBaseUrl() . '/' . $this->getPluginPath() . '/images/iopn-wordmark-color.svg'
                : '',
            'primaryUnitName' => (string) $this->getBrandSetting('primaryUnitName'),
            'primaryUnitUrl' => (string) $this->getBrandSetting('primaryUnitUrl'),
            'address' => trim((string) $this->getBrandSetting('contactAddress')),
            'email' => trim((string) $this->getBrandSetting('contactEmail')),
            'phone' => $phone,
            'phoneHref' => $phone === '' ? '' : 'tel:' . preg_replace('/[^0-9+]/', '', $phone),
            'socialLinks' => LinkListParser::parseLinks((string) $this->getBrandSetting('socialLinks')),
            'footerSections' => LinkListParser::parseSections((string) $this->getBrandSetting('footerLinks')),
            'cookieConsent' => (bool) $this->getBrandSetting('cookieConsent'),
            'utmSource' => self::UTM_SOURCE,
            'illinoisHeaderUrl' => CampusFooter::withUtm('https://illinois.edu/', self::UTM_SOURCE, 'Header'),
            'illinoisFooterUrl' => CampusFooter::withUtm('https://illinois.edu/', self::UTM_SOURCE, 'Footer'),
            'campus' => $campus,
            'staticHeaderTemplate' => $this->getTemplateResource('partials/staticHeader.tpl'),
            'staticFooterTemplate' => $this->getTemplateResource('partials/staticFooter.tpl'),
            'blockITemplate' => $this->getTemplateResource('partials/blockI.tpl'),
            'wordmarkTemplate' => $this->getTemplateResource('partials/wordmark.tpl'),
        ];
    }
}
