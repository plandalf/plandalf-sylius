<?php
declare(strict_types=1);
use Symplify\EasyCodingStandard\Config\ECSConfig;
return static function (ECSConfig $config): void {
    $config->import((getenv('SYLIUS_VENDOR') ?: __DIR__.'/.sandbox/shop/vendor').'/sylius-labs/coding-standard/ecs.php');
    $config->paths(['src','migrations']);
};
