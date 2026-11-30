<p align="center">
    <a href="https://sylius.com" target="_blank">
        <img src="https://demo.sylius.com/assets/shop/img/logo.png" />
    </a>
</p>

<h1 align="center">Coliship Colissimo Export Plugin</h1>

<p align="center">Export Colissimo thought laposte web service with Sylius .</p>
<p align="center">/!\ Currently in alpha /!\</p>

## Quickstart

Install & configure [BitBagCommerce / SyliusShippingExportPlugin](https://github.com/BitBagCommerce/SyliusShippingExportPlugin).



```
$ composer require waaz/coliship-plugin
```

Add plugin dependencies to your `config/bundles.php` file:

```php
return [
  // ...
  Waaz\SyliusColishipPlugin\WaazSyliusColishipPlugin::class => ['all' => true],
];
```

Import required config in your `config/packages/_sylius.yaml` file :  
⚠️ **ONLY** if you want to use cn23/weight configuration in admin.


```yaml
# config/packages/_sylius.yaml

imports:
  ...
  - { resource: "@WaazSyliusColishipPlugin/Resources/config/grid.yml"}
```

Import routing in your `config/routes.yaml` file:

```yaml
waaz_coliship_export_plugin:
  resource: "@WaazSyliusColishipPlugin/Resources/config/routing.yml"
  prefix: /admin
```

Extend bitbag shipping entity
```php
<?php

declare(strict_types=1);

namespace App\Entity\Shipping;

// [...]
use Sylius\Component\Core\Model\Shipment as BaseShipment;
use Waaz\SyliusColishipPlugin\Model\ShippingExportTrait;

/**
 * @ORM\Entity
 * @ORM\Table(name="sylius_shipment")
 */
class Shipment extends BaseShipment
{
    use ShippingExportTrait;
}
```

Update your database

```
$ bin/console doctrine:schema:update --force
```

If you want API Endpoint to generate labels, add this to your route.yml

```yaml
waaz_api_coliship_export:
    resource: "@WaazSyliusColishipPlugin/Resources/config/routing_api.yml"
```

Then configure your new Coliship gateway 

<img src="doc/config.png" />

