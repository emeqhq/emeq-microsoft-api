<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->each->not->toBeUsed();

arch('strict types declared everywhere')
    ->expect('Emeq\MicrosoftApi')
    ->toUseStrictTypes();

arch('the SDK never imports Hub models')
    ->expect('Emeq\MicrosoftApi')
    ->not->toUse('App');
