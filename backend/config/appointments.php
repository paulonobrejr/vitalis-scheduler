<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Antecedencia minima para cancelamento
    |--------------------------------------------------------------------------
    |
    | Cancelamentos feitos com menos horas de antecedencia do que este valor
    | sao marcados como "em cima da hora" (cancellation_initiator continua
    | igual, mas o sistema registra a distincao para eventual cobranca de
    | multa futura). 24h e um prazo comum em clinicas para permitir realocar
    | o horario vago para outro paciente.
    |
    */

    'cancellation_notice_hours' => (int) env('APPOINTMENT_CANCELLATION_NOTICE_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Duracao padrao da consulta
    |--------------------------------------------------------------------------
    */

    'default_duration_minutes' => (int) env('APPOINTMENT_DEFAULT_DURATION_MINUTES', 30),

];
