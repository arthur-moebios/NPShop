<?php

namespace App\Http\Middleware;

use App\Support\HbErrorCatalog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NormalizeHbErrorResponse
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$response instanceof JsonResponse) {
            return $response;
        }

        $status = (int) $response->getStatusCode();
        $data = $response->getData(true);
        if (!is_array($data)) {
            return $response;
        }

        $hasErrorShape = isset($data['error']) || isset($data['code']) || $status >= 400;
        if (!$hasErrorShape) {
            return $response;
        }

        $response->setData(HbErrorCatalog::decorate($data, $status));
        return $response;
    }
}

