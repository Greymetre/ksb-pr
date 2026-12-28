<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/*
|--------------------------------------------------------------------------
| Calls Odoo's JSON-RPC endpoint (/json-call) to PULL data from Odoo.
|--------------------------------------------------------------------------
| Credentials come from config/services.php 'odoo' (ODOO_* in .env).
| Every call sends the authenticate block + model + method + args, and
| returns Odoo's "result" (success, data, pagination, correlation_id...).
*/
class OdooRpcClient
{
    /**
     * @throws RuntimeException when Odoo is not configured, unreachable or returns an error
     */
    public function call(string $model, string $method, array $args = []): array
    {
        $config = config('services.odoo');

        foreach (['url', 'db', 'login', 'dev_key'] as $key) {
            if (empty($config[$key])) {
                throw new RuntimeException('Odoo is not configured: set ODOO_' . strtoupper($key) . ' in .env');
            }
        }

        $response = Http::timeout((int) $config['timeout'])
            ->acceptJson()
            ->post($config['url'], [
                'jsonrpc' => '2.0',
                'method' => 'call',
                'params' => [
                    'authenticate' => [[
                        'db' => $config['db'],
                        'login' => $config['login'],
                        'dev_key' => $config['dev_key'],
                    ]],
                    'model' => $model,
                    'method' => $method,
                    'args' => $args,
                ],
            ]);

        $body = $response->json();
        $result = is_array($body) ? ($body['result'] ?? null) : null;

        if ($response->failed()) {
            // Odoo may answer a business error (409 ORDER_LOCKED...) with an HTTP error status and a result body
            $code = is_array($result) ? self::errorCode($result) : null;
            $message = "Odoo {$model}.{$method} returned HTTP {$response->status()}"
                . ($code ? ": {$code}" . (self::errorMessage($result) ? ' - ' . self::errorMessage($result) : '') : '');
            throw new OdooRpcException($message, $code, $response->status());
        }

        if (isset($body['error'])) {
            $message = $body['error']['data']['message'] ?? $body['error']['message'] ?? 'Unknown error';
            throw new OdooRpcException("Odoo {$model}.{$method} error: {$message}", null, $response->status());
        }

        if (!is_array($result) || empty($result['success'])) {
            $code = is_array($result) ? self::errorCode($result) : null;
            $message = (is_array($result) ? self::errorMessage($result) : null) ?? 'empty response';
            throw new OdooRpcException("Odoo {$model}.{$method} failed: " . ($code ? "{$code} - " : '') . $message, $code, $response->status());
        }

        return $result;
    }

    private static function errorCode(array $result): ?string
    {
        $code = $result['error']['code'] ?? $result['error_code'] ?? $result['code'] ?? (is_string($result['error'] ?? null) ? $result['error'] : null);

        return is_string($code) && $code !== '' ? $code : null;
    }

    private static function errorMessage(array $result): ?string
    {
        $message = $result['error']['message'] ?? $result['message'] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }
}
