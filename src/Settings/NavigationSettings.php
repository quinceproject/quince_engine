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
use Quince\Engine\Catalog\CategoryTree;
use Quince\Engine\Catalog\CategoryTreeCache;
use Quince\Engine\Feature\FeatureRegistry;
use Quince\Engine\Ui\IconLibrary;
use Quince\Engine\Ui\SafeUrl;

/**
 * Ustawienia paska nawigacji: kategorie i odnośniki własne.
 *
 * Pasek i odnośniki własne należą do motywu i działają bez żadnego modułu.
 * Moduł menu może przez rejestr podmienić samo źródło kategorii, nie cały pasek.
 *
 * Kategorie stoją zawsze pod jednym przyciskiem; ustawienie PANEL wybiera
 * kształt ich rozwinięcia: kolumny, kafelki albo kaskadę.
 */
final class NavigationSettings
{
    private const PREFIX = 'QUINCE_NAV_';

    private const TRANSLATABLE = ['TRIGGER_TEXT', 'SCROLL_TEXT'];

    /** Rozwinięcie: kolumna z podkategoriami, kafelki ze zdjęciem, kaskada w prawo. */
    public const PANELS = ['columns', 'tiles', 'cascade'];

    /**
     * Przycisk katalogu w przyklejonym nagłówku: cały, sama ikona albo ikona
     * z krótszą nazwą (SCROLL_TEXT).
     */
    public const SCROLL_BUTTONS = ['full', 'icon', 'short'];

    /** Układ kafelków na telefonie: wiersz z obrazkiem po lewej albo dwie kolumny. */
    public const TILE_MOBILE = ['list', 'grid'];

    /** Styl odnośnika własnego: zwykły albo wyróżniony barwą. */
    public const LINK_STYLES = ['normal', 'accent'];

    /** @var array<string,string> */
    private const SCHEMA = [
        'ENABLED' => '1',
        // Tło pasa i tło przycisku kategorii: stopień skali albo kod barwy.
        'BG' => 'neutral-12',
        'TRIGGER_BG' => 'primary-9',

        'MENU_PROVIDER' => FeatureRegistry::BUILT_IN,
        'TRIGGER_TEXT' => '',
        'TRIGGER_ICON' => 'list',

        'SCROLL_BUTTON' => 'full',
        'SCROLL_TEXT' => '',

        'PANEL' => 'columns',
        'DEPTH' => '2',
        'COLUMNS' => '3',
        'TILE_COLUMNS' => '5',
        'TILE_ICON_MODE' => '0',
        // Układ kafelków na telefonie: list (wiersz z obrazkiem po lewej)
        // albo grid (dwie kolumny, obrazek nad nazwą).
        'TILE_MOBILE' => 'list',

        'CATEGORIES' => '',
        'LINKS' => '',
    ];

    private FeatureRegistry $registry;

    public function __construct(?FeatureRegistry $registry = null)
    {
        $this->registry = $registry ?? new FeatureRegistry();
    }

    /**
     * Role pasa menu i przycisku kategorii, gotowe do wypisania jako tokeny.
     *
     * Przycisk ma własne wypełnienie, niezależne od tła pasa. Napis i stan pod
     * kursorem liczą się z wybranego tła, nie z barwy marki.
     *
     * @param array<string,string> $palette
     *
     * @return array<string,string>
     */
    public function bandTokens(array $palette): array
    {
        $generator = new \Quince\Engine\Appearance\PaletteGenerator();
        $settings = $this->all();

        $barwa = static function (string $wybor, string $domyslny) use ($palette): ?string {
            if (str_starts_with($wybor, '#')) {
                return $wybor;
            }

            return $palette[$wybor] ?? $palette[$domyslny] ?? null;
        };

        $tlo = $barwa($settings['BG'], self::SCHEMA['BG']);
        $out = [];

        if ($tlo !== null) {
            foreach ($generator->bandFromBackground($tlo, $palette) as $rola => $wartosc) {
                $out['band-nav-' . $rola] = $wartosc;
            }
        }

        $przycisk = $barwa($settings['TRIGGER_BG'], self::SCHEMA['TRIGGER_BG']);

        if ($przycisk !== null) {
            $out['band-nav-solid'] = $przycisk;
            $out['band-nav-on-solid'] = \Quince\Engine\Appearance\Color::readableOn($przycisk);
            $out['band-nav-solid-hover'] = \Quince\Engine\Appearance\Color::shiftTone(
                $przycisk,
                \Quince\Engine\Appearance\Color::tone($przycisk) > 0.5 ? -0.06 : 0.06
            );
        }

        return $out;
    }

    /** @return array<string,string> */
    public function all(): array
    {
        $out = [];

        foreach (self::SCHEMA as $key => $default) {
            $value = Configuration::get(self::PREFIX . $key);
            $out[$key] = ($value === false || $value === null) ? $default : (string) $value;
        }

        return $out;
    }

    /**
     * Dane gotowe dla szablonu.
     *
     * @return array<string,mixed>
     */
    public function forTemplate(int $idLang): array
    {
        $s = $this->all();

        $panel = in_array($s['PANEL'], self::PANELS, true) ? $s['PANEL'] : 'columns';

        return [
            'enabled' => $s['ENABLED'] === '1',
            'provider' => $this->registry->resolve(FeatureRegistry::TYPE_MENU, $s['MENU_PROVIDER']),
            'panel' => $panel,

            'trigger' => [
                'text' => $this->translate($s['TRIGGER_TEXT'], $idLang),
                'icon' => IconLibrary::svg($s['TRIGGER_ICON']),
            ],

            // Ten sam przycisk, drugie miejsce: nagłówek, który został na ekranie
            // po odjechaniu pasa menu. Krótsza nazwa jest osobnym tekstem, a nie
            // przycięciem pełnej.
            'scroll' => [
                'button' => in_array($s['SCROLL_BUTTON'], self::SCROLL_BUTTONS, true) ? $s['SCROLL_BUTTON'] : 'full',
                'text' => $this->translate($s['SCROLL_TEXT'], $idLang),
            ],

            // Kafelki są jednopoziomowe: kafelek ze zdjęciem jest zajawką
            // kategorii, a nie węzłem drzewa.
            'depth' => $panel === 'tiles' ? 1 : max(1, min(3, (int) $s['DEPTH'])),
            'columns' => max(2, min(6, (int) $s['COLUMNS'])),
            'tile_columns' => max(2, min(8, (int) $s['TILE_COLUMNS'])),
            'tile_icon_mode' => $s['TILE_ICON_MODE'] === '1',
            'tile_mobile' => $s['TILE_MOBILE'] === 'grid' ? 'grid' : 'list',

            // Gotowe gałęzie, nie same numery: szablon ma je wypisać, a nie
            // dopytywać bazę w pętli po każdej pozycji menu.
            'branches' => $this->branchesWithIcons(
                $panel === 'tiles' ? 1 : max(1, min(3, (int) $s['DEPTH'])),
                $idLang
            ),
            'links' => $this->linksFor($idLang),
        ];
    }

    /**
     * Kategorie główne pokazywane w menu, w kolejności ustawionej przez sprzedawcę.
     *
     * Pusta lista znaczy wszystkie. Kolejność bierze się z zapisu, nie z pozycji
     * w drzewie kategorii.
     *
     * Starszy zapis to sama lista numerów; czytamy oba kształty.
     *
     * @return array<int,array{id:int,icon:string}>
     */
    public function categories(): array
    {
        $stored = json_decode($this->all()['CATEGORIES'], true);
        $out = [];

        foreach (is_array($stored) ? $stored : [] as $entry) {
            if (is_array($entry)) {
                $id = (int) ($entry['id'] ?? 0);
                $icon = (string) ($entry['icon'] ?? '');
            } else {
                $id = (int) $entry;
                $icon = '';
            }

            if ($id > 0) {
                $out[] = ['id' => $id, 'icon' => $icon];
            }
        }

        return $out;
    }

    /**
     * Same numery wybranych kategorii, do zaznaczenia pozycji w panelu.
     *
     * @return array<int,int>
     */
    public function categoryIds(): array
    {
        return array_column($this->categories(), 'id');
    }

    /**
     * Gałęzie z ikonami zamienionymi na kod SVG, gotowym do wypisania w szablonie.
     *
     * @return array<int,array<string,mixed>>
     */
    private function branchesWithIcons(int $depth, int $idLang): array
    {
        $chosen = $this->categories();

        // Klucz obejmuje wszystko, co zmienia wynik: język, głębokość i wybór
        // kategorii razem z ikonami. Zmiana ustawień daje więc nowy klucz
        // i nie wymaga czyszczenia pamięci podręcznej.
        $key = $idLang . '|' . $depth . '|' . json_encode($chosen);

        $branches = (new CategoryTreeCache())->remember(
            $key,
            fn (): array => (new CategoryTree())->branches($chosen, $depth, $idLang)
        );

        foreach ($branches as $i => $branch) {
            $branches[$i]['icon'] = $branch['icon'] !== '' ? IconLibrary::svg($branch['icon']) : '';
        }

        return $branches;
    }

    /**
     * Odnośniki własne w kolejności ustawionej przez sprzedawcę.
     *
     * Adres jest wielojęzyczny tak samo jak nazwa.
     *
     * Starszy zapis ma jeden adres (`url`); traktujemy go jako adres języka
     * domyślnego, a translateArray() podaje go też pozostałym językom.
     *
     * @return array<int,array{labels:array<int,string>,urls:array<int,string>,icon:string,style:string,newTab:bool}>
     */
    public function links(): array
    {
        $stored = json_decode($this->all()['LINKS'], true);
        $out = [];

        foreach (is_array($stored) ? $stored : [] as $link) {
            if (!is_array($link)) {
                continue;
            }

            $style = (string) ($link['style'] ?? 'normal');

            if (isset($link['urls']) && is_array($link['urls'])) {
                $urls = array_map('strval', $link['urls']);
            } else {
                $wspolny = (string) ($link['url'] ?? '');
                $urls = $wspolny !== '' ? [(int) Configuration::get('PS_LANG_DEFAULT') => $wspolny] : [];
            }

            $out[] = [
                'labels' => isset($link['labels']) && is_array($link['labels']) ? $link['labels'] : [],
                'urls' => $urls,
                'icon' => (string) ($link['icon'] ?? ''),
                'style' => in_array($style, self::LINK_STYLES, true) ? $style : 'normal',
                // Starszy zapis nie ma tego pola: wtedy odnośnik otwiera się w tej samej karcie.
                'newTab' => !empty($link['newTab']),
            ];
        }

        return $out;
    }

    /**
     * Odnośniki gotowe dla sklepu: nazwa rozwiązana dla języka, ikona jako SVG.
     * Odnośnik bez nazwy albo bez adresu wypada.
     *
     * @return array<int,array{label:string,url:string,icon:string,style:string,newTab:bool}>
     */
    public function linksFor(int $idLang): array
    {
        $out = [];

        foreach ($this->links() as $link) {
            // Nazwa tylko w danym języku: bez niej odnośnik w tym języku wypada,
            // zamiast pokazać polską nazwę na stronie w innym języku. Adres może
            // przyjść z innego języka (starszy zapis ma jeden adres dla wszystkich).
            $label = isset($link['labels'][$idLang]) ? trim((string) $link['labels'][$idLang]) : '';
            $url = $this->translateArray($link['urls'], $idLang);

            if ($label === '' || $url === '') {
                continue;
            }

            $out[] = [
                'label' => $label,
                'url' => $url,
                'icon' => IconLibrary::svg($link['icon']),
                'style' => $link['style'],
                'newTab' => $link['newTab'],
            ];
        }

        return $out;
    }

    /** @return array<string,array{id:string,label:string,route:?string,module:string}> */
    public function menuProviders(): array
    {
        return $this->registry->providersFor(FeatureRegistry::TYPE_MENU);
    }

    public function menuProviderMissing(): bool
    {
        return $this->registry->isMissing(FeatureRegistry::TYPE_MENU, $this->all()['MENU_PROVIDER']);
    }

    /** @return array<string,array<int,string>> */
    public function translations(): array
    {
        $all = $this->all();
        $out = [];

        foreach (self::TRANSLATABLE as $key) {
            $out[$key] = $this->decode($all[$key]);
        }

        return $out;
    }

    /** Kod SVG wybranej ikony przycisku, dla selektora w panelu. */
    public function triggerIconSvg(): string
    {
        return IconLibrary::svg($this->all()['TRIGGER_ICON']);
    }

    /** @param array<string,mixed> $values */
    public function save(array $values): void
    {
        // Tła pasa i przycisku (stopień skali albo kod barwy) sprawdza
        // bandTokens() przy wypisywaniu tokenów, więc tu zapisujemy je bez zmian.
        foreach (['ENABLED', 'MENU_PROVIDER', 'TRIGGER_ICON', 'TILE_ICON_MODE',
                  'BG', 'TRIGGER_BG'] as $key) {
            if (array_key_exists($key, $values)) {
                ConfigStore::set(self::PREFIX . $key, (string) $values[$key]);
            }
        }

        $this->saveChoice($values, 'PANEL', self::PANELS, 'columns');
        $this->saveChoice($values, 'SCROLL_BUTTON', self::SCROLL_BUTTONS, 'full');
        $this->saveChoice($values, 'TILE_MOBILE', self::TILE_MOBILE, 'list');

        ConfigStore::set(self::PREFIX . 'DEPTH', (string) max(1, min(3, (int) ($values['DEPTH'] ?? 2))));
        ConfigStore::set(self::PREFIX . 'COLUMNS', (string) max(2, min(6, (int) ($values['COLUMNS'] ?? 3))));
        ConfigStore::set(self::PREFIX . 'TILE_COLUMNS', (string) max(2, min(8, (int) ($values['TILE_COLUMNS'] ?? 5))));

        ConfigStore::set(self::PREFIX . 'CATEGORIES', (string) json_encode($this->readCategories($values)), true);

        ConfigStore::set(self::PREFIX . 'LINKS', (string) json_encode($this->readLinks($values)), true);

        foreach (self::TRANSLATABLE as $key) {
            $collected = [];

            foreach ($values as $name => $value) {
                if (preg_match('/^' . $key . '_(\d+)$/', (string) $name, $m)) {
                    $collected[(int) $m[1]] = (string) $value;
                }
            }

            if ($collected) {
                ConfigStore::set(self::PREFIX . $key, (string) json_encode($collected), true);
            }
        }
    }

    /** @return string[] */
    public static function configurationKeys(): array
    {
        return array_map(static fn (string $k): string => self::PREFIX . $k, array_keys(self::SCHEMA));
    }

    // ------------------------------------------------------------------ pomocnicze

    /**
     * @param array<string,mixed> $values
     * @param string[]            $allowed
     */
    private function saveChoice(array $values, string $key, array $allowed, string $default): void
    {
        $value = (string) ($values[$key] ?? $default);
        ConfigStore::set(self::PREFIX . $key, in_array($value, $allowed, true) ? $value : $default);
    }

    /**
     * Kategorie z formularza: wyłącznie zaznaczone, w kolejności, w jakiej przyszły,
     * bo to kolejność z przeciągania w panelu. Każdy numer raz, żeby kategoria
     * nie stała w menu dwa razy.
     *
     * @param array<string,mixed> $values
     *
     * @return array<int,array{id:int,icon:string}>
     */
    private function readCategories(array $values): array
    {
        $rows = $values['category'] ?? [];
        $out = [];
        $seen = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row) || empty($row['visible'])) {
                continue;
            }

            $id = (int) ($row['id'] ?? 0);

            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $out[] = ['id' => $id, 'icon' => (string) ($row['icon'] ?? '')];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $values
     *
     * @return array<int,array<string,mixed>>
     */
    private function readLinks(array $values): array
    {
        $rows = $values['link'] ?? [];
        $out = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) {
                continue;
            }

            $labels = [];

            foreach ((array) ($row['labels'] ?? []) as $idLang => $label) {
                $labels[(int) $idLang] = (string) $label;
            }

            $urls = [];

            foreach ((array) ($row['urls'] ?? []) as $idLang => $url) {
                // Adres trafia do `href` w menu: tylko bezpieczne schematy.
                $urls[(int) $idLang] = SafeUrl::clean((string) $url);
            }

            $style = (string) ($row['style'] ?? 'normal');

            $out[] = [
                'labels' => $labels,
                'urls' => $urls,
                'icon' => (string) ($row['icon'] ?? ''),
                'style' => in_array($style, self::LINK_STYLES, true) ? $style : 'normal',
                'newTab' => !empty($row['newTab']),
            ];
        }

        return $out;
    }

    /** @return array<int,string> */
    private function decode(string $raw): array
    {
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        if (trim($raw) !== '') {
            return [(int) Configuration::get('PS_LANG_DEFAULT') => $raw];
        }

        return [];
    }

    /**
     * Napis przycisku kategorii w danym języku albo pusty. Bez sięgania po inny
     * język: szablon ma domyślny, przetłumaczony napis („Kategorie"), a tekst
     * wpisany po polsku na stronie niemieckiej byłby gorszy od niego.
     */
    private function translate(string $raw, int $idLang): string
    {
        $values = $this->decode($raw);

        return isset($values[$idLang]) && trim((string) $values[$idLang]) !== '' ? (string) $values[$idLang] : '';
    }

    /** @param array<int,string> $values */
    private function translateArray(array $values, int $idLang): string
    {
        if (isset($values[$idLang]) && trim($values[$idLang]) !== '') {
            return $values[$idLang];
        }

        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return (string) $value;
            }
        }

        return '';
    }
}
