<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AuthorizationService
{
    public function authorize(): bool
    {
        $url = 'https://util.devi.tools/api/v2/authorize';

        /** @var Response $response */
        $response = Http::timeout(3)->get($url);

        $json = $response->json();

        return (bool) data_get($json, 'data.authorization', false);
    }
}
