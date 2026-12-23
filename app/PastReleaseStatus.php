<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

enum PastReleaseStatus: string
{
    case COMPLETE = 'complete';
    case ROLLED_BACK = 'rolled_back';
    case OVERRIDDEN = 'overridden';
    case REPLACED = 'replaced';
}
