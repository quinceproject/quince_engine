<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

use PrestaShop\PrestaShop\Adapter\EntityTranslation\EntityTranslatorFactory;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use Symfony\Contracts\Translation\TranslatorInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 0.10.38: zakładki silnika tłumaczą się na każdy język sklepu.
 *
 * Dotąd nazwy siedziały tylko w `tab_lang`, wpisane przy instalacji po angielsku,
 * więc sklep z innym językiem pokazywał je po angielsku. Zakładki dostają
 * `wording` i `wording_domain`: z nich rdzeń tłumaczy nazwę (TabTranslator),
 * także przy doinstalowaniu kolejnego języka.
 *
 * Odświeżenie nazw obejmuje całe menu, więc przy okazji tłumaczy też zakładki
 * pozostałych modułów Quince, które `wording` już mają.
 *
 * Tylko klasy rdzenia: w trakcie aktualizacji w pamięci siedzą jeszcze stare
 * klasy modułu (stała `MenuOrder::PARENT` wpisana tu wprost).
 *
 * @param Module $module
 */
function upgrade_module_0_10_38($module): bool
{
    $zakladki = [
        'AdminQuinceEngine' => 'Quince Engine',
        'AdminQuinceProject' => 'Quince project',
        // Kopia gałęzi, którą rdzeń robi przy pierwszym dziecku (`duplicateParentIfAlone`).
        'AdminQuinceProject_MTR' => 'Quince project',
        'AdminQuince' => 'Quince',
        'AdminQuince_MTR' => 'Quince',
    ];

    foreach ($zakladki as $klasa => $nazwa) {
        Db::getInstance()->update(
            'tab',
            ['wording' => pSQL($nazwa), 'wording_domain' => pSQL('Modules.Quinceengine.Admin')],
            "`class_name` = '" . pSQL($klasa) . "'"
        );
    }

    // Nazwy we wszystkich językach od nowa, z tłumaczeń modułów.
    $container = SymfonyContainer::getInstance();

    if ($container !== null) {
        $translator = $container->get(TranslatorInterface::class);
        $loader = $container->get('prestashop.translation.translator_language_loader');
        $loader->setIsAdminContext(true);

        foreach (Language::getLanguages(false) as $language) {
            try {
                $loader->loadLanguage($translator, $language['locale'], true, null);
                (new EntityTranslatorFactory($translator))->buildFromTableName('tab', $language['locale'])
                    ->translate((int) $language['id_lang'], (int) Context::getContext()->shop->id);
            } catch (Throwable $e) {
                // Nieudane odświeżenie nie może zatrzymać aktualizacji; nazwy zostają, jakie były.
            }
        }
    }

    return true;
}
