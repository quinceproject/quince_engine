<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Controller\Admin;

if (!defined('_PS_VERSION_')) {
    exit;
}

use Db;
use PrestaShopBundle\Security\Attribute\AdminSecurity;
use Quince\Engine\Appearance\MetricsGenerator;
use Quince\Engine\Appearance\PaletteGenerator;
use Quince\Engine\Products\ChoiceTiles;
use Quince\Engine\Settings\AppearanceSettings;
use Quince\Engine\Settings\HomepageSettings;
use Quince\Engine\Ui\IconLibrary;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strona główna: lista sekcji, z których sklep ją składa.
 *
 * Ekran różni się od pozostałych ustawień układu tym, że nie pokazuje stałych
 * stref do włączenia, tylko listę, do której sklep dokłada własne pozycje.
 * Dlatego cała zawartość jedzie jednym polem ukrytym jako JSON, a nie polami
 * formularza: liczba sekcji i kolumn zmienia się przy każdym przestawieniu.
 *
 * Projekt ekranu: `quince/widoki/panel-strona-glowna.html`.
 */
class HomepageController extends QuinceController
{
    public function __construct(
        private readonly HomepageSettings $settings,
    ) {
    }

    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", message: 'You do not have permission to view this.')]
    public function indexAction(): Response
    {
        return $this->renderPanel('@Modules/quince_engine/views/templates/admin/homepage.html.twig', [
            'layoutTitle' => $this->trans('Home page', 'Modules.Quinceengine.Admin'),

            'sections' => $this->withIcons($this->settings->sections()),

            // Paleta sklepu: ekran liczy z niej kontrast tekstu z gradientem
            // i ostrzega, gdy ani jasny, ani ciemny tekst nie będzie czytelny.
            'palette' => (new AppearanceSettings(new PaletteGenerator(), new MetricsGenerator()))->palette(),

            // Wybierak ikon dopytuje o pasujące nazwy pod tym adresem, tak samo
            // jak na pozostałych ekranach panelu.
            'iconsRoute' => 'quince_icons_search',

            // Ile zajawek stoi w rzędzie na listingach. Ekran liczy z tego
            // szerokości kolumn, więc musi dostać tę samą liczbę co listing.
            'gridColumns' => HomepageSettings::gridColumns(),

            // Słowniki do kontrolek. Ekran nie zna wartości na pamięć, bierze
            // je stąd, więc dołożenie skóry albo źródła produktów pokazuje się
            // w panelu bez ruszania szablonu ani skryptu.
            'modes' => HomepageSettings::MODES,
            'widths' => HomepageSettings::WIDTHS,
            'skins' => HomepageSettings::SKINS,
            'columnTypes' => HomepageSettings::COLUMN_TYPES,
            'sources' => $this->sources(),
            'displays' => HomepageSettings::DISPLAYS,
            'tileImages' => HomepageSettings::TILE_IMAGES,
            'iconColours' => HomepageSettings::ICON_COLOURS,
            'tileShades' => HomepageSettings::TILE_SHADES,
            'shadeMin' => HomepageSettings::SHADE_MIN,
            'shadeDefault' => HomepageSettings::SHADE_DEFAULT,
            'photoMin' => HomepageSettings::PHOTO_MIN,
            'tileDirections' => HomepageSettings::TILE_DIRECTIONS,
            'productImages' => HomepageSettings::PRODUCT_IMAGES,
            'percentSteps' => HomepageSettings::PERCENT_STEPS,
            'maxColumns' => HomepageSettings::MAX_COLUMNS,
            'extraStyles' => HomepageSettings::EXTRA_STYLES,
            'maxExtras' => HomepageSettings::MAX_EXTRAS,
            'minPercent' => HomepageSettings::MIN_PERCENT,

            'categories' => $this->categories(),
            'languages' => $this->languages(),

            // Kafle wyboru: listy cech i marek, skąd zdjęcie, ile linii
            // parametrów. Wartości cech dociąga skrypt na żądanie.
            'choiceLists' => $this->choiceLists(),
            'choiceImageSources' => HomepageSettings::CHOICE_IMAGE_SOURCES,
            'choiceImages' => HomepageSettings::CHOICE_IMAGES,
            'choiceLayouts' => HomepageSettings::CHOICE_LAYOUTS,
            'maxChoiceSpecs' => HomepageSettings::MAX_CHOICE_SPECS,
            'maxChoiceFeatures' => HomepageSettings::MAX_CHOICE_FEATURES,

            'shopsWithOwnSettings' => $this->settings->shopsWithOwnSettings(),
        ]);
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", message: 'You do not have permission to change this.')]
    public function saveAction(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('quince_homepage_save', $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid security token, please try again.', 'Modules.Quinceengine.Admin'));

            return $this->redirectToRoute('quince_homepage');
        }

        $this->settings->save($request->request->all());
        $this->addFlash('success', $this->trans('Settings saved.', 'Modules.Quinceengine.Admin'));

        return $this->redirectToRoute('quince_homepage');
    }

    /**
     * Podgląd kafla wyboru: liczba produktów, cena „od”, adres listy
     * i filtry, których brakuje w szablonie filtrów działu.
     *
     * Wybór przechodzi przez to samo czyszczenie co zapis, a liczy go ta sama
     * klasa co front, więc panel pokazuje to, co zobaczy odwiedzający
     * niezalogowany (grupa gościa, waluta domyślna).
     */
    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", message: 'You do not have permission to view this.')]
    public function choicePreviewAction(Request $request): JsonResponse
    {
        $dane = json_decode((string) $request->query->get('tile', ''), true);
        $kafel = $this->settings->sanitizeChoiceTile(is_array($dane) ? $dane : []);

        return new JsonResponse((new ChoiceTiles($this->getContext()))->summary($kafel));
    }

    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", message: 'You do not have permission to view this.')]
    public function featureValuesAction(Request $request): JsonResponse
    {
        $cecha = (int) $request->query->get('feature', 0);

        return new JsonResponse($cecha > 0 ? (new ChoiceTiles($this->getContext()))->featureValues($cecha) : []);
    }

    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", message: 'You do not have permission to view this.')]
    public function productImagesAction(Request $request): JsonResponse
    {
        $produkt = (int) $request->query->get('product', 0);

        return new JsonResponse(
            $produkt > 0
                ? (new ChoiceTiles($this->getContext()))->productImages($produkt)
                : ['name' => '', 'images' => []]
        );
    }

    /**
     * Wgranie własnego zdjęcia kafla. Odpowiada adresem pliku, który panel
     * wpisuje w pole adresu: zapis strony niesie już tylko adres.
     */
    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", message: 'You do not have permission to change this.')]
    public function uploadAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid('quince_homepage_upload', $request->request->get('_csrf_token'))) {
            return new JsonResponse(['error' => $this->trans('Invalid security token, please try again.', 'Modules.Quinceengine.Admin')], 403);
        }

        $plik = $request->files->get('image');

        if ($plik === null || !$plik->isValid()) {
            return new JsonResponse(['error' => $this->trans('The file could not be uploaded.', 'Modules.Quinceengine.Admin')], 400);
        }

        try {
            $adres = $this->settings->storeTileImage((string) $plik->getPathname(), (int) $plik->getSize());
        } catch (\RuntimeException $e) {
            return new JsonResponse(['error' => $this->trans($e->getMessage(), 'Modules.Quinceengine.Admin')], 400);
        }

        return new JsonResponse(['url' => $adres]);
    }

    /**
     * Cechy i marki do list przy kaflach wyboru.
     *
     * @return array{features:array<int,array{id:int,name:string}>,manufacturers:array<int,array{id:int,name:string}>}
     */
    private function choiceLists(): array
    {
        $wybory = new ChoiceTiles($this->getContext());

        return ['features' => $wybory->features(), 'manufacturers' => $wybory->manufacturers()];
    }

    /**
     * Sekcje z kodem SVG zapisanej ikony.
     *
     * Wybierak pokazuje ikonę od razu po otwarciu ekranu, a nie dopiero po
     * dopytaniu serwera. Inaczej pole wyglądałoby na puste przy każdym wejściu.
     *
     * @param array<int,array<string,mixed>> $sekcje
     *
     * @return array<int,array<string,mixed>>
     */
    private function withIcons(array $sekcje): array
    {
        foreach ($sekcje as $i => $sekcja) {
            $sekcje[$i]['icon_svg'] = ($sekcja['icon'] ?? '') !== ''
                ? IconLibrary::svg((string) $sekcja['icon'])
                : '';
        }

        return $sekcje;
    }

    /**
     * Źródła produktów dostępne w dropdownie.
     *
     * „Najczęściej szukane" znika z listy, gdy `quince_search_score` nie jest
     * zainstalowany, bo bez niego to źródło nic nie zwraca. Sekcja zapisana
     * wcześniej, zanim moduł odinstalowano, dalej istnieje i gaśnie po cichu
     * (patrz `HomeProducts::najczesciejSzukane()`). Nie da się jej tylko wybrać
     * od nowa z tego ekranu.
     *
     * @return array<string,string>
     */
    private function sources(): array
    {
        $zrodla = HomepageSettings::SOURCES;

        if (!\Module::getInstanceByName('quince_search_score')) {
            unset($zrodla['searched']);
        }

        return $zrodla;
    }

    /**
     * Kategorie sklepu do wyboru na kaflach i jako źródło produktów.
     *
     * Kolejność jak w katalogu, a zagnieżdżenie widać po wcięciu w nazwie:
     * lista rozwijana nie umie pokazać drzewa, a bez wcięcia dwie kategorie
     * o tej samej nazwie w różnych gałęziach są nie do rozróżnienia.
     *
     * @return array<int,array{id:int,name:string}>
     */
    private function categories(): array
    {
        $jezyk = (int) $this->getContext()->language->id;
        $korzen = (int) \Configuration::get('PS_HOME_CATEGORY');

        $wiersze = Db::getInstance()->executeS(
            'SELECT c.id_category, c.level_depth, cl.name
               FROM `' . _DB_PREFIX_ . 'category` c
               JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                 ON cl.id_category = c.id_category AND cl.id_lang = ' . $jezyk . '
              WHERE c.active = 1 AND c.id_category != ' . $korzen . '
                AND c.nleft > (SELECT nleft FROM `' . _DB_PREFIX_ . 'category` WHERE id_category = ' . $korzen . ')
                AND c.nright < (SELECT nright FROM `' . _DB_PREFIX_ . 'category` WHERE id_category = ' . $korzen . ')
              ORDER BY c.nleft ASC'
        ) ?: [];

        $kategorie = [];
        $najplycej = null;

        foreach ($wiersze as $wiersz) {
            $glebokosc = (int) $wiersz['level_depth'];
            $najplycej = $najplycej ?? $glebokosc;

            $kategorie[] = [
                'id' => (int) $wiersz['id_category'],
                'name' => str_repeat('- ',max(0, $glebokosc - $najplycej)) . (string) $wiersz['name'],
            ];
        }

        return $kategorie;
    }
}
