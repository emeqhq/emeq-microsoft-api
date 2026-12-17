<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Exceptions;

use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;

/**
 * Gegooid als het package gebruikt wordt zonder dat de host een
 * MicrosoftCredentialResolver bond. Het package is tenant-agnostisch, dus de host
 * MOET vertellen hoe credentials opgehaald worden.
 */
final class MissingCredentialResolverException extends MicrosoftException
{
    public static function notBound(): self
    {
        return new self(sprintf(
            'No %s binding found in the container. Bind your resolver in a ServiceProvider, e.g.: ' .
            "\$this->app->bind(%s::class, YourTenantResolver::class);",
            MicrosoftCredentialResolver::class,
            MicrosoftCredentialResolver::class,
        ));
    }
}
