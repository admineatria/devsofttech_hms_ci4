<?php

namespace App\Libraries\Abdm;

/**
 * AbdmConnectorFactory
 *
 * Instantiates the configured ABDM connector adapter.
 *
 * Usage:
 *   $connector = AbdmConnectorFactory::make();
 *   $result    = $connector->validateAbha('12345678901234');
 *
 * Configure via Config\AbdmConnector::$connector or .env:
 *   abdm.connector = eatria_bridge    # default — E-Atria ABDM Bridge Gateway
 *   abdm.connector = direct_abdm      # future — direct NHA/ABDM API calls
 */
class AbdmConnectorFactory
{
    /**
     * Build and return the configured connector adapter.
     *
     * @throws \InvalidArgumentException if the connector name is unknown
     */
    public static function make(): AbdmConnectorInterface
    {
        $config    = config('AbdmConnector');
        $connector = strtolower(trim((string) ($config->connector ?? 'eatria_bridge')));

        switch ($connector) {
            case 'direct_abdm':
            case 'direct':
                return new DirectAbdmConnector();

            case 'eatria_bridge':
            case 'eatria':
                return new EAtriaBridgeConnector();

            default:
                throw new \InvalidArgumentException(
                    "AbdmConnectorFactory: unknown connector '{$connector}'. "
                    . "Valid values: 'eatria_bridge', 'direct_abdm'."
                );
        }
    }
}
