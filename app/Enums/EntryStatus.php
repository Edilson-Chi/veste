<?php

namespace App\Enums;

/**
 * Whether a calendar entry is an outfit planned for a day or one already worn.
 */
enum EntryStatus: string
{
    /** An outfit chosen ahead of time for a future (or today's) date. */
    case Planned = 'planned';

    /** An outfit the user has recorded as worn on that date. */
    case Logged = 'logged';
}
