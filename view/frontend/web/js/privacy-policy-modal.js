/**
 * Controla o modal da política de privacidade.
 *
 * Lê a section "privacy-policy" (dados privados do cliente) e abre o modal quando
 * mustAccept = true. A section é um observable: sempre que ela muda, render() é chamado.
 */
define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'Magento_Ui/js/modal/modal',
    'mage/translate',
    'mage/cookies'
], function ($, customerData, modal, $t) {
    'use strict';

    return function (config, element) {
        var $element = $(element),
            section = customerData.get('privacy-policy'),
            initialized = false;

        // Envia o aceite. O form_key é obrigatório: o Magento valida CSRF em todo POST do frontend.
        function accept() {
            $.ajax({
                url: config.acceptUrl,
                type: 'POST',
                dataType: 'json',
                data: { form_key: $.mage.cookies.get('form_key') },
                showLoader: true
            });
            // Não fechamos o modal aqui: o sections.xml invalida a section após o POST,
            // o Magento a recarrega (mustAccept = false) e o render() fecha o modal.
            // Assim existe uma única fonte de verdade: a section.
        }

        // Abre ou fecha o modal de acordo com os dados da section.
        function render(data) {
            if (!data || !data.mustAccept) {
                if (initialized) {
                    $element.modal('closeModal');
                }
                return;
            }

            // O conteúdo já chega filtrado pelo servidor (Escaper com tags permitidas).
            $element.find('[data-role="content"]').html(data.content);

            // O widget de modal do Magento é criado uma única vez e reaproveitado.
            if (!initialized) {
                modal({
                    title: data.title,
                    type: 'popup',
                    responsive: true,
                    clickableOverlay: false,
                    modalClass: 'privacy-policy-modal',
                    buttons: [{
                        text: $t('I agree'),
                        class: 'action primary',
                        click: accept
                    }]
                }, $element);
                initialized = true;
            }

            $element.modal('openModal');
        }

        // Reage a futuras mudanças da section e avalia o estado atual ao carregar a página.
        section.subscribe(render);
        render(section());
    };
});
