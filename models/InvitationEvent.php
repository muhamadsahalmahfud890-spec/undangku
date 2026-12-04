<?php

declare(strict_types=1);

namespace Models;

use Core\BaseModel;

final class InvitationEvent extends BaseModel
{
    protected string $table = 'invitation_events';

    protected array $fillable = [
        'invitation_id',
        'event_type',
        'event_title',
        'event_date',
        'start_time',
        'end_time',
        'timezone_label',
        'venue_name',
        'venue_address',
        'map_url',
        'latitude',
        'longitude',
        'sort_order',
    ];
}
