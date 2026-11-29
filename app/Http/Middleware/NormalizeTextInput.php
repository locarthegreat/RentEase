<?php

namespace App\Http\Middleware;

use App\Support\TextCase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeTextInput
{
    private const TITLE_CASE_FIELDS = [
        'name',
        'tenant_name',
        'admin_name',
        'address',
        'tenant_address',
        'building_address',
        'building_number',
        'room_number',
        'subject',
        'edit_subject',
        'description',
        'edit_description',
        'message',
        'others_description',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::TITLE_CASE_FIELDS as $field) {
            if (! $request->exists($field)) {
                continue;
            }

            $value = $request->input($field);
            if (is_string($value)) {
                $request->merge([$field => TextCase::title($value)]);
            }
        }

        return $next($request);
    }
}
