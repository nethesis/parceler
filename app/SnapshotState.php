<?php

namespace App;

enum SnapshotState: string
{
    case PULLING = 'pulling';
    case READY = 'ready';
    case DELETED = 'deleted';
}
