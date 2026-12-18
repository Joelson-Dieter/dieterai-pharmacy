<?php

namespace App\Http\Controllers;

use App\Services\MpesaService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class MpesaC2bController extends Controller
{
    public function __construct(
        protected MpesaService $mpesaService
    ) {
    }

    /**
     * Safaricom C2B validation callback.
     *
     * This endpoint validates the incoming transaction details
     * and confirms that the receiving shortcode is configured.
     */
    public function validation(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();

            $validator = Validator::make($payload, [
                'TransID' => ['required', 'string', 'max:50'],
                'TransAmount' => ['required', 'numeric', 'gt:0'],
                'BusinessShortCode' => ['required', 'string', 'max:30'],
            ]);

            if ($validator->fails()) {
                Log::warning('Invalid M-Pesa C2B validation payload.', [
                    'errors' => $validator->errors()->toArray(),
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            $shortcode = trim(
                (string) $payload['BusinessShortCode']
            );

            $channel = $this->resolveChannel($shortcode);

            if (!$channel) {
                Log::warning('Unknown M-Pesa C2B validation shortcode.', [
                    'shortcode' => $shortcode,
                    'receipt' => $payload['TransID'],
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            Log::info('M-Pesa C2B validation accepted.', [
                'receipt' => $payload['TransID'],
                'channel' => $channel,
                'amount' => $payload['TransAmount'],
            ]);

            return response()->json(
                $this->mpesaService->c2bAcceptedResponse()
            );

        } catch (Throwable $exception) {
            Log::error('M-Pesa C2B validation error.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json(
                $this->mpesaService->c2bRejectedResponse()
            );
        }
    }

    /**
     * Safaricom C2B confirmation callback.
     *
     * Stores the confirmed payment for later manual reconciliation.
     *
     * IMPORTANT:
     * This method deliberately does not allocate the payment
     * automatically to a POS sale.
     */
    public function confirmation(Request $request): JsonResponse
    {
        $payload = $request->all();

        try {
            /*
            |--------------------------------------------------------------------------
            | Normalize incoming Safaricom payload
            |--------------------------------------------------------------------------
            */

            $transaction = $this->mpesaService
                ->normalizeC2bTransaction($payload);

            $receiptNumber = trim(
                (string) ($transaction['receipt_number'] ?? '')
            );

            $shortcode = trim(
                (string) ($transaction['business_shortcode'] ?? '')
            );

            $amount = round(
                (float) ($transaction['amount'] ?? 0),
                2
            );

            /*
            |--------------------------------------------------------------------------
            | Validate normalized transaction
            |--------------------------------------------------------------------------
            */

            if ($receiptNumber === '') {
                Log::warning('M-Pesa C2B confirmation missing receipt number.', [
                    'payload' => $payload,
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            if ($shortcode === '') {
                Log::warning('M-Pesa C2B confirmation missing business shortcode.', [
                    'receipt' => $receiptNumber,
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            if ($amount <= 0) {
                Log::warning('Invalid M-Pesa C2B confirmation amount.', [
                    'receipt' => $receiptNumber,
                    'amount' => $amount,
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Identify configured payment channel
            |--------------------------------------------------------------------------
            */

            $channel = $this->resolveChannel($shortcode);

            if (!$channel) {
                Log::warning('Unknown M-Pesa C2B confirmation shortcode.', [
                    'shortcode' => $shortcode,
                    'receipt' => $receiptNumber,
                ]);

                return response()->json(
                    $this->mpesaService->c2bRejectedResponse()
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Check for an existing receipt
            |--------------------------------------------------------------------------
            |
            | The database unique constraint on transaction_id is the
            | final protection against duplicate callback insertion.
            |
            */

            $existing = DB::table('mpesa_c2b_transactions')
                ->where('transaction_id', $receiptNumber)
                ->exists();

            if ($existing) {
                Log::info('Duplicate M-Pesa C2B callback acknowledged.', [
                    'receipt' => $receiptNumber,
                    'channel' => $channel,
                ]);

                return response()->json(
                    $this->mpesaService->c2bAcceptedResponse()
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Prepare transaction record
            |--------------------------------------------------------------------------
            */

            $record = [
                'transaction_id' => $receiptNumber,
                'channel' => $channel,
                'business_shortcode' => $shortcode,

                'bill_reference' => $this->nullableString(
                    $transaction['account_reference'] ?? null
                ),

                'phone_number' => $this->nullableString(
                    $transaction['phone_number'] ?? null
                ),

                'amount' => $amount,

                'transacted_at' => $this->parseTransactionDate(
                    $transaction['transaction_date'] ?? null
                ),

                'account_balance' => isset(
                    $transaction['organization_account_balance']
                )
                    ? $transaction['organization_account_balance']
                    : null,

                // Allocation happens through the reconciliation screen.
                'pos_sale_id' => null,
                'pos_sale_payment_id' => null,

                'reconciliation_status' => 'received',

                'reconciliation_notes' =>
                    'Received from Safaricom. Awaiting payment reconciliation.',

                'raw_payload' => json_encode(
                    $payload,
                    JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                ),

                'created_at' => now(),
                'updated_at' => now(),
            ];

            /*
            |--------------------------------------------------------------------------
            | Save transaction
            |--------------------------------------------------------------------------
            */

            try {
                DB::table('mpesa_c2b_transactions')->insert($record);

            } catch (QueryException $exception) {

                // MySQL duplicate entry error.
                if (($exception->errorInfo[1] ?? null) == 1062) {
                    Log::info('Duplicate M-Pesa C2B receipt insertion prevented.', [
                        'receipt' => $receiptNumber,
                    ]);

                    return response()->json(
                        $this->mpesaService->c2bAcceptedResponse()
                    );
                }

                throw $exception;
            }

            /*
            |--------------------------------------------------------------------------
            | Log successful receipt
            |--------------------------------------------------------------------------
            */

            Log::info('M-Pesa C2B transaction successfully received.', [
                'receipt' => $receiptNumber,
                'channel' => $channel,
                'shortcode' => $shortcode,
                'amount' => $amount,
                'reference' => $record['bill_reference'],
            ]);

            return response()->json(
                $this->mpesaService->c2bAcceptedResponse()
            );

        } catch (Throwable $exception) {
            Log::error('M-Pesa C2B confirmation error.', [
                'message' => $exception->getMessage(),
                'exception' => get_class($exception),
                'payload' => $payload,
            ]);

            return response()->json(
                $this->mpesaService->c2bRejectedResponse()
            );
        }
    }

    /**
     * Identify the configured payment channel using its shortcode.
     */
    private function resolveChannel(?string $shortcode): ?string
    {
        if (!$shortcode) {
            return null;
        }

        $shortcode = trim($shortcode);

        $paybill = config('services.mpesa.paybill_shortcode')
            ?: config('services.mpesa.shortcode');

        $till = config('services.mpesa.till_shortcode');

        if (
            $paybill &&
            $shortcode === trim((string) $paybill)
        ) {
            return 'paybill';
        }

        if (
            $till &&
            $shortcode === trim((string) $till)
        ) {
            return 'till';
        }

        return null;
    }

    /**
     * Convert empty strings into null for optional database fields.
     */
    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Convert Safaricom transaction date into a database timestamp.
     */
    private function parseTransactionDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $value = trim((string) $value);

        try {
            if (preg_match('/^\d{14}$/', $value)) {
                return Carbon::createFromFormat(
                    'YmdHis',
                    $value,
                    config('app.timezone')
                )->format('Y-m-d H:i:s');
            }

            return Carbon::parse(
                $value,
                config('app.timezone')
            )->format('Y-m-d H:i:s');

        } catch (Throwable $exception) {
            Log::warning('Invalid M-Pesa C2B transaction date.', [
                'value' => $value,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
