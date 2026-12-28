<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

enum FileChange: string
{
    case ADDED = 'added';
    case CHANGED = 'changed';
    case UNCHANGED = 'unchanged';
    case REMOVED = 'removed';
}
