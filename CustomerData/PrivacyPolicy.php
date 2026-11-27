<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\CustomerData;

use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Customer\Helper\Session\CurrentCustomer;
use Magento\Framework\Escaper;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;
use RyanSouza\PrivacyPolicy\Model\Config;

/**
 * Section "privacy-policy": dados privados do cliente que decidem se o modal deve abrir.
 *
 * As páginas ficam no Full Page Cache (mesmo HTML para todos), então a decisão não pode ser
 * tomada no template. O navegador busca esta section por AJAX (/customer/section/load) e
 * a guarda no localStorage, como o Magento faz com o minicart.
 */
class PrivacyPolicy implements SectionSourceInterface
{
    /** Tags HTML permitidas no texto configurado no admin (proteção contra XSS). */
    private const ALLOWED_TAGS = ['p', 'a', 'strong', 'em', 'ul', 'ol', 'li', 'br'];

    public function __construct(
        private readonly CurrentCustomer $currentCustomer,
        private readonly PolicyAcceptanceInterface $policyAcceptance,
        private readonly Config $config,
        private readonly Escaper $escaper
    ) {
    }

    public function getSectionData(): array
    {
        $customerId = (int) $this->currentCustomer->getCustomerId();

        // Visitante (sem login) ou cliente que já aceitou a versão vigente: nada a exibir.
        if (!$customerId || !$this->policyAcceptance->mustAccept($customerId)) {
            return ['mustAccept' => false];
        }

        return [
            'mustAccept' => true,
            'version' => $this->config->getVersion(),
            'title' => $this->escaper->escapeHtml($this->config->getTitle()),
            'content' => $this->escaper->escapeHtml($this->config->getContent(), self::ALLOWED_TAGS),
        ];
    }
}
