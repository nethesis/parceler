<?php

namespace App;

enum PastReleaseStatus: string
{
    case COMPLETE = 'complete';
    case ROLLED_BACK = 'rolled_back';
    case OVERRIDDEN = 'overridden';
    case REPLACED = 'replaced';
}
