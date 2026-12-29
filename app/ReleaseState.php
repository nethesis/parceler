<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

enum ReleaseState: string
{
    case WAITING = 'waiting';
    case ROLLING = 'rolling';
    case HELD = 'held';
    case COMPLETE = 'complete';
    case ROLLED_BACK = 'rolled_back';
}
