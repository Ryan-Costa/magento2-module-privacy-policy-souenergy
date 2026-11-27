<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;

/**
 * Implementação padrão do aceite: guarda a versão aceita e a data em atributos EAV do cliente.
 */
class PolicyAcceptance implements PolicyAcceptanceInterface
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly Config $config,
        private readonly EventManagerInterface $eventManager,
        private readonly DateTime $dateTime
    ) {
    }

    public function mustAccept(int $customerId): bool
    {
        if (!$this->config->isEnabled()) {
            return false;
        }

        $customer = $this->customerRepository->getById($customerId);

        // Compara com a versão VIGENTE: se o admin publicar uma nova versão, todos aceitam de novo.
        return $this->getAcceptedVersion($customer) !== $this->config->getVersion();
    }

    public function accept(int $customerId): void
    {
        $version = $this->config->getVersion();
        $customer = $this->customerRepository->getById($customerId);

        $customer->setCustomAttribute(self::ATTRIBUTE_ACCEPTED_VERSION, $version);
        // Data em UTC, padrão do Magento; o admin converte para o fuso da loja ao exibir.
        $customer->setCustomAttribute(self::ATTRIBUTE_ACCEPTED_AT, $this->dateTime->gmtDate());
        // Salva pelo repository (service contract), o que também mantém o grid de clientes atualizado.
        $this->customerRepository->save($customer);

        // Ponto de extensão: outros módulos podem reagir ao aceite (ex.: gravar IP) sem alterar esta classe.
        $this->eventManager->dispatch(self::EVENT_ACCEPTED, [
            'customer' => $customer,
            'version' => $version,
        ]);
    }

    private function getAcceptedVersion(CustomerInterface $customer): string
    {
        $attribute = $customer->getCustomAttribute(self::ATTRIBUTE_ACCEPTED_VERSION);

        return $attribute ? (string) $attribute->getValue() : '';
    }
}
