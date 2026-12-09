<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Form;

use Tools;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Które żądania muszą przejść przez strażnika formularzy.
 *
 * Strażnik nie może polegać na tym, że żądanie samo przyniesie jego pola: skrypt,
 * który ich nie wyśle, ominąłby pułapkę, limit i captchę. Dla formularzy, w które
 * motyw i moduły Quince zawsze wstawiają pola strażnika, brak znacznika znaczy
 * więc „nie z naszej strony” i kończy się odrzuceniem. Prawdziwy formularz zawsze
 * ma znacznik, więc klienta to nie dotyka.
 *
 * Nazwę formularza (klucz limitu powtórzeń) ustala serwer, nie żądanie. Inaczej
 * zmiana nazwy przy każdym wysłaniu zerowałaby licznik.
 */
final class GuardedEndpoint
{
    /** Żądanie bez strażnika: ani sprawdzenia, ani wliczenia do limitu. */
    public const SKIP = '';

    /** Nazwy formularzy, które wstawia motyw i moduły Quince (`form_id` w form-guard.tpl). */
    private const KNOWN_FORMS = [
        'contact',
        'newsletter',
        'notify',
        'quince_offer',
        'quince_expert',
        'quince_qa',
        'quince_review',
        'register',
        'checkout',
        'login',
        'password',
    ];

    /**
     * Nazwa formularza dla tego żądania, `SKIP`, albo null, gdy adres nie jest
     * na liście (wtedy strażnik sprawdza tylko zgłoszenia niosące jego pola).
     *
     * @param bool $quinceTheme czy aktywny jest motyw Quince; tylko on wstawia
     *                          pola strażnika do formularzy rdzenia
     */
    public static function formFor(object $controller, bool $quinceTheme): ?string
    {
        switch (strtolower(get_class($controller))) {
            case 'quince_offerssubmitmodulefrontcontroller':
                // Szuflada oferty dokłada pola strażnika do każdej akcji, ale
                // dodanie produktu czy odświeżenie listy to nie zgłoszenie
                // formularza: liczone do limitu zablokowałyby samą wysyłkę.
                return Tools::getValue('action') === 'send' ? 'quince_offer' : self::SKIP;

            case 'quince_contactsmessagemodulefrontcontroller':
                return 'quince_expert';

            case 'quince_qaaskmodulefrontcontroller':
                return 'quince_qa';
        }

        if (!$quinceTheme) {
            return null;
        }

        switch (strtolower(get_class($controller))) {
            case 'productcommentspostcommentmodulefrontcontroller':
                return 'quince_review';

            case 'ps_emailsubscriptionsubscriptionmodulefrontcontroller':
                // Ten kontroler zapisuje (albo wypisuje) adres także bez przycisku,
                // gdy żądanie ma `ajax` (rdzeń patrzy na samą obecność pola, więc
                // `ajax=0` też się liczy). Motyw z niego nie korzysta, ale adres stoi
                // w zmiennych JS każdej strony, więc to najprostsza droga dla bota.
                return Tools::isSubmit('submitNewsletter') || Tools::isSubmit('ajax') ? 'newsletter' : self::SKIP;

            case 'ps_emailalertsactionsmodulefrontcontroller':
                // Tylko zapis na powiadomienie. Sprawdzenie i usunięcie powiadomienia
                // nie wysyłają maili i nie mają pól strażnika.
                return Tools::getValue('process') === 'add' ? 'notify' : null;
        }

        // Formularz newslettera wysyła się na bieżącą stronę i obsługuje go widżet
        // modułu, więc może przyjść do każdego kontrolera.
        if (Tools::isSubmit('submitNewsletter')) {
            return 'newsletter';
        }

        // Tylko strona kontaktu: ten sam przycisk `submitMessage` ma formularz
        // wiadomości w szczegółach zamówienia, który pól strażnika nie ma.
        if ($controller instanceof \ContactControllerCore && Tools::isSubmit('submitMessage')) {
            return 'contact';
        }

        if ($controller instanceof \RegistrationControllerCore && Tools::isSubmit('submitCreate')) {
            return 'register';
        }

        if ($controller instanceof \OrderControllerCore && Tools::isSubmit('submitCreate')) {
            return 'checkout';
        }

        // Logowanie na stronie logowania i w kasie (szuflada „Zaloguj się”).
        if (($controller instanceof \AuthControllerCore || $controller instanceof \OrderControllerCore)
            && Tools::isSubmit('submitLogin')) {
            return 'login';
        }

        // Prośba o link do zmiany hasła. Drugi krok (nowe hasło) ma jednorazowy
        // znacznik z maila i pola strażnika nie potrzebuje.
        if ($controller instanceof \PasswordControllerCore && Tools::isSubmit('email')) {
            return 'password';
        }

        return null;
    }

    /** Nazwa z żądania tylko wtedy, gdy jest na liście; inaczej jedna wspólna. */
    public static function knownForm(string $formId): string
    {
        return in_array($formId, self::KNOWN_FORMS, true) ? $formId : 'form';
    }
}
