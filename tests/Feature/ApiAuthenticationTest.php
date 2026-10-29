<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    public function test_sensitive_api_endpoints_require_authentication(): void
    {
        $endpoints = [
            ['GET', '/api/user'],
            ['GET', '/api/subscriptions/dashboard'],
            ['POST', '/api/subscriptions/cancel'],
            ['POST', '/api/subscriptions/resume'],
            ['POST', '/api/subscriptions/checkout'],
            ['GET', '/api/subscriptions/invoices'],
            ['GET', '/api/teams/1/members'],
            ['POST', '/api/teams/1/members'],
            ['POST', '/api/teams/1/transfer-ownership'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);

            $response->assertStatus(401);
        }
    }
}
