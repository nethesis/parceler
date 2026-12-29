<?php

//
// Copyright (C) 2026 Nethesis S.r.l.
// SPDX-License-Identifier: AGPL-3.0-or-later
//

namespace App\Exceptions;

use Exception;

/**
 * The repository has no release in the state the operation needs.
 */
class ReleaseNotFoundException extends Exception {}
