<?php

namespace App;

enum ReleaseState: string
{
    case ROLLING = 'rolling';
    case HELD = 'held';
    case COMPLETE = 'complete';
    case STOPPED = 'stopped';
    case ROLLED_BACK = 'rolled_back';
}
