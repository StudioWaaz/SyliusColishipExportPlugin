<?php

declare(strict_types=1);

namespace Waaz\SyliusColishipPlugin\EventListener;

use Waaz\SyliusColishipPlugin\Api\ShippingLabelFetcher;
use Waaz\SyliusColishipPlugin\Api\ShippingLabelFetcherInterface;
use BitBag\SyliusShippingExportPlugin\Entity\ShippingExportInterface;
use BitBag\SyliusShippingExportPlugin\Repository\ShippingExportRepository;
use Doctrine\Persistence\ObjectManager;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Filesystem\Filesystem;
use Webmozart\Assert\Assert;

#[AsEventListener(
    event: 'bitbag.shipping_export.export_shipment',
    method: 'exportShipment',
)]
class ShippingExportEventListener
{
    public const GATEWAY_CODE = 'coliship';

    /** @var Filesystem */
    private $filesystem;

    /** @var ObjectManager */
    private $shippingExportRepository;

    /** @var string */
    private $shippingLabelsPath;

    private ShippingLabelFetcherInterface $shippingLabelFetcher;

    public function __construct(
        Filesystem $filesystem,
        #[Autowire(service: 'bitbag.repository.shipping_export')]
        ShippingExportRepository $shippingExportRepository,
        #[Autowire('%bitbag.shipping_labels_path%')]
        string $shippingLabelsPath,
        #[Autowire(service: ShippingLabelFetcher::class)]
        ShippingLabelFetcherInterface $shippingLabelFetcher
    ) {
        $this->filesystem = $filesystem;
        $this->shippingExportRepository = $shippingExportRepository;
        $this->shippingLabelsPath = $shippingLabelsPath;
        $this->shippingLabelFetcher = $shippingLabelFetcher;
    }

    public function exportShipment(ResourceControllerEvent $event): void
    {
        $shippingExport = $event->getSubject();   
        Assert::isInstanceOf($shippingExport, ShippingExportInterface::class);

        $shippingGateway = $shippingExport->getShippingGateway();
        Assert::notNull($shippingGateway);

        if (self::GATEWAY_CODE !== $shippingGateway->getCode()) {
            return;
        }

        $shipment = $shippingExport->getShipment();

        $weight = ($shipment->getWeight() > 0) ? $shipment->getWeight() : ($shipment->getShippingWeight() / 1000);
        if ($weight === null) {
            $weight = 0;
        }

        $this->shippingLabelFetcher->createShipment($shippingGateway, $shipment, $weight);

        $labelContent = $this->shippingLabelFetcher->getLabelContent();
        if (empty($labelContent)) {
            return;
        }

        $shippingExport->getShipment()->setTracking($labelContent['parcelNumber']);
        $this->saveShippingLabel($shippingExport, $labelContent['label'], 'pdf'); // Save label

        if ($labelContent['cn23'] !== null) {
            $this->saveCn23Label($shippingExport, $labelContent['cn23'], 'pdf'); // Save CN23
        }

        $this->markShipmentAsExported($shippingExport); // Mark shipment as "Exported"
    }

    public function saveShippingLabel(
        ShippingExportInterface $shippingExport,
        string $labelContent,
        string $labelExtension
    ): void {
        $labelPath = $this->shippingLabelsPath
            . '/' . $this->getFilename($shippingExport)
            . '.' . $labelExtension;

        $this->filesystem->dumpFile($labelPath, $labelContent);
        $shippingExport->setLabelPath($labelPath);

        $this->shippingExportRepository->add($shippingExport);
    }

    public function saveCn23Label(
        ShippingExportInterface $shippingExport,
        string $labelContent,
        string $labelExtension
    ): void {
        $labelPath = $this->shippingLabelsPath
            . '/' . $this->getFilename($shippingExport)
            . '_cn23.' . $labelExtension;

        $this->filesystem->dumpFile($labelPath, $labelContent);
    }

    private function getFilename(ShippingExportInterface $shippingExport): string
    {
        $shipment = $shippingExport->getShipment();
        Assert::notNull($shipment);

        $order = $shipment->getOrder();
        Assert::notNull($order);

        $orderNumber = $order->getNumber();

        $shipmentId = $shipment->getId();

        return implode(
            '_',
            [
                $shipmentId,
                preg_replace('~[^A-Za-z0-9]~', '', $orderNumber),
            ]
        );
    }

    private function markShipmentAsExported(ShippingExportInterface $shippingExport): void
    {
        $shippingExport->setState(ShippingExportInterface::STATE_EXPORTED);
        $shippingExport->setExportedAt(new \DateTime());

        $this->shippingExportRepository->add($shippingExport);
    }
}
