<?php
declare(strict_types=1);

namespace RyanSouza\PrivacyPolicy\Setup\Patch\Data;

use Magento\Customer\Model\Customer;
use Magento\Customer\Model\ResourceModel\Attribute as AttributeResource;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Eav\Model\Entity\Attribute\SetFactory as AttributeSetFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface;

/**
 * Cria os atributos de cliente que guardam o aceite (versão e data).
 *
 * Roda uma única vez no setup:upgrade (fica registrado na tabela patch_list)
 * e é desfeito em revert() caso o módulo seja desinstalado.
 */
class AddPrivacyPolicyAttributes implements DataPatchInterface, PatchRevertableInterface
{
    private const ATTRIBUTES = [
        PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_VERSION => [
            'type' => 'varchar',
            'input' => 'text',
            'label' => 'Privacy Policy Accepted Version',
            'position' => 1000,
        ],
        PolicyAcceptanceInterface::ATTRIBUTE_ACCEPTED_AT => [
            'type' => 'datetime',
            'input' => 'date',
            'label' => 'Privacy Policy Accepted At',
            'position' => 1010,
        ],
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly CustomerSetupFactory $customerSetupFactory,
        private readonly AttributeSetFactory $attributeSetFactory,
        private readonly AttributeResource $attributeResource
    ) {
    }

    public function apply(): self
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $customerSetup = $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $attributeSetId = (int) $customerSetup->getEavConfig()
            ->getEntityType(Customer::ENTITY)
            ->getDefaultAttributeSetId();
        $attributeGroupId = (int) $this->attributeSetFactory->create()->getDefaultGroupId($attributeSetId);

        foreach (self::ATTRIBUTES as $code => $definition) {
            // visible=false e sem used_in_forms: o admin vê o aceite no grid, mas não consegue editá-lo.
            // is_used_in_grid/is_visible_in_grid: o indexador copia o valor para customer_grid_flat
            // e o grid de clientes cria as colunas automaticamente.
            $customerSetup->addAttribute(Customer::ENTITY, $code, $definition + [
                'required' => false,
                'visible' => false,
                'system' => false,
                'user_defined' => true,
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'is_searchable_in_grid' => false,
            ]);

            // Vincula o atributo ao conjunto/grupo padrão de cliente; sem isso o repository não persiste o valor.
            $attribute = $customerSetup->getEavConfig()->getAttribute(Customer::ENTITY, $code);
            $attribute->addData([
                'attribute_set_id' => $attributeSetId,
                'attribute_group_id' => $attributeGroupId,
            ]);
            $this->attributeResource->save($attribute);
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    public function revert(): void
    {
        $customerSetup = $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup]);
        foreach (array_keys(self::ATTRIBUTES) as $code) {
            $customerSetup->removeAttribute(Customer::ENTITY, $code);
        }
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
