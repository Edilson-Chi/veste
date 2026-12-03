<?php

namespace App\Enums;

/**
 * How far a Veste event has got in being copied to the user's Google Calendar.
 */
enum SyncStatus: string
{
    /** Exists only in Veste (the user has not connected Google Calendar). */
    case Local = 'local';

    /** Waiting to be sent to Google Calendar. */
    case Pending = 'pending';

    /** Copied to Google Calendar successfully. */
    case Synced = 'synced';

    /** Google Calendar refused or could not be reached; the event is still kept in Veste. */
    case Failed = 'failed';
}
