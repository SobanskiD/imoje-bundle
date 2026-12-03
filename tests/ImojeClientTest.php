<?php
declare(strict_types=1);

namespace Sobanski\ImojeBundle\Tests;

use PHPUnit\Framework\TestCase;
use Sobanski\ImojeBundle\Client\ImojeClient;
use Sobanski\ImojeBundle\Config\ImojeConfig;
use Sobanski\ImojeBundle\Dto\CreatePaymentRequest;
use Sobanski\ImojeBundle\Dto\PaymentCustomer;
use Sobanski\ImojeBundle\ImojeApiException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ImojeClientTest extends TestCase
{


    public function testCreatePaymentSuccess(): void{

        $paymentRequest = $this->createPaymentRequest();
        $client = $this->createImojeClient();
        $response = $client->createPayment($paymentRequest);
        $this->assertSame('payment_id', $response->id);
        $this->assertSame('https://api.imoje.pl/v1', $response->url);
        $this->assertSame(10000, $response->amount);
        $this->assertTrue($response->isActive);
    }

    public function test401StatusCode(): void
    {
        $paymentRequest = $this->createPaymentRequest();
        $client = $this->createImojeClient(['http_code'=>401]);
        $this->expectException(ImojeApiException::class);
        $response = $client->createPayment($paymentRequest);
    }

    public function testInvalidData(): void
    {
        $paymentRequest = $this->createPaymentRequest();
        $client = $this->createImojeClient(invalidData: true);
        $this->expectException(ImojeApiException::class);
        $response = $client->createPayment($paymentRequest);
    }

    private function createPaymentRequest(): CreatePaymentRequest{
        $paymentRequest = new CreatePaymentRequest(
            10000,
            'PLN',
            'order_id',
            new PaymentCustomer('John', 'Doe', 'john.doe@example.com')
        );

        return $paymentRequest;
    }

    private function createImojeClient(array $overrides = [], bool $invalidData = false): ImojeClient
    {
        $payload = $invalidData ? ['invalid_payment'=> []] :
            [
                'payment' => [
                    'id' => 'payment_id',
                    'url'=> 'https://api.imoje.pl/v1',
                    'orderId' => 'order_id',
                    'amount' => 10000,
                    'currency' => 'currency',
                    'status' => 'status',
                    'isActive' => true,
                ],
            ];
        $mockResponse = new MockResponse(json_encode($payload),$overrides);
        $config = new ImojeConfig(
            'merchant_id',
            'service_id',
            'service_key',
            'api_token',
            false
        );
        $client = new ImojeClient(
            $config,
            new MockHttpClient($mockResponse),
        );

        return $client;
    }


}