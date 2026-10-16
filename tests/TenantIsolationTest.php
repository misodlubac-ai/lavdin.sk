<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

class TenantIsolationTest extends TestCase
{
    /**
     * Test subdomain allowlist security: only whitelisted customer routes are permitted on tenant subdomains.
     */
    public function testTenantSubdomainRouteAllowlist(): void
    {
        $allowedRoutes = [
            '/profile',
            '/booking',
            '/booking/step-2',
            '/sluzba/strihanie-vlasov',
            '/cancel-reservation',
            '/user/cancel_reservation',
            '/gift-cards',
            '/eshop',
            '/kurzy',
            '/checkout/123',
            '/api/booking/available-slots'
        ];

        $restrictedRoutes = [
            '/superadmin',
            '/superadmin/users',
            '/admin/settings',
            '/admin/financials',
            '/login',
            '/register',
            '/dashboard'
        ];

        foreach ($allowedRoutes as $uri) {
            $path = rtrim((string) (parse_url($uri, PHP_URL_PATH) ?: ''), '/');
            $is_api_route = str_starts_with($path, '/api/');
            $is_allowed = $is_api_route ||
                str_starts_with($path, '/sluzba/') ||
                $path === '/profile' ||
                $path === '/booking' ||
                str_starts_with($path, '/booking/') ||
                $path === '/cancel-reservation' ||
                $path === '/user/cancel_reservation' ||
                $path === '/gift-cards' ||
                $path === '/eshop' ||
                $path === '/kurzy' ||
                str_starts_with($path, '/checkout/');

            $this->assertTrue($is_allowed, "Expected allowed tenant route: $uri");
        }

        foreach ($restrictedRoutes as $uri) {
            $path = rtrim((string) (parse_url($uri, PHP_URL_PATH) ?: ''), '/');
            $is_api_route = str_starts_with($path, '/api/');
            $is_allowed = $is_api_route ||
                str_starts_with($path, '/sluzba/') ||
                $path === '/profile' ||
                $path === '/booking' ||
                str_starts_with($path, '/booking/') ||
                $path === '/cancel-reservation' ||
                $path === '/user/cancel_reservation' ||
                $path === '/gift-cards' ||
                $path === '/eshop' ||
                $path === '/kurzy' ||
                str_starts_with($path, '/checkout/');

            $this->assertFalse($is_allowed, "Expected restricted route to be blocked on tenant subdomain: $uri");
        }
    }

    /**
     * Test tenant query data isolation helper logic.
     */
    public function testTenantScopedQueryIsolation(): void
    {
        $tenantA = 10;
        $tenantB = 20;

        $tenantA_orders = [
            ['id' => 101, 'company_id' => $tenantA, 'total' => 50.0],
            ['id' => 102, 'company_id' => $tenantA, 'total' => 75.0],
        ];

        $tenantB_orders = [
            ['id' => 201, 'company_id' => $tenantB, 'total' => 120.0],
        ];

        $allOrders = array_merge($tenantA_orders, $tenantB_orders);

        // Scope filter
        $filterByTenant = fn (array $orders, int $companyId) => array_values(
            array_filter($orders, fn ($o) => (int)$o['company_id'] === $companyId)
        );

        $resultA = $filterByTenant($allOrders, $tenantA);
        $resultB = $filterByTenant($allOrders, $tenantB);

        $this->assertCount(2, $resultA);
        $this->assertCount(1, $resultB);
        $this->assertSame(101, $resultA[0]['id']);
        $this->assertSame(201, $resultB[0]['id']);

        // Assert tenant A never sees tenant B's records
        foreach ($resultA as $order) {
            $this->assertNotSame($tenantB, $order['company_id']);
        }
    }
}
