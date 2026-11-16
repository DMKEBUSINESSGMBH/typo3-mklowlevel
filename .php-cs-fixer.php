<?php

declare(strict_types=1);

/*
 * Copyright notice
 *
 * (c) DMK E-BUSINESS GmbH <dev@dmk-ebusiness.de>
 * All rights reserved
 *
 * This file is part of the "mklowlevel" Extension for TYPO3 CMS.
 *
 * It is proprietary, do not copy this script!
 */

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$header = <<<'EOF'
Copyright notice

(c) DMK E-BUSINESS GmbH <dev@dmk-ebusiness.de>
All rights reserved

This file is part of the "mklowlevel" Extension for TYPO3 CMS.

It is proprietary, do not copy this script!
EOF;

$finder = Finder::create()
    ->in([__DIR__.'/Classes', __DIR__.'/Configuration', __DIR__.'/Tests'])
    ->append([
        __FILE__,
        __DIR__.'/.php-cs-fixer-risky.php',
        __DIR__.'/ext_emconf.php',
        __DIR__.'/phpunit-bootstrap.php',
        __DIR__.'/rector.php',
    ]);

$config = new Config();

return $config
    ->setCacheFile(__DIR__.'/.Build/var/php-cs-fixer.cache')
    ->setFinder($finder)
    ->setRules([
        '@PSR12' => true,
        '@Symfony' => true,
        'header_comment' => ['header' => $header],
    ])
    ->setLineEnding("\n");
