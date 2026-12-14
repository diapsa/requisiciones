<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PDF Queue
    |--------------------------------------------------------------------------
    |
    | Queue for the jobs that generate PDFs. It is "default" because the
    | production worker, managed by Supervisor, only listens to that queue.
    |
    */

    'queue' => env('PDF_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | Hours a generated PDF and its record are kept before model:prune deletes
    | them. A PDF that has been downloaded is deleted right away.
    |
    */

    'ttl_hours' => (int) env('PDF_TTL_HOURS', 24),

];
