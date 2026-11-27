<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;
use RyanSouza\PrivacyPolicy\Model\Config;

/**
 * Coluna calculada no momento da exibição: compara a versão aceita (vinda do índice do grid)
 * com a versão vigente do website do cliente. Por ser calculada, não depende de reindexação
 * quando o admin publica uma nova versão.
 */
class CurrentPolicyStatus extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly Config $config,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        // A versão tem escopo de website: busca uma vez por website e reaproveita nas demais linhas.
        $currentVersions = [];
        foreach ($dataSource['data']['items'] as &$item) {
            $websiteId = (int) ($item['website_id'] ?? 0);
            $currentVersions[$websiteId] ??= $this->config->getVersionForWebsite($websiteId);

            $accepted = (string) ($item[PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_VERSION] ?? '');
            $item[$this->getData('name')] = $accepted !== '' && $accepted === $currentVersions[$websiteId]
                ? __('Yes')
                : __('No');
        }

        return $dataSource;
    }
}
