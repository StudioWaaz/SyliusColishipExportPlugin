<?php

declare(strict_types=1);

namespace Tests\Waaz\SyliusColishipPlugin\Application\Entity;

use Sylius\Component\Core\Model\Shipment as BaseShipment;
use Waaz\SyliusColishipPlugin\Model\ShippingExportTrait;
use Sylius\Component\Core\Model\ShipmentInterface;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="sylius_shipment")
 */
class Shipment extends BaseShipment implements ShipmentInterface
{
    use ShippingExportTrait;
}