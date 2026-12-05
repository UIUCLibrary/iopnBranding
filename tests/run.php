<?php

/**
 * @file tests/run.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Dependency-free tests for the plugin's OJS/OMP-independent logic.
 * Run with: php tests/run.php
 */

namespace PKP\plugins {
    // Minimal stand-ins so the plugin classes can be loaded without OJS/OMP.
    if (!class_exists(GenericPlugin::class)) {
        abstract class GenericPlugin
        {
        }
    }
}

namespace PKP\form {
    if (!class_exists(Form::class)) {
        class Form
        {
        }
    }
}

namespace {
    $base = dirname(__DIR__);
    require $base . '/classes/LinkListParser.php';
    require $base . '/classes/RegistrationEmailPolicy.php';
    require $base . '/classes/BrandingInjector.php';
    require $base . '/classes/CampusFooter.php';
    require $base . '/IopnBrandingPlugin.php';
    require $base . '/IopnBrandingSettingsForm.php';
}

namespace APP\plugins\generic\iopnBranding\tests {

    use APP\plugins\generic\iopnBranding\classes\BrandingInjector;
    use APP\plugins\generic\iopnBranding\classes\CampusFooter;
    use APP\plugins\generic\iopnBranding\classes\LinkListParser;
    use APP\plugins\generic\iopnBranding\classes\RegistrationEmailPolicy;
    use APP\plugins\generic\iopnBranding\IopnBrandingPlugin;
    use APP\plugins\generic\iopnBranding\IopnBrandingSettingsForm;

    $failures = 0;
    $count = 0;
    $check = function (string $name, bool $ok) use (&$failures, &$count) {
        $count++;
        if (!$ok) {
            $failures++;
            echo "FAIL: {$name}\n";
        }
    };

    // RegistrationEmailPolicy: same expression as the former pkp-lib patch.
    foreach (['a@illinois.edu', 'A@Dept.Illinois.EDU', ' a@x.edu ', 'a@sub-1.x.edu'] as $email) {
        $check("edu accepted: {$email}", RegistrationEmailPolicy::isEduEmail($email));
    }
    foreach (['a@gmail.com', 'a@x.edu.com', 'a@x.education', 'a@edu', 'a@.edu', 'x.edu', '', null] as $email) {
        $check('non-edu rejected: ' . var_export($email, true), !RegistrationEmailPolicy::isEduEmail($email));
    }

    // LinkListParser
    $errors = [];
    $sections = LinkListParser::parseSections("# About\nAbout IOPN | https://iopn.library.illinois.edu/\n\n#  Journals \nCatalog | https://iopn.library.illinois.edu/journals/\n# Empty\n", $errors);
    $check('sections parsed', $sections === [
        ['label' => 'About', 'links' => [['label' => 'About IOPN', 'url' => 'https://iopn.library.illinois.edu/']]],
        ['label' => 'Journals', 'links' => [['label' => 'Catalog', 'url' => 'https://iopn.library.illinois.edu/journals/']]],
    ]);
    $check('valid sections have no errors', $errors === []);

    $errors = [];
    LinkListParser::parseSections("Orphan | https://example.edu/\n# A\nBad | javascript:alert(1)\nNo url\nTwo | pipes | https://x.edu", $errors);
    $check('invalid section lines reported', $errors === ['1: Orphan | https://example.edu/', '3: Bad | javascript:alert(1)', '4: No url', '5: Two | pipes | https://x.edu']);

    $errors = [];
    $links = LinkListParser::parseLinks("Email | mailto:iopn@illinois.edu\r\nSite | http://example.edu\n# heading", $errors);
    $check('flat links parsed', count($links) === 2 && $links[0]['url'] === 'mailto:iopn@illinois.edu');
    $check('headings rejected in flat lists', $errors === ['3: # heading']);
    $check('data: URLs rejected', !LinkListParser::isAllowedUrl('data:text/html,hi'));

    // BrandingInjector
    $marker = 'plugins/generic/iopnBranding/css/iopnBranding.css';
    $page = "<html><head><link href=\"x/{$marker}\"><script>var s='<body>';</script></head>\n<body class=\"a\">\n<main>m</main>\n<script></script></body></html>";
    $out = BrandingInjector::inject($page, 'HEADER', 'FOOTER', $marker);
    $check('header after <body>', str_contains($out, "<body class=\"a\">\nHEADER\n"));
    $check('<body> inside <head> ignored', substr_count($out, 'HEADER') === 1 && str_contains($out, "var s='<body>';"));
    $check('footer before </body>', str_contains($out, "<script></script>\nFOOTER\n</body>"));
    $check('content preserved', str_replace(["\nHEADER\n", "\nFOOTER\n"], '', $out) === $page);
    $check('no marker: unchanged', BrandingInjector::inject(str_replace($marker, 'other.css', $page), 'H', 'F', $marker) === str_replace($marker, 'other.css', $page));
    $check('fragment: unchanged', BrandingInjector::inject("<div>{$marker}</div>", 'H', 'F', $marker) === "<div>{$marker}</div>");

    // CampusFooter
    $data = CampusFooter::normalize(['illinois' => [
        'sections' => [
            ['label' => 'Explore', 'links' => [['label' => 'News', 'href' => 'https://news.illinois.edu/'], ['label' => 'Bad', 'href' => 'javascript:x']]],
            ['label' => 'Empty', 'links' => []],
            'junk',
        ],
        'privacy' => ['label' => 'Privacy Policy', 'href' => 'https://example.illinois.edu/privacy'],
    ]]);
    $check('campus sections normalized', $data['sections'] === [['label' => 'Explore', 'links' => [['label' => 'News', 'href' => 'https://news.illinois.edu/']]]]);
    $check('legal link from API', $data['legal']['privacy']['href'] === 'https://example.illinois.edu/privacy');
    $check('legal fallback', $data['legal']['accessibility'] === CampusFooter::FALLBACK_LEGAL['accessibility']);
    $check('garbage response falls back', CampusFooter::normalize('nope') === ['sections' => [], 'legal' => CampusFooter::FALLBACK_LEGAL]);
    $check('utm appended', CampusFooter::withUtm('https://illinois.edu/', 'IOPN', 'Footer') === 'https://illinois.edu/?utm_source=IOPN&utm_medium=web&utm_campaign=Footer');
    $check('utm with query and fragment', CampusFooter::withUtm('https://x.edu/a?b=1#c', 'IOPN', 'Footer') === 'https://x.edu/a?b=1&utm_source=IOPN&utm_medium=web&utm_campaign=Footer#c');

    // Every setting is editable in the form, and every form field is a known setting.
    $formFields = array_merge(IopnBrandingSettingsForm::TEXT_FIELDS, IopnBrandingSettingsForm::BOOL_FIELDS);
    $settings = array_keys(IopnBrandingPlugin::DEFAULT_SETTINGS);
    sort($formFields);
    sort($settings);
    $check('form fields match settings', $formFields === $settings);
    $check('theme list parsing', IopnBrandingPlugin::parseThemeList(" bootstrap3, immersion\nfoo ") === ['bootstrap3', 'immersion', 'foo']);

    // The footer uses the Library's own contact details unless a site switches to its own.
    $check('contact defaults to the Library', IopnBrandingPlugin::DEFAULT_SETTINGS['contactSource'] === IopnBrandingPlugin::CONTACT_LIBRARY);
    $check('Library address pre-filled', IopnBrandingPlugin::DEFAULT_SETTINGS['contactAddress'] === IopnBrandingPlugin::LIBRARY_ADDRESS);
    $check('Library phone pre-filled', IopnBrandingPlugin::DEFAULT_SETTINGS['contactPhone'] === IopnBrandingPlugin::LIBRARY_PHONE);
    $errors = [];
    $socialLinks = LinkListParser::parseLinks(IopnBrandingPlugin::LIBRARY_SOCIAL_LINKS, $errors);
    $check('Library social links parse', $errors === [] && count($socialLinks) === 4);
    $check('contact source validated', in_array(IopnBrandingPlugin::CONTACT_LIBRARY, IopnBrandingPlugin::CONTACT_SOURCES, true)
        && in_array(IopnBrandingPlugin::CONTACT_CUSTOM, IopnBrandingPlugin::CONTACT_SOURCES, true));

    // While the Library's details are shown it is named as the Library, and the header keeps the site's own name.
    $check('Library footer name', IopnBrandingPlugin::LIBRARY_SITE_NAME === 'Main Library Information');
    $footer = (string) file_get_contents(__DIR__ . '/../templates/footer.tpl');
    $staticFooter = (string) file_get_contents(__DIR__ . '/../templates/partials/staticFooter.tpl');
    $header = (string) file_get_contents(__DIR__ . '/../templates/header.tpl');
    $check('footers use the Library-aware name', str_contains($footer, 'footerSiteName')
        && str_contains($staticFooter, 'footerSiteName'));
    $check('header keeps the site name', str_contains($header, '$iopnBranding.siteName')
        && !str_contains($header, 'footerSiteName'));

    // The Toolkit draws each social site's round icon from data-service alone.
    $check('social links carry the icon hook', str_contains($footer, 'data-service="{$link.label|lower|escape}"')
        && str_contains($staticFooter, 'data-service="{$link.label|lower|escape}"'));

    echo ($count - $failures) . "/{$count} checks passed\n";
    exit($failures ? 1 : 0);
}
