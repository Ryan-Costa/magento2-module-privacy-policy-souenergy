# RyanSouza_PrivacyPolicy

Módulo Magento 2 que notifica os clientes sobre alterações na política de privacidade. Depois do login, se o cliente ainda não aceitou a **versão vigente** da política, a loja exibe um modal com o texto e um botão de confirmação. O aceite fica salvo, e o painel administrativo mostra no grid de clientes quem aceitou, qual versão e quando.

---

## Sumário

1. [Como cada requisito foi atendido](#1-como-cada-requisito-foi-atendido)
2. [Versões e compatibilidade](#2-versões-e-compatibilidade)
3. [Instalação](#3-instalação)
4. [Configuração](#4-configuração)
5. [Arquitetura](#5-arquitetura)
6. [Decisões técnicas e alternativas](#6-decisões-técnicas-e-alternativas)
7. [Extensibilidade](#7-extensibilidade)
8. [Testes](#8-testes)
9. [Limitações conhecidas e próximos passos](#9-limitações-conhecidas-e-próximos-passos)

---

## 1. Como cada requisito foi atendido

| Requisito | Solução |
|---|---|
| **1a.** Ativar e desativar a notificação | Campo *Enable Notification* em *Stores → Configuration → Customers → Customer Configuration → Privacy Policy Notification*. Quando ele está desativado, o bloco do modal não é renderizado (`ifconfig` no layout) e a regra de negócio responde que nenhum aceite é necessário. |
| **1b.** Texto da notificação com os termos | Os campos *Modal Title* e *Notification Text* são configuráveis por **store view** (permitem um texto por idioma) e aceitam HTML básico. |
| **2.** Não notificar quem já aceitou | O aceite guarda **a versão aceita** e a data. O modal aparece somente quando `versão aceita !== versão vigente`. Quando o admin altera a versão vigente, todos os clientes são notificados de novo. |
| **3.** Grid de clientes mostra o aceite | Em *Customers → All Customers*, a coluna **Accepted Current Policy** responde **Yes/No**: o cliente aceitou a versão **vigente**? As colunas *Privacy Policy Accepted Version* e *Privacy Policy Accepted At* mostram o detalhe (qual versão e quando), e podem ser filtradas. |

---

## 2. Versões e compatibilidade

| Item | Versão |
|---|---|
| Plataforma usada no desenvolvimento | **Mage-OS 3.6.0**, baseado no **Magento Open Source 2.4.9** |
| Compatibilidade | Magento Open Source / Adobe Commerce **2.4.x** e Mage-OS |
| PHP | 8.2, 8.3, 8.4 e 8.5 (desenvolvido e testado em PHP 8.5) |
| Ambiente local | [markshust/docker-magento](https://github.com/markshust/docker-magento) no Docker Desktop com WSL2 |
| Testes | PHPUnit 12 |

> O Mage-OS é um fork comunitário do Magento Open Source, com o mesmo código-base e a mesma arquitetura de módulos. O módulo usa apenas APIs públicas do framework, então funciona igual nas duas distribuições.

---

## 3. Instalação

### Opção A: `app/code` (desenvolvimento)

```bash
mkdir -p app/code/RyanSouza
git clone https://github.com/Ryan-Costa/magento2-module-privacy-policy-souenergy.git app/code/RyanSouza/PrivacyPolicy

bin/magento module:enable RyanSouza_PrivacyPolicy
bin/magento setup:upgrade
bin/magento indexer:reindex customer_grid
bin/magento cache:flush
```

### Opção B: Composer (distribuição)

```bash
composer config repositories.ryansouza-privacy-policy vcs https://github.com/Ryan-Costa/magento2-module-privacy-policy-souenergy.git
composer require ryansouza/module-privacy-policy:dev-main

bin/magento module:enable RyanSouza_PrivacyPolicy
bin/magento setup:upgrade
bin/magento indexer:reindex customer_grid
bin/magento cache:flush
```

Em produção, rode também `bin/magento setup:di:compile` e `bin/magento setup:static-content:deploy`.

**O que o `setup:upgrade` faz neste módulo:** aplica o Data Patch `AddPrivacyPolicyAttributes`, que cria os dois atributos de cliente. O patch roda uma única vez, fica registrado na tabela `patch_list` e é revertido se o módulo for desinstalado (`PatchRevertableInterface`).

### Como rodar um ambiente do zero (opcional)

```bash
mkdir -p ~/projetos/magento && cd ~/projetos/magento
curl -s https://raw.githubusercontent.com/markshust/docker-magento/master/lib/onelinesetup | bash -s -- magento.test mageos 3.6.0
# depois, instalar o módulo com a Opção A dentro de src/
```

Para desenvolvimento local, o 2FA do admin pode ser desativado com `bin/magento module:disable Magento_TwoFactorAuth`.

---

## 4. Configuração

**Stores → Configuration → Customers → Customer Configuration → Privacy Policy Notification**

| Campo | Escopo máximo | Descrição |
|---|---|---|
| Enable Notification | Website | Liga ou desliga a funcionalidade |
| Current Policy Version | Website | Versão vigente. **Alterar este valor faz todos os clientes aceitarem de novo.** |
| Modal Title | Store View | Título do modal |
| Notification Text | Store View | Texto do modal. Aceita as tags `p`, `a`, `strong`, `em`, `ul`, `ol`, `li` e `br`. |

O valor padrão vem de `etc/config.xml` e fica **desativado** depois da instalação, para que nada apareça na loja antes de o admin configurar.

---

## 5. Arquitetura

### Estrutura de arquivos

```
RyanSouza/PrivacyPolicy/
├── Api/
│   └── PolicyAcceptanceInterface.php       # Service contract: mustAccept() / accept() + constantes
├── Controller/Accept/
│   └── Index.php                           # POST privacypolicy/accept/index (JSON)
├── CustomerData/
│   └── PrivacyPolicy.php                   # Section "privacy-policy" (dados privados do cliente)
├── Model/
│   ├── Config.php                          # Leitura tipada da configuração (com fallback de escopo)
│   └── PolicyAcceptance.php                # Regra de negócio + persistência + evento
├── Setup/Patch/Data/
│   └── AddPrivacyPolicyAttributes.php      # Cria os atributos de cliente (EAV)
├── Test/Unit/Model/
│   └── PolicyAcceptanceTest.php            # Testes unitários da regra
├── Ui/Component/Listing/Column/
│   └── CurrentPolicyStatus.php             # Coluna Yes/No do grid (calculada ao exibir)
├── etc/
│   ├── module.xml                          # Nome + ordem de carregamento
│   ├── config.xml                          # Valores padrão
│   ├── di.xml                              # Interface → implementação
│   ├── adminhtml/system.xml                # Campos de configuração no admin
│   └── frontend/
│       ├── di.xml                          # Registra a section no SectionPool
│       ├── routes.xml                      # frontName "privacypolicy"
│       └── sections.xml                    # Invalida a section após o aceite
├── view/adminhtml/
│   └── ui_component/customer_listing.xml   # Adiciona a coluna Yes/No ao grid de clientes
├── view/frontend/
│   ├── layout/default.xml                  # Bloco em todas as páginas (com ifconfig)
│   ├── templates/modal.phtml               # Container + x-magento-init
│   └── web/js/privacy-policy-modal.js      # Lê a section e controla o modal
├── composer.json
├── registration.php
└── README.md
```

### Fluxo

```
┌──────────┐   login invalida todas as sections
│ Cliente  │──────────────────────────────────────────┐
└──────────┘                                          ▼
     │ GET página (HTML vindo do Full Page Cache, igual para todos)
     ▼
┌─────────────────────────────┐   GET /customer/section/load?sections=privacy-policy
│ privacy-policy-modal.js     │──────────────────────────────────────────────────────┐
│ (customerData.get)          │                                                       ▼
└─────────────────────────────┘                                  ┌───────────────────────────────┐
     │ mustAccept = true → abre o modal                          │ CustomerData\PrivacyPolicy    │
     │                                                           │   → PolicyAcceptanceInterface │
     │ clique em "I agree"                                       │       ::mustAccept()          │
     ▼                                                           └───────────────────────────────┘
POST /privacypolicy/accept/index (form_key)
     │
     ▼
Controller\Accept\Index → PolicyAcceptanceInterface::accept()
     │                         ├─ grava a versão e a data nos atributos do cliente
     │                         ├─ reindexa a linha do cliente no grid do admin
     │                         └─ dispara o evento ryansouza_privacy_policy_accepted
     ▼
sections.xml invalida "privacy-policy" → o JS recarrega → mustAccept = false → o modal fecha
```

### Responsabilidade de cada camada

- **`Api/`**: o contrato público. O controller e a section dependem **só** da interface, e não da implementação.
- **`Model/PolicyAcceptance`**: a única classe que conhece a regra ("a versão aceita é diferente da vigente?") e o meio de persistência.
- **`Model/Config`**: concentra as chaves de configuração (`customer/privacy_policy/*`). Nenhuma outra classe lê string de configuração.
- **`CustomerData` + JS**: a camada de apresentação, que respeita o cache de página.
- **`Controller`**: magro. Valida a sessão e delega à interface.

---

## 6. Decisões técnicas e alternativas

### Customer Data (section) × bloco não cacheável
As páginas do Magento ficam no **Full Page Cache**: o mesmo HTML é servido para todos os visitantes. Por isso, decidir no servidor "este cliente precisa ver o modal" serviria a decisão de um cliente para os outros. A alternativa comum, `cacheable="false"` no layout, **desativa o FPC da página inteira**, o que tem alto custo de performance.

**Escolha:** o bloco renderizado é genérico e cacheável, e a decisão vem da **section `privacy-policy`**, carregada por AJAX e guardada no `localStorage`. É o mesmo mecanismo que o Magento usa para o minicart e para o "Welcome, Fulano".

### Atributo EAV × tabela própria
| | Atributo EAV (**escolhido**) | Tabela própria `(customer_id, version, accepted_at)` |
|---|---|---|
| Integração com o grid | Automática (`is_used_in_grid`) | Exige estender o indexador `customer_grid` |
| Histórico de aceites | Não (guarda o último) | Sim, com trilha completa (útil para a LGPD) |
| Complexidade | Baixa | Média |

**Escolha:** EAV, **por trás de uma interface**. Para migrar para uma tabela com histórico, basta criar outra implementação de `PolicyAcceptanceInterface` e trocar a `preference` no `etc/di.xml`. O controller, a section e o JS continuam iguais.

### Versão manual × hash do texto
Gerar a versão automaticamente (por exemplo, com o hash do texto) obrigaria todos os clientes a aceitarem de novo **a cada correção de digitação**. Com a versão manual, **o negócio decide** quando a mudança é relevante.

### `CustomerRepositoryInterface::save()` × `saveAttribute()`
`saveAttribute()` grava só o atributo e é mais leve. Escolhi o **repository**, que é o *service contract* oficial e dispara os eventos padrão de cliente. O custo é carregar e salvar a entidade inteira, aceitável para uma ação que acontece uma vez por versão.

### Reindexar a linha do grid no aceite
O grid de clientes não lê o cliente direto: ele lê a tabela de índice `customer_grid_flat`. Com o indexador em **Update by Schedule** (padrão em muitos ambientes, inclusive no docker-magento), o índice só é atualizado quando o **cron** roda. Sem cron, o aceite fica salvo no cliente, mas o grid continua mostrando o valor antigo.

**Escolha:** depois de salvar, `accept()` chama `reindexRow($customerId)` no indexador `customer_grid`. O grid fica correto na hora, em qualquer modo e com ou sem cron, com o custo de reindexar uma única linha.

### Coluna "Accepted Current Policy" calculada na exibição
A versão aceita fica no índice, mas a versão **vigente** muda no admin a qualquer momento. Guardar o Yes/No no índice obrigaria a reindexar todos os clientes a cada nova versão. Por isso a coluna é um UI Component (`CurrentPolicyStatus`) que compara, **no momento da exibição**, a versão aceita com a vigente do website de cada cliente. Trocar a versão muda a coluna na hora, sem reindexar nada.

### O admin vê, mas não edita
Os atributos foram criados **sem** `used_in_forms`: o aceite aparece no grid, mas não pode ser alterado no formulário de edição do cliente. O aceite precisa ser um ato do cliente.

### Modal com botão de fechar
Se o cliente fechar o modal sem aceitar, ele **volta na próxima página**, até haver o aceite. A escolha evita bloquear a navegação por completo. Para um modal obrigatório, basta esconder o botão de fechar via CSS (`.privacy-policy-modal .action-close`).

### Segurança
- **CSRF:** o controller implementa `HttpPostActionInterface`, e o Magento valida o `form_key` automaticamente em POSTs do frontend.
- **XSS:** o texto configurado passa por `Escaper::escapeHtml()` com uma lista de tags permitidas antes de chegar ao navegador.
- **Autorização:** o controller retorna `401` se não houver um cliente logado.

---

## 7. Extensibilidade

### Reagir ao aceite sem alterar este módulo
Cada aceite dispara o evento **`ryansouza_privacy_policy_accepted`**, com `customer` (`CustomerInterface`) e `version`. Exemplo de outro módulo que grava o IP do cliente:

```xml
<!-- Vendor/Module/etc/frontend/events.xml -->
<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
        xsi:noNamespaceSchemaLocation="urn:magento:framework:Event/etc/events.xsd">
    <event name="ryansouza_privacy_policy_accepted">
        <observer name="vendor_log_privacy_acceptance_ip" instance="Vendor\Module\Observer\LogAcceptanceIp"/>
    </event>
</config>
```

```php
class LogAcceptanceIp implements \Magento\Framework\Event\ObserverInterface
{
    public function __construct(
        private readonly \Magento\Framework\HTTP\PhpEnvironment\RemoteAddress $remoteAddress,
        private readonly \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(\Magento\Framework\Event\Observer $observer): void
    {
        $this->logger->info('Privacy policy accepted', [
            'customer_id' => $observer->getData('customer')->getId(),
            'version' => $observer->getData('version'),
            'ip' => $this->remoteAddress->getRemoteAddress(),
        ]);
    }
}
```

### Trocar a implementação
```xml
<!-- Vendor/Module/etc/di.xml -->
<preference for="RyanSouza\PrivacyPolicy\Api\PolicyAcceptanceInterface"
            type="Vendor\Module\Model\PolicyAcceptanceWithHistory"/>
```

### Alterar o comportamento pontualmente
Como as classes recebem tudo por injeção de dependência, qualquer método público pode ser interceptado com um **plugin** (`before`/`after`/`around`). Por exemplo, um plugin `after` em `mustAccept()` poderia ignorar o aceite para um grupo de clientes.

---

## 8. Testes

### Testes unitários

Cobrem a regra de negócio de `PolicyAcceptance` sem banco de dados, usando mocks e stubs:

| Cenário | Resultado esperado |
|---|---|
| Notificação desativada | `mustAccept()` = `false`, sem consultar o cliente |
| Cliente nunca aceitou | `mustAccept()` = `true` |
| Cliente aceitou uma versão anterior | `mustAccept()` = `true` |
| Cliente aceitou a versão vigente | `mustAccept()` = `false` |
| `accept()` | grava a versão e a data (UTC), salva pelo repository, reindexa a linha do grid e dispara o evento |

Na raiz da instalação Magento:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist --no-extensions --testdox app/code/RyanSouza/PrivacyPolicy/Test/Unit
```

No ambiente markshust, prefixe o comando com `bin/cli`. O `--no-extensions` só evita um aviso da extensão Allure, que vem configurada no `phpunit.xml.dist` do Magento.

Saída esperada:

```
Policy Acceptance (RyanSouza\PrivacyPolicy\Test\Unit\Model\PolicyAcceptance)
 ✔ Must accept is false when notification is disabled
 ✔ Must accept compares accepted version with current version with never·accepted
 ✔ Must accept compares accepted version with current version with accepted·an·older·version
 ✔ Must accept compares accepted version with current version with accepted·the·current·version
 ✔ Accept stores version reindexes grid and dispatches event

OK (5 tests, 24 assertions)
```

### Roteiro de teste manual

1. **Ativar:** no admin, ative *Enable Notification*, mantenha a versão `1` e salve.
2. **Primeiro aceite:** na loja, crie uma conta. O modal aparece. Com o DevTools aberto na aba *Network*, clique em **I agree** e observe:
   - `POST /privacypolicy/accept/index` → `{"success":true}`
   - em seguida, `GET /customer/section/load/?sections=privacy-policy,...` → `"mustAccept": false`
   - o modal fecha
3. **Não repetir:** recarregue a página, navegue e faça logout e login. O modal **não aparece**.
4. **Grid:** em *Customers → All Customers*, o cliente aparece com **Accepted Current Policy = Yes**, versão `1` e a data do aceite. Se as colunas não estiverem visíveis, ative-as em *Columns*.
5. **Nova versão:** mude *Current Policy Version* para `2` e salve. Recarregue o grid: o mesmo cliente passa para **No** na hora, sem reindexar. Faça logout e login com ele na loja: o modal **volta**. Aceite, e o grid volta para **Yes**, com a versão `2`.
6. **Desativar:** desative a notificação. O modal não aparece para ninguém, e o bloco nem é renderizado no HTML.
7. **Escopo:** no admin, mude o escopo para *Default Store View*. Título e texto podem ser sobrescritos para essa store view (por exemplo, um texto em português), enquanto ativação e versão ficam no nível de website.
8. **Visitante:** sem login, `GET /customer/section/load/?sections=privacy-policy` retorna `{"privacy-policy":{"mustAccept":false}}`.

---

## 9. Limitações conhecidas e próximos passos

**Limitações**
- **Section em cache no navegador:** se o admin mudar a versão vigente, um cliente que **já está logado** só vê o modal quando a section expirar (60 minutos por padrão, em *Customer Configuration → Online Customers Options*) ou no próximo login.
- **Último aceite apenas:** o EAV guarda o aceite mais recente, e não o histórico completo.
- **Filtro da coluna Yes/No:** por ser calculada na exibição, a coluna *Accepted Current Policy* não é ordenável nem filtrável. Para filtrar, use a coluna *Privacy Policy Accepted Version*.

**Próximos passos**
- Implementação alternativa com tabela de histórico (`customer_id`, `version`, `accepted_at`, `ip`) para trilha de auditoria (LGPD)
- Tradução `i18n/pt_BR.csv` para os textos fixos ("I agree", rótulos do admin)
- Testes de integração (`dev/tests/integration`) cobrindo o Data Patch, o controller e a section
- Disponibilizar o aceite na API REST/GraphQL (para uma loja headless ou um app)
- Ação em massa no grid para "resetar aceite" de clientes selecionados
