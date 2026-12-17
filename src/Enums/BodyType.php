<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Enums;

/**
 * `itemBody.contentType` van een bericht.
 */
enum BodyType: string
{
    case Text = 'text';
    case Html = 'html';
}
