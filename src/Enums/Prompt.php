<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Enums;

/**
 * Toegestane `prompt`-waarden op `/authorize`. `none` laten we bewust weg: de
 * consent-flow is altijd interactief.
 */
enum Prompt: string
{
    case SelectAccount = 'select_account';
    case Consent       = 'consent';
    case Login         = 'login';
}
