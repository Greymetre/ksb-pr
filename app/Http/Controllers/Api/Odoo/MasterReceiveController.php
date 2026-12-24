<?php

namespace App\Http\Controllers\Api\Odoo;

use App\Http\Controllers\Controller;
use App\Services\Odoo\CustomerSync;
use App\Services\Odoo\EmployeeSync;
use App\Services\Odoo\ProductSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/*
|--------------------------------------------------------------------------
| Odoo -> FieldKonnect master push ("Sync to FieldKonnect" button in Odoo).
|--------------------------------------------------------------------------
| Spec: odoo-integration-docs/master-push-api.md (Odoo's "Outbound Master Sync" v1.1).
| One JSON record per request, auth "Authorization: Bearer <key>" (odoo.key).
|
| POST /api/v1/fieldkonnect/products -> odoo_products (+ FieldKonnect products), ProductSync
| POST /api/v1/fieldkonnect/parties  -> odoo_customers, CustomerSync
| POST /api/v1/fieldkonnect/employees -> odoo_employees (+ link to a FieldKonnect user), EmployeeSync
|
| Saved by the same code as the twice-a-day pull, so a pushed record and a pulled
| one end up identical. Nothing is ever deleted here.
*/
class MasterReceiveController extends Controller
{
    public function products(Request $request, ProductSync $sync): JsonResponse
    {
        return $this->receive($request, 'products', 'product.product', ['external_id', 'product_name'],
            function (array $payload, string $correlationId) use ($sync) {
                $result = $sync->receive($payload, $correlationId);
                if ($result['status'] !== 'failed' && !$result['linked']) {
                    $result['warnings'] = ['Saved in Odoo product master; its category / sub-category is not mapped in FieldKonnect yet, so it is not on the FieldKonnect product list.'];
                }
                return $result;
            });
    }

    public function parties(Request $request, CustomerSync $sync): JsonResponse
    {
        return $this->receive($request, 'customers', 'res.partner', ['external_id', 'legal_name'],
            fn (array $payload, string $correlationId) => $sync->receive($payload, $correlationId));
    }

    public function employees(Request $request, EmployeeSync $sync): JsonResponse
    {
        return $this->receive($request, 'employees', 'hr.employee', ['external_id', 'name'],
            function (array $payload, string $correlationId) use ($sync) {
                $result = $sync->receive($payload, $correlationId);
                if ($result['status'] !== 'failed' && !$result['user_id']) {
                    $result['warnings'] = ['Saved; no FieldKonnect user matched this employee_code or work_email yet, so it is not linked to a FieldKonnect user.'];
                }
                return $result;
            });
    }

    private function receive(Request $request, string $entity, string $model, array $required, callable $save): JsonResponse
    {
        $client = $request->attributes->get('odoo_client');
        $correlationId = (string) $request->attributes->get('correlation_id');
        $payload = $request->json()->all();
        $externalId = is_scalar($payload['external_id'] ?? null) ? (string) $payload['external_id'] : null;

        $details = [];
        if (!$payload || array_is_list($payload)) {
            $details[] = ['field' => 'body', 'message' => 'Body must be one JSON object'];
        } else {
            foreach ($required as $field) {
                if (trim((string) ($payload[$field] ?? '')) === '' && !($field === 'legal_name' && trim((string) ($payload['trade_name'] ?? '')) !== '')) {
                    $details[] = ['field' => $field, 'message' => "$field is required"];
                }
            }
            if ($externalId !== null && !preg_match('/^' . preg_quote($model, '/') . ':\d+$/', $externalId) && !ctype_digit($externalId)) {
                $details[] = ['field' => 'external_id', 'message' => "external_id must look like \"$model:<id>\""];
            }
        }

        if ($details) {
            return $this->reply($request, $client, $entity, 422, [
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Invalid request body', 'details' => $details],
                'external_id' => $externalId,
            ], ['failed' => 1], [['external_id' => $externalId, 'errors' => $details]]);
        }

        try {
            $result = DB::transaction(fn () => $save($payload, $correlationId));
        } catch (Throwable $e) {
            Log::error("Odoo $entity push failed", ['correlation_id' => $correlationId, 'external_id' => $externalId, 'error' => $e->getMessage()]);

            return $this->reply($request, $client, $entity, 500, [
                'success' => false,
                'error' => ['code' => 'INTERNAL_ERROR', 'message' => 'Could not save this record', 'details' => []],
                'external_id' => $externalId,
            ], ['failed' => 1], [['external_id' => $externalId, 'errors' => ['record' => [$e->getMessage()]]]]);
        }

        if ($result['status'] === 'failed') {
            return $this->reply($request, $client, $entity, 422, [
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Record not saved', 'details' => $result['errors'] ?? []],
                'external_id' => $externalId,
            ], ['failed' => 1], [['external_id' => $externalId, 'errors' => $result['errors'] ?? []]]);
        }

        $body = [
            'success' => true,
            'message' => 'Record synchronized successfully',
            'external_id' => $externalId,
            'status' => $result['status'], // created | updated | skipped (already up to date)
        ];
        if (array_key_exists('customer_id', $result)) {
            $body['fieldkonnect_customer_id'] = $result['customer_id'];
        }
        if (array_key_exists('user_id', $result)) {
            $body['fieldkonnect_user_id'] = $result['user_id'];
        }
        if (!empty($result['warnings'])) {
            $body['warnings'] = $result['warnings'];
        }

        return $this->reply($request, $client, $entity, $result['status'] === 'created' ? 201 : 200, $body,
            [$result['status'] => 1], !empty($result['warnings']) ? [['external_id' => $externalId, 'warnings' => $result['warnings']]] : []);
    }

    private function reply(Request $request, $client, string $entity, int $statusCode, array $body, array $counts, array $errors): JsonResponse
    {
        $correlationId = $request->attributes->get('correlation_id');

        try {
            DB::table('odoo_sync_logs')->insert([
                'correlation_id' => $correlationId,
                'client_id' => $client->id ?? null,
                'mode' => ($client->mode ?? null) === 'live' ? 'live' : 'test',
                'entity' => $entity,
                'method' => 'RECEIVE',
                'ip' => $request->ip(),
                'received_count' => 1,
                'created_count' => $counts['created'] ?? 0,
                'updated_count' => $counts['updated'] ?? 0,
                'skipped_count' => $counts['skipped'] ?? 0,
                'failed_count' => $counts['failed'] ?? 0,
                'status_code' => $statusCode,
                'errors' => $errors ? json_encode($errors) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('Could not write odoo_sync_logs row', ['error' => $e->getMessage()]);
        }

        return response()->json($body + ['correlation_id' => $correlationId], $statusCode);
    }
}
