<?php

declare(strict_types=1);

namespace Waaz\SyliusColishipPlugin\Api;

interface SoapClientInterface
{
    public function createShipment(array $requestData);
}
