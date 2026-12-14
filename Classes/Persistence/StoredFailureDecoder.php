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

namespace DMK\Mklowlevel\Persistence;

final class StoredFailureDecoder
{
    public function getMessage(string $failure): string
    {
        $details = json_decode($failure, associative: true);
        if (!is_array($details)) {
            try {
                $details = $this->decodeSerialized($failure);
            } catch (\ErrorException) {
                return $failure;
            }
        }

        if (is_array($details) && is_string($details['message'] ?? null) && '' !== trim($details['message'])) {
            return $details['message'];
        }

        return $failure;
    }

    /** @throws \ErrorException */
    private function decodeSerialized(string $failure): mixed
    {
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!str_starts_with($message, 'unserialize():')) {
                return false;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        }, E_WARNING | E_NOTICE);
        try {
            return unserialize($failure, ['allowed_classes' => false]);
        } finally {
            restore_error_handler();
        }
    }
}
