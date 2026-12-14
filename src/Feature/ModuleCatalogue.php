<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Feature;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Module;
use Symfony\Component\Routing\RouterInterface;

/**
 * Spis naszych modułów: co istnieje, niezależnie od tego, co sklep ma u siebie.
 *
 * Rejestr możliwości (FeatureRegistry) mówi, co jest zainstalowane i zgłoszone.
 * Ten spis mówi, co w ogóle powstało, więc panel może pokazać także moduły,
 * których sklep jeszcze nie ma.
 *
 * Wersje i adresy paczek świadomie NIE są tutaj: przyjdą z pliku z listą wydań,
 * który silnik pobiera raz na dobę. Spis wkompilowany w moduł nigdy nie wiedziałby
 * o wydaniu nowszym niż on sam, czyli nie odpowiedziałby na pytanie o aktualizacje.
 */
final class ModuleCatalogue
{
    /** Konto, pod którym leżą wszystkie nasze moduły. */
    private const REPOSITORY_OWNER = 'quinceproject';

    /**
     * Nazwa i opis modułów, które są na liście wydań, a nie ma ich w `MODULES`.
     * Opisy to pierwsze zdanie z README modułu.
     *
     * @var array<string,array{0:string,1:string}>
     */
    private const OTHER_LABELS = [
        'quince_aifeed' => ['AI Feed', 'Product feeds for AI shopping assistants. Starts with ChatGPT.'],
        'quince_api' => ['API', 'Admin API endpoints for PrestaShop data the native API does not expose.'],
        'quince_block' => ['Blocks', 'Content blocks with display rules, a schedule and A/B tests, shown in hooks of your own.'],
        'quince_cmp' => ['Consents and cookies', 'Consents, cookies and terms in one place.'],
        'quince_events' => ['Events', 'Shop event log and outgoing delivery to external systems.'],
        'quince_gpsr' => ['Product safety', 'Product safety and the responsible economic operator on the product page.'],
        'quince_insight' => ['Insight', 'Google Analytics, Tag Manager, Merchant Center and Search Console in one place.'],
        'quince_notifuse' => ['Notifuse', 'Contacts, newsletter sign-ups and shop events in Notifuse.'],
        'quince_search_score' => ['Search Score', 'What customers search for, and what they click after searching.'],
        'quince_withdrawal' => ['Withdrawal', 'The right of withdrawal from a distance contract.'],
    ];

    /**
     * Ikony modułów spoza spisu MODULES (nazwy z makra ikon panelu). Moduł,
     * którego tu nie ma, dostaje ikonę neutralną.
     *
     * @var array<string,string>
     */
    private const OTHER_ICONS = [
        'quince_aifeed' => 'upload',
        'quince_api' => 'plug',
        'quince_block' => 'blocks',
        'quince_cmp' => 'cookie',
        'quince_events' => 'webhook',
        'quince_gpsr' => 'triangleAlert',
        'quince_insight' => 'chartLine',
        'quince_notifuse' => 'plug',
        'quince_search_score' => 'chartBar',
        'quince_withdrawal' => 'undo',
    ];

    /**
     * @var array<int,array{name:string,label:string,icon:string,type:?string,description:string}>
     */
    private const MODULES = [
        [
            'name' => 'quince_search',
            'label' => 'Search',
            'icon' => 'search',
            'type' => FeatureRegistry::TYPE_SEARCH,
            'description' => 'Search with a scope filter and product suggestions.',
        ],
        [
            'name' => 'quince_linkblocks',
            'label' => 'Link blocks',
            'icon' => 'link',
            'type' => FeatureRegistry::TYPE_FOOTER_LINKS,
            'description' => 'Blocks of links for the footer: categories, content pages and addresses of your own.',
        ],
        [
            'name' => 'quince_contacts',
            'label' => 'Contacts',
            'icon' => 'user',
            'type' => FeatureRegistry::TYPE_CONTACTS,
            'description' => 'The people behind the shop: photo, job title and phone, next to the products they know.',
        ],
        [
            'name' => 'quince_recaptcha',
            'label' => 'reCAPTCHA',
            'icon' => 'shield',
            'type' => FeatureRegistry::TYPE_CAPTCHA,
            'description' => 'Google reCAPTCHA on shop forms, on top of what the engine checks by itself.',
        ],
        [
            'name' => 'quince_omnibus',
            'label' => 'Price history',
            'icon' => 'history',
            'type' => FeatureRegistry::TYPE_PRICE_HISTORY,
            'description' => 'Records every price change and shows the lowest price before a reduction, as the Omnibus Directive requires.',
        ],
        [
            'name' => 'quince_offers',
            'label' => 'Offers',
            'icon' => 'file',
            'type' => FeatureRegistry::TYPE_OFFERS,
            'description' => 'A PDF quote for the products a customer picks, with its own number and a copy kept in the shop.',
        ],
        [
            'name' => 'quince_crossselling',
            'label' => 'Cross-selling',
            'icon' => 'cart',
            'type' => FeatureRegistry::TYPE_CROSS_SELLING,
            'description' => 'Products to add on the product page, in the cart and after the order, picked from order history, accessories, category and best sellers.',
        ],
        [
            'name' => 'quince_product_section',
            'label' => 'Product sections',
            'icon' => 'folder',
            'type' => FeatureRegistry::TYPE_PRODUCT_SECTION,
            'description' => 'A row of recommended products under the product list, set up separately for the category, brand, search, best sellers, new products, promotions and supplier pages.',
        ],
        [
            'name' => 'quince_slider',
            'label' => 'Slider',
            'icon' => 'image',
            'type' => FeatureRegistry::TYPE_SLIDER,
            'description' => 'A band of slides on the home page, also slides about a product with data from the catalogue.',
        ],
        [
            'name' => 'quince_blog',
            'label' => 'Blog',
            'icon' => 'newspaper',
            'type' => null,
            'description' => 'Multilingual blog with posts, categories, tags and teasers you can place anywhere in the theme.',
        ],
        [
            'name' => 'quince_dictionaries',
            'label' => 'Dictionaries',
            'icon' => 'bookOpen',
            'type' => 'dictionaries',
            'description' => 'Dictionaries for product data shared by many products, with their own levels and fields, shown on the product page as tables.',
        ],
        [
            'name' => 'quince_feature_rank',
            'label' => 'Feature rank',
            'icon' => 'layout',
            'type' => FeatureRegistry::TYPE_FEATURE_RANK,
            'description' => 'Orders the product features on the product page: first those filled in for most products of the category, without those with the same value everywhere.',
        ],
        [
            'name' => 'quince_qa',
            'label' => 'Questions & answers',
            'icon' => 'info',
            'type' => null,
            'description' => 'Customer questions about a product, answered by the shop and shown on the product page.',
        ],
        [
            'name' => 'quince_robots',
            'label' => 'Robots & AI',
            'icon' => 'bot',
            'type' => null,
            'description' => 'Decide which crawlers and AI agents may enter the shop, and see which of them actually come.',
        ],
        // quince_withdrawal NIE jest tu wpisany celowo: to moduł obsługi zamówień
        // (odstąpienie od umowy), nie wyglądu ani informacji o produkcie. Żyje
        // jako natywna zakładka PrestaShopa pod Customer Service, obok
        // "Zwrotów towaru", a nie jako pozycja w tym katalogu.
        // Menu i lista życzeń nie mają tu wpisu, bo są częścią silnika, nie dodatkiem.
        // Listę życzeń silnik prowadzi jako nakładkę na tabele blockwishlista:
        // jego frontend to aplikacja Vue, której nie da się ostylować, ale dane
        // i model zostają jego.
    ];

    private FeatureRegistry $registry;

    /**
     * Router panelu. Podaje go kontroler, bo tylko on ma go na pewno pod ręką:
     * `SymfonyContainer::getInstance()` w kontekście panelu zwraca `null`, więc
     * szukanie routera przez kontener gubi wszystkie pozycje modułów naraz.
     */
    private ?RouterInterface $router;

    public function __construct(?FeatureRegistry $registry = null, ?RouterInterface $router = null)
    {
        $this->registry = $registry ?? new FeatureRegistry();
        $this->router = $router;
    }

    /**
     * Stan każdego naszego modułu widziany przez silnik.
     *
     * Rozróżniamy trzy rzeczy, nie dwie: moduł może być wgrany na dysk, ale
     * niezainstalowany, i zainstalowany, ale wyłączony. Sprzedawca, który
     * wyłączył moduł i zapomniał, szuka potem błędu w ustawieniach.
     *
     * @return array<int,array{
     *     name:string, label:string, icon:string, description:string,
     *     present:bool, installed:bool, active:bool, version:?string, route:?string,
     *     repository:string
     * }>
     */
    public function all(): array
    {
        return $this->describe(self::MODULES);
    }

    /**
     * Moduły z listy wydań, których nie ma w spisie `MODULES`, np. wydane po
     * tej wersji silnika albo celowo spoza menu (Withdrawal). Do instalacji
     * muszą być widoczne wszystkie.
     *
     * @param string[] $names nazwy modułów z listy wydań
     *
     * @return array<int,array<string,mixed>>
     */
    public function others(array $names): array
    {
        $known = array_column(self::MODULES, 'name');
        $entries = [];

        foreach ($names as $name) {
            if ($name === 'quince_engine' || in_array($name, $known, true)) {
                continue;
            }
            $entries[] = [
                'name' => $name,
                'label' => self::OTHER_LABELS[$name][0] ?? ucwords(str_replace('_', ' ', (string) preg_replace('/^quince_/', '', $name))),
                'icon' => self::OTHER_ICONS[$name] ?? 'box',
                'type' => null,
                'description' => self::OTHER_LABELS[$name][1] ?? '',
            ];
        }

        // Ekranu ustawień tych modułów silnik nie zna, więc nie twierdzi, że go nie ma.
        return array_map(static fn (array $m): array => $m + ['listed' => false], $this->describe($entries));
    }

    /**
     * @param array<int,array{name:string,label:string,icon:string,type:?string,description:string}> $entries
     *
     * @return array<int,array<string,mixed>>
     */
    private function describe(array $entries): array
    {
        $out = [];

        foreach ($entries as $entry) {
            $module = Module::getInstanceByName($entry['name']);
            $installed = $module instanceof Module && Module::isInstalled($entry['name']);
            $active = $installed && Module::isEnabled($entry['name']);

            $out[] = [
                'name' => $entry['name'],
                'label' => $entry['label'],
                'icon' => $entry['icon'],
                'description' => $entry['description'],
                'present' => $module instanceof Module,
                'installed' => $installed,
                'active' => $active,
                'version' => $module instanceof Module ? (string) $module->version : null,
                'route' => $this->routeFor($entry),
                'repository' => self::repositoryFor($entry['name']),
            ];
        }

        return $out;
    }

    /**
     * Pozycje do nawigacji silnika: moduły, które zgłosiły własny ekran.
     *
     * Źródłem jest ZGŁOSZENIE MODUŁU, nie spis `MODULES`, żeby nowy moduł linii
     * pokazał się w menu bez wydawania nowej wersji silnika. Moduł sam podaje
     * nazwę, ikonę i trasę.
     *
     * Spis `MODULES` opisuje moduły, których w sklepie NIE MA. Tam sztywna lista
     * jest konieczna, bo silnik nie zapyta modułu, którego nie ma.
     *
     * Nazwa z modułu ma pierwszeństwo, ale spis służy jako zapas: nasze starsze
     * moduły zgłaszają się bez ikony i mają dostać swoją, a nie kółko zastępcze.
     *
     * @return array<int,array{label:string,icon:string,route:string}>
     */
    public function navItems(): array
    {
        $zeSpisu = [];

        foreach (self::MODULES as $entry) {
            $zeSpisu[$entry['name']] = $entry;
        }

        $out = [];

        foreach ($this->registry->panelEntries() as $pozycja) {
            if (!Module::isEnabled($pozycja['module']) || !$this->trasaIstnieje($pozycja['route'])) {
                continue;
            }

            $wpis = $zeSpisu[$pozycja['module']] ?? null;

            $out[] = [
                'label' => $wpis['label'] ?? $pozycja['label'],
                'icon' => $wpis['icon'] ?? $pozycja['icon'],
                'route' => $pozycja['route'],
            ];
        }

        return $out;
    }

    /**
     * Czy trasa o tej nazwie w ogóle istnieje.
     *
     * Trasę podaje moduł w zgłoszeniu, a może ją podać z literówką albo zgłosić
     * się, zanim doda kontroler.
     * Bez tego sprawdzenia szablon próbuje zbudować odnośnik i **kładzie cały
     * panel**, łącznie z ekranami, które z tym modułem nie mają nic wspólnego.
     *
     * Rejestr obiecuje, że moduł napisany pod nowszy silnik nie wywróci starszego.
     * Ta metoda jest miejscem, w którym ta obietnica jest dotrzymywana po stronie
     * menu: pominięta pozycja to brak jednego odnośnika, a nie martwy panel.
     */
    private function trasaIstnieje(string $nazwa): bool
    {
        // Bez routera nie umiemy sprawdzić, więc POKAZUJEMY pozycję. Ukrycie
        // wszystkiego, czego nie dało się zweryfikować, kasuje całą grupę
        // „Moduły" w miejscach, gdzie routera nie podano.
        if ($this->router === null) {
            return true;
        }

        return $this->router->getRouteCollection()->get($nazwa) !== null;
    }

    /** Nazwa repozytorium jest zawsze nazwą modułu. */
    public static function repositoryFor(string $moduleName): string
    {
        return 'https://github.com/' . self::REPOSITORY_OWNER . '/' . $moduleName;
    }

    /**
     * Trasa do ustawień bierze się ze zgłoszenia modułu, nie ze spisu: to moduł
     * wie, jak nazwał swoją stronę, a silnik ma się tego nie domyślać.
     *
     * @param array{name:string,type:?string} $entry
     */
    private function routeFor(array $entry): ?string
    {
        if ($entry['type'] !== null) {
            foreach ($this->registry->providersFor($entry['type']) as $provider) {
                if ($provider['module'] === $entry['name'] && $provider['route']) {
                    return $provider['route'];
                }
            }
        }

        // Ekran z pozycji menu: to samo zgłoszenie, z którego silnik buduje menu
        // po lewej. Mają je także moduły, które nie dostarczają żadnej funkcji
        // z rejestru (blog, pytania, roboty).
        foreach ($this->registry->panelEntries() as $pozycja) {
            if ($pozycja['module'] === $entry['name'] && $this->trasaIstnieje($pozycja['route'])) {
                return $pozycja['route'];
            }
        }

        return null;
    }
}
