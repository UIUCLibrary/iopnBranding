{**
 * templates/partials/staticHeader.tpl
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Hand-coded university header: used in "static" mode and as the <noscript>
 * fallback for the Toolkit's ilw-header.
 *}
<header class="iopn-brand__header">
	<div class="iopn-brand__inner iopn-brand__header-inner">
		<a class="iopn-brand__illinois" href="{$iopnBranding.illinoisHeaderUrl|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.universityName"}">
			<span class="iopn-brand__block-i">{include file=$iopnBranding.blockITemplate}</span>
			<span class="iopn-brand__wordmark">{include file=$iopnBranding.wordmarkTemplate}</span>
		</a>
		<div class="iopn-brand__identity">
			<a class="iopn-brand__primary-unit" href="{$iopnBranding.primaryUnitUrl|escape}">{$iopnBranding.primaryUnitName|escape}</a>
			<a class="iopn-brand__site-name" href="{$iopnBranding.siteUrl|escape}">{if $iopnBranding.siteMarkUrl}<img class="iopn-brand__site-mark" src="{$iopnBranding.siteMarkUrl|escape}" alt="{$iopnBranding.siteName|escape}" width="103" height="30">{else}{$iopnBranding.siteName|escape}{/if}</a>
		</div>
	</div>
</header>
