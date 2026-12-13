<?php

namespace App\Http\Controllers;

use App\Support\SePayIncomingPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SePayWebhookController extends Controller
{
    public function __invoke(Request $request, SePayIncomingPayment $payments): JsonResponse
    {
        $apiKey = (string) config('services.sepay.webhook_api_key');
        abort_unless($apiKey !== '' && hash_equals('Apikey '.$apiKey, (string) $request->header('Authorization')), 401);
        abort_unless($request->isJson(), 415);

        $validator = Validator::make($request->json()->all(), [
            'id' => ['required', 'integer', 'regex:/^[0-9]+$/D', 'min:0'],
            'accountNumber' => ['required', 'string', 'max:64'],
            'gateway' => ['required', 'string', 'max:100'],
            'subAccount' => ['nullable', 'string', 'max:64'],
            'transferType' => ['required', 'in:in,out'],
            'transferAmount' => ['required', 'integer', 'regex:/^[0-9]+$/D', 'min:1'],
            'transactionDate' => ['required', 'date_format:Y-m-d H:i:s'],
            'content' => ['nullable', 'string', 'max:1000'],
            'code' => ['nullable', 'string', 'max:100'],
            'referenceCode' => ['nullable', 'string', 'max:100'],
        ]);
        if ($validator->fails()) {
            Log::warning('Invalid authenticated SePay webhook', ['fields' => array_keys($validator->failed())]);
        }
        $transfer = $validator->validate();

        if ((int) $transfer['id'] > 0 && $transfer['transferType'] === 'in') {
            $payments->record(
                (int) $transfer['id'],
                $transfer['accountNumber'],
                $transfer['subAccount'] ?? null,
                $transfer['gateway'],
                (int) $transfer['transferAmount'],
                $transfer['transactionDate'],
                $transfer['content'] ?? '',
                $transfer['code'] ?? '',
                $transfer['referenceCode'] ?? null,
                'webhook',
            );
        }

        return response()->json(['success' => true], 201);
    }
}
