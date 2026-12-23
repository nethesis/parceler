<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

use Illuminate\Support\Str;

enum NetifydLicenseType: string
{
    case COMMUNITY = 'community';
    case ENTERPRISE = 'enterprise';

    public function label(): string
    {
        $label = match ($this) {
            self::COMMUNITY => 'NethSecurity Community Edition',
            self::ENTERPRISE => 'NethSecurity Enterprise Edition',
        };

        $suffix = config('netifyd.license-suffix');
        if (! empty($suffix)) {
            $label .= ' '.$suffix;
        }

        return $label;
    }

    public function cacheLabel(): string
    {
        return Str::slug($this->label());
    }

    public function durationDays(): int
    {
        return 7;
    }
}
