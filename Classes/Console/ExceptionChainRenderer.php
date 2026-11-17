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

namespace DMK\Mklowlevel\Console;

final class ExceptionChainRenderer
{
    /**
     * Render the message followed by every previous exception's class and message.
     */
    public function getText(\Throwable $exception): string
    {
        $text = $exception->getMessage();
        for ($cause = $exception->getPrevious(); $cause instanceof \Throwable; $cause = $cause->getPrevious()) {
            $text .= sprintf(' Cause: %s: %s', $cause::class, $cause->getMessage());
        }

        return $text;
    }
}
