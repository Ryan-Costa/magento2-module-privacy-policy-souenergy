<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Leitura tipada da configuração do módulo (customer/privacy_policy/*).
 *
 * É o único lugar que conhece as chaves de configuração. O escopo SCOPE_STORE resolve o
 * fallback automaticamente: store view -> website -> default. Sem $storeId, usa a loja atual.
 */
class Config
{
    private const XML_PATH_ENABLED = 'customer/privacy_policy/enabled';
    private const XML_PATH_VERSION = 'customer/privacy_policy/version';
    private const XML_PATH_TITLE = 'customer/privacy_policy/title';
    private const XML_PATH_CONTENT = 'customer/privacy_policy/content';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getVersion(?int $storeId = null): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_VERSION, ScopeInterface::SCOPE_STORE, $storeId));
    }

    /**
     * Versão vigente de um website específico. Usado no admin, onde não existe "loja atual"
     * e a versão (escopo website) precisa ser lida para o website de cada cliente.
     */
    public function getVersionForWebsite(int $websiteId): string
    {
        return trim((string) $this->scopeConfig->getValue(self::XML_PATH_VERSION, ScopeInterface::SCOPE_WEBSITE, $websiteId));
    }

    public function getTitle(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_TITLE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getContent(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(self::XML_PATH_CONTENT, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
