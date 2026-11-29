<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Products;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Category;
use Configuration;
use Context;
use Db;
use ImageType;
use Module;
use Product;
use ProductPresenterFactory;
use Quince\Engine\Settings\HomepageSettings;
use Validate;

/**
 * Kafle wyboru: wejście do listy działu z zaznaczonym filtrem.
 *
 * Kafel opisuje wybór tak, jak opisuje go filtr listy: dział (razem
 * z poddziałami, gdy tak liczy lista), marka i cechy. Kilka wartości jednej
 * cechy znaczy „dowolna z nich”, kilka cech znaczy „wszystkie naraz”, tak
 * samo jak w ps_facetedsearch. Z tego jednego wyboru biorą się trzy rzeczy:
 *
 *   - adres listy z zaznaczonym filtrem (`?q=` w zapisie ps_facetedsearch),
 *   - liczba produktów i najniższa cena, liczone przy każdym wyświetleniu,
 *   - okładka pierwszego produktu, gdy sklep nie wskazał zdjęcia.
 *
 * Tę samą klasę woła front i panel (podgląd „Wynik” przy kaflu), więc panel
 * pokazuje dokładnie to, co zobaczy odwiedzający.
 */
final class ChoiceTiles
{
    /** @var array<string,array<int,int>> wynik zapytania na czas żądania */
    private array $numery = [];

    public function __construct(private readonly Context $context)
    {
    }

    /**
     * Kafle kolumny w postaci dla szablonu, w języku odwiedzającego.
     *
     * Kafel bez ani jednego produktu odpada: prowadziłby do pustej listy.
     *
     * @param array<string,mixed> $kolumna
     *
     * @return array<int,array<string,mixed>>
     */
    public function present(array $kolumna): array
    {
        $jezyk = (int) $this->context->language->id;
        $slowo = HomepageSettings::text($kolumna['count_word'] ?? [], $jezyk);
        $gotowe = [];

        foreach ($kolumna['tiles'] ?? [] as $kafel) {
            $numery = $this->productIds($kafel);

            if ($numery === []) {
                continue;
            }

            $parametry = [];

            foreach ($kafel['specs'] ?? [] as $linia) {
                $tekst = HomepageSettings::text($linia, $jezyk);

                if ($tekst !== '') {
                    $parametry[] = $tekst;
                }
            }

            $nazwa = HomepageSettings::text($kafel['title'] ?? [], $jezyk);

            $gotowe[] = [
                'name' => $nazwa !== '' ? $nazwa : $this->defaultTitle($kafel),
                'url' => $this->url($kafel),
                'image' => $this->image($kafel, $numery),
                'count' => count($numery),
                'count_text' => $this->countText(count($numery), $slowo),
                'price' => $this->formattedPrice($this->lowestPrice($numery)),
                'specs' => $parametry,
                // Układ „Karta”: nadtytuł, opis i przyciski. Pusty tekst
                // znaczy, że karta tego elementu nie ma.
                'over' => HomepageSettings::text($kafel['over'] ?? [], $jezyk),
                'lead' => HomepageSettings::text($kafel['lead'] ?? [], $jezyk),
                'button' => HomepageSettings::text($kafel['button'] ?? [], $jezyk),
            ] + $this->secondButton($kafel, $jezyk);
        }

        return $gotowe;
    }

    /**
     * Drugi przycisk karty: własne działy, marka z kafla, bez cech kafla.
     *
     * Prowadzi tam, gdzie kafel z tymi działami i tą marką, i liczy produkty
     * tak samo. Wybór bez produktów nie dostaje przycisku: prowadziłby do
     * pustej listy.
     *
     * @param array<string,mixed> $kafel
     *
     * @return array{button2:string,button2_url:string,button2_count:int}
     */
    private function secondButton(array $kafel, int $jezyk): array
    {
        $brak = ['button2' => '', 'button2_url' => '', 'button2_count' => 0];
        $tekst = HomepageSettings::text($kafel['button2'] ?? [], $jezyk);

        if ($tekst === '') {
            return $brak;
        }

        $wybor = [
            'categories' => $kafel['button2_categories'] ?? [],
            'manufacturer' => (int) ($kafel['manufacturer'] ?? 0),
            'features' => [],
        ];
        $numery = $this->productIds($wybor);

        if ($numery === []) {
            return $brak;
        }

        return [
            'button2' => $tekst,
            'button2_url' => $this->url($wybor),
            'button2_count' => !empty($kafel['button2_count']) ? count($numery) : 0,
        ];
    }

    /**
     * Podsumowanie wyboru dla panelu: to, co stanie na kaflu, i dokąd prowadzi.
     *
     * @param array<string,mixed> $kafel po `HomepageSettings` (czysty)
     *
     * @return array<string,mixed>
     */
    public function summary(array $kafel): array
    {
        $numery = $this->productIds($kafel);
        $cena = $this->lowestPrice($numery);

        return [
            'count' => count($numery),
            'price' => $this->formattedPrice($cena),
            'url' => $this->url($kafel),
            'title' => $this->defaultTitle($kafel),
            // Dział, do którego prowadzi kafel: bez wybranego to dział
            // główny, bo tam stoi lista wszystkich produktów i jej filtry.
            'category' => $this->categoryName($this->listCategory($kafel)),
            'missing' => $this->missingFilters($kafel),
            'image' => $numery !== [] ? $this->coverUrl($numery[0]) : '',
        ];
    }

    /**
     * Numery produktów z wyboru, w kolejności listy działu.
     *
     * Tylko produkty aktywne i widoczne w katalogu tego sklepu. Dział liczy
     * się z poddziałami wtedy, gdy tak liczy go lista z filtrami
     * (`PS_LAYERED_FULL_TREE`): kafel ma pokazać tę samą liczbę, co lista,
     * do której prowadzi.
     *
     * @param array<string,mixed> $kafel
     *
     * @return int[]
     */
    public function productIds(array $kafel): array
    {
        $klucz = md5((string) json_encode([
            $kafel['categories'] ?? [],
            $kafel['manufacturer'] ?? 0,
            $kafel['features'] ?? [],
        ]));

        if (isset($this->numery[$klucz])) {
            return $this->numery[$klucz];
        }

        $p = _DB_PREFIX_;
        $sklep = (int) $this->context->shop->id;
        $dzialy = self::categoryIds($kafel);
        $marka = (int) ($kafel['manufacturer'] ?? 0);

        $warunki = ['ps.active = 1', "ps.visibility IN ('both', 'catalog')"];
        $kolejnosc = 'p.id_product ASC';
        $polaczenie = '';

        if ($marka > 0) {
            $warunki[] = 'p.id_manufacturer = ' . $marka;
        }

        if ($dzialy !== []) {
            // Kilka działów: produkt z któregokolwiek z nich. Pełne drzewo
            // tak, jak liczy je lista z filtrami (`PS_LAYERED_FULL_TREE`).
            $zakresy = [];

            foreach ($dzialy as $dzial) {
                $kategoria = new Category($dzial);

                if (Validate::isLoadedObject($kategoria)) {
                    $zakresy[] = Configuration::get('PS_LAYERED_FULL_TREE')
                        ? '(c.nleft >= ' . (int) $kategoria->nleft . ' AND c.nright <= ' . (int) $kategoria->nright . ')'
                        : '(c.id_category = ' . $dzial . ')';
                }
            }

            if ($zakresy === []) {
                return $this->numery[$klucz] = [];
            }

            $warunki[] = 'EXISTS (SELECT 1 FROM ' . $p . 'category_product cp
                 JOIN ' . $p . 'category c ON c.id_category = cp.id_category
                WHERE cp.id_product = p.id_product AND (' . implode(' OR ', $zakresy) . '))';

            // Pierwszy na liście jest produkt z najniższą pozycją w pierwszym
            // dziale; produkty spoza niego nie mają w nim pozycji i idą za
            // nimi, po numerze.
            $polaczenie = ' LEFT JOIN ' . $p . 'category_product cp0
                              ON cp0.id_product = p.id_product AND cp0.id_category = ' . $dzialy[0];
            $kolejnosc = 'cp0.position IS NULL, cp0.position ASC, p.id_product ASC';
        }

        foreach ($kafel['features'] ?? [] as $cecha) {
            $wartosci = array_filter(array_map('intval', $cecha['values'] ?? []));

            if ($wartosci === []) {
                continue;
            }

            $warunki[] = 'EXISTS (SELECT 1 FROM ' . $p . 'feature_product fp
                WHERE fp.id_product = p.id_product
                  AND fp.id_feature = ' . (int) $cecha['feature'] . '
                  AND fp.id_feature_value IN (' . implode(',', $wartosci) . '))';
        }

        $wiersze = Db::getInstance()->executeS(
            'SELECT p.id_product FROM ' . $p . 'product p
             JOIN ' . $p . 'product_shop ps ON ps.id_product = p.id_product AND ps.id_shop = ' . $sklep
            . $polaczenie . '
             WHERE ' . implode(' AND ', $warunki) . '
             ORDER BY ' . $kolejnosc
        ) ?: [];

        return $this->numery[$klucz] = array_map('intval', array_column($wiersze, 'id_product'));
    }

    /**
     * Najniższa cena w wyborze, z promocjami i podatkiem tak, jak pokazuje
     * ją lista (ustawienie grupy klienta).
     *
     * Cena każdego produktu to cena jego domyślnej kombinacji, tak jak na
     * zajawce listingu.
     *
     * @param int[] $numery
     */
    public function lowestPrice(array $numery): ?float
    {
        if ($numery === []) {
            return null;
        }

        $zPodatkiem = (bool) (new ProductPresenterFactory($this->context))->getPresentationSettings()->include_taxes;
        $najnizsza = null;

        foreach ($numery as $id) {
            $cena = (float) Product::getPriceStatic($id, $zPodatkiem);

            if ($najnizsza === null || $cena < $najnizsza) {
                $najnizsza = $cena;
            }
        }

        return $najnizsza;
    }

    /**
     * Adres listy z zaznaczonym filtrem.
     *
     * Bez działu kafel prowadzi do działu głównego sklepu, czyli listy
     * wszystkich produktów. Przy kilku działach prowadzi do ich wspólnego
     * działu nadrzędnego z zaznaczonym filtrem „Kategorie” na wybranych
     * (`listCategory()`). Filtr dokładamy tylko przy włączonym
     * ps_facetedsearch: bez niego `q` w adresie nic nie znaczy.
     *
     * Zapis `q` jest ten sam co w `URLSerializer` modułu: grupa to nazwa
     * filtra i jego wartości po kresce, grupy po ukośniku, a kreska i ukośnik
     * wewnątrz nazwy poprzedzone odwrotnym ukośnikiem.
     *
     * @param array<string,mixed> $kafel
     */
    public function url(array $kafel): string
    {
        $jezyk = (int) $this->context->language->id;
        $adres = $this->context->link->getCategoryLink($this->listCategory($kafel), null, $jezyk);

        if (!Module::isEnabled('ps_facetedsearch')) {
            return $adres;
        }

        $grupy = [];
        $dzialy = self::categoryIds($kafel);

        // Filtr „Kategorie” rozpoznaje działy po nazwie w języku listy.
        if (count($dzialy) > 1) {
            $nazwy = array_values(array_filter(array_map(fn (int $id): string => $this->categoryName($id), $dzialy)));

            if ($nazwy !== []) {
                $grupy[] = array_merge(
                    [$this->context->getTranslator()->trans('Categories', [], 'Modules.Facetedsearch.Shop')],
                    $nazwy
                );
            }
        }
        $marka = (int) ($kafel['manufacturer'] ?? 0);

        if ($marka > 0) {
            $nazwa = (string) Db::getInstance()->getValue(
                'SELECT name FROM ' . _DB_PREFIX_ . 'manufacturer WHERE id_manufacturer = ' . $marka
            );

            if ($nazwa !== '') {
                $grupy[] = [$this->context->getTranslator()->trans('Brand', [], 'Modules.Facetedsearch.Shop'), $nazwa];
            }
        }

        foreach ($kafel['features'] ?? [] as $cecha) {
            $etykieta = $this->featureUrlName((int) $cecha['feature'], $jezyk);
            $wartosci = $this->valueUrlNames(array_map('intval', $cecha['values'] ?? []), $jezyk);

            if ($etykieta !== '' && $wartosci !== []) {
                $grupy[] = array_merge([$etykieta], $wartosci);
            }
        }

        if ($grupy === []) {
            return $adres;
        }

        $czesci = array_map(
            static fn (array $grupa): string => implode('-', array_map(
                static fn (string $s): string => strtr($s, ['-' => '\\-']),
                $grupa
            )),
            $grupy
        );
        $q = implode('/', array_map(static fn (string $s): string => strtr($s, ['/' => '\\/']), $czesci));

        return $adres . (str_contains($adres, '?') ? '&' : '?') . 'q=' . urlencode($q);
    }

    /**
     * Filtry wyboru, których nie ma w szablonie filtrów działu.
     *
     * Lista z takim filtrem w adresie otworzy się, ale bez zaznaczenia, bo
     * ps_facetedsearch zaznacza tylko filtry ze swojego szablonu. Panel
     * ostrzega, zanim sklep się zdziwi.
     *
     * @param array<string,mixed> $kafel
     *
     * @return array<int,array{type:string,name:string}> brakujące filtry
     */
    public function missingFilters(array $kafel): array
    {
        if (!Module::isEnabled('ps_facetedsearch')) {
            return [];
        }

        $dzial = $this->listCategory($kafel);
        $jezyk = (int) $this->context->language->id;

        $wiersze = Db::getInstance()->executeS(
            'SELECT type, id_value FROM ' . _DB_PREFIX_ . "layered_category
              WHERE controller = 'category' AND id_category = " . $dzial . '
                AND id_shop = ' . (int) $this->context->shop->id
        ) ?: [];

        $marki = false;
        $kategorie = false;
        $cechy = [];

        foreach ($wiersze as $wiersz) {
            if ($wiersz['type'] === 'manufacturer') {
                $marki = true;
            } elseif ($wiersz['type'] === 'category') {
                $kategorie = true;
            } elseif ($wiersz['type'] === 'id_feature') {
                $cechy[] = (int) $wiersz['id_value'];
            }
        }

        $brak = [];

        if (count(self::categoryIds($kafel)) > 1 && !$kategorie) {
            $brak[] = ['type' => 'category', 'name' => ''];
        }

        if ((int) ($kafel['manufacturer'] ?? 0) > 0 && !$marki) {
            $brak[] = ['type' => 'manufacturer', 'name' => ''];
        }

        foreach ($kafel['features'] ?? [] as $cecha) {
            if (!in_array((int) $cecha['feature'], $cechy, true)) {
                $brak[] = [
                    'type' => 'feature',
                    'name' => (string) Db::getInstance()->getValue(
                        'SELECT name FROM ' . _DB_PREFIX_ . 'feature_lang
                          WHERE id_feature = ' . (int) $cecha['feature'] . ' AND id_lang = ' . $jezyk
                    ),
                ];
            }
        }

        return $brak;
    }

    /**
     * Zdjęcia produktu w kolejności z karty produktu, do wyboru w panelu.
     *
     * @return array{name:string,images:array<int,array{id:int,url:string}>}
     */
    public function productImages(int $id): array
    {
        $jezyk = (int) $this->context->language->id;
        $produkt = new Product($id, false, $jezyk);

        if (!Validate::isLoadedObject($produkt)) {
            return ['name' => '', 'images' => []];
        }

        $zdjecia = [];

        foreach ($produkt->getImages($jezyk) as $zdjecie) {
            $zdjecia[] = [
                'id' => (int) $zdjecie['id_image'],
                'url' => $this->context->link->getImageLink(
                    (string) $produkt->link_rewrite,
                    (string) $zdjecie['id_image'],
                    $this->imageType()
                ),
            ];
        }

        return ['name' => (string) $produkt->name, 'images' => $zdjecia];
    }

    /**
     * Cechy sklepu do listy w panelu, w kolejności z katalogu.
     *
     * @return array<int,array{id:int,name:string}>
     */
    public function features(): array
    {
        $wiersze = Db::getInstance()->executeS(
            'SELECT f.id_feature, fl.name FROM ' . _DB_PREFIX_ . 'feature f
               JOIN ' . _DB_PREFIX_ . 'feature_lang fl
                 ON fl.id_feature = f.id_feature AND fl.id_lang = ' . (int) $this->context->language->id . '
              ORDER BY f.position ASC, fl.name ASC'
        ) ?: [];

        return array_map(static fn (array $w): array => [
            'id' => (int) $w['id_feature'],
            'name' => (string) $w['name'],
        ], $wiersze);
    }

    /**
     * Wartości jednej cechy. Pobierane na żądanie: cecha w dużym katalogu
     * ma ich setki, a wszystkie naraz zrobiłyby ze strony panelu megabajty.
     *
     * Tylko wartości z katalogu, bez własnych wpisanych przy produkcie:
     * takich nie ma w filtrze listy.
     *
     * @return array<int,array{id:int,name:string}>
     */
    public function featureValues(int $cecha): array
    {
        $wiersze = Db::getInstance()->executeS(
            'SELECT v.id_feature_value, vl.value FROM ' . _DB_PREFIX_ . 'feature_value v
               JOIN ' . _DB_PREFIX_ . 'feature_value_lang vl
                 ON vl.id_feature_value = v.id_feature_value AND vl.id_lang = ' . (int) $this->context->language->id . '
              WHERE v.id_feature = ' . $cecha . ' AND v.custom = 0
              ORDER BY vl.value ASC'
        ) ?: [];

        return array_map(static fn (array $w): array => [
            'id' => (int) $w['id_feature_value'],
            'name' => (string) $w['value'],
        ], $wiersze);
    }

    /**
     * Marki do listy w panelu.
     *
     * @return array<int,array{id:int,name:string}>
     */
    public function manufacturers(): array
    {
        $wiersze = Db::getInstance()->executeS(
            'SELECT id_manufacturer, name FROM ' . _DB_PREFIX_ . 'manufacturer ORDER BY name ASC'
        ) ?: [];

        return array_map(static fn (array $w): array => [
            'id' => (int) $w['id_manufacturer'],
            'name' => (string) $w['name'],
        ], $wiersze);
    }

    /**
     * Liczba z odmienionym słowem: „1 wersja”, „3 wersje”, „9 wersji”.
     *
     * Trzy formy rozdzielone kreską odmieniają się jak po polsku (i w innych
     * językach słowiańskich): pierwsza dla jedynki, druga dla 2–4 poza
     * 12–14, trzecia dla reszty. Dwie formy: jedynka i reszta, jak po
     * angielsku. Jedna: zawsze ta sama.
     */
    public function countText(int $ile, string $slowo): string
    {
        if (trim($slowo) === '') {
            $slowo = $this->context->getTranslator()->trans(
                'product|products|products',
                [],
                'Modules.Quinceengine.Shop'
            );
        }

        $formy = array_values(array_filter(array_map('trim', explode('|', $slowo)), static fn (string $f): bool => $f !== ''));

        if ($formy === []) {
            return (string) $ile;
        }

        if (count($formy) >= 3) {
            $dziesiatki = $ile % 100;
            $jednosci = $ile % 10;
            $forma = $ile === 1
                ? $formy[0]
                : ($jednosci >= 2 && $jednosci <= 4 && ($dziesiatki < 12 || $dziesiatki > 14) ? $formy[1] : $formy[2]);
        } elseif (count($formy) === 2) {
            $forma = $ile === 1 ? $formy[0] : $formy[1];
        } else {
            $forma = $formy[0];
        }

        return $ile . ' ' . $forma;
    }

    /**
     * Nazwa kafla, gdy sklep jej nie wpisał: pierwsza wartość pierwszej
     * cechy, a bez cech nazwa marki albo działu.
     *
     * @param array<string,mixed> $kafel
     */
    public function defaultTitle(array $kafel): string
    {
        $jezyk = (int) $this->context->language->id;
        $pierwsza = (int) ($kafel['features'][0]['values'][0] ?? 0);

        if ($pierwsza > 0) {
            $nazwa = (string) Db::getInstance()->getValue(
                'SELECT value FROM ' . _DB_PREFIX_ . 'feature_value_lang
                  WHERE id_feature_value = ' . $pierwsza . ' AND id_lang = ' . $jezyk
            );

            if ($nazwa !== '') {
                return $nazwa;
            }
        }

        $marka = (int) ($kafel['manufacturer'] ?? 0);

        if ($marka > 0) {
            $nazwa = (string) Db::getInstance()->getValue(
                'SELECT name FROM ' . _DB_PREFIX_ . 'manufacturer WHERE id_manufacturer = ' . $marka
            );

            if ($nazwa !== '') {
                return $nazwa;
            }
        }

        return $this->categoryName(self::categoryIds($kafel)[0] ?? 0);
    }

    /**
     * Działy kafla, bez powtórzeń i pustych wpisów.
     *
     * @param array<string,mixed> $kafel
     *
     * @return int[]
     */
    private static function categoryIds(array $kafel): array
    {
        $dzialy = is_array($kafel['categories'] ?? null) ? $kafel['categories'] : [];

        return array_values(array_unique(array_filter(array_map('intval', $dzialy), static fn (int $id): bool => $id > 0)));
    }

    /**
     * Dział, do którego listy prowadzi kafel.
     *
     * Jeden dział: on sam. Bez działu: dział główny sklepu. Kilka działów:
     * najgłębszy dział, który zawiera je wszystkie (wózki puste i wózki
     * z wyposażeniem prowadzą do „Wózków warsztatowych”), bo lista sklepu
     * pokazuje jeden dział naraz, a wybrane zaznacza filtr „Kategorie”.
     *
     * @param array<string,mixed> $kafel
     */
    private function listCategory(array $kafel): int
    {
        $dzialy = self::categoryIds($kafel);
        $glowny = (int) Configuration::get('PS_HOME_CATEGORY');

        if ($dzialy === []) {
            return $glowny;
        }

        if (count($dzialy) === 1) {
            return $dzialy[0];
        }

        $zakres = Db::getInstance()->getRow(
            'SELECT MIN(nleft) AS l, MAX(nright) AS r FROM ' . _DB_PREFIX_ . 'category
              WHERE id_category IN (' . implode(',', $dzialy) . ')'
        );

        if (!$zakres || $zakres['l'] === null) {
            return $glowny;
        }

        $wspolny = (int) Db::getInstance()->getValue(
            'SELECT id_category FROM ' . _DB_PREFIX_ . 'category
              WHERE nleft <= ' . (int) $zakres['l'] . ' AND nright >= ' . (int) $zakres['r'] . '
              ORDER BY level_depth DESC'
        );

        return $wspolny > 0 ? $wspolny : $glowny;
    }

    /**
     * Zdjęcie kafla.
     *
     * Wskazane zdjęcie wskazanego produktu musi do niego należeć; numer,
     * który przestał istnieć (zdjęcie skasowane w katalogu), daje okładkę.
     *
     * @param array<string,mixed> $kafel
     * @param int[] $numery
     */
    private function image(array $kafel, array $numery): string
    {
        $zrodlo = (string) ($kafel['image_source'] ?? 'first');

        if ($zrodlo === 'own') {
            return (string) ($kafel['image_url'] ?? '');
        }

        if ($zrodlo === 'product' && (int) ($kafel['product'] ?? 0) > 0) {
            $produkt = (int) $kafel['product'];
            $zdjecie = (int) ($kafel['product_image'] ?? 0);

            if ($zdjecie > 0) {
                $nalezy = (int) Db::getInstance()->getValue(
                    'SELECT id_image FROM ' . _DB_PREFIX_ . 'image
                      WHERE id_image = ' . $zdjecie . ' AND id_product = ' . $produkt
                );

                if ($nalezy > 0) {
                    return $this->imageUrl($produkt, $nalezy);
                }
            }

            return $this->coverUrl($produkt);
        }

        return $this->coverUrl($numery[0]);
    }

    private function coverUrl(int $produkt): string
    {
        $okladka = Product::getCover($produkt);

        return is_array($okladka) && (int) ($okladka['id_image'] ?? 0) > 0
            ? $this->imageUrl($produkt, (int) $okladka['id_image'])
            : '';
    }

    private function imageUrl(int $produkt, int $zdjecie): string
    {
        $przyjazna = (string) Db::getInstance()->getValue(
            'SELECT link_rewrite FROM ' . _DB_PREFIX_ . 'product_lang
              WHERE id_product = ' . $produkt . '
                AND id_lang = ' . (int) $this->context->language->id . '
                AND id_shop = ' . (int) $this->context->shop->id
        );

        return $this->context->link->getImageLink($przyjazna, (string) $zdjecie, $this->imageType());
    }

    /** Rozmiar zdjęcia z zajawki listingu, pod nazwą, jaką ma w tym sklepie. */
    private function imageType(): string
    {
        return ImageType::getFormattedName('home');
    }

    private function formattedPrice(?float $cena): string
    {
        if ($cena === null) {
            return '';
        }

        $lokalizacja = $this->context->getCurrentLocale();
        $waluta = $this->context->currency;

        if ($lokalizacja === null || $waluta === null) {
            return number_format($cena, 2, ',', ' ');
        }

        return $lokalizacja->formatPrice($cena, $waluta->iso_code);
    }

    private function categoryName(int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        return (string) Db::getInstance()->getValue(
            'SELECT name FROM ' . _DB_PREFIX_ . 'category_lang
              WHERE id_category = ' . $id . '
                AND id_lang = ' . (int) $this->context->language->id . '
                AND id_shop = ' . (int) $this->context->shop->id
        );
    }

    /** Nazwa cechy w adresie filtra: własna nazwa z ps_facetedsearch albo zwykła. */
    private function featureUrlName(int $cecha, int $jezyk): string
    {
        return (string) Db::getInstance()->getValue(
            'SELECT IF(lif.url_name IS NULL OR lif.url_name = "", fl.name, lif.url_name)
               FROM ' . _DB_PREFIX_ . 'feature_lang fl
               LEFT JOIN ' . _DB_PREFIX_ . 'layered_indexable_feature_lang_value lif
                 ON lif.id_feature = fl.id_feature AND lif.id_lang = fl.id_lang
              WHERE fl.id_feature = ' . $cecha . ' AND fl.id_lang = ' . $jezyk
        );
    }

    /**
     * Nazwy wartości w adresie filtra, w kolejności wyboru.
     *
     * @param int[] $wartosci
     *
     * @return string[]
     */
    private function valueUrlNames(array $wartosci, int $jezyk): array
    {
        $wartosci = array_values(array_filter($wartosci));

        if ($wartosci === []) {
            return [];
        }

        $wiersze = Db::getInstance()->executeS(
            'SELECT vl.id_feature_value,
                    IF(lifv.url_name IS NULL OR lifv.url_name = "", vl.value, lifv.url_name) AS nazwa
               FROM ' . _DB_PREFIX_ . 'feature_value_lang vl
               LEFT JOIN ' . _DB_PREFIX_ . 'layered_indexable_feature_value_lang_value lifv
                 ON lifv.id_feature_value = vl.id_feature_value AND lifv.id_lang = vl.id_lang
              WHERE vl.id_feature_value IN (' . implode(',', $wartosci) . ') AND vl.id_lang = ' . $jezyk
        ) ?: [];

        $nazwy = array_column($wiersze, 'nazwa', 'id_feature_value');
        $wynik = [];

        foreach ($wartosci as $id) {
            if (isset($nazwy[$id]) && $nazwy[$id] !== '') {
                $wynik[] = (string) $nazwy[$id];
            }
        }

        return $wynik;
    }
}
