{**
 * templates/partials/staticFooter.tpl
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Hand-coded university footer: used in "static" mode and as the <noscript>
 * fallback for the Toolkit's ilw-footer. Mirrors the brand's required
 * structure: unit section, university section, then legal links with
 * accessibility last.
 *
 * @uses $idPrefix string Prefix for element IDs, unique per rendering.
 *}
<footer class="iopn-brand__footer">
	<div class="iopn-brand__footer-unit">
		<div class="iopn-brand__inner iopn-brand__footer-grid">
			<div class="iopn-brand__footer-identity">
				<p class="iopn-brand__footer-site-name"><a href="{$iopnBranding.footerSiteUrl|escape}">{$iopnBranding.footerSiteName|escape}</a></p>

				{if $iopnBranding.socialLinks}
					<nav class="iopn-brand__social" aria-label="{translate|escape key="plugins.generic.iopnBranding.socialMedia"}">
						<ul>
							{foreach from=$iopnBranding.socialLinks item=link}
								<li><a href="{$link.url|escape}" data-service="{$link.label|lower|escape}">{$link.label|escape}</a></li>
							{/foreach}
						</ul>
					</nav>
				{/if}

				{if $iopnBranding.address || $iopnBranding.email || $iopnBranding.phone}
					<address class="iopn-brand__address">
						{if $iopnBranding.address}<p>{$iopnBranding.address|escape|nl2br}</p>{/if}
						{if $iopnBranding.email}<p>{translate key="plugins.generic.iopnBranding.email"}: <a href="mailto:{$iopnBranding.email|escape}">{$iopnBranding.email|escape}</a></p>{/if}
						{if $iopnBranding.phone}<p>{translate key="plugins.generic.iopnBranding.phone"}: <a href="{$iopnBranding.phoneHref|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.phoneLabel" siteName=$iopnBranding.siteName phone=$iopnBranding.phone}">{$iopnBranding.phone|escape}</a></p>{/if}
						</address>
				{/if}

				{* While the Library's own details are shown the heading above already names it. *}
				{if !$iopnBranding.useLibraryContact}
					<p class="iopn-brand__footer-primary-unit"><a href="{$iopnBranding.primaryUnitUrl|escape}">{$iopnBranding.primaryUnitName|escape}</a></p>
				{/if}
			</div>

			{if $iopnBranding.footerSections}
				<div class="iopn-brand__footer-menus">
					{foreach from=$iopnBranding.footerSections item=section name=sections}
						<nav class="iopn-brand__footer-menu" aria-labelledby="{$idPrefix|escape}-menu-{$smarty.foreach.sections.iteration}">
							<h2 id="{$idPrefix|escape}-menu-{$smarty.foreach.sections.iteration}">{$section.label|escape}</h2>
							<ul>
								{foreach from=$section.links item=link}
									<li><a href="{$link.url|escape}">{$link.label|escape}</a></li>
								{/foreach}
							</ul>
						</nav>
					{/foreach}
				</div>
			{/if}
		</div>
	</div>

	<div class="iopn-brand__footer-campus">
		<div class="iopn-brand__inner">
			<p class="iopn-brand__footer-logo">
				<a href="{$iopnBranding.illinoisFooterUrl|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.universityName"}">
					<span class="iopn-brand__block-i">{include file=$iopnBranding.blockITemplate}</span>
					<span class="iopn-brand__wordmark">{include file=$iopnBranding.wordmarkTemplate}</span>
				</a>
			</p>
			{if $iopnBranding.campus.sections}
				<div class="iopn-brand__campus-sections">
					{foreach from=$iopnBranding.campus.sections item=section name=campus}
						<nav class="iopn-brand__campus-section" aria-labelledby="{$idPrefix|escape}-campus-{$smarty.foreach.campus.iteration}">
							<h2 id="{$idPrefix|escape}-campus-{$smarty.foreach.campus.iteration}">{$section.label|escape}</h2>
							<ul>
								{foreach from=$section.links item=link}
									<li><a href="{$link.href|escape}">{$link.label|escape}</a></li>
								{/foreach}
							</ul>
						</nav>
					{/foreach}
				</div>
			{/if}
		</div>
	</div>

	<div class="iopn-brand__footer-legal">
		<div class="iopn-brand__inner">
			<a href="{$iopnBranding.campus.legal.privacy.href|escape}">{$iopnBranding.campus.legal.privacy.label|escape}</a>
			<a href="{$iopnBranding.campus.legal.copyright.href|escape}">{$iopnBranding.campus.legal.copyright.label|escape}</a>
			<a href="{$iopnBranding.campus.legal.accessibility.href|escape}">{$iopnBranding.campus.legal.accessibility.label|escape}</a>
		</div>
	</div>
</footer>
