<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

trait HandlesVacancyLoadErrors
{
    /**
     * Report a database load failure and return an HTTP 503 JSON or view response.
     *
     * @param  array<string, mixed>  $viewData
     */
    protected function vacancyLoadErrorResponse(
        Request $request,
        QueryException $exception,
        string $jsonMessage,
        string $view,
        array $viewData = []
    ): Response|JsonResponse {
        report($exception);

        if ($request->wantsJson()) {
            return response()->json(['message' => $jsonMessage], 503);
        }

        return response()->view($view, $viewData, 503);
    }
}
