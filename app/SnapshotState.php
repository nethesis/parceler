<?php

namespace App;

enum SnapshotState: string
{
    case PULLING = 'pulling';
    case READY = 'ready';
    case UNREACHABLE = 'unreachable';
    case DELETED = 'deleted';
}
