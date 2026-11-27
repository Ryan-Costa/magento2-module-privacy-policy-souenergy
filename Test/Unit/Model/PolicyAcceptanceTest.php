<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Test\Unit\Model;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Indexer\IndexerInterface;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;
use RyanSouza\PrivacyPolicy\Model\Config;
use RyanSouza\PrivacyPolicy\Model\PolicyAcceptance;

/**
 * Testes unitários da regra de aceite, sem banco de dados.
 *
 * Stubs apenas devolvem valores (ex.: versão vigente); mocks verificam interações
 * (ex.: o cliente foi salvo uma vez, o evento foi disparado).
 */
class PolicyAcceptanceTest extends TestCase
{
    private const CUSTOMER_ID = 42;
    private const CURRENT_VERSION = '2';

    private CustomerRepositoryInterface&MockObject $customerRepository;
    private Config&Stub $config;
    private EventManagerInterface&MockObject $eventManager;
    private DateTime&Stub $dateTime;
    private IndexerRegistry&Stub $indexerRegistry;
    private PolicyAcceptance $service;

    protected function setUp(): void
    {
        $this->customerRepository = $this->createMock(CustomerRepositoryInterface::class);
        $this->config = $this->createStub(Config::class);
        $this->eventManager = $this->createMock(EventManagerInterface::class);
        $this->dateTime = $this->createStub(DateTime::class);
        $this->indexerRegistry = $this->createStub(IndexerRegistry::class);

        $this->service = new PolicyAcceptance(
            $this->customerRepository,
            $this->config,
            $this->eventManager,
            $this->dateTime,
            $this->indexerRegistry
        );
    }

    public function testMustAcceptIsFalseWhenNotificationIsDisabled(): void
    {
        $this->config->method('isEnabled')->willReturn(false);
        $this->customerRepository->expects($this->never())->method('getById');
        $this->eventManager->expects($this->never())->method('dispatch');

        $this->assertFalse($this->service->mustAccept(self::CUSTOMER_ID));
    }

    #[DataProvider('acceptedVersionProvider')]
    public function testMustAcceptComparesAcceptedVersionWithCurrentVersion(
        ?string $acceptedVersion,
        bool $expected
    ): void {
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getVersion')->willReturn(self::CURRENT_VERSION);
        $this->customerRepository->expects($this->once())
            ->method('getById')
            ->with(self::CUSTOMER_ID)
            ->willReturn($this->createCustomerWithAcceptedVersion($acceptedVersion));
        $this->eventManager->expects($this->never())->method('dispatch');

        $this->assertSame($expected, $this->service->mustAccept(self::CUSTOMER_ID));
    }

    public static function acceptedVersionProvider(): array
    {
        return [
            'never accepted' => [null, true],
            'accepted an older version' => ['1', true],
            'accepted the current version' => [self::CURRENT_VERSION, false],
        ];
    }

    public function testAcceptStoresVersionReindexesGridAndDispatchesEvent(): void
    {
        $gridIndexer = $this->createMock(IndexerInterface::class);
        $gridIndexer->expects($this->once())->method('reindexRow')->with(self::CUSTOMER_ID);
        $this->indexerRegistry->method('get')->willReturnMap([['customer_grid', $gridIndexer]]);

        $customer = $this->createStub(CustomerInterface::class);
        $storedAttributes = [];
        $customer->method('setCustomAttribute')->willReturnCallback(
            function (string $code, $value) use (&$storedAttributes, $customer) {
                $storedAttributes[$code] = $value;
                return $customer;
            }
        );

        $this->config->method('getVersion')->willReturn(self::CURRENT_VERSION);
        $this->dateTime->method('gmtDate')->willReturn('2026-11-27 12:00:00');
        $this->customerRepository->expects($this->once())
            ->method('getById')
            ->with(self::CUSTOMER_ID)
            ->willReturn($customer);
        $this->customerRepository->expects($this->once())->method('save')->with($customer);
        $this->eventManager->expects($this->once())->method('dispatch')->with(
            PolicyAcceptanceInterface::EVENT_ACCEPTED,
            ['customer' => $customer, 'version' => self::CURRENT_VERSION]
        );

        $this->service->accept(self::CUSTOMER_ID);

        $this->assertSame([
            PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_VERSION => self::CURRENT_VERSION,
            PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_AT => '2026-11-27 12:00:00',
        ], $storedAttributes);
    }

    private function createCustomerWithAcceptedVersion(?string $version): CustomerInterface&Stub
    {
        $attribute = null;
        if ($version !== null) {
            $attribute = $this->createStub(AttributeInterface::class);
            $attribute->method('getValue')->willReturn($version);
        }

        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getCustomAttribute')->willReturnMap([
            [PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_VERSION, $attribute],
        ]);

        return $customer;
    }
}
