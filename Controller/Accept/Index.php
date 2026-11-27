<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Controller\Accept;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Psr\Log\LoggerInterface;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;

/**
 * POST /privacypolicy/accept/index: registra o aceite do cliente logado.
 *
 * HttpPostActionInterface restringe a rota a POST, e o Magento valida o form_key (CSRF)
 * automaticamente. O controller não tem regra de negócio: apenas delega à interface.
 */
class Index implements HttpPostActionInterface
{
    public function __construct(
        private readonly CustomerSession $customerSession,
        private readonly PolicyAcceptanceInterface $policyAcceptance,
        private readonly JsonFactory $jsonFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();

        if (!$this->customerSession->isLoggedIn()) {
            return $result->setHttpResponseCode(401)->setData(['success' => false]);
        }

        try {
            $this->policyAcceptance->accept((int) $this->customerSession->getCustomerId());
        } catch (\Exception $e) {
            $this->logger->error('Privacy policy acceptance failed: ' . $e->getMessage());

            return $result->setHttpResponseCode(500)->setData([
                'success' => false,
                'message' => __('We could not save your acceptance. Please try again.'),
            ]);
        }

        return $result->setData(['success' => true]);
    }
}
