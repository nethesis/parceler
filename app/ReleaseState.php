<?php

namespace App;

enum ReleaseState: string
{
    case WAITING = 'waiting';
    case ROLLING = 'rolling';
    case HELD = 'held';
    case COMPLETE = 'complete';
    case ROLLED_BACK = 'rolled_back';
}
