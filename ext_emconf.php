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

$EM_CONF[$_EXTKEY] = [
    'title' => 'MK Lowlevel',
    'description' => 'Database maintenance commands for TYPO3 CMS',
    'category' => 'misc',
    'author' => 'Michael Wagner',
    'author_company' => 'DMK E-BUSINESS GmbH',
    'author_email' => 'dev@dmk-ebusiness.de',
    'state' => 'alpha',
    'version' => '0.1.0',
    'constraints' => [
        'depends' => [
            'php' => '8.2.0-8.99.99',
            'typo3' => '14.3.6-14.99.99',
            'scheduler' => '14.3.6-14.99.99',
        ],
    ],
];
