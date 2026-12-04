{**
 * templates/header.tpl
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * University header, inserted immediately after the opening <body> tag of
 * every frontend page, ahead of the active theme's own header.
 *}
<section class="iopn-brand iopn-brand--header iopn-brand--{$iopnBranding.mode|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.universityHeader"}">
	<a class="iopn-brand__skip-link" href="#{$iopnBranding.skipTargetId|escape}">{translate key="plugins.generic.iopnBranding.skipToContent"}</a>
	{if $iopnBranding.mode == "toolkit"}
		<ilw-header menu="none" source="{$iopnBranding.utmSource|escape}">
			<a slot="primary-unit" href="{$iopnBranding.primaryUnitUrl|escape}">{$iopnBranding.primaryUnitName|escape}</a>
			<a slot="site-name" href="{$iopnBranding.siteUrl|escape}">{if $iopnBranding.siteMarkUrl}<img class="iopn-brand__site-mark" src="{$iopnBranding.siteMarkUrl|escape}" alt="{$iopnBranding.siteName|escape}" width="103" height="30">{else}{$iopnBranding.siteName|escape}{/if}</a>
		</ilw-header>
		<noscript>{include file=$iopnBranding.staticHeaderTemplate}</noscript>
	{else}
		{include file=$iopnBranding.staticHeaderTemplate}
	{/if}
	<span id="{$iopnBranding.skipTargetId|escape}" class="iopn-brand__skip-target" tabindex="-1"></span>
</section>
