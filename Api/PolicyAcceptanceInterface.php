<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Api;

/**
 * Contrato público (service contract) do aceite da política de privacidade.
 *
 * Controller e section dependem apenas desta interface, nunca da implementação,
 * que é definida em etc/di.xml e pode ser substituída por outro módulo.
 */
interface PolicyAcceptanceInterface
{
    /** Atributo do cliente com a versão da política que ele aceitou. */
    public const ATTRIBUTE_ACCEPTED_VERSION = 'privacy_policy_accepted_version';

    /** Atributo do cliente com a data/hora (UTC) do aceite. */
    public const ATTRIBUTE_ACCEPTED_AT = 'privacy_policy_accepted_at';

    /** Evento disparado após cada aceite. Recebe "customer" e "version". */
    public const EVENT_ACCEPTED = 'ryansouza_privacy_policy_accepted';

    /**
     * Indica se o cliente ainda precisa aceitar a versão vigente da política.
     */
    public function mustAccept(int $customerId): bool;

    /**
     * Registra que o cliente aceitou a versão vigente da política.
     */
    public function accept(int $customerId): void;
}
