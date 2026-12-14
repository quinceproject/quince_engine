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

use Module;
use PrestaShopBundle\Security\Attribute\AdminSecurity;
use Quince\Engine\Distribution\PackageInstaller;
use Quince\Engine\Distribution\ReleaseManifest;
use Quince\Engine\Feature\ModuleCatalogue;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Przegląd naszych modułów: co jest wgrane, co zainstalowane, co działa,
 * i instalacja albo aktualizacja z listy wydań Quince.
 *
 * Osobno od Module Managera PrestaShopa, bo tamten pokazuje wszystkie kilkadziesiąt
 * modułów sklepu i nie wie, że nasze tworzą jedną całość. Lista obejmuje także
 * moduły, których sklep jeszcze nie ma.
 */
class ModulesController extends QuinceController
{
    private const THEME = 'quince';

    public function __construct(
        private readonly ReleaseManifest $manifest,
        private readonly PackageInstaller $installer,
    ) {
    }

    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", message: 'You do not have permission to view this.')]
    public function indexAction(): Response
    {
        $rows = $this->rows();

        return $this->renderPanel('@Modules/quince_engine/views/templates/admin/modules.html.twig', [
            'engine' => $rows['engine'],
            'theme' => $rows['theme'],
            'modules' => $rows['modules'],
            'updateQueue' => $this->updateQueue($rows),
            // Tak jak Module Manager PrestaShopa: przed aktualizacją ostrzegamy,
            // gdy sklep nie jest w trybie serwisowym.
            'maintenance' => !(bool) \Configuration::get('PS_SHOP_ENABLE'),
            'maintenanceUrl' => $this->generateUrl('admin_maintenance'),
            'manifestError' => $this->manifest->error(),
            'manifestFetchedAt' => $this->manifest->fetchedAt(),
            'layoutTitle' => $this->trans('Quince modules', 'Modules.Quinceengine.Admin'),
            'quinceRoute' => 'quince_modules',
        ]);
    }

    /**
     * Aktualizacja jednego modułu na prośbę przycisku „Aktualizuj wszystkie”.
     *
     * Przycisk woła tę trasę osobno dla każdego modułu, po kolei, zamiast
     * jednego żądania na wszystkie: pojedyncza aktualizacja trwa kilka do
     * kilkunastu sekund, a dwadzieścia w jednym żądaniu przekroczyłoby limit
     * czasu serwera. Odpowiedź JSON, bo strona zostaje na miejscu i pokazuje
     * postęp przy każdym module.
     */
    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", message: 'You do not have permission to change this.')]
    public function updateOneAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid('quince_modules_update_all', $request->request->get('_csrf_token'))) {
            return new JsonResponse(['ok' => false, 'message' => $this->trans('Invalid security token, please try again.', 'Modules.Quinceengine.Admin')], 400);
        }

        $name = (string) $request->request->get('module', '');

        // Tylko moduł, który na tej liście czeka na aktualizację: trasa nie
        // instaluje niczego nowego i nie przyjmuje dowolnej nazwy.
        if (!in_array($name, $this->updateQueue($this->rows()), true)) {
            return new JsonResponse(['ok' => false, 'message' => $this->trans('This module has no update waiting.', 'Modules.Quinceengine.Admin')], 400);
        }

        try {
            $version = $this->installer->installModule($name);

            return new JsonResponse([
                'ok' => true,
                'message' => $this->trans('Updated to %version%.', 'Modules.Quinceengine.Admin', ['%version%' => $version]),
            ]);
        } catch (\Throwable $e) {
            return new JsonResponse(['ok' => false, 'message' => $this->trans($e->getMessage(), 'Modules.Quinceengine.Admin')]);
        }
    }

    /**
     * Moduły z dostępną aktualizacją, w kolejności, w jakiej je aktualizujemy.
     *
     * Silnik na końcu: jego aktualizacja podmienia kod ekranu, z którego
     * startuje kolejka. Motyw nie wchodzi do kolejki, ma swój przycisk.
     *
     * @param array{engine:array<string,mixed>,theme:array<string,mixed>,modules:array<int,array<string,mixed>>} $rows
     *
     * @return string[]
     */
    private function updateQueue(array $rows): array
    {
        $queue = [];

        foreach ($rows['modules'] as $row) {
            if (($row['action'] ?? null) === 'update' && $row['name'] !== 'quince_engine') {
                $queue[] = (string) $row['name'];
            }
        }

        if (($rows['engine']['action'] ?? null) === 'update') {
            $queue[] = 'quince_engine';
        }

        return $queue;
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", message: 'You do not have permission to change this.')]
    public function installAction(Request $request): RedirectResponse
    {
        // Wejście GET (powrót po zalogowaniu po wygaśnięciu sesji) niczego
        // nie instaluje, tylko pokazuje listę.
        if (!$request->isMethod('POST')) {
            return $this->redirectToRoute('quince_modules');
        }

        if (!$this->isCsrfTokenValid('quince_modules_install', $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid security token, please try again.', 'Modules.Quinceengine.Admin'));

            return $this->redirectToRoute('quince_modules');
        }

        $name = (string) $request->request->get('module', '');
        $kind = (string) $request->request->get('kind', 'module');

        try {
            if ($kind === 'theme') {
                if ($name !== self::THEME) {
                    throw new \RuntimeException('This theme is not on the release list.');
                }
                $isNew = $this->themeVersion() === null;
                $version = $this->installer->installTheme($name);
                if ($isNew) {
                    $this->addFlash('info', $this->trans('Switch the theme on in Design → Theme & Logo.', 'Modules.Quinceengine.Admin'));
                }
            } else {
                if (!preg_match('/^quince_[a-z_]+$/', $name)) {
                    throw new \RuntimeException('This module is not on the release list.');
                }
                $version = $this->installer->installModule($name);
            }

            $this->addFlash('success', $this->trans(
                '%name% %version% is installed.',
                'Modules.Quinceengine.Admin',
                ['%name%' => $name, '%version%' => $version]
            ));
        } catch (\Throwable $e) {
            $this->addFlash('error', $this->trans($e->getMessage(), 'Modules.Quinceengine.Admin'));
        }

        return $this->redirectToRoute('quince_modules');
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", message: 'You do not have permission to change this.')]
    public function refreshAction(Request $request): RedirectResponse
    {
        // Wejście GET (powrót po zalogowaniu, historia przeglądarki) niczego
        // nie odświeża, tylko pokazuje listę. Odświeżenie zostaje za POST
        // z tokenem formularza.
        if (!$request->isMethod('POST')) {
            return $this->redirectToRoute('quince_modules');
        }

        if (!$this->isCsrfTokenValid('quince_modules_refresh', $request->request->get('_csrf_token'))) {
            $this->addFlash('error', $this->trans('Invalid security token, please try again.', 'Modules.Quinceengine.Admin'));

            return $this->redirectToRoute('quince_modules');
        }

        $this->manifest->refresh();

        if ($this->manifest->error() !== null) {
            $this->addFlash('error', $this->trans('The release list could not be downloaded.', 'Modules.Quinceengine.Admin'));

            return $this->redirectToRoute('quince_modules');
        }

        // Komunikat mówi wprost, czy jest co aktualizować. Dawne „lista jest
        // aktualna” znaczyło tylko „pobrano listę” i czytało się jak „nie ma
        // aktualizacji”, także wtedy, gdy były.
        $rows = $this->rows();
        $updates = 0;

        foreach (array_merge([$rows['engine'], $rows['theme']], $rows['modules']) as $row) {
            if (($row['state'] ?? '') === 'update') {
                ++$updates;
            }
        }

        $this->addFlash('success', $updates === 0
            ? $this->trans('Release list downloaded. Everything is up to date.', 'Modules.Quinceengine.Admin')
            : $this->trans('Release list downloaded. Updates available: %count%.', 'Modules.Quinceengine.Admin', ['%count%' => $updates]));

        return $this->redirectToRoute('quince_modules');
    }

    /**
     * Wiersze ekranu: silnik, motyw i moduły, każdy ze stanem i czynnością.
     * Wspólne dla ekranu i dla licznika aktualizacji po odświeżeniu listy.
     *
     * @return array{engine:array<string,mixed>,theme:array<string,mixed>,modules:array<int,array<string,mixed>>}
     */
    private function rows(): array
    {
        $releases = $this->manifest->modules();
        // Router pozwala sprawdzić, czy trasa zgłoszona przez moduł istnieje, zanim
        // szablon zbuduje z niej odnośnik.
        $catalogue = new ModuleCatalogue(null, $this->container->get('router'));

        $engine = Module::getInstanceByName('quince_engine');
        $themeVersion = $this->themeVersion();

        $modules = [];
        foreach (array_merge($catalogue->all(), $catalogue->others(array_keys($releases))) as $module) {
            $module['settings_url'] = $module['active'] ? $this->settingsUrl($module['name'], $module['route']) : null;
            $modules[] = $this->row($module['name'], $module['label'], 'module', $module['installed'], $module['active'],
                $module['version'], $releases[$module['name']] ?? null) + $module;
        }

        return [
            'engine' => $this->row('quince_engine', 'Quince Engine', 'module', true, true,
                $engine instanceof Module ? (string) $engine->version : null, $releases['quince_engine'] ?? null),
            'theme' => $this->row(self::THEME, 'Quince theme', 'theme', $themeVersion !== null, true,
                $themeVersion, $this->manifest->themes()[self::THEME] ?? null),
            'modules' => $modules,
        ];
    }

    /**
     * Jeden wiersz tabeli: jeden stan i co najwyżej jedna czynność.
     *
     * Stan odpowiada na dwa pytania naraz: czy pakiet jest w sklepie i czy jest
     * aktualny. Wyłączony moduł ma osobny stan, bo „zainstalowany” bez tej
     * informacji wprowadzałby w błąd.
     *
     * @param array{version:string}|null $release
     *
     * @return array<string,mixed>
     */
    private function row(string $name, string $label, string $kind, bool $installed, bool $active, ?string $version, ?array $release): array
    {
        $latest = $release['version'] ?? null;

        // Stan mówi o wersji. Włączenie modułu niesie osobne pole `active`
        // (osobna plakietka „Włączony / Wyłączony”), bo dawny stan
        // „zainstalowany, wyłączony” znikał, gdy moduł miał aktualizację.
        if (!$installed) {
            $state = 'not_installed';
        } elseif ($latest !== null && $version !== null && version_compare($latest, $version, '>')) {
            $state = 'update';
        } elseif ($latest === null) {
            $state = 'unknown';
        } else {
            $state = 'current';
        }

        $action = null;
        if ($release !== null && $state === 'not_installed') {
            $action = 'install';
        } elseif ($state === 'update') {
            $action = 'update';
        }

        return [
            'name' => $name,
            'label' => $label,
            'kind' => $kind,
            'version' => $installed ? $version : null,
            'latest' => $latest,
            'state' => $state,
            'installed' => $installed,
            'active' => $installed && $active,
            'action' => $action,
        ];
    }

    /**
     * Adres ekranu modułu: trasa z menu silnika, a gdy moduł ma ekran tylko
     * w menu PrestaShopa (np. Withdrawal pod Obsługą klienta), jego zakładka.
     * Null, gdy moduł nie ma żadnego ekranu (np. API).
     */
    private function settingsUrl(string $name, ?string $route): ?string
    {
        if ($route !== null) {
            return $this->generateUrl($route);
        }

        $link = \Context::getContext()->link;

        foreach (\Tab::getCollectionFromModule($name) as $tab) {
            if ($tab->active && $tab->class_name !== '') {
                return $link->getAdminLink($tab->class_name);
            }
        }

        // Moduł z ukrytymi zakładkami prowadzi do swoich ekranów przez „Konfiguruj”.
        $module = Module::getInstanceByName($name);
        if ($module instanceof Module && method_exists($module, 'getContent')) {
            return $link->getAdminLink('AdminModules', true, [], ['configure' => $name]);
        }

        return null;
    }

    /** Wersja motywu z jego theme.yml, albo null, gdy sklep go nie ma. */
    private function themeVersion(): ?string
    {
        $file = _PS_ALL_THEMES_DIR_ . self::THEME . '/config/theme.yml';
        if (!is_file($file)) {
            return null;
        }

        return preg_match('/^version:\s*([0-9][^\s]*)/m', (string) file_get_contents($file), $m) ? $m[1] : null;
    }
}
