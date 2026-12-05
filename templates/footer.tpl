{**
 * templates/footer.tpl
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * University footer, inserted immediately before </body> on every frontend
 * page, after the active theme's own footer (which keeps the journal or
 * press "page footer" content).
 *}
<section class="iopn-brand iopn-brand--footer iopn-brand--{$iopnBranding.mode|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.universityFooter"}">
	{if $iopnBranding.mode == "toolkit"}
		<ilw-footer source="{$iopnBranding.utmSource|escape}">
			<p slot="site-name"><a href="{$iopnBranding.footerSiteUrl|escape}">{$iopnBranding.footerSiteName|escape}</a></p>

			{if $iopnBranding.socialLinks}
				<nav slot="social" aria-label="{translate|escape key="plugins.generic.iopnBranding.socialMedia"}">
					<ul>
						{foreach from=$iopnBranding.socialLinks item=link}
							<li><a href="{$link.url|escape}" data-service="{$link.label|lower|escape}">{$link.label|escape}</a></li>
						{/foreach}
					</ul>
				</nav>
			{/if}

			{if $iopnBranding.address || $iopnBranding.email || $iopnBranding.phone}
				<address slot="address">
					{if $iopnBranding.address}<p>{$iopnBranding.address|escape|nl2br}</p>{/if}
					{if $iopnBranding.email}<p>{translate key="plugins.generic.iopnBranding.email"}: <a href="mailto:{$iopnBranding.email|escape}">{$iopnBranding.email|escape}</a></p>{/if}
					{if $iopnBranding.phone}<p>{translate key="plugins.generic.iopnBranding.phone"}: <a href="{$iopnBranding.phoneHref|escape}" aria-label="{translate|escape key="plugins.generic.iopnBranding.phoneLabel" siteName=$iopnBranding.siteName phone=$iopnBranding.phone}">{$iopnBranding.phone|escape}</a></p>{/if}
				</address>
			{/if}

			{* While the Library's own details are shown the heading above already names it. *}
			{if !$iopnBranding.useLibraryContact}
				<p slot="primary-unit"><a href="{$iopnBranding.primaryUnitUrl|escape}">{$iopnBranding.primaryUnitName|escape}</a></p>
			{/if}

			{if !$iopnBranding.cookieConsent}
				{* Occupying the slot stops ilw-footer from loading the campus OneTrust cookie banner. *}
				<span slot="cookies-button" hidden></span>
			{/if}

			{if $iopnBranding.footerSections}
				<div class="iopn-brand__footer-menus">
					{foreach from=$iopnBranding.footerSections item=section name=sections}
						<nav class="ilw-footer-menu" aria-labelledby="iopn-brand-footer-menu-{$smarty.foreach.sections.iteration}">
							<h2 id="iopn-brand-footer-menu-{$smarty.foreach.sections.iteration}">{$section.label|escape}</h2>
							<ul>
								{foreach from=$section.links item=link}
									<li><a href="{$link.url|escape}">{$link.label|escape}</a></li>
								{/foreach}
							</ul>
						</nav>
					{/foreach}
				</div>
			{/if}
		</ilw-footer>
		<noscript>{include file=$iopnBranding.staticFooterTemplate idPrefix="iopn-brand-noscript"}</noscript>
	{else}
		{include file=$iopnBranding.staticFooterTemplate idPrefix="iopn-brand-static"}
	{/if}
</section>
