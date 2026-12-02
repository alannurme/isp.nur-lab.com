<?php

namespace App\Libraries\VpnDrivers;

class VpnDriverFactory
{
    /**
     * Get instance of VPN Driver based on router/vpn type
     * 
     * @param array $router
     * @return VpnDriverInterface
     */
    public static function getDriver(array $router): VpnDriverInterface
    {
        $serverType = strtolower($router['server_type'] ?? '');
        $vpnType    = strtolower($router['vpn_type'] ?? '');

        if ($serverType === 'vps' || $vpnType === 'vps') {
            return new WireguardVpsDriver();
        }

        switch ($vpnType) {
            case 'l2tp':
                return new L2tpDriver();
            case 'pptp':
                return new PptpDriver();
            case 'wireguard':
            case 'wg':
                return new WireguardDriver();
            case 'ovpn':
            default:
                return new OvpnDriver();
        }
    }
}
