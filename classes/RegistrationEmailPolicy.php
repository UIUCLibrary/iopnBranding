<?php

/**
 * @file classes/RegistrationEmailPolicy.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class RegistrationEmailPolicy
 *
 * @brief The self-registration email restriction previously patched into
 *  pkp-lib's RegistrationForm on production.
 */

namespace APP\plugins\generic\iopnBranding\classes;

class RegistrationEmailPolicy
{
    /** Identical to the expression used by the former pkp-lib patch. */
    public const EDU_EMAIL_PATTERN = '/@([a-z0-9-]+\.)+edu$/i';

    public static function isEduEmail(?string $email): bool
    {
        return (bool) preg_match(self::EDU_EMAIL_PATTERN, trim((string) $email));
    }
}
