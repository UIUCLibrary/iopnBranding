<?php

/**
 * @file IopnBrandingSettingsForm.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class IopnBrandingSettingsForm
 *
 * @brief Site administrator settings for the IOPN branding plugin.
 */

namespace APP\plugins\generic\iopnBranding;

use APP\core\Application;
use APP\plugins\generic\iopnBranding\classes\LinkListParser;
use APP\template\TemplateManager;
use PKP\form\Form;
use PKP\form\validation\FormValidator;
use PKP\form\validation\FormValidatorCSRF;
use PKP\form\validation\FormValidatorCustom;
use PKP\form\validation\FormValidatorEmail;
use PKP\form\validation\FormValidatorInSet;
use PKP\form\validation\FormValidatorPost;
use PKP\form\validation\FormValidatorUrl;

class IopnBrandingSettingsForm extends Form
{
    public const TEXT_FIELDS = [
        'brandMode',
        'staticThemes',
        'siteName',
        'siteUrl',
        'primaryUnitName',
        'primaryUnitUrl',
        'footerLinks',
        'contactSource',
        'contactAddress',
        'contactEmail',
        'contactPhone',
        'socialLinks',
        'favicon',
    ];

    public const BOOL_FIELDS = [
        'showSiteMark',
        'cookieConsent',
        'hidePkpBrandLogo',
        'restrictRegistrationToEdu',
    ];

    public function __construct(private IopnBrandingPlugin $plugin)
    {
        parent::__construct($plugin->getTemplateResource('settingsForm.tpl'));

        $modes = [IopnBrandingPlugin::MODE_TOOLKIT, IopnBrandingPlugin::MODE_STATIC, IopnBrandingPlugin::MODE_NONE];
        $favicons = [IopnBrandingPlugin::FAVICON_ILLINOIS, IopnBrandingPlugin::FAVICON_IOPN, IopnBrandingPlugin::FAVICON_APP];

        $this->addCheck(new FormValidatorInSet($this, 'brandMode', 'required', 'plugins.generic.iopnBranding.settings.brandMode.invalid', $modes));
        $this->addCheck(new FormValidatorInSet($this, 'favicon', 'required', 'plugins.generic.iopnBranding.settings.favicon.invalid', $favicons));
        $this->addCheck(new FormValidatorInSet($this, 'contactSource', 'required', 'plugins.generic.iopnBranding.settings.contactSource.invalid', IopnBrandingPlugin::CONTACT_SOURCES));
        $this->addCheck(new FormValidator($this, 'siteName', 'required', 'plugins.generic.iopnBranding.settings.siteName.required'));
        $this->addCheck(new FormValidatorUrl($this, 'siteUrl', 'required', 'plugins.generic.iopnBranding.settings.url.invalid'));
        $this->addCheck(new FormValidator($this, 'primaryUnitName', 'required', 'plugins.generic.iopnBranding.settings.primaryUnitName.required'));
        $this->addCheck(new FormValidatorUrl($this, 'primaryUnitUrl', 'required', 'plugins.generic.iopnBranding.settings.url.invalid'));
        $this->addCheck(new FormValidatorEmail($this, 'contactEmail', 'optional', 'plugins.generic.iopnBranding.settings.contactEmail.invalid'));
        $this->addCheck(new FormValidatorCustom(
            $this,
            'footerLinks',
            'optional',
            'plugins.generic.iopnBranding.settings.linkList.invalid',
            fn ($value) => static::linkListErrors($value, true) === []
        ));
        $this->addCheck(new FormValidatorCustom(
            $this,
            'socialLinks',
            'optional',
            'plugins.generic.iopnBranding.settings.linkList.invalid',
            fn ($value) => static::linkListErrors($value, false) === []
        ));
        $this->addCheck(new FormValidatorPost($this));
        $this->addCheck(new FormValidatorCSRF($this));
    }

    /**
     * @return string[] Invalid lines, empty when the list is valid.
     */
    public static function linkListErrors(?string $value, bool $sectioned): array
    {
        $errors = [];
        $sectioned
            ? LinkListParser::parseSections($value, $errors)
            : LinkListParser::parseLinks($value, $errors);
        return $errors;
    }

    /**
     * @copydoc Form::initData()
     */
    public function initData(): void
    {
        foreach (array_merge(self::TEXT_FIELDS, self::BOOL_FIELDS) as $name) {
            $this->setData($name, $this->plugin->getBrandSetting($name));
        }
        parent::initData();
    }

    /**
     * @copydoc Form::readInputData()
     */
    public function readInputData(): void
    {
        $this->readUserVars(array_merge(self::TEXT_FIELDS, self::BOOL_FIELDS));
        foreach (self::TEXT_FIELDS as $name) {
            $this->setData($name, trim((string) $this->getData($name)));
        }
        parent::readInputData();
    }

    /**
     * @copydoc Form::fetch()
     *
     * @param null|mixed $template
     */
    public function fetch($request, $template = null, $display = false): string
    {
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign([
            'pluginName' => $this->plugin->getName(),
            'footerLinkErrors' => static::linkListErrors($this->getData('footerLinks'), true),
            'socialLinkErrors' => static::linkListErrors($this->getData('socialLinks'), false),
        ]);
        return parent::fetch($request, $template, $display);
    }

    /**
     * @copydoc Form::execute()
     */
    public function execute(...$functionArgs)
    {
        foreach (self::TEXT_FIELDS as $name) {
            $this->plugin->updateSetting(IopnBrandingPlugin::siteContextId(), $name, (string) $this->getData($name), 'string');
        }
        foreach (self::BOOL_FIELDS as $name) {
            $this->plugin->updateSetting(IopnBrandingPlugin::siteContextId(), $name, (bool) $this->getData($name), 'bool');
        }
        parent::execute(...$functionArgs);
    }
}
