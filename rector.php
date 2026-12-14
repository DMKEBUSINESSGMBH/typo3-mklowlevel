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
 * This script is part of the TYPO3 project. The TYPO3 project is
 * free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * GNU Lesser General Public License can be found at
 * www.gnu.org/licenses/lgpl.html
 *
 * This script is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * This copyright notice MUST APPEAR in all copies of the script!
 */

use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\String_\SimplifyQuoteEscapeRector;
use Rector\PostRector\Rector\NameImportingPostRector;
use Rector\Renaming\Rector\ClassConstFetch\RenameClassConstFetchRector;
use Rector\ValueObject\PhpVersion;
use Ssch\TYPO3Rector\CodeQuality\General\ConvertImplicitVariablesToExplicitGlobalsRector;
use Ssch\TYPO3Rector\CodeQuality\General\RemoveTypo3VersionChecksRector;
use Ssch\TYPO3Rector\Configuration\Typo3Option;
use Ssch\TYPO3Rector\Set\Typo3LevelSetList;
use Ssch\TYPO3Rector\Set\Typo3SetList;

$containerCacheDirectory = __DIR__.'/.Build/var/rector-container';
if (!is_dir($containerCacheDirectory)) {
    mkdir($containerCacheDirectory, 0777, true);
}

$configBuilder = Rector\Config\RectorConfig::configure()
    ->withPaths([
        __DIR__.'/Classes',
        __DIR__.'/Configuration',
        __DIR__.'/Tests',
        __DIR__.'/ext_emconf.php',
        __DIR__.'/phpunit-bootstrap.php',
    ])
    ->withPhpSets(php82: true)
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withCache(
        cacheDirectory: __DIR__.'/.Build/var/rector',
        containerCacheDirectory: $containerCacheDirectory,
    )
    ->withSets([
        Typo3SetList::GENERAL,
        Typo3LevelSetList::UP_TO_TYPO3_14,
    ])
    ->withConfiguredRule(
        RemoveTypo3VersionChecksRector::class,
        [RemoveTypo3VersionChecksRector::TARGET_VERSION => 14]
    )
    ->withRules([
        ConvertImplicitVariablesToExplicitGlobalsRector::class,
    ])
    ->withAttributesSets(
        symfony: true,
        doctrine: true,
        phpunit: true,
        sensiolabs: true
    )
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        phpunitCodeQuality: true,
        doctrineCodeQuality: true,
        symfonyCodeQuality: true,
        symfonyConfigs: true,
    )
    ->withComposerBased(
        twig: true,
        doctrine: true,
        phpunit: true,
        symfony: true
    )
    ->withIndent()
    ->withPHPStanConfigs([
        Typo3Option::PHPSTAN_FOR_RECTOR_PATH,
        __DIR__.'/phpstan.neon',
    ])
    ->withSkip([
        // @see https://github.com/sabbelasichon/typo3-rector/issues/2536
        __DIR__.'/Configuration/ExtensionBuilder/*',
        NameImportingPostRector::class => [
            'ext_localconf.php',
            'ext_tables.php',
            'ClassAliasMap.php',
            __DIR__.'/**/Configuration/*.php',
            __DIR__.'/**/Configuration/**/*.php',
        ],

        // makes double-quoted strings, we don't want this at the moment.
        SimplifyQuoteEscapeRector::class,

        // renames catch variables after the exception type, we use $exception.
        CatchExceptionNameMatchingTypeRector::class,

        // Keep the supported Connection::PARAM_* types required by our rules.
        RenameClassConstFetchRector::class => [
            __DIR__.'/Classes/Persistence/DatabaseTaskFailureDetectionStore.php',
            __DIR__.'/Classes/Persistence/DatabaseTaskFreezeDetectionStore.php',
            __DIR__.'/Tests/Unit/Persistence/DatabaseTaskFailureDetectionStoreTest.php',
            __DIR__.'/Tests/Unit/Persistence/DatabaseTaskFreezeDetectionStoreTest.php',
        ],
    ]);

return $configBuilder;
