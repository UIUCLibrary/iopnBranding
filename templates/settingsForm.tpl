{**
 * templates/settingsForm.tpl
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Site administrator settings for the IOPN branding plugin.
 *}
<script>
	$(function() {ldelim}
		$('#iopnBrandingSettingsForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="iopnBrandingSettingsForm" method="post" action="{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{include file="controllers/notification/inPlaceNotification.tpl" notificationId="iopnBrandingSettingsFormNotification"}

	<p>{translate key="plugins.generic.iopnBranding.settings.intro"}</p>

	{fbvFormArea id="iopnBrandingHeaderFooter" title="plugins.generic.iopnBranding.settings.headerFooter"}
		{fbvFormSection list=true title="plugins.generic.iopnBranding.settings.brandMode" description="plugins.generic.iopnBranding.settings.brandMode.description"}
			{fbvElement type="radio" id="brandMode-toolkit" name="brandMode" value="toolkit" checked=$brandMode|compare:"toolkit" label="plugins.generic.iopnBranding.settings.brandMode.toolkit"}
			{fbvElement type="radio" id="brandMode-static" name="brandMode" value="static" checked=$brandMode|compare:"static" label="plugins.generic.iopnBranding.settings.brandMode.static"}
			{fbvElement type="radio" id="brandMode-none" name="brandMode" value="none" checked=$brandMode|compare:"none" label="plugins.generic.iopnBranding.settings.brandMode.none"}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.staticThemes" description="plugins.generic.iopnBranding.settings.staticThemes.description"}
			{fbvElement type="text" id="staticThemes" value=$staticThemes label="plugins.generic.iopnBranding.settings.staticThemes.label" size=$fbvStyles.size.MEDIUM}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.siteName" description="plugins.generic.iopnBranding.settings.siteName.description" required=true}
			{fbvElement type="text" id="siteName" value=$siteName label="plugins.generic.iopnBranding.settings.name" required=true inline=true size=$fbvStyles.size.MEDIUM}
			{fbvElement type="text" id="siteUrl" value=$siteUrl label="plugins.generic.iopnBranding.settings.url" required=true inline=true size=$fbvStyles.size.MEDIUM}
		{/fbvFormSection}
		{fbvFormSection list=true}
			{fbvElement type="checkbox" id="showSiteMark" value="1" checked=$showSiteMark label="plugins.generic.iopnBranding.settings.showSiteMark"}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.primaryUnit" description="plugins.generic.iopnBranding.settings.primaryUnit.description" required=true}
			{fbvElement type="text" id="primaryUnitName" value=$primaryUnitName label="plugins.generic.iopnBranding.settings.name" required=true inline=true size=$fbvStyles.size.MEDIUM}
			{fbvElement type="text" id="primaryUnitUrl" value=$primaryUnitUrl label="plugins.generic.iopnBranding.settings.url" required=true inline=true size=$fbvStyles.size.MEDIUM}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.footerLinks" description="plugins.generic.iopnBranding.settings.footerLinks.description"}
			{fbvElement type="textarea" id="footerLinks" value=$footerLinks label="plugins.generic.iopnBranding.settings.links" height=$fbvStyles.height.TALL}
			{if $footerLinkErrors}
				<ul class="pkp_form_error">
					{foreach from=$footerLinkErrors item=line}<li>{$line|escape}</li>{/foreach}
				</ul>
			{/if}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.contact" description="plugins.generic.iopnBranding.settings.contact.description"}
			{fbvFormSection list="true"}
				{fbvElement type="radio" id="contactSourceLibrary" name="contactSource" value="library" checked=$contactSource|compare:"library" label="plugins.generic.iopnBranding.settings.contactSource.library"}
				{fbvElement type="radio" id="contactSourceCustom" name="contactSource" value="custom" checked=$contactSource|compare:"custom" label="plugins.generic.iopnBranding.settings.contactSource.custom"}
			{/fbvFormSection}
			{fbvElement type="textarea" id="contactAddress" value=$contactAddress label="plugins.generic.iopnBranding.settings.contactAddress" height=$fbvStyles.height.SHORT}
			{fbvElement type="text" id="contactEmail" value=$contactEmail label="plugins.generic.iopnBranding.settings.contactEmail" inline=true size=$fbvStyles.size.MEDIUM}
			{fbvElement type="text" id="contactPhone" value=$contactPhone label="plugins.generic.iopnBranding.settings.contactPhone" inline=true size=$fbvStyles.size.MEDIUM}
		{/fbvFormSection}

		{fbvFormSection title="plugins.generic.iopnBranding.settings.socialLinks" description="plugins.generic.iopnBranding.settings.socialLinks.description"}
			{fbvElement type="textarea" id="socialLinks" value=$socialLinks label="plugins.generic.iopnBranding.settings.links" height=$fbvStyles.height.SHORT}
			{if $socialLinkErrors}
				<ul class="pkp_form_error">
					{foreach from=$socialLinkErrors item=line}<li>{$line|escape}</li>{/foreach}
				</ul>
			{/if}
		{/fbvFormSection}

		{fbvFormSection list=true title="plugins.generic.iopnBranding.settings.options"}
			{fbvElement type="checkbox" id="cookieConsent" value="1" checked=$cookieConsent label="plugins.generic.iopnBranding.settings.cookieConsent"}
			{fbvElement type="checkbox" id="hidePkpBrandLogo" value="1" checked=$hidePkpBrandLogo label="plugins.generic.iopnBranding.settings.hidePkpBrandLogo"}
		{/fbvFormSection}
	{/fbvFormArea}

	{fbvFormArea id="iopnBrandingFavicon" title="plugins.generic.iopnBranding.settings.favicon"}
		{fbvFormSection list=true description="plugins.generic.iopnBranding.settings.favicon.description"}
			{fbvElement type="radio" id="favicon-illinois" name="favicon" value="illinois" checked=$favicon|compare:"illinois" label="plugins.generic.iopnBranding.settings.favicon.illinois"}
			{fbvElement type="radio" id="favicon-iopn" name="favicon" value="iopn" checked=$favicon|compare:"iopn" label="plugins.generic.iopnBranding.settings.favicon.iopn"}
			{fbvElement type="radio" id="favicon-app" name="favicon" value="app" checked=$favicon|compare:"app" label="plugins.generic.iopnBranding.settings.favicon.app"}
		{/fbvFormSection}
	{/fbvFormArea}

	{fbvFormArea id="iopnBrandingRegistration" title="plugins.generic.iopnBranding.settings.registration"}
		{fbvFormSection list=true description="plugins.generic.iopnBranding.settings.registration.description"}
			{fbvElement type="checkbox" id="restrictRegistrationToEdu" value="1" checked=$restrictRegistrationToEdu label="plugins.generic.iopnBranding.settings.restrictRegistrationToEdu"}
		{/fbvFormSection}
	{/fbvFormArea}

	{fbvFormButtons}

	<p><span class="formRequired">{translate key="common.requiredField"}</span></p>
</form>
