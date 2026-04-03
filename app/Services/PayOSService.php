<?php

namespace App\Services;

use PayOS\PayOS;
use Exception;

class PayOSService
{
    protected int $requestTimeoutSeconds;

    protected $payOS;

    public function __construct()
    {
        $partnerCode = config('payos.partner_code');
        $this->requestTimeoutSeconds = max(3, (int) config('payos.request_timeout', 8));
        
        if (!empty($partnerCode)) {
            $this->payOS = new PayOS(
                config('payos.client_id'),
                config('payos.api_key'),
                config('payos.checksum_key'),
                $partnerCode
            );
        } else {
            $this->payOS = new PayOS(
                config('payos.client_id'),
                config('payos.api_key'),
                config('payos.checksum_key')
            );
        }
    }

    /**
     * Create payment link for course enrollment
     *
     * @param array $orderData
     * @return array
     */
    public function createPaymentLink($orderData)
    {
        try {
            $data = [
                "orderCode" => $orderData['order_code'],
                "amount" => $orderData['amount'],
                "description" => $orderData['description'],
                "returnUrl" => $orderData['return_url'] ?? config('payos.return_url'),
                "cancelUrl" => $orderData['cancel_url'] ?? config('payos.cancel_url'),
                "items" => $orderData['items'] ?? null,
                "buyerName" => $orderData['buyer_name'] ?? null,
                "buyerEmail" => $orderData['buyer_email'] ?? null,
                "buyerPhone" => $orderData['buyer_phone'] ?? null,
                "buyerAddress" => $orderData['buyer_address'] ?? null,
                "expiredAt" => $orderData['expired_at'] ?? null,
            ];

            $response = $this->payOS->createPaymentLink($data);
            return [
                'success' => true,
                'data' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get payment information
     *
     * @param int $orderCode
     * @return array
     */
    public function getPaymentInfo($orderCode)
    {
        try {
            $response = $this->performPaymentInfoRequest($orderCode);
            return [
                'success' => true,
                'data' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Cancel payment link
     *
     * @param int $orderCode
     * @param string|null $reason
     * @return array
     */
    public function cancelPaymentLink($orderCode, $reason = null)
    {
        try {
            $response = $this->payOS->cancelPaymentLink($orderCode, $reason);
            return [
                'success' => true,
                'data' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Verify webhook data
     *
     * @param array $webhookData
     * @return array
     */
    public function verifyWebhookData($webhookData)
    {
        try {
            $response = $this->payOS->verifyPaymentWebhookData($webhookData);
            return [
                'success' => true,
                'data' => $response
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Confirm webhook URL
     *
     * @param string $webhookUrl
     * @return array
     */
    public function confirmWebhook($webhookUrl = null)
    {
        try {
            $url = $webhookUrl ?? config('payos.webhook_url');
            $this->payOS->confirmWebhook($url);
            return [
                'success' => true,
                'message' => 'Đã xác nhận webhook thành công.'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    protected function performPaymentInfoRequest(string|int $orderCode): array
    {
        $request = curl_init();

        curl_setopt($request, CURLOPT_URL, 'https://api-merchant.payos.vn/v2/payment-requests/' . urlencode((string) $orderCode));
        curl_setopt($request, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($request, CURLOPT_HTTPHEADER, [
            'x-client-id: ' . config('payos.client_id'),
            'x-api-key: ' . config('payos.api_key'),
            'Content-Type: application/json',
        ]);
        curl_setopt($request, CURLOPT_CONNECTTIMEOUT, $this->requestTimeoutSeconds);
        curl_setopt($request, CURLOPT_TIMEOUT, $this->requestTimeoutSeconds);

        $rawResponse = curl_exec($request);

        if ($rawResponse === false) {
            $error = curl_error($request) ?: 'Không thể kết nối PayOS.';
            curl_close($request);

            throw new Exception($error);
        }

        $statusCode = (int) curl_getinfo($request, CURLINFO_HTTP_CODE);
        curl_close($request);

        $payload = json_decode((string) $rawResponse, true);

        if (!is_array($payload)) {
            throw new Exception('PayOS trả về dữ liệu không hợp lệ.');
        }

        if (($payload['code'] ?? null) === '00' && isset($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }

        $message = $payload['desc'] ?? $payload['message'] ?? ('PayOS request failed with HTTP ' . $statusCode . '.');

        throw new Exception((string) $message);
    }
}
