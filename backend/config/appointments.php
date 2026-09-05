<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Minimum cancellation notice
    |--------------------------------------------------------------------------
    |
    | Cancellations made with less notice than this value are flagged as
    | "last minute" (cancellation_initiator stays the same, but the system
    | records the distinction for a possible future penalty fee). 24h is a
    | common window in clinics to allow reallocating the freed-up slot to
    | another patient.
    |
    */

    'cancellation_notice_hours' => (int) env('APPOINTMENT_CANCELLATION_NOTICE_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Default appointment duration
    |--------------------------------------------------------------------------
    */

    'default_duration_minutes' => (int) env('APPOINTMENT_DEFAULT_DURATION_MINUTES', 30),

];
