<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Exceptions;

use Exception;

/**
 * The percentage doesn't move the release forward, or is over 100.
 */
class InvalidPercentageException extends Exception {}
