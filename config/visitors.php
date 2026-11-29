<?php

return [
    'event_retention_days' => (int) env('VISITOR_EVENT_RETENTION_DAYS', 90),
    'profile_retention_days' => (int) env('VISITOR_PROFILE_RETENTION_DAYS', 395),
];
