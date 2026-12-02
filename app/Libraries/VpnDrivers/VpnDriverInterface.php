<?php

namespace App\Libraries\VpnDrivers;

interface VpnDriverInterface
{
    /**
     * Provision/Add VPN user on server
     */
    public function addAccount(array $router, array $accountData): array;

    /**
     * Remove VPN user from server
     */
    public function deleteAccount(array $router, array $accountData): bool;

    /**
     * Generate MikroTik client configuration script
     */
    public function generateClientScript(array $router, array $accountData): string;

    /**
     * Setup/Configure Server Environment (1-Click Automated Setup)
     */
    public function setupServer(array $router): array;

    /**
     * Test Server Connectivity & Health
     */
    public function testConnection(array $router): array;
}
