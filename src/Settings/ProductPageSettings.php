<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Settings;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Configuration;

/**
 * Układ strony produktu: strefy, elementy, kolejność, włączniki szczegółów.
 *
 * Jeden model stref, dwa sposoby ich rozstawienia. W układzie trzykolumnowym
 * `opis` jest środkową kolumną; w dwukolumnowym nie ma jej wcale, a jej elementy
 * wchodzą do `zakup`, nad blok cen. To inne przypisanie elementów do stref,
 * dlatego rozstawienie trzymamy osobno dla każdego układu.
 *
 * Strefy nazywamy rolą, nigdy pozycją. „Kolumna druga" po przełączeniu układu
 * wskazywałaby na nic.
 *
 * Dla każdego elementu zapisujemy:
 *  - włącznik,
 *  - strefę i miejsce w niej,
 *  - włączniki szczegółów (np. czy w kodach ma być EAN).
 *
 * Między elementy można wstawić hook modułu.
 *
 * Spis elementów pochodzi z makiet `quince/makiety/strona-produktu*.html`
 * oraz z docs/17-strefy-i-elementy-strony-produktu.md.
 */
final class ProductPageSettings
{
    private const PREFIX = 'QUINCE_PDP_';

    public const LAYOUT_THREE = 'three';
    public const LAYOUT_TWO = 'two';

    /**
     * Strefy w kolejności, w jakiej stoją na stronie.
     *
     * `layouts` mówi, w których układach strefa istnieje. Panel nie pokazuje
     * strefy jako miejsca docelowego w układzie, w którym jej nie ma.
     *
     * @var array<string,array{label:string,note:string,layouts:string[]}>
     */
    private const ZONES = [
        // Tylko układ trzykolumnowy. Przy dwóch kolumnach nad galerią nie ma
        // czego stawiać: nazwa, ocena i reszta karty należą wtedy do panelu
        // zakupu, tak jak w makiecie `strona-produktu.html`.
        'naglowek' => [
            'label' => 'Header',
            'note' => 'Full width above the gallery and the description.',
            'layouts' => [self::LAYOUT_THREE],
        ],
        'galeria' => [
            'label' => 'Gallery',
            'note' => 'What it looks like.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
        ],
        'opis' => [
            'label' => 'Description',
            'note' => 'What it is. The middle column; in the two-column layout these elements move into the buy panel.',
            'layouts' => [self::LAYOUT_THREE],
        ],
        // Odbicie strefy `naglowek`: pas przez całą kartę, tyle że pod galerią
        // i opisem. Silnik nie stawia tu nic własnego; strefa przyjmuje hooki.
        // Tylko układ trzykolumnowy.
        'stopka' => [
            'label' => 'Footer',
            'note' => 'Full width under the gallery and the description.',
            'layouts' => [self::LAYOUT_THREE],
        ],
        'zakup' => [
            'label' => 'Buy panel',
            'note' => 'How much and how to buy. Sticky right column.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
        ],
        'zapewnienia' => [
            // Etykieta od miejsca, nie od treści: pas przyjmuje dowolne
            // elementy i hooki.
            'label' => 'Strip under the card',
            'note' => 'Runs under the card, as wide as the gallery and the description together. Shop-wide content: it says the same thing at every product.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
            // Pas biegnie przez całą szerokość karty i sam układa swoje pozycje
            // w rzędzie. Drugie miejsce obok niego nie ma gdzie stanąć.
            'jedenWWierszu' => true,
        ],
        'sekcje' => [
            'label' => 'Sections',
            'note' => 'Long content in an accordion.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
            // Pozycja akordeonu to nagłówek na całą szerokość i treść pod nim.
            // Dwie rzeczy obok siebie nie mieszczą się w tej budowie, więc każdy
            // element i każdy hook dostaje tu własny wiersz.
            'jedenWWierszu' => true,
        ],
        // Zestawy mówią o tym produkcie, więc dzielą powierzchnię z kartą.
        // Zajawki to oferta obok, więc dostają własną sekcję i własne tło.
        'zestawy' => [
            'label' => 'Packs',
            'note' => 'What this product comes in and what it consists of.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
        ],
        'zajawki' => [
            'label' => 'Product carousels',
            'note' => 'Related, recommended, recently viewed.',
            'layouts' => [self::LAYOUT_THREE, self::LAYOUT_TWO],
        ],
    ];

    /**
     * Katalog elementów.
     *
     * `zone` to strefa domyślna, `zones` to miejsca dozwolone. Pusta tablica znaczy
     * „tylko tam, gdzie stoi domyślnie". Blok cen, warianty i przyciski zakupu nie mają
     * stref dozwolonych: przeniesienie ich poza `zakup` psuje stronę, a nie zmienia
     * jej wyglądu.
     *
     * `off` znaczy, że element po instalacji jest wyłączony. `options` to włączniki
     * szczegółów wraz z ich wartościami po instalacji.
     *
     * @var array<string,array{label:string,zone:string,zones:string[],off?:bool,options?:array<string,bool>}>
     */
    private const CATALOGUE = [
        // --- galeria ---
        'gallery' => [
            'label' => 'Image with zoom',
            'zone' => 'galeria',
            'zones' => [],
            'fixed' => true,
            'options' => [
                'counter' => true,   // licznik zdjęć 1 / 8 na kadrze
                'thumbs' => true,    // pas miniatur pod kadrem
                'video' => true,     // film z plakatem wśród zdjęć
                'video_first' => false, // film przed zdjęciami, nie za nimi
                'zoom' => true,      // powiększenie na wierzchu po kliknięciu
            ],
        ],

        // Plakietki stoją domyślnie przy opisie, bo na kadrze leżałyby na zdjęciu.
        'badges' => ['label' => 'Badges', 'zone' => 'opis', 'zones' => ['galeria', 'opis', 'zakup']],

        // --- nagłówek karty ---
        // Nazwa i ocena idą przez całą szerokość karty, nad galerią i opisem.
        'name' => ['label' => 'Product name', 'zone' => 'naglowek', 'zones' => ['naglowek', 'opis', 'zakup']],
        'rating' => ['label' => 'Rating with review count', 'zone' => 'naglowek', 'zones' => ['naglowek', 'opis', 'zakup']],

        // --- opis ---
        'short_description' => ['label' => 'Short description', 'zone' => 'opis', 'zones' => ['opis', 'zakup']],
        'key_features' => [
            'label' => 'Key features',
            'zone' => 'opis',
            'zones' => ['opis', 'zakup'],
            'options' => [
                // Liczba, nie przełącznik: opcje elementów przyjmują też wartość
                // liczbową i wtedy panel rysuje pole liczbowe zamiast suwaka.
                'ile' => 5,          // ile cech pokazujemy pod opisem
                'link' => true,      // odnośnik „Pełna specyfikacja" pod listą
            ],
            'ranges' => ['ile' => [3, 10]],
        ],
        'brand_sku' => [
            'label' => 'Brand and codes',
            'zone' => 'opis',
            'zones' => ['opis', 'zakup'],
            'options' => [
                'brand' => true,
                'logo' => false,      // logo producenta zamiast samej nazwy
                'sku' => true,
                'ean' => true,
                'mpn' => false,
                'condition' => false, // nowy / używany / odnowiony
            ],
        ],
        'availability' => [
            'label' => 'Availability and shipping',
            // W wąskiej kolumnie zakupu szablon rysuje jedną zwartą linijkę
            // zamiast wierszy tabeli.
            'zone' => 'zakup',
            'zones' => ['opis', 'zakup'],
            'options' => [
                'stock' => true,     // plakietka stanu magazynu
                'shipping' => true,  // termin wysyłki
                'quantity' => false, // liczba sztuk na stanie
            ],
        ],

        // Przyciski, za którymi stoi osobny moduł (`requires`). Dopóki modułu
        // nie ma, pole jest martwe; po instalacji ożywa bez zmiany ustawień.
        'offer' => [
            'label' => 'Download a quote',
            'zone' => 'opis',
            'zones' => ['opis', 'zakup'],
            'requires' => 'quince_offers',
        ],
        'ask_expert' => [
            'label' => 'Ask an expert',
            'zone' => 'opis',
            'zones' => ['opis', 'zakup'],
            'requires' => 'quince_contacts',
        ],

        // --- zakup ---
        'promo_bar' => [
            'label' => 'Promotion bar with countdown',
            'zone' => 'zakup',
            'zones' => [],
            'fixed' => true,
            'options' => [
                'days' => 365,       // na ile dni przed końcem promocji pas się pojawia
            ],
            // Zakres pola liczbowego. Bez niego obowiązuje zakres domyślny z zakres().
            'ranges' => ['days' => [1, 365]],
        ],
        'price' => [
            'label' => 'Price block',
            'zone' => 'zakup',
            'zones' => [],
            'options' => [
                'net' => true,       // cena netto obok brutto
                'tax_label' => true,
                'discount' => true,  // plakietka obniżki przy cenie
                'omnibus' => true,   // najniższa cena z 30 dni
                'unit' => true,      // cena za kilogram, litr, metr
                'ecotax' => false,
            ],
        ],
        'tier_prices' => ['label' => 'Quantity discounts', 'zone' => 'zakup', 'zones' => []],
        'variants' => ['label' => 'Variants', 'zone' => 'zakup', 'zones' => []],
        'customization' => ['label' => 'Product customization', 'zone' => 'zakup', 'zones' => []],
        'add_to_cart' => [
            'label' => 'Quantity and add to cart',
            'zone' => 'zakup',
            'zones' => [],
            'options' => [
                'minimal' => true,   // informacja o minimalnej ilości zakupu
            ],
        ],
        'buy_now' => [
            'label' => 'Wishlist and buy now',
            'zone' => 'zakup',
            'zones' => [],
            'options' => [
                'wishlist' => true,
                'buy_now' => true,
                'notify' => true,    // „powiadom o dostępności" w miejscu „Kup teraz"
            ],
        ],

        // --- zapewnienia ---
        'reassurance' => ['label' => 'Store assurances', 'zone' => 'zapewnienia', 'zones' => ['zapewnienia', 'zakup']],

        // --- sekcje ---
        'section_description' => ['label' => 'Full description', 'zone' => 'sekcje', 'zones' => []],
        // Jedna pozycja akordeonu, dwa bloki w środku z dwóch źródeł
        // PrestaShopa: stałe pola produktu i tabela cech z katalogu.
        'section_spec' => [
            'label' => 'Product details',
            'zone' => 'sekcje',
            'zones' => [],
            'options' => [
                'fields' => true,    // marka, referencja, stan, EAN i pozostałe kody
                'logo' => true,      // logo producenta zamiast samej nazwy
                'features' => true,  // tabela cech z katalogu
            ],
        ],
        // Składniki zestawu stoją w panelu zakupu: jeden wiersz, pełna lista
        // w szufladzie.
        'section_pack_items' => [
            'label' => 'Pack contents',
            'zone' => 'zakup',
            'zones' => [],
            'options' => [
                'thumbnail' => true,
                'sku' => true,
                'in_pack' => true,      // kolumna „× N w zestawie"
                'price' => true,
                'availability' => true,
                'item_link' => true,    // nazwa składnika prowadzi do jego karty
                'buy' => false,         // zaznaczanie składników i dodanie ich do koszyka osobno
            ],
        ],
        // Słowniki katalogowe (dopasowanie do pojazdów, numery OEM, kody silnika).
        // Treść i dobór należą do modułu słowników; tutaj stoi tylko miejsce
        // w akordeonie.
        'section_dictionaries' => [
            'label' => 'Fitment and codes',
            'note' => 'Shows at products that have dictionary entries linked to them.',
            'zone' => 'sekcje',
            'zones' => [],
            'requires' => 'quince_dictionaries',
        ],
        // Bezpieczeństwo produktu i podmiot odpowiedzialny (GPSR). Treść przynosi
        // moduł bezpieczeństwa; tutaj stoi tylko miejsce w akordeonie.
        'section_safety' => [
            'label' => 'Product safety',
            'note' => 'Shows at products that have safety information or a responsible company.',
            'zone' => 'sekcje',
            'zones' => [],
            'requires' => 'quince_gpsr',
        ],
        'section_attachments' => ['label' => 'Attachments', 'zone' => 'sekcje', 'zones' => []],
        'section_reviews' => ['label' => 'Reviews', 'zone' => 'sekcje', 'zones' => []],
        'section_faq' => ['label' => 'Questions and answers', 'zone' => 'sekcje', 'zones' => [], 'requires' => 'quince_qa'],

        // Zakładki dokładane przez moduły (`$product.extraContent`). Jedna pozycja
        // na wszystkie: włącznik i miejsce w akordeonie dotyczą ich łącznie.
        'section_modules' => ['label' => 'Tabs added by modules', 'zone' => 'sekcje', 'zones' => []],

        // --- zestawy ---
        'bundles' => ['label' => 'Packs with this product', 'zone' => 'zestawy', 'zones' => []],

        // --- zajawki ---
        // Każda karuzela pod kartą jest osobnym elementem i zawsze ma tytuł.
        // `note` stoi w panelu pod nazwą: karuzela bez treści znika ze strony,
        // a notka mówi, kiedy się pojawia.
        //
        // `title` to tytuł karuzeli w każdym języku. Pusty znaczy „tytuł domyślny"
        // (`titleDefault`: napis i domena tłumaczeń), więc po aktualizacji nic się
        // nie zmienia, a tytuł z liczbą produktów („8 innych produktów…") zostaje,
        // dopóki sklep nie wpisze własnego.
        'related' => [
            'label' => 'Accessories and related products',
            'note' => 'Shows at products that have related products picked in the catalogue.',
            'zone' => 'zajawki',
            'zones' => [],
            'options' => [
                'title' => [],
                'count' => 8,      // ile zajawek wchodzi na taśmę
                'nav' => true,     // strzałki przewijania
            ],
            'ranges' => ['count' => [2, 20]],
            'titleDefault' => ['Accessories and related products', 'Shop.Theme.Catalog'],
        ],
        // Części zamienne i elementy zestawu wpisane przy produkcie. Listy i dobór
        // należą do modułu cross-sellingu, tutaj stoi miejsce karuzeli i wygląd.
        // Liczba kart do 100: części ściągacza bywa kilkadziesiąt i wszystkie
        // mają się dać przejrzeć.
        'spare_parts' => [
            'label' => 'Spare parts',
            'note' => 'Shows at products that have spare parts entered.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'quince_crossselling',
            'options' => ['title' => [], 'count' => 8, 'nav' => true],
            'ranges' => ['count' => [2, 100]],
            'titleDefault' => ['Spare parts', 'Modules.Quincecrossselling.Shop'],
        ],
        'spare_parts_for' => [
            'label' => 'Fits',
            'note' => 'Shows at spare parts: the products this part is entered at.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'quince_crossselling',
            'options' => ['title' => [], 'count' => 8, 'nav' => true],
            'ranges' => ['count' => [2, 100]],
            'titleDefault' => ['Fits', 'Modules.Quincecrossselling.Shop'],
        ],
        'set_items' => [
            'label' => 'Set items',
            'note' => 'Shows at sets that have their items entered.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'quince_crossselling',
            'options' => ['title' => [], 'count' => 8, 'nav' => true],
            'ranges' => ['count' => [2, 100]],
            'titleDefault' => ['Set items', 'Modules.Quincecrossselling.Shop'],
        ],
        'in_sets' => [
            'label' => 'In sets',
            'note' => 'Shows at products that are an item of a set.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'quince_crossselling',
            'options' => ['title' => [], 'count' => 8, 'nav' => true],
            'ranges' => ['count' => [2, 100]],
            'titleDefault' => ['In sets', 'Modules.Quincecrossselling.Shop'],
        ],
        // Produkty do dokupienia. Dobór ustawia moduł cross-sellingu, tutaj stoi
        // miejsce karuzeli, jej wygląd i tytuł. Dopóki ten ekran nie zapisał
        // tytułu, pole pokazuje tytuł zapisany w ustawieniach cross-sellingu
        // (`titleFrom`), który ten ekran przejął.
        'cross_selling' => [
            'label' => 'Products to add',
            'note' => 'Shows when Cross-selling finds products to suggest from the sources set in its settings.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'quince_crossselling',
            'options' => [
                'title' => [],
                'count' => 8,
                'nav' => true,
            ],
            'ranges' => ['count' => [2, 20]],
            'titleDefault' => ['You might also need', 'Modules.Quincecrossselling.Shop'],
            'titleFrom' => 'QUINCE_CROSS_PRODUCT_TITLE',
        ],
        // Listę daje natywny moduł ps_categoryproducts.
        'category_products' => [
            'label' => 'Products from the same category',
            'note' => 'Shows when the main category of the product has other products.',
            'zone' => 'zajawki',
            'zones' => [],
            'requires' => 'ps_categoryproducts',
            'options' => [
                'title' => [],
                'count' => 8,
                'nav' => true,
            ],
            'ranges' => ['count' => [2, 20]],
            'titleDefault' => ['%s other products in the same category', 'Shop.Theme.Catalog'],
        ],
        'recently_viewed' => [
            'label' => 'Recently viewed',
            'note' => 'Shows once the customer has looked at other products in the shop.',
            'zone' => 'zajawki',
            'zones' => [],
            'options' => [
                'title' => [],
                'count' => 8,
                'nav' => true,
            ],
            'ranges' => ['count' => [2, 20]],
            'titleDefault' => ['Recently viewed', 'Shop.Theme.Catalog'],
        ],
    ];

    /**
     * Kolejność elementów w obszarach po instalacji, wprost z makiety panelu
     * `quince/makiety/panel-karta-produktu.html`.
     *
     * Wpisana, a nie wyliczana z porządku deklaracji w katalogu: katalog grupuje
     * elementy tematycznie i jego kolejność nie ma nic wspólnego z tym, jak mają
     * stać na stronie. Element spoza tego spisu dochodzi na koniec swojego obszaru.
     *
     * @var array<string,string[]>
     */
    private const DEFAULT_ORDER = [
        'naglowek' => ['name', 'rating'],
        'galeria' => ['gallery'],
        'opis' => ['badges', 'short_description', 'key_features', 'brand_sku', ['offer', 'ask_expert']],
        // Pusto z zamiaru: strefa czeka na hooka sklepu, nie na element silnika.
        'stopka' => [],
        // Dostępność po wariantach: stan zależy od wybranego wariantu.
        'zakup' =>['promo_bar', 'price', 'tier_prices', 'section_pack_items', 'variants', 'availability', 'customization', 'add_to_cart', 'buy_now'],
        'zapewnienia' => ['reassurance'],
        'sekcje' => [
            'section_description', 'section_spec', 'section_dictionaries', 'section_safety', 'section_attachments',
            'section_reviews', 'section_faq', 'section_modules',
        ],
        'zestawy' => ['bundles'],
        'zajawki' => [
            'related', 'spare_parts', 'spare_parts_for', 'set_items', 'in_sets',
            'cross_selling', 'category_products', 'recently_viewed',
        ],
    ];

    /**
     * Kolejność w strefie `zakup` przy układzie dwukolumnowym.
     *
     * Elementy opisu wchodzą tu NAD blok cen, więc to nie jest ta sama lista
     * z dołożonymi pozycjami.
     *
     * Kolejność wprost z makiety `quince/makiety/strona-produktu.html`.
     *
     * @var array<int,string|string[]>
     */
    private const TWO_COLUMN_BUY_ORDER = [
        'promo_bar',
        'name', 'rating', 'brand_sku', 'short_description', 'key_features',
        'price', 'tier_prices', 'section_pack_items', 'variants', 'customization',
        'add_to_cart', 'buy_now', 'availability', ['offer', 'ask_expert'],
    ];

    /**
     * Elementy, które przy dwóch kolumnach mają inne miejsce domyślne niż zwykle.
     *
     * Plakietki leżą wtedy na zdjęciu, tak jak w makiecie. Poza tą listą
     * elementy strefy `opis` przechodzą w tym układzie do panelu zakupu, bo
     * strefy `opis` tam nie ma.
     *
     * @var array<string,string>
     */
    private const TWO_COLUMN_ZONES = [
        'badges' => 'galeria',
    ];

    /**
     * Włączniki szczegółów, za którymi stoi osobny moduł.
     *
     * Ta sama zasada co przy elementach: pole jest widoczne od początku, ale
     * martwe, dopóki modułu nie ma.
     *
     * @var array<string,array<string,string>> element => włącznik => moduł
     */
    private const OPTION_REQUIRES = [
        'price' => ['omnibus' => 'quince_omnibus'],
    ];

    /**
     * Nazwy włączników szczegółów, którymi panel mówi do sklepikarza.
     *
     * Klucze w katalogu są krótkie, bo trafiają do konfiguracji i do szablonu.
     *
     * @var array<string,string>
     */
    private const OPTION_LABELS = [
        'counter' => 'Photo counter (1 / 8)',
        'thumbs' => 'Thumbnail strip',
        'video' => 'Video with a poster frame',
        'video_first' => 'Film first, before the photos',
        'zoom' => 'Zoom on click',
        'ile' => 'How many features to show',
        'link' => 'Link to the full specification',
        'brand' => 'Brand',
        'logo' => 'Manufacturer logo instead of the name',
        'sku' => 'SKU',
        'ean' => 'EAN',
        'mpn' => 'MPN',
        'condition' => 'Condition: new, used, refurbished',
        'fields' => 'Brand, reference, availability and codes',
        'features' => 'The features table from the catalogue',
        'stock' => 'Stock badge',
        'shipping' => 'Shipping time',
        'quantity' => 'Number of items in stock',
        'notify' => 'Notify me when available, instead of the buy row',
        'offer' => 'Download a quote',
        'expert' => 'Ask an expert',
        'net' => 'Net price next to gross',
        'tax_label' => 'Tax label',
        'discount' => 'Discount badge next to the price',
        'omnibus' => 'Lowest price of the last 30 days',
        'unit' => 'Unit price: per kilogram, litre, metre',
        'ecotax' => 'Ecotax',
        'minimal' => 'Minimum purchase quantity',
        'wishlist' => 'Wishlist',
        'buy_now' => 'Buy now',
        'thumbnail' => 'Thumbnail',
        'price' => 'Price',
        'availability' => 'Availability',
        'title' => 'Section title',
        'count' => 'How many products to show',
        'nav' => 'Scroll arrows',
        'in_pack' => 'Quantity in the pack',
        'item_link' => 'Component name links to its product page',
        'buy' => 'Tick components and add them to the cart separately',
        'days' => 'Show the bar this many days before the end',
    ];

    /** @var array<string,string> klucz => wartość domyślna */
    private const SCHEMA = [
        'LAYOUT' => self::LAYOUT_THREE,

        // Rozstawienie elementów po strefach, osobne dla każdego układu, razem
        // z hookami wstawionymi między nie. JSON, bo liczba pozycji w strefie
        // zmienia się przy każdym przestawieniu.
        'ARRANGEMENT' => '',

        // Włączniki szczegółów. Wspólne dla obu układów: „w kodach pokazujemy EAN"
        // jest decyzją o treści, nie o kolumnach.
        'OPTIONS' => '',
        'PHONE' => '',
        'SURFACES' => '',

        // Ile procent szerokości strony bierze panel zakupu. Wartość ze spisu
        // SPLITS albo SPLITS_TWO, nie dowolna liczba.
        'SPLIT' => '33',
    ];

    /** @return array<string,array{label:string,note:string,layouts:string[]}> */
    public function zoneCatalogue(): array
    {
        return self::ZONES;
    }

    /** @return array<string,array{label:string,zone:string,zones:string[],off?:bool,options?:array<string,bool>}> */
    public function catalogue(): array
    {
        return self::CATALOGUE;
    }

    /**
     * Sklepy, które pokazują inną stronę produktu niż ta na ekranie panelu.
     *
     * Panel otwarty na „Wszystkie sklepy" albo na grupę pokazuje ustawienie
     * wspólne. Sklep z własnym wierszem w `ps_configuration` czyta swój wiersz
     * i wygląda inaczej. W kontekście jednego sklepu lista jest pusta.
     *
     * Porównujemy odczytane dane, a nie napisy: ten sam układ zapisany w innej
     * kolejności kluczy nie jest różnicą.
     *
     * @return string[] nazwy sklepów
     */
    public function shopsWithOwnSettings(): array
    {
        if (!\Shop::isFeatureActive() || \Shop::getContext() === \Shop::CONTEXT_SHOP) {
            return [];
        }

        $klucze = array_map(static fn (string $k): string => self::PREFIX . $k, array_keys(self::SCHEMA));
        $inne = [];

        foreach (\Shop::getContextListShopID() as $idShop) {
            foreach ($klucze as $klucz) {
                if (self::odczyt(Configuration::get($klucz)) != self::odczyt(Configuration::get($klucz, null, null, (int) $idShop))) {
                    $inne[] = (string) (new \Shop((int) $idShop))->name;

                    break;
                }
            }
        }

        return $inne;
    }

    /** @return mixed wartość JSON rozkodowana, inna bez zmian */
    private static function odczyt($wartosc)
    {
        $rozkodowana = is_string($wartosc) ? json_decode($wartosc, true) : null;

        return is_array($rozkodowana) ? $rozkodowana : $wartosc;
    }

    /**
     * Nazwa włącznika szczegółów do pokazania na ekranie.
     *
     * @return string sam klucz, gdy nazwy nie ma w OPTION_LABELS
     */
    public function optionLabel(string $klucz): string
    {
        return self::OPTION_LABELS[$klucz] ?? $klucz;
    }

    public function layout(): string
    {
        $zapisany = (string) Configuration::get(self::PREFIX . 'LAYOUT');

        return in_array($zapisany, [self::LAYOUT_THREE, self::LAYOUT_TWO], true)
            ? $zapisany
            : self::SCHEMA['LAYOUT'];
    }

    /**
     * Szerokości panelu zakupu, do wyboru w panelu.
     *
     * Stały spis, nie suwak: przy węższej kolumnie łamie się wiersz „ilość +
     * do koszyka". Spis pochodzi ze stanów widoku w prototypie.
     *
     * @var string[]
     */
    public const SPLITS = ['37.5', '33', '30', '25'];

    /**
     * To samo przy dwóch kolumnach, z połową szerokości na dokładkę.
     *
     * Panel niesie tam całą kartę produktu, z nazwą i opisem, więc bywa równy
     * galerii. Przy trzech kolumnach połowa strony nie wchodzi w grę: galerii
     * i opisowi zostałoby po ćwiartce.
     *
     * @var string[]
     */
    public const SPLITS_TWO = ['50', '37.5', '33', '30', '25'];

    /**
     * Szerokości do wyboru w danym układzie.
     *
     * @return string[]
     */
    public function splitsFor(string $layout): array
    {
        return $layout === self::LAYOUT_TWO ? self::SPLITS_TWO : self::SPLITS;
    }

    /**
     * Ile procent szerokości strony bierze panel zakupu.
     *
     * Wartość jest osobna dla każdego układu (JSON z kluczem układu), bo spisy
     * dozwolonych szerokości się różnią. Starszy zapis jest jedną liczbą i wtedy
     * dotyczy obu układów.
     */
    public function split(?string $layout = null): string
    {
        $layout = $layout ?: $this->layout();
        $zapisane = (string) Configuration::get(self::PREFIX . 'SPLIT');
        $mapa = json_decode($zapisane, true);
        $wartosc = is_array($mapa) ? (string) ($mapa[$layout] ?? '') : $zapisane;

        return in_array($wartosc, $this->splitsFor($layout), true) ? $wartosc : self::SCHEMA['SPLIT'];
    }

    /**
     * Strefy układu wraz z elementami w kolejności wyświetlania.
     *
     * Źródłem jest zapisane rozstawienie, ale katalog rozstrzyga: element, którego
     * w katalogu nie ma, wypada, a element, którego nie ma w zapisie, dochodzi na
     * koniec swojej strefy domyślnej. Dzięki temu aktualizacja motywu nie wymaga
     * ponownego zapisu ustawień.
     *
     * @return array<string,array<int,array{id:string,hook:string,on:bool,label:string,options:array<string,bool>}>>
     */
    public function zones(?string $layout = null): array
    {
        $layout = $layout ?: $this->layout();
        $zapisane = $this->arrangement()[$layout] ?? [];
        $opcje = $this->options();

        $uzyte = [];
        $wynik = [];

        foreach ($this->zonesFor($layout) as $strefa) {
            $wynik[$strefa] = [];

            foreach (is_array($zapisane[$strefa] ?? null) ? $zapisane[$strefa] : [] as $zapisanyWiersz) {
                $wiersz = [];

                foreach (is_array($zapisanyWiersz) ? $zapisanyWiersz : [] as $pozycja) {
                    $miejsce = $this->miejsce($pozycja, $strefa, $layout, $opcje, $uzyte);

                    if ($miejsce !== null) {
                        $wiersz[] = $miejsce;
                    }
                }

                if ($wiersz !== []) {
                    $wynik[$strefa][] = $wiersz;
                }
            }
        }

        // Elementy, których zapis nie zna (nowe w katalogu albo odrzucone wyżej),
        // dochodzą tam, gdzie stoją domyślnie.
        foreach ($this->defaultArrangement($layout) as $strefa => $wiersze) {
            foreach ($wiersze as $identyfikatory) {
                $wiersz = [];

                foreach ($identyfikatory as $id) {
                    if (isset($uzyte[$id])) {
                        continue;
                    }

                    $uzyte[$id] = true;
                    $wiersz[] = $this->element($id, empty(self::CATALOGUE[$id]['off']), $opcje);
                }

                if ($wiersz !== []) {
                    $wynik[$strefa][] = $wiersz;
                }
            }
        }

        return $wynik;
    }

    /**
     * Jedno miejsce w wierszu: element silnika albo hook modułu.
     *
     * Zwraca null dla pozycji, której nie wolno tu postawić: element spoza
     * katalogu, powtórzony albo w niedozwolonej strefie.
     *
     * @param array<string,mixed>              $pozycja
     * @param array<string,array<string,bool>> $opcje
     * @param array<string,bool>               $uzyte
     *
     * @return array{id:string,hook:string,on:bool,label:string,options:array<string,bool>}|null
     */
    private function miejsce(array $pozycja, string $strefa, string $layout, array $opcje, array &$uzyte): ?array
    {
        $id = (string) ($pozycja['id'] ?? '');

        if (str_starts_with($id, 'hook:')) {
            return [
                'id' => $id,
                'hook' => substr($id, 5),
                'on' => !empty($pozycja['on']),
                'label' => substr($id, 5),
                'options' => [],
            ];
        }

        if (!isset(self::CATALOGUE[$id]) || isset($uzyte[$id])) {
            return null;
        }
        if (!$this->allowedIn($id, $strefa, $layout)) {
            return null;
        }

        $uzyte[$id] = true;

        return $this->element($id, !empty($pozycja['on']), $opcje);
    }

    /**
     * Czy element wolno położyć w tej strefie w tym układzie.
     *
     * Pusta lista stref dozwolonych znaczy „tylko tam, gdzie stoi domyślnie".
     * W układzie dwukolumnowym `opis` nie istnieje, więc jej miejsce zajmuje `zakup`.
     */
    public function allowedIn(string $id, string $zone, ?string $layout = null): bool
    {
        if (!isset(self::CATALOGUE[$id])) {
            return false;
        }

        $layout = $layout ?: $this->layout();
        $element = self::CATALOGUE[$id];
        $dozwolone = $element['zones'] ?: [$element['zone']];

        if ($layout === self::LAYOUT_TWO) {
            $dozwolone = array_map(
                fn (string $s): string => $this->zoneFor($id, $s, $layout),
                $dozwolone
            );
        }

        return in_array($zone, array_unique($dozwolone), true);
    }

    /**
     * Strefa elementu w danym układzie.
     *
     * Przy dwóch kolumnach nie ma strefy `opis`: jej elementy wchodzą do panelu
     * zakupu, poza tymi, którym makieta wyznacza inne miejsce (TWO_COLUMN_ZONES).
     */
    private function zoneFor(string $id, string $strefa, string $layout): string
    {
        if ($layout !== self::LAYOUT_TWO) {
            return $strefa;
        }

        if ($strefa === 'opis') {
            return self::TWO_COLUMN_ZONES[$id] ?? 'zakup';
        }

        return $strefa;
    }

    /**
     * Rozstawienie po instalacji. Także punkt odniesienia dla elementów, których
     * zapisane rozstawienie nie zna.
     *
     * @return array<string,string[]>
     */
    public function defaultArrangement(string $layout): array
    {
        $strefy = array_fill_keys($this->zonesFor($layout), []);
        $ustawione = [];

        // Pozycja spisu może być tablicą: wtedy te elementy stoją w jednym
        // wierszu, obok siebie. Stąd wynik jest listą WIERSZY, nie elementów.
        $dopisz = function (string $strefa, array $identyfikatory) use (&$strefy, &$ustawione): void {
            $wiersz = [];

            foreach ($identyfikatory as $id) {
                if (isset(self::CATALOGUE[$id]) && !isset($ustawione[$id])) {
                    $wiersz[] = $id;
                    $ustawione[$id] = true;
                }
            }

            if ($wiersz !== []) {
                $strefy[$strefa][] = $wiersz;
            }
        };

        if ($layout === self::LAYOUT_TWO) {
            foreach (self::TWO_COLUMN_BUY_ORDER as $pozycja) {
                $dopisz('zakup', is_array($pozycja) ? $pozycja : [$pozycja]);
            }
        }

        foreach (self::DEFAULT_ORDER as $strefa => $pozycje) {
            foreach ($pozycje as $pozycja) {
                $identyfikatory = is_array($pozycja) ? $pozycja : [$pozycja];

                // Miejsce liczymy per element, bo przy dwóch kolumnach część
                // elementów strefy `opis` ma własne miejsce (plakietki na
                // galerii), a reszta idzie do panelu zakupu.
                foreach ($identyfikatory as $id) {
                    $docelowa = $this->zoneFor($id, $strefa, $layout);

                    if (isset($strefy[$docelowa])) {
                        $dopisz($docelowa, [$id]);
                    }
                }
            }
        }

        // Element katalogu, którego nie ma w spisie, dochodzi na koniec swojego
        // obszaru domyślnego.
        foreach (self::CATALOGUE as $id => $element) {
            if (isset($ustawione[$id])) {
                continue;
            }

            $dopisz($this->zoneFor($id, $element['zone'], $layout), [$id]);
        }

        return $strefy;
    }

    /**
     * Co silnik podaje szablonowi: strefy z włączonymi elementami w kolejności
     * wyświetlania. Szablon przechodzi je po kolei.
     *
     * @return array<string,mixed>
     */
    public function forTemplate(): array
    {
        $layout = $this->layout();
        $strefy = [];

        // Dwa widoki tego samego: `zones` to elementy po kolei, a `rows` niesie
        // podział na wiersze. Motyw bierze wiersze tam, gdzie sklep może postawić
        // dwa elementy obok siebie (para „Pobierz ofertę" i „Zapytaj specjalistę"),
        // a płaską listę tam, gdzie każdy element i tak zajmuje cały wiersz.
        $wierszeStref = [];

        foreach ($this->zones($layout) as $strefa => $wiersze) {
            $strefy[$strefa] = [];
            $wierszeStref[$strefa] = [];

            foreach ($wiersze as $wiersz) {
                $wlaczone = array_values(array_filter(
                    $wiersz,
                    static fn (array $element): bool => (bool) $element['on']
                ));

                if ($wlaczone === []) {
                    continue;
                }

                $wierszeStref[$strefa][] = $wlaczone;

                foreach ($wlaczone as $element) {
                    $strefy[$strefa][] = $element;
                }
            }
        }

        $panel = (float) $this->split();

        return [
            'layout' => $layout,
            'zones' => $strefy,
            'rows' => $wierszeStref,
            // Włączniki szczegółów osobno, kluczem elementu. Strefy niosą je już
            // przy elementach, ale PrestaShop po zmianie wariantu renderuje same
            // kawałki karty (cenę, warianty, dostępność) bez strefy dookoła.
            // Bez tej mapy takie kawałki wracałyby do wartości domyślnych.
            'options' => $this->options(),
            // Siatka strony ma dwa tory, więc proporcja jest jedną liczbą: ile
            // zabiera panel zakupu. Podział na galerię i opis dzieje się wewnątrz
            // lewego toru i nie dotyczy siatki strony.
            'split' => [
                'main' => 100 - $panel,
                'panel' => $panel,
            ],
            'phone' => $this->phone(),
        ];
    }

    /**
     * Zapisuje układ, podział szerokości, rozstawienie i włączniki szczegółów.
     *
     * Rozstawienie przychodzi jako JSON, bo panel przestawia elementy przeciąganiem
     * i wysyła cały stan strefy naraz. Zapisujemy je pod układem, którego dotyczy;
     * drugi układ zostaje nietknięty.
     *
     * @param array<string,mixed> $values
     */
    public function save(array $values): void
    {
        $layout = in_array($values['LAYOUT'] ?? '', [self::LAYOUT_THREE, self::LAYOUT_TWO], true)
            ? (string) $values['LAYOUT']
            : self::SCHEMA['LAYOUT'];

        ConfigStore::set(self::PREFIX . 'LAYOUT', $layout);

        // Szerokość panelu zapisujemy pod układem, którego dotyczy, tak samo
        // jak rozstawienie. Starszy zapis jest jedną liczbą, więc przy
        // pierwszym zapisie staje się wartością obu układów.
        $split = (string) ($values['SPLIT'] ?? '');
        $zapisane = (string) Configuration::get(self::PREFIX . 'SPLIT');
        $mapa = json_decode($zapisane, true);

        if (!is_array($mapa)) {
            $poprzednia = in_array($zapisane, self::SPLITS_TWO, true) ? $zapisane : self::SCHEMA['SPLIT'];
            $mapa = [self::LAYOUT_THREE => $poprzednia, self::LAYOUT_TWO => $poprzednia];
        }

        $mapa[$layout] = in_array($split, $this->splitsFor($layout), true) ? $split : self::SCHEMA['SPLIT'];

        ConfigStore::set(self::PREFIX . 'SPLIT', (string) json_encode($mapa), true);

        // Puste pole znaczy „nie ruszaj rozstawienia". Tak wysyła je przełącznik
        // układu, który tylko otwiera drugi układ; nadpisanie zapisu stanem
        // ekranu skasowałoby rozstawienie tego układu.
        if (trim((string) ($values['ARRANGEMENT'] ?? '')) !== '') {
            $rozstawienie = $this->arrangement();
            $rozstawienie[$layout] = $this->readArrangement($values, $layout);
            ConfigStore::set(self::PREFIX . 'ARRANGEMENT', (string) json_encode($rozstawienie), true);
        }

        // Zapisujemy tylko to, co wysyłka faktycznie niesie.
        //
        // Każdy przełącznik ma przed sobą pole ukryte z zerem, więc formularz
        // ekranu przysyła komplet i te warunki są zawsze spełnione. Chronią
        // przed wywołaniem `save()` z niepełnym zestawem pól (konsola, test,
        // ekran ustawiający tylko układ). Bez nich taki zapis gasi wszystkie
        // włączniki naraz.
        if (array_key_exists('option', $values)) {
            ConfigStore::set(self::PREFIX . 'OPTIONS', (string) json_encode($this->readOptions($values)), true);
            $this->syncModuleCounts();
        }

        if (array_key_exists('telefon', $values)) {
            ConfigStore::set(self::PREFIX . 'PHONE', (string) json_encode($this->readPhone($values)), true);
        }

        if (array_key_exists('wyglad', $values)) {
            ConfigStore::set(self::PREFIX . 'SURFACES', (string) json_encode($this->readSurfaces($values)), true);
        }
    }

    /**
     * Ustawienia modułów rdzenia, które same pobierają produkty do karuzel.
     *
     * Element silnika => klucz modułu z liczbą produktów. Moduł pobiera tyle,
     * ile ma u siebie, a szablon dopiero potem przycina do liczby z silnika.
     * Przy limicie modułu niższym niż w silniku („ile zajawek” 8, moduł 4)
     * karuzela miała 4 karty, a pola z silnika nie dawało się podnieść.
     */
    public const MODULE_COUNT_KEYS = [
        'category_products' => 'CATEGORYPRODUCTS_DISPLAY_PRODUCTS',
        'recently_viewed' => 'PRODUCTS_VIEWED_NBR',
    ];

    /**
     * Liczba „ile zajawek” z silnika przepisana do modułów rdzenia, żeby to
     * ona rządziła karuzelą i nie trzeba było pilnować dwóch miejsc.
     */
    public function syncModuleCounts(): void
    {
        $opcje = $this->options();

        foreach (self::MODULE_COUNT_KEYS as $element => $klucz) {
            $ile = (int) ($opcje[$element]['count'] ?? 0);

            if ($ile > 0) {
                ConfigStore::set($klucz, (string) $ile);
            }
        }
    }

    /**
     * Wygląd powierzchni z wysyłki formularza.
     *
     * Pola przychodzą jako `wyglad[karta][bg]`, `wyglad[karta][border]` i tak
     * dalej. Wartości spoza spisu wypadają, bo wynik trafia do CSS.
     *
     * @param array<string,mixed> $values
     *
     * @return array<string,array<string,string>>
     */
    private function readSurfaces(array $values): array
    {
        $dozwolone = [
            'border' => ['', 'on', 'off'],
            'shadow' => ['', 'flat', 'subtle', 'strong'],
            'radius' => ['', 'sharp', 'round'],
        ];

        $wyslane = is_array($values['wyglad'] ?? null) ? $values['wyglad'] : [];
        $wynik = [];

        foreach (self::SURFACES as $nazwa) {
            $pola = is_array($wyslane[$nazwa] ?? null) ? $wyslane[$nazwa] : [];

            // Tło: kod barwy albo nazwa stopnia skali. Nic innego.
            $tlo = trim((string) ($pola['bg'] ?? ''));
            if (!preg_match('/^(#[0-9a-fA-F]{3,8}|[a-z]+-\d{1,2})$/', $tlo)) {
                $tlo = '';
            }

            $wynik[$nazwa] = ['bg' => $tlo];

            foreach ($dozwolone as $klucz => $wartosci) {
                $wybor = (string) ($pola[$klucz] ?? '');
                $wynik[$nazwa][$klucz] = in_array($wybor, $wartosci, true) ? $wybor : '';
            }
        }

        return $wynik;
    }

    /**
     * Ustawienia telefonu z wysyłki formularza.
     *
     * Pola przychodzą jako `telefon[pasek]`, `telefon[pasek_cena]` i tak dalej.
     * Brak pola znaczy „wyłączone": przeglądarka nie wysyła niezaznaczonego
     * pola wyboru, a każdy przełącznik ma przed sobą pole ukryte z zerem,
     * więc wartość przychodzi zawsze. Wyjątkiem jest lista warstwy, którą
     * liczymy z tego, co przyszło.
     *
     * @param array<string,mixed> $values
     *
     * @return array<string,mixed>
     */
    private function readPhone(array $values): array
    {
        $telefon = is_array($values['telefon'] ?? null) ? $values['telefon'] : [];

        $wylaczone = [];

        foreach ($telefon as $klucz => $wartosc) {
            if (!str_starts_with((string) $klucz, 'szuflada_')) {
                continue;
            }

            if ((string) $wartosc !== '1') {
                $wylaczone[] = substr((string) $klucz, strlen('szuflada_'));
            }
        }

        return [
            'bar' => ($telefon['pasek'] ?? '0') === '1',
            'bar_price' => ($telefon['pasek_cena'] ?? '0') === '1',
            'bar_button' => ($telefon['pasek_przycisk'] ?? '0') === '1',
            'sheet' => ($telefon['szuflada'] ?? '0') === '1',
            'sheet_off' => $wylaczone,
        ];
    }

    /**
     * Powierzchnie strony produktu: nazwa w panelu i zarazem część klucza tokenu.
     *
     * @var string[]
     */
    private const SURFACES = ['karta', 'zakup', 'zapewnienia', 'akordeon', 'zestawy', 'zajawki'];

    /**
     * Wygląd powierzchni: tło, ramka, cień i zaokrąglenie każdej karty.
     *
     * Pusta wartość znaczy „jak w ustawieniach globalnych" i nie wypisujemy dla
     * niej tokenu: motyw zostaje wtedy przy swojej wartości domyślnej.
     * Zapisanie „dziedziczenia" jako konkretnej barwy zamroziłoby kartę na tym,
     * co akurat było globalnie w chwili zapisu.
     *
     * @return array<string,array<string,string>>
     */
    public function surfaces(): array
    {
        $zapisane = json_decode((string) Configuration::get(self::PREFIX . 'SURFACES'), true);
        $zapisane = is_array($zapisane) ? $zapisane : [];
        $wynik = [];

        foreach (self::SURFACES as $nazwa) {
            $wynik[$nazwa] = [
                'bg' => (string) ($zapisane[$nazwa]['bg'] ?? ''),
                'border' => (string) ($zapisane[$nazwa]['border'] ?? ''),
                'shadow' => (string) ($zapisane[$nazwa]['shadow'] ?? ''),
                'radius' => (string) ($zapisane[$nazwa]['radius'] ?? ''),
            ];
        }

        return $wynik;
    }

    /**
     * Tokeny powierzchni do wypisania w nagłówku strony.
     *
     * Wypisujemy WYŁĄCZNIE to, co sklep ustawił. Motyw czyta je z wartością
     * zapasową (`var(--q-pdp-karta-bg, …)`), więc brak tokenu daje wygląd
     * domyślny.
     *
     * @param array<string,string> $paleta stopnie skali z generatora palety
     *
     * @return array<string,string>
     */
    public function surfaceTokens(array $paleta, array $przeskoki = []): array
    {
        $tokeny = [];

        foreach ($this->surfaces() as $nazwa => $wyglad) {
            $przedrostek = 'pdp-' . $nazwa . '-';

            // Kreski bloku liczone od JEGO tła, a nie od globalnego. Ustawienie
            // w Wyglądzie to różnica stopni, a nie odcień, więc kreska nigdy nie
            // wypada w kolorze tła bloku.
            $stopien = $this->stopienZeSkali($wyglad['bg']);

            if ($stopien !== null) {
                foreach (['kreska' => 'card', 'pole-kreska' => 'input', 'tabela-kreska' => 'table'] as $token => $rodzaj) {
                    $barwa = $this->kreskaOdTla($stopien, (int) ($przeskoki[$rodzaj] ?? 0), $paleta);

                    if ($barwa !== '') {
                        $tokeny[$przedrostek . $token] = $barwa;
                    }
                }
            }

            if ($wyglad['bg'] !== '') {
                // Wybór z palety trzymamy jako STOPIEŃ, nie jako kod barwy:
                // po zmianie koloru marki karta ma pójść za nią, a nie zostać
                // przy odcieniu sprzed zmiany.
                $tokeny[$przedrostek . 'bg'] = str_starts_with($wyglad['bg'], '#')
                    ? $wyglad['bg']
                    : ($paleta[$wyglad['bg']] ?? '');
            }

            if ($wyglad['border'] !== '') {
                // Wyłączona ramka zostaje przezroczysta, a nie znika: karta
                // zachowuje wymiar, więc przełączenie niczego nie przesuwa.
                $tokeny[$przedrostek . 'border'] = $wyglad['border'] === 'on'
                    ? '1px solid var(--q-pdp-' . $nazwa . '-kreska, var(--q-border-card))'
                    : '1px solid transparent';
            }

            if ($wyglad['shadow'] !== '') {
                $tokeny[$przedrostek . 'shadow'] = match ($wyglad['shadow']) {
                    'subtle' => 'var(--q-shadow-sm)',
                    'strong' => 'var(--q-shadow-lg)',
                    default => 'none',
                };
            }

            if ($wyglad['radius'] !== '') {
                $tokeny[$przedrostek . 'radius'] = $wyglad['radius'] === 'round'
                    ? 'var(--q-card-radius)'
                    : '0';
            }

            // Blok z tłem albo ramką dostaje też odstęp od krawędzi, bo bez
            // niego treść przykleja się do kreski. Osobnego pola na wcięcie nie ma.
            if ($wyglad['bg'] !== '' || $wyglad['border'] === 'on') {
                $tokeny[$przedrostek . 'pad'] = 'var(--q-space-md)';
            }
        }

        return array_filter($tokeny, static fn (string $v): bool => $v !== '');
    }

    /**
     * Numer stopnia skali z zapisanego wyboru powierzchni.
     *
     * Zapis ma postać `neutral-5`. Barwa wpisana kodem (`#fff`) stopnia nie ma,
     * więc kreski liczonej od niej nie da się wyprowadzić i blok zostaje przy
     * wartościach globalnych.
     */
    private function stopienZeSkali(string $wybor): ?int
    {
        if (!preg_match('/^neutral-(\d{1,2})$/', $wybor, $trafienie)) {
            return null;
        }

        $stopien = (int) $trafienie[1];

        return $stopien >= 1 && $stopien <= 12 ? $stopien : null;
    }

    /**
     * Kreska o zadaną liczbę stopni od tła bloku.
     *
     * Na jasnych tłach schodzimy w dół skali, czyli ku ciemniejszym stopniom.
     * Na ciemnych idziemy w drugą stronę: kreska ciemniejsza od ciemnego tła
     * byłaby niewidoczna. Granicą jest koniec skali, więc blok w skrajnym
     * stopniu dostaje kreskę tak mocną, jak skala pozwala.
     *
     * @param array<string,string> $paleta
     */
    private function kreskaOdTla(int $stopienTla, int $przeskok, array $paleta): string
    {
        if ($przeskok === 0) {
            return '';
        }

        // Stopnie 1-3 to najjaśniejsze tła, 12 to atrament. Ciemne zaczynają się
        // mniej więcej od dziewiątki i tam kreska ma iść ku jaśniejszym.
        $kierunek = $stopienTla >= 9 ? -1 : 1;
        $cel = $stopienTla + ($kierunek * abs($przeskok));
        $cel = max(1, min(12, $cel));

        return $paleta['neutral-' . $cel] ?? '';
    }

    /**
     * Co widać na telefonie: pasek przy dolnej krawędzi i warstwa, która się
     * z niego wysuwa.
     *
     * Warstwa jest DUBLEM panelu zakupu, nie osobnym układem: kolejność bierze
     * z panelu, a osobna jest tylko lista elementów wyłączonych z warstwy.
     *
     * Element spoza tej listy wchodzi do warstwy.
     *
     * @return array{bar:bool,bar_price:bool,bar_button:bool,sheet:bool,sheet_off:string[]}
     */
    public function phone(): array
    {
        $zapisane = json_decode((string) Configuration::get(self::PREFIX . 'PHONE'), true);
        $zapisane = is_array($zapisane) ? $zapisane : [];

        return [
            'bar' => (bool) ($zapisane['bar'] ?? true),
            'bar_price' => (bool) ($zapisane['bar_price'] ?? true),
            'bar_button' => (bool) ($zapisane['bar_button'] ?? true),
            'sheet' => (bool) ($zapisane['sheet'] ?? true),
            // Trzymamy to, co WYŁĄCZONE, a nie to, co włączone: element dołożony
            // do panelu później pojawia się także na telefonie bez ponownego zapisu.
            'sheet_off' => array_values(array_filter(
                array_map('strval', (array) ($zapisane['sheet_off'] ?? [])),
                static fn (string $id): bool => $id !== ''
            )),
        ];
    }

    /** Czy element panelu zakupu wchodzi do warstwy na telefonie. */
    public function inSheet(string $id): bool
    {
        return !in_array($id, $this->phone()['sheet_off'], true);
    }

    /**
     * Szczegóły elementów z nałożonymi wartościami domyślnymi.
     *
     * Rodzaj wartości poznajemy po katalogu, tak samo jak przy zapisie: liczba
     * zostaje liczbą, reszta staje się włącznikiem. Nie rzutować wszystkiego na
     * bool: panel rysuje po typie przełącznik albo pole liczbowe, a szablon
     * porównuje liczbę cech z liczbą.
     *
     * @return array<string,array<string,bool|int>>
     */
    public function options(): array
    {
        $zapisane = json_decode((string) Configuration::get(self::PREFIX . 'OPTIONS'), true);
        $zapisane = is_array($zapisane) ? $zapisane : [];
        $wynik = [];

        foreach (self::CATALOGUE as $id => $element) {
            if (empty($element['options'])) {
                continue;
            }

            foreach ($element['options'] as $klucz => $domyslna) {
                // Tekst w każdym języku (tytuł karuzeli): mapa id języka => tekst.
                if (is_array($domyslna)) {
                    $wynik[$id][$klucz] = isset($zapisane[$id][$klucz])
                        ? self::teksty($zapisane[$id][$klucz])
                        : self::tekstyPrzejete($element);

                    continue;
                }

                if (!isset($zapisane[$id][$klucz])) {
                    $wynik[$id][$klucz] = $domyslna;

                    continue;
                }

                $wynik[$id][$klucz] = is_int($domyslna)
                    ? $this->liczbaOpcji($zapisane[$id][$klucz], $domyslna, self::zakres($id, $klucz))
                    : (bool) $zapisane[$id][$klucz];
            }
        }

        return $wynik;
    }

    /**
     * Nazwy stref dostępnych w danym układzie.
     *
     * @return string[]
     */
    public function zonesFor(string $layout): array
    {
        $wynik = [];

        foreach (self::ZONES as $nazwa => $strefa) {
            if (in_array($layout, $strefa['layouts'], true)) {
                $wynik[] = $nazwa;
            }
        }

        return $wynik;
    }

    /**
     * Pełne nazwy kluczy konfiguracji tej klasy.
     *
     * Potrzebne przy odinstalowaniu: moduł kasuje dokładnie to, co założył. Nazwy
     * wyliczane ze schematu, żeby nowe pole nie zostawało w bazie po odinstalowaniu.
     *
     * @return string[]
     */
    public static function configurationKeys(): array
    {
        return array_map(
            static fn (string $klucz): string => self::PREFIX . $klucz,
            array_keys(self::SCHEMA)
        );
    }

    // ------------------------------------------------------------------ wnętrze

    /**
     * @param array<string,array<string,bool>> $opcje
     *
     * @return array{id:string,hook:string,on:bool,label:string,options:array<string,bool>}
     */
    private function element(string $id, bool $on, array $opcje): array
    {
        $modul = self::CATALOGUE[$id]['requires'] ?? '';
        $wymagania = self::OPTION_REQUIRES[$id] ?? [];
        $szczegoly = $opcje[$id] ?? [];

        // Każdy włącznik szczegółu ma własny warunek: „Omnibus" czeka na swój
        // moduł, choć blok cen działa bez niego.
        $dostepne = [];

        foreach (array_keys($szczegoly) as $klucz) {
            $potrzebny = $wymagania[$klucz] ?? '';
            $dostepne[$klucz] = $potrzebny === '' || self::moduleActive($potrzebny);

            if (!$dostepne[$klucz] && !is_int($szczegoly[$klucz])) {
                $szczegoly[$klucz] = false;
            }
        }

        return [
            'id' => $id,
            'hook' => '',
            'on' => $on,
            'label' => self::CATALOGUE[$id]['label'],
            'options' => $szczegoly,

            // Bez modułu pole zostaje widoczne, ale nieaktywne.
            'requires' => $modul,
            'available' => $modul === '' || self::moduleActive($modul),
            'optionRequires' => $wymagania,
            'optionAvailable' => $dostepne,

            // Granice pól liczbowych na ekranie panelu.
            'optionRange' => self::CATALOGUE[$id]['ranges'] ?? [],

            // Pole tekstowe w językach: lista języków i tytuł domyślny jako
            // podpowiedź. Makra panelu nie widzą kontekstu strony, więc dane
            // jadą przy elemencie.
            'optionLanguages' => array_filter($szczegoly, 'is_array') !== [] ? self::jezyki() : [],
            'optionPlaceholder' => array_filter($szczegoly, 'is_array') !== [] ? $this->tytulDomyslny($id, $opcje) : '',
        ];
    }

    /**
     * Czy moduł jest zainstalowany i włączony.
     *
     * Wynik zapamiętujemy na czas żądania: przy trzydziestu elementach pytanie
     * o ten sam moduł wracałoby kilkanaście razy.
     *
     * @var array<string,bool>
     */
    private static array $moduly = [];

    private static function moduleActive(string $nazwa): bool
    {
        if (!array_key_exists($nazwa, self::$moduly)) {
            $modul = \Module::getInstanceByName($nazwa);
            self::$moduly[$nazwa] = $modul !== false && (bool) $modul->active;
        }

        return self::$moduly[$nazwa];
    }

    /**
     * Zapisane rozstawienie, po jednym wpisie na układ.
     *
     * @return array<string,array<string,array<int,array{id:string,on:bool}>>>
     */
    private function arrangement(): array
    {
        $zapisane = json_decode((string) Configuration::get(self::PREFIX . 'ARRANGEMENT'), true);

        return is_array($zapisane) ? $zapisane : [];
    }

    /**
     * Czyta rozstawienie przysłane przez panel. Przyjmuje wyłącznie strefy tego
     * układu, elementy z katalogu w dozwolonych dla nich strefach oraz hooki
     * o poprawnej nazwie.
     *
     * @param array<string,mixed> $values
     *
     * @return array<string,array<int,array{id:string,on:bool}>>
     */
    private function readArrangement(array $values, string $layout): array
    {
        $surowe = json_decode((string) ($values['ARRANGEMENT'] ?? ''), true);
        $surowe = is_array($surowe) ? $surowe : [];
        $wynik = [];
        $uzyte = [];

        foreach ($this->zonesFor($layout) as $strefa) {
            $wynik[$strefa] = [];

            foreach (is_array($surowe[$strefa] ?? null) ? $surowe[$strefa] : [] as $surowyWiersz) {
                $wiersz = [];

                foreach (is_array($surowyWiersz) ? $surowyWiersz : [] as $pozycja) {
                    $id = is_array($pozycja) ? (string) ($pozycja['id'] ?? '') : '';

                    if ($id === '' || isset($uzyte[$id])) {
                        continue;
                    }

                    if (str_starts_with($id, 'hook:')) {
                        // Nazwa hooka trafia do `Hook::exec`, więc przepuszczamy
                        // wyłącznie litery i cyfry.
                        if (!preg_match('/^hook:[a-zA-Z][a-zA-Z0-9]{2,63}$/', $id)) {
                            continue;
                        }
                    } elseif (!$this->allowedIn($id, $strefa, $layout)) {
                        continue;
                    }

                    $uzyte[$id] = true;
                    $wiersz[] = ['id' => $id, 'on' => !empty($pozycja['on'])];
                }

                if ($wiersz !== []) {
                    $wynik[$strefa][] = $wiersz;
                }
            }
        }

        return $wynik;
    }

    /**
     * Wartość liczbowej opcji elementu, przycięta do zakresu z katalogu.
     *
     * Puste pole wraca do wartości domyślnej, a nie do zera: do ukrycia
     * elementu służy jego włącznik.
     *
     * @param mixed $wartosc
     */
    private function liczbaOpcji($wartosc, int $domyslna, array $zakres): int
    {
        if ($wartosc === null || $wartosc === '') {
            return $domyslna;
        }

        return max($zakres[0], min($zakres[1], (int) $wartosc));
    }

    /**
     * Tekst opcji w językach: id języka => tekst, bez znaczników, do 120 znaków.
     *
     * Wynik trafia do tytułu karuzeli na karcie produktu, więc znaczniki
     * wypadają tu, a szablon i tak wypisuje go z ucieczką.
     *
     * @return array<int,string>
     */
    private static function teksty($wartosc): array
    {
        $wynik = [];

        foreach (is_array($wartosc) ? $wartosc : [] as $idLang => $tekst) {
            if ((int) $idLang > 0 && is_scalar($tekst)) {
                // Zapis z flagą HTML przepuszcza wartość przez filtr PrestaShopa,
                // który zamienia „&" na „&amp;". Dekodujemy, żeby w polu i na
                // stronie stał wpisany tekst, a nie encja. Najpierw dekodowanie,
                // potem wycięcie znaczników: w odwrotnej kolejności wpis
                // „&lt;img …&gt;" wychodziłby jako prawdziwy znacznik.
                $czysty = strip_tags(html_entity_decode((string) $tekst, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $wynik[(int) $idLang] = mb_substr(trim($czysty), 0, 120);
            }
        }

        return $wynik;
    }

    /**
     * Języki sklepu w postaci, której oczekuje makro `fields.multilang` (ta sama
     * co w `QuinceController::languages()`): pole otwiera się na języku
     * zalogowanego pracownika, a gdy go nie ma na liście, na języku sklepu.
     *
     * @return array<int,array{id_lang:int,name:string,iso_code:string,default:bool,employee:bool}>
     */
    private static function jezyki(): array
    {
        $wynik = [];
        $pracownik = \Context::getContext()->employee;
        $jezykPracownika = $pracownik ? (int) $pracownik->id_lang : 0;

        foreach (\Language::getLanguages(true) as $jezyk) {
            $wynik[] = [
                'id_lang' => (int) $jezyk['id_lang'],
                'name' => (string) $jezyk['name'],
                'iso_code' => (string) $jezyk['iso_code'],
                'default' => (int) $jezyk['id_lang'] === (int) Configuration::get('PS_LANG_DEFAULT'),
                'employee' => (int) $jezyk['id_lang'] === $jezykPracownika,
            ];
        }

        return $wynik;
    }

    /**
     * Tytuł przejęty z modułu, który go dotąd trzymał (`titleFrom`), zanim ten
     * ekran zapisał własny. Bez tego po aktualizacji sklep straciłby wpisany tytuł.
     *
     * @param array<string,mixed> $element
     *
     * @return array<int,string>
     */
    private static function tekstyPrzejete(array $element): array
    {
        $klucz = (string) ($element['titleFrom'] ?? '');

        if ($klucz === '') {
            return [];
        }

        return self::teksty(json_decode((string) Configuration::get($klucz), true));
    }

    /**
     * Tytuł domyślny karuzeli w języku pracownika, jako podpowiedź w pustym polu.
     * Liczba produktów w tytule kategorii idzie z opcji liczby kart.
     */
    private function tytulDomyslny(string $id, array $opcje): string
    {
        [$napis, $domena] = self::CATALOGUE[$id]['titleDefault'] ?? ['', ''];

        if ($napis === '') {
            return '';
        }

        $tekst = \Context::getContext()->getTranslator()->trans($napis, [], $domena);

        // Panel nie wczytuje plików tłumaczeń `Shop*` (TranslatorLanguageLoader
        // w kontekście admina je pomija), a część tytułów sklep bierze z plików
        // motywu. Bez tego podpowiedź byłaby po angielsku, choć sklep pokazuje
        // ten tytuł w języku klienta.
        if ($tekst === $napis && str_starts_with($domena, 'Shop.')) {
            $tekst = self::tlumaczenieMotywu($napis, $domena) ?? $tekst;
        }

        return str_replace('%s', (string) ($opcje[$id]['count'] ?? 8), $tekst);
    }

    /**
     * Tłumaczenie napisu z pliku XLF motywu sklepu, w języku pracownika.
     *
     * Czyta tylko plik jednej domeny (np. `ShopThemeCatalog.pl-PL.xlf`). Brak
     * pliku albo napisu w nim daje null, a wtedy zostaje to, co dał tłumacz.
     */
    private static function tlumaczenieMotywu(string $napis, string $domena): ?string
    {
        $kontekst = \Context::getContext();
        $locale = (string) ($kontekst->language->locale ?? '');
        $motyw = (string) ($kontekst->shop->theme_name ?? '');

        if ($locale === '' || $motyw === '') {
            return null;
        }

        $plik = _PS_ALL_THEMES_DIR_ . $motyw . '/translations/' . $locale . '/'
            . str_replace('.', '', $domena) . '.' . $locale . '.xlf';

        if (!is_file($plik)) {
            return null;
        }

        $dok = new \DOMDocument();

        if (!@$dok->load($plik)) {
            return null;
        }

        foreach ($dok->getElementsByTagName('trans-unit') as $jednostka) {
            $zrodlo = $jednostka->getElementsByTagName('source')->item(0);
            $cel = $jednostka->getElementsByTagName('target')->item(0);

            if ($zrodlo !== null && $cel !== null && $zrodlo->textContent === $napis && $cel->textContent !== '') {
                return $cel->textContent;
            }
        }

        return null;
    }

    /**
     * Dolna i górna granica opcji liczbowej.
     *
     * Zakres z klucza `ranges` w katalogu, bez niego 0-999.
     *
     * @return array{0:int,1:int}
     */
    private static function zakres(string $id, string $klucz): array
    {
        $zakres = self::CATALOGUE[$id]['ranges'][$klucz] ?? null;

        return is_array($zakres) ? [(int) $zakres[0], (int) $zakres[1]] : [0, 999];
    }

    /**
     * @param array<string,mixed> $values
     *
     * @return array<string,array<string,bool|int>>
     */
    private function readOptions(array $values): array
    {
        $przyslane = is_array($values['option'] ?? null) ? $values['option'] : [];
        $wynik = [];

        foreach (self::CATALOGUE as $id => $element) {
            if (empty($element['options'])) {
                continue;
            }

            foreach ($element['options'] as $klucz => $domyslna) {
                // Rodzaj opcji poznajemy po wartości domyślnej w katalogu: tablica
                // znaczy tekst w każdym języku, liczba pole liczbowe, wszystko
                // inne przełącznik.
                if (is_array($domyslna)) {
                    $wynik[$id][$klucz] = self::teksty($przyslane[$id][$klucz] ?? []);

                    continue;
                }

                if (is_int($domyslna)) {
                    $wynik[$id][$klucz] = $this->liczbaOpcji(
                        $przyslane[$id][$klucz] ?? null,
                        $domyslna,
                        self::zakres($id, $klucz)
                    );

                    continue;
                }

                $wynik[$id][$klucz] = !empty($przyslane[$id][$klucz]);
            }
        }

        return $wynik;
    }
}
