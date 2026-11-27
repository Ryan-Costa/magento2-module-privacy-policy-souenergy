<?php
declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

/**
 * Registra esta pasta como o módulo RyanSouza_PrivacyPolicy.
 * Também é executado pelo autoload do Composer quando o módulo é instalado em vendor/.
 */
ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'RyanSouza_PrivacyPolicy',
    __DIR__
);
