<?php

/**
 * @file classes/BrandingInjector.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class BrandingInjector
 *
 * @brief Inserts the rendered university header and footer into a complete
 *  frontend HTML document without depending on any theme's markup.
 */

namespace APP\plugins\generic\iopnBranding\classes;

class BrandingInjector
{
    /**
     * Insert $header immediately after the opening <body> tag and $footer
     * immediately before the closing </body> tag.
     *
     * The document is returned unchanged unless it contains $marker (proof
     * that it was rendered through the frontend stylesheet pipeline), a
     * <body> element after </head>, and a closing </body> tag.
     */
    public static function inject(string $html, string $header, string $footer, string $marker): string
    {
        if ($marker === '' || !str_contains($html, $marker)) {
            return $html;
        }

        $headEnd = stripos($html, '</head>');
        $searchFrom = $headEnd === false ? 0 : $headEnd;
        if (!preg_match('/<body\b[^>]*>/i', $html, $match, PREG_OFFSET_CAPTURE, $searchFrom)) {
            return $html;
        }
        $bodyOpenEnd = $match[0][1] + strlen($match[0][0]);

        $bodyClose = strripos($html, '</body>');
        if ($bodyClose === false || $bodyClose < $bodyOpenEnd) {
            // Some renderers hand Smarty output filters partial documents: the
            // last chunk carries the tail of the page but never the closing
            // </body> tag. In that case the end of the chunk is the end of the
            // document, so the footer is appended there.
            return substr($html, 0, $bodyOpenEnd)
                . "\n" . $header . "\n"
                . substr($html, $bodyOpenEnd)
                . "\n" . $footer . "\n";
        }

        return substr($html, 0, $bodyOpenEnd)
            . "\n" . $header . "\n"
            . substr($html, $bodyOpenEnd, $bodyClose - $bodyOpenEnd)
            . "\n" . $footer . "\n"
            . substr($html, $bodyClose);
    }
}
