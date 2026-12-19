<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

use Blackcube\Lockbot\Algorithm;
use Blackcube\Lockbot\Captcha;

/** @var array $params */

return [
    Captcha::class => [
        'class' => Captcha::class,
        '__construct()' => [
            'minSecretNumber' => $params['blackcube/lockbot']['minSecretNumber'] ?? 0,
            'maxSecretNumber' => $params['blackcube/lockbot']['maxSecretNumber'] ?? 1000000,
            'algorithm' => $params['blackcube/lockbot']['algorithm'] ?? Algorithm::SHA256,
        ],
    ],
];
