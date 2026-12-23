<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App;

enum SnapshotState: string
{
    case PULLING = 'pulling';
    case READY = 'ready';
    case UNREACHABLE = 'unreachable';
    case DELETED = 'deleted';
}
