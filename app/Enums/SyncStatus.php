<?php

namespace App\Enums;

enum SyncStatus: string
{
    /** Exists only in Veste (the user has not connected Google Calendar). */
    case Local = 'local';
    case Pending = 'pending';
    case Synced = 'synced';
    case Failed = 'failed';
}
