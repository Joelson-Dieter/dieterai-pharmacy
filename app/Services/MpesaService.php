<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MpesaService
{
    /**
     * Get the configured Daraja environment.
     */
    protected function environment(): string
    {
        return strtolower(
            (string) config('services.mpesa.environment', 'sandbox')
        );
    }

    /**
     * Get the Safaricom Daraja base URL.
     */
    protected function baseUrl(): string
    {
        return $this->environment() === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /**
     * Get the configured request timeout.
     */
    protected function timeout(): int
    {
        return max(5, (int) config('services.mpesa.timeout', 30));
    }

    /**
     * Get the shortcode for a payment channel.
     *
     * Supported channels: paybill, till.
     */
    protected function shortcodeForChannel(string $channel): string
    {
        $channel = strtolower(trim($channel));

        $shortcode = match ($channel) {
            'paybill' => config('services.mpesa.paybill_shortcode')
                ?: config('services.mpesa.shortcode'),

            // Never silently substitute a Paybill shortcode for a Till.
            'till' => config('services.mpesa.till_shortcode'),

            default => null,
        };

        if (empty($shortcode)) {
            throw new RuntimeException(
                "M-Pesa {$channel} shortcode is not configured."
            );
        }

        return trim((string) $shortcode);
    }

    /**
     * Get the passkey for a payment channel.
     */
    protected function passkeyForChannel(string $channel): string
    {
        $channel = strtolower(trim($channel));

        $passkey = match ($channel) {
            'paybill' => config('services.mpesa.paybill_passkey')
                ?: config('services.mpesa.passkey'),

            'till' => config('services.mpesa.till_passkey')
                ?: config('services.mpesa.passkey'),

            default => null,
        };

        if (empty($passkey)) {
            throw new RuntimeException(
                "M-Pesa {$channel} passkey is not configured."
            );
        }

        return trim((string) $passkey);
    }

    /**
     * Get and cache the Daraja OAuth access token.
     */
    public function getAccessToken(): string
    {
        $consumerKey = config('services.mpesa.consumer_key');
        $consumerSecret = config('services.mpesa.consumer_secret');

        if (empty($consumerKey) || empty($consumerSecret)) {
            throw new RuntimeException(
                'M-Pesa Consumer Key and Consumer Secret are not configured.'
            );
        }

        $cacheKey = 'daraja_access_token_' . hash(
            'sha256',
            (string) $consumerKey
        );

        $cachedToken = Cache::get($cacheKey);

        if (!empty($cachedToken)) {
            return (string) $cachedToken;
        }

        $response = Http::acceptJson()
            ->withBasicAuth($consumerKey, $consumerSecret)
            ->timeout($this->timeout())
            ->get(
                $this->baseUrl() . '/oauth/v1/generate',
                [
                    'grant_type' => 'client_credentials',
                ]
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Unable to authenticate with Safaricom Daraja: '
                . $response->body()
            );
        }

        $data = $response->json();

        $accessToken = is_array($data)
            ? ($data['access_token'] ?? null)
            : null;

        if (empty($accessToken)) {
            throw new RuntimeException(
                'Safaricom did not return an access token.'
            );
        }

        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        Cache::put(
            $cacheKey,
            $accessToken,
            now()->addSeconds(max(60, $expiresIn - 60))
        );

        return (string) $accessToken;
    }

    /**
     * Normalize a Kenyan phone number to 254XXXXXXXXX.
     */
    public function normalizePhoneNumber(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', trim($phone));

        if (strlen($phone) === 10 && str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (
            strlen($phone) === 9 &&
            in_array(substr($phone, 0, 1), ['1', '7'], true)
        ) {
            $phone = '254' . $phone;
        }

        if (!preg_match('/^254[17][0-9]{8}$/', $phone)) {
            throw new RuntimeException(
                'Invalid Kenyan M-Pesa phone number. '
                . 'Use a valid number such as 0712345678.'
            );
        }

        return $phone;
    }

    /**
     * Generate the Daraja STK Push password.
     */
    protected function generatePassword(
        string $timestamp,
        ?string $shortcode = null,
        ?string $passkey = null
    ): string {
        $shortcode = $shortcode
            ?: config('services.mpesa.shortcode');

        $passkey = $passkey
            ?: config('services.mpesa.passkey');

        if (empty($shortcode) || empty($passkey)) {
            throw new RuntimeException(
                'M-Pesa Shortcode or Passkey is not configured.'
            );
        }

        return base64_encode(
            (string) $shortcode . (string) $passkey . $timestamp
        );
    }

    /**
     * Initiate an M-Pesa STK Push.
     *
     * Supports:
     * - CustomerPayBillOnline
     * - CustomerBuyGoodsOnline
     *
     * A successful response means Safaricom accepted the request.
     * It does not mean the customer has paid.
     */
    public function initiateStkPush(
        string $phone,
        int|float $amount,
        string $accountReference,
        ?string $description = null
    ): array {
        $transactionType = config(
            'services.mpesa.transaction_type',
            'CustomerPayBillOnline'
        );

        if (!in_array(
            $transactionType,
            [
                'CustomerPayBillOnline',
                'CustomerBuyGoodsOnline',
            ],
            true
        )) {
            throw new RuntimeException(
                'Invalid M-Pesa STK transaction type.'
            );
        }

        $channel = $transactionType === 'CustomerBuyGoodsOnline'
            ? 'till'
            : 'paybill';

        $shortcode = $this->shortcodeForChannel($channel);
        $passkey = $this->passkeyForChannel($channel);

        $callbackUrl = config('services.mpesa.callback_url');

        if (
            empty(config('services.mpesa.consumer_key')) ||
            empty(config('services.mpesa.consumer_secret'))
        ) {
            throw new RuntimeException(
                'M-Pesa Daraja credentials are not configured.'
            );
        }

        $this->validatePublicCallbackUrl(
            $callbackUrl,
            'STK Push'
        );

        if (!is_numeric($amount) || (float) $amount < 1) {
            throw new RuntimeException(
                'M-Pesa payment amount must be at least KSh 1.'
            );
        }

        // Daraja STK Push accepts whole KSh amounts.
        if ((float) $amount !== (float) (int) $amount) {
            throw new RuntimeException(
                'M-Pesa STK Push amount must be a whole KSh amount.'
            );
        }

        $amount = (int) $amount;
        $phone = $this->normalizePhoneNumber($phone);

        $timestamp = now()->format('YmdHis');

        $password = $this->generatePassword(
            $timestamp,
            $shortcode,
            $passkey
        );

        $accountReference = Str::upper(
            preg_replace(
                '/[^A-Za-z0-9]/',
                '',
                $accountReference
            )
        );

        $accountReference = substr($accountReference, 0, 12);

        if (empty($accountReference)) {
            throw new RuntimeException(
                'A valid M-Pesa account reference is required.'
            );
        }

        $description = $description
            ?: config(
                'services.mpesa.transaction_description',
                'Pharmacy Payment'
            );

        $description = substr(
            preg_replace('/[^A-Za-z0-9 ]/', '', $description),
            0,
            13
        );

        if (empty(trim($description))) {
            $description = 'Pharmacy';
        }

        $payload = [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => $transactionType,
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => $shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => $accountReference,
            'TransactionDesc' => $description,
        ];

        $response = Http::acceptJson()
            ->withToken($this->getAccessToken())
            ->timeout($this->timeout())
            ->post(
                $this->baseUrl() . '/mpesa/stkpush/v1/processrequest',
                $payload
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Safaricom STK Push request failed: '
                . $response->body()
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Safaricom returned an invalid STK Push response.'
            );
        }

        if ((string) ($data['ResponseCode'] ?? '') !== '0') {
            throw new RuntimeException(
                $data['ResponseDescription']
                ?? $data['errorMessage']
                ?? 'Safaricom did not accept the STK Push request.'
            );
        }

        if (empty($data['CheckoutRequestID'])) {
            throw new RuntimeException(
                'Safaricom accepted the request but did not return '
                . 'a CheckoutRequestID.'
            );
        }

        return [
            'success' => true,
            'channel' => $channel,
            'shortcode' => $shortcode,
            'merchant_request_id' => $data['MerchantRequestID'] ?? null,
            'checkout_request_id' => $data['CheckoutRequestID'],
            'response_code' => $data['ResponseCode'],
            'response_description' => $data['ResponseDescription'] ?? null,
            'customer_message' => $data['CustomerMessage'] ?? null,
            'phone_number' => $phone,
            'amount' => $amount,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Direct Paybill and Till C2B Integration
    |--------------------------------------------------------------------------
    */

    /**
     * Register C2B validation and confirmation URLs with Safaricom.
     *
     * Register each supported shortcode separately.
     */
    public function registerC2bUrls(string $channel): array
    {
        $channel = strtolower(trim($channel));

        if (!in_array($channel, ['paybill', 'till'], true)) {
            throw new RuntimeException(
                'Invalid M-Pesa C2B channel. Use paybill or till.'
            );
        }

        $shortcode = $this->shortcodeForChannel($channel);

        $validationUrl = config(
            "services.mpesa.{$channel}_validation_url"
        ) ?: config('services.mpesa.c2b_validation_url');

        $confirmationUrl = config(
            "services.mpesa.{$channel}_confirmation_url"
        ) ?: config('services.mpesa.c2b_confirmation_url');

        $this->validatePublicCallbackUrl(
            $validationUrl,
            "{$channel} validation"
        );

        $this->validatePublicCallbackUrl(
            $confirmationUrl,
            "{$channel} confirmation"
        );

        $responseType = config(
            'services.mpesa.c2b_response_type',
            'Completed'
        );

        if (!in_array(
            $responseType,
            ['Completed', 'Cancelled'],
            true
        )) {
            throw new RuntimeException(
                'Invalid M-Pesa C2B ResponseType.'
            );
        }

        $payload = [
            'ShortCode' => $shortcode,
            'ResponseType' => $responseType,
            'ConfirmationURL' => $confirmationUrl,
            'ValidationURL' => $validationUrl,
        ];

        $response = Http::acceptJson()
            ->withToken($this->getAccessToken())
            ->timeout($this->timeout())
            ->post(
                $this->baseUrl() . '/mpesa/c2b/v2/registerurl',
                $payload
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                "Safaricom {$channel} C2B URL registration failed: "
                . $response->body()
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Safaricom returned an invalid C2B registration response.'
            );
        }

        // Check the API-level result as well as the HTTP status.
        if (
            isset($data['ResponseCode']) &&
            (string) $data['ResponseCode'] !== '0'
        ) {
            throw new RuntimeException(
                $data['ResponseDescription']
                ?? $data['errorMessage']
                ?? "Safaricom rejected {$channel} C2B URL registration."
            );
        }

        return [
            'success' => true,
            'channel' => $channel,
            'shortcode' => $shortcode,
            'validation_url' => $validationUrl,
            'confirmation_url' => $confirmationUrl,
            'response' => $data,
        ];
    }

    /**
     * Register C2B URLs for both configured channels.
     *
     * Each channel is registered separately.
     */
    public function registerAllC2bUrls(): array
    {
        $results = [];

        foreach (['paybill', 'till'] as $channel) {
            $shortcode = $channel === 'paybill'
                ? (
                    config('services.mpesa.paybill_shortcode')
                    ?: config('services.mpesa.shortcode')
                )
                : config('services.mpesa.till_shortcode');

            if (empty($shortcode)) {
                $results[$channel] = [
                    'success' => false,
                    'skipped' => true,
                    'message' => 'No shortcode configured.',
                ];

                continue;
            }

            try {
                $results[$channel] = $this->registerC2bUrls($channel);
            } catch (\Throwable $exception) {
                $results[$channel] = [
                    'success' => false,
                    'skipped' => false,
                    'message' => $exception->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Ensure callback URLs are valid public HTTPS URLs.
     */
    protected function validatePublicCallbackUrl(
        ?string $url,
        string $description
    ): void {
        if (
            empty($url) ||
            !filter_var($url, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
        ) {
            throw new RuntimeException(
                "A valid public HTTPS M-Pesa {$description} callback URL is required."
            );
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if (
            in_array($host, ['localhost', '127.0.0.1'], true) ||
            str_ends_with($host, '.test') ||
            str_ends_with($host, '.local')
        ) {
            throw new RuntimeException(
                "The M-Pesa {$description} callback URL must use a publicly accessible domain."
            );
        }
    }

    /**
     * Normalize a direct Till or Paybill C2B confirmation payload.
     *
     * This method extracts transaction details only.
     * It does not allocate payments or update sales.
     */
    public function normalizeC2bTransaction(array $payload): array
    {
        $receiptNumber = trim(
            (string) ($payload['TransID'] ?? '')
        );

        if ($receiptNumber === '') {
            throw new RuntimeException(
                'The M-Pesa C2B notification has no transaction receipt number.'
            );
        }

        $amount = $payload['TransAmount'] ?? null;

        if (!is_numeric($amount) || (float) $amount <= 0) {
            throw new RuntimeException(
                'The M-Pesa C2B notification has an invalid transaction amount.'
            );
        }

        $businessShortcode = trim(
            (string) ($payload['BusinessShortCode'] ?? '')
        );

        if ($businessShortcode === '') {
            throw new RuntimeException(
                'The M-Pesa C2B notification has no business shortcode.'
            );
        }

        /*
         * MSISDN may be absent or may not be in a directly usable
         * Kenyan phone-number format. Do not discard an otherwise
         * valid payment notification because of this field.
         */
        $phone = null;
        $rawPhone = $payload['MSISDN'] ?? null;

        if (!empty($rawPhone)) {
            try {
                $phone = $this->normalizePhoneNumber(
                    (string) $rawPhone
                );
            } catch (RuntimeException) {
                $phone = null;
            }
        }

        $accountReference = trim(
            (string) (
                $payload['BillRefNumber']
                ?? $payload['InvoiceNumber']
                ?? ''
            )
        );

        $transactionDate = trim(
            (string) ($payload['TransTime'] ?? '')
        );

        $accountBalance = $payload['OrgAccountBalance'] ?? null;

        return [
            'receipt_number' => $receiptNumber,
            'amount' => (float) $amount,
            'phone_number' => $phone,
            'business_shortcode' => $businessShortcode,
            'account_reference' => $accountReference ?: null,
            'transaction_date' => $transactionDate ?: null,
            'first_name' => $payload['FirstName'] ?? null,
            'middle_name' => $payload['MiddleName'] ?? null,
            'last_name' => $payload['LastName'] ?? null,
            'organization_account_balance' => is_numeric($accountBalance)
                ? (float) $accountBalance
                : null,
            'raw_payload' => $payload,
        ];
    }

    /**
     * Standard successful C2B validation response.
     */
    public function c2bAcceptedResponse(): array
    {
        return [
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted',
        ];
    }

    /**
     * Standard rejected C2B validation response.
     */
    public function c2bRejectedResponse(
        string $reason = 'Rejected'
    ): array {
        return [
            'ResultCode' => 1,
            'ResultDesc' => $reason,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | STK Push Status and Verification
    |--------------------------------------------------------------------------
    */

    /**
     * Query the status of an STK Push request directly with Safaricom.
     */
    public function queryStkPushStatus(
        string $checkoutRequestId
    ): array {
        $checkoutRequestId = trim($checkoutRequestId);

        if (
            $checkoutRequestId === '' ||
            strlen($checkoutRequestId) > 150
        ) {
            throw new RuntimeException(
                'A valid Safaricom CheckoutRequestID is required.'
            );
        }

        $transactionType = config(
            'services.mpesa.transaction_type',
            'CustomerPayBillOnline'
        );

        $channel = $transactionType === 'CustomerBuyGoodsOnline'
            ? 'till'
            : 'paybill';

        $shortcode = $this->shortcodeForChannel($channel);
        $passkey = $this->passkeyForChannel($channel);

        $timestamp = now()->format('YmdHis');

        $payload = [
            'BusinessShortCode' => $shortcode,
            'Password' => $this->generatePassword(
                $timestamp,
                $shortcode,
                $passkey
            ),
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ];

        $response = Http::acceptJson()
            ->withToken($this->getAccessToken())
            ->timeout($this->timeout())
            ->post(
                $this->baseUrl() . '/mpesa/stkpushquery/v1/query',
                $payload
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'Safaricom STK status query failed: '
                . $response->body()
            );
        }

        $data = $response->json();

        if (!is_array($data)) {
            throw new RuntimeException(
                'Safaricom returned an invalid STK status response.'
            );
        }

        if (
            isset($data['CheckoutRequestID']) &&
            !hash_equals(
                $checkoutRequestId,
                (string) $data['CheckoutRequestID']
            )
        ) {
            throw new RuntimeException(
                'Safaricom returned a different CheckoutRequestID.'
            );
        }

        if ((string) ($data['ResponseCode'] ?? '') !== '0') {
            throw new RuntimeException(
                $data['ResponseDescription']
                ?? $data['errorMessage']
                ?? 'Safaricom did not accept the STK status query.'
            );
        }

        return [
            'success' => true,
            'checkout_request_id' => $data['CheckoutRequestID']
                ?? $checkoutRequestId,
            'merchant_request_id' => $data['MerchantRequestID'] ?? null,
            'result_code' => isset($data['ResultCode'])
                ? (string) $data['ResultCode']
                : null,
            'result_description' => $data['ResultDesc'] ?? null,
            'is_completed' => isset($data['ResultCode'])
                && (string) $data['ResultCode'] === '0',
            'is_pending' => !array_key_exists('ResultCode', $data),
            'raw_response' => $data,
        ];
    }

    /**
     * Verify a successful STK callback against Safaricom's STK Query API.
     *
     * This method does not update the database.
     */
    public function verifySuccessfulStkCallback(
        array $callback,
        int|float $expectedAmount,
        string $expectedPhone
    ): array {
        $checkoutRequestId = trim(
            (string) ($callback['CheckoutRequestID'] ?? '')
        );

        if ($checkoutRequestId === '') {
            throw new RuntimeException(
                'The callback does not contain a CheckoutRequestID.'
            );
        }

        if ((string) ($callback['ResultCode'] ?? '') !== '0') {
            throw new RuntimeException(
                'The STK callback does not indicate a successful payment.'
            );
        }

        $metadataItems = $callback['CallbackMetadata']['Item'] ?? null;

        if (!is_array($metadataItems)) {
            throw new RuntimeException(
                'The successful callback does not contain payment metadata.'
            );
        }

        $metadata = [];

        foreach ($metadataItems as $item) {
            if (!is_array($item) || !isset($item['Name'])) {
                continue;
            }

            $metadata[(string) $item['Name']] = $item['Value'] ?? null;
        }

        $receiptNumber = trim(
            (string) ($metadata['MpesaReceiptNumber'] ?? '')
        );

        if ($receiptNumber === '') {
            throw new RuntimeException(
                'The callback does not contain an M-Pesa receipt number.'
            );
        }

        $callbackAmount = $metadata['Amount'] ?? null;

        if (!is_numeric($callbackAmount)) {
            throw new RuntimeException(
                'The callback does not contain a valid payment amount.'
            );
        }

        $callbackAmount = (float) $callbackAmount;
        $expectedAmount = (float) $expectedAmount;

        if (abs($callbackAmount - $expectedAmount) > 0.001) {
            throw new RuntimeException(
                'The M-Pesa callback amount does not match the pending payment.'
            );
        }

        $callbackPhone = $metadata['PhoneNumber'] ?? null;

        if (!is_numeric($callbackPhone)) {
            throw new RuntimeException(
                'The callback does not contain a valid customer phone number.'
            );
        }

        $callbackPhone = $this->normalizePhoneNumber(
            (string) $callbackPhone
        );

        $expectedPhone = $this->normalizePhoneNumber(
            $expectedPhone
        );

        if (!hash_equals($expectedPhone, $callbackPhone)) {
            throw new RuntimeException(
                'The M-Pesa callback phone number does not match the pending payment.'
            );
        }

        // Independently verify the transaction with Safaricom.
        $query = $this->queryStkPushStatus(
            $checkoutRequestId
        );

        if (!$query['is_completed']) {
            throw new RuntimeException(
                $query['result_description']
                ?: 'Safaricom has not confirmed this payment as completed.'
            );
        }

        if (
            !empty($query['checkout_request_id']) &&
            !hash_equals(
                $checkoutRequestId,
                (string) $query['checkout_request_id']
            )
        ) {
            throw new RuntimeException(
                'The Safaricom status response does not match the callback request.'
            );
        }

        return [
            'verified' => true,
            'checkout_request_id' => $checkoutRequestId,
            'merchant_request_id' => $callback['MerchantRequestID'] ?? null,
            'receipt_number' => $receiptNumber,
            'amount' => $callbackAmount,
            'phone_number' => $callbackPhone,
            'transaction_date' => $metadata['TransactionDate'] ?? null,
            'result_description' => $callback['ResultDesc'] ?? null,
            'query_result' => $query,
        ];
    }
}
