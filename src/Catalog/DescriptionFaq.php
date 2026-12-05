<?php
/**
 * Quince
 *
 * @author    Quince Project <quinceproject@proton.me>
 * @copyright Since 2026 Marcin Gajewski
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace Quince\Engine\Catalog;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Sekcja pytań i odpowiedzi w opisie kategorii, podana jako akordeon.
 *
 * Opis kategorii nie przyjmie `<details>`/`<summary>`: PrestaShop wycina je
 * przy zapisie, a edytory opisu psują taki kod. Opis przychodzi więc jako
 * zwykłe nagłówki i akapity w stałym układzie:
 *
 *   <h2>Najczęstsze pytania</h2>
 *   <h3>Pytanie?</h3>
 *   <p>Odpowiedź (jeden lub kilka akapitów, lista).</p>
 *   <h3>Kolejne pytanie?</h3>
 *   ...
 *
 * i dopiero tutaj, przy wyświetlaniu, staje się akordeonem `q-accordion`
 * w tym samym układzie, co FAQ pod wpisem bloga. Odpowiedzi zostają w HTML-u
 * strony (zwinięte, nie doładowywane), więc wyszukiwarka je czyta.
 *
 * Sekcję rozpoznaje nagłówek `<h2>` z listy poniżej. Kończy się na następnym
 * `<h2>` albo na końcu opisu. Opis bez takiej sekcji wraca bez zmian, znak
 * w znak.
 */
final class DescriptionFaq
{
    /**
     * Nagłówki, po których rozpoznajemy sekcję. Porównanie bez wielkości
     * liter i bez dwukropka na końcu.
     */
    private const HEADINGS = [
        'najczęstsze pytania',
        'frequently asked questions',
    ];

    private const ICON = '<svg class="q-accordion__icon" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708"/></svg>';

    /**
     * Modyfikator Smarty `qfaq`.
     *
     * @param mixed $html opis kategorii (HTML)
     */
    public static function render($html): string
    {
        $html = (string) $html;

        // Szybkie wyjście: bez `<h2` i `<h3` nie ma czego zamieniać, a opis
        // nie przechodzi przez parser.
        if (stripos($html, '<h2') === false || stripos($html, '<h3') === false) {
            return $html;
        }

        $poprzednie = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $wczytany = $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="q-faq-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        if (!$wczytany) {
            return $html;
        }

        $root = null;
        foreach ($dom->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'q-faq-root') {
                $root = $div;
                break;
            }
        }
        if ($root === null) {
            return $html;
        }

        // Węzły najwyższego poziomu: sekcja stoi wprost w opisie, nie
        // zagnieżdżona w innym bloku.
        $wezly = [];
        foreach ($root->childNodes as $wezel) {
            $wezly[] = $wezel;
        }

        $start = null;
        foreach ($wezly as $i => $wezel) {
            if (self::isTag($wezel, 'h2') && self::isFaqHeading($wezel->textContent)) {
                $start = $i;
                break;
            }
        }
        if ($start === null) {
            return $html;
        }

        // Pytania i odpowiedzi do następnego <h2> albo do końca opisu.
        $pytania = [];
        $koniec = count($wezly);
        for ($i = $start + 1; $i < count($wezly); ++$i) {
            $wezel = $wezly[$i];

            if (self::isTag($wezel, 'h2')) {
                $koniec = $i;
                break;
            }

            if (self::isTag($wezel, 'h3')) {
                $pytania[] = ['question' => self::inner($dom, $wezel), 'answer' => ''];
                continue;
            }

            if ($pytania === []) {
                // Wstęp między nagłówkiem sekcji a pierwszym pytaniem nie ma
                // gdzie się zmieścić w akordeonie. Taki opis zostawiamy w spokoju.
                if (trim($wezel->textContent) !== '' || self::isTag($wezel, 'img')) {
                    return $html;
                }
                continue;
            }

            $pytania[count($pytania) - 1]['answer'] .= $dom->saveHTML($wezel);
        }

        if ($pytania === []) {
            return $html;
        }

        $przed = '';
        for ($i = 0; $i < $start; ++$i) {
            $przed .= $dom->saveHTML($wezly[$i]);
        }
        $po = '';
        for ($i = $koniec; $i < count($wezly); ++$i) {
            $po .= $dom->saveHTML($wezly[$i]);
        }

        $sekcja = '<section class="q-desc-faq">'
            . '<header class="q-desc-faq__head"><h2 class="q-desc-faq__title">'
            . self::inner($dom, $wezly[$start])
            . '</h2></header>'
            . '<div class="q-accordion">';

        foreach ($pytania as $n => $p) {
            // Pierwsze pytanie otwarte, jak w FAQ bloga.
            $sekcja .= '<details class="q-accordion__item"' . ($n === 0 ? ' open' : '') . '>'
                . '<summary class="q-accordion__header">'
                . '<h3 class="q-accordion__title">' . $p['question'] . '</h3>'
                . self::ICON
                . '</summary>'
                . '<div class="q-accordion__body">' . trim($p['answer']) . '</div>'
                . '</details>';
        }

        $sekcja .= '</div></section>';

        return $przed . $sekcja . $po;
    }

    private static function isTag(\DOMNode $wezel, string $tag): bool
    {
        return $wezel instanceof \DOMElement && strtolower($wezel->tagName) === $tag;
    }

    private static function isFaqHeading(string $tekst): bool
    {
        $tekst = trim(preg_replace('/\s+/u', ' ', $tekst));
        $tekst = rtrim($tekst, ': ');

        return in_array(mb_strtolower($tekst, 'UTF-8'), self::HEADINGS, true);
    }

    private static function inner(\DOMDocument $dom, \DOMNode $wezel): string
    {
        $html = '';
        foreach ($wezel->childNodes as $dziecko) {
            $html .= $dom->saveHTML($dziecko);
        }

        return trim($html);
    }
}
