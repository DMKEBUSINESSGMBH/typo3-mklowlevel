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
