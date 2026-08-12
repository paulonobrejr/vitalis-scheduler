<?php

use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\InvalidTransitionException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // Erros de regra de negocio do dominio viram respostas HTTP claras,
        // com mensagem em linguagem natural (sem jargao) para o frontend
        // exibir diretamente ao usuario final.
        $exceptions->render(fn (InvalidTransitionException $e) => response()->json([
            'message' => $e->getMessage(),
        ], 422));

        $exceptions->render(fn (OutsideAvailabilityException $e) => response()->json([
            'message' => $e->getMessage(),
        ], 422));

        $exceptions->render(fn (ScheduleConflictException $e) => response()->json([
            'message' => $e->getMessage(),
        ], 409));

        $exceptions->render(fn (DuplicatePatientAppointmentException $e) => response()->json([
            'message' => $e->getMessage(),
        ], 409));
    })->create();
