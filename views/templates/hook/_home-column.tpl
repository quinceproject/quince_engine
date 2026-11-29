{**
 * Quince: treść jednej kolumny pasa strony głównej.
 *
 * Wydzielone z `homepage.tpl`, bo kolumna wygląda tak samo, czy stoi sama na
 * pasie, czy w rzędzie z innymi.
 *
 * Znaczniki `q-ps__*` pochodzą z `makiety/strona-glowna.html`. Zajawka
 * produktu, taśma i siatka przychodzą z motywu: ten sam produkt ma wyglądać
 * wszędzie tak samo.
 *
 * Zmienne: $column (kolumna z ustawień), $section (pas), $qBohater (produkt
 * sam na pasie), $qcNaglowek, $qcTytul, $qcIkona, $qcWiecej (nagłówek oddany
 * taśmie), $qIndeks (numer kolumny w pasie, na identyfikator taśmy).
 *}

{if $column.type == 'hook' && $column.hook}

    {* Kolumna gaśnie sama, gdy moduł nic nie wyświetli: pusty hook nie
       zostawia dziury w rzędzie. *}
    {hook h=$column.hook}

{elseif $column.type == 'products' && isset($column.items) && $column.items|@count}

    {if $column.display == 'carousel'}
        {include file='catalog/_partials/product-carousel.tpl'
          qProdukty=$column.items
          qId="home-{$section.id|escape:'html':'UTF-8'}-{$qIndeks|default:1|intval}"
          qNaglowek=$qcNaglowek
          qTytul=$qcTytul
          qIkonaSvg=$qcIkona
          qWiecej=$qcWiecej
          qWiecejNapis=$section.link_label
          qIle=$column.visible
          qStrzalki=true
          qKontener=false}
    {else}
        <div class="q-grid" style="--q-grid-columns: {$column.visible|intval}">
            {foreach from=$column.items item=product}
                {include file='catalog/_partials/miniatures/product.tpl' product=$product}
            {/foreach}
        </div>
    {/if}

{elseif $column.type == 'product' && $column.item}

    {assign var=qProdukt value=$column.item}

    {* ── tło zajawki ──────────────────────────────────────────────────
       Własne tło kolumny, niezależne od tła sekcji: te same rodzaje
       i ta sama zamiana stopnia palety na zmienną, co przy pasie
       (`homepage.tpl`). Jasny tekst i nazwę pod kursorem policzył silnik. *}
    {capture name=qTloKarty}
        {if $column.skin == 'gradient'}
            {if $column.skin_from}--q-ps-from: {if $column.skin_from|substr:0:1 == '#'}{$column.skin_from}{else}var(--q-{$column.skin_from}){/if};{/if}
            {if $column.skin_to}--q-ps-to: {if $column.skin_to|substr:0:1 == '#'}{$column.skin_to}{else}var(--q-{$column.skin_to}){/if};{/if}
            --q-ps-angle: {$column.skin_angle|intval}deg;
        {elseif $column.skin == 'photo' && $column.skin_image}
            --q-ps-photo: url('{$column.skin_image|escape:'html':'UTF-8'}');
        {/if}
        {if $column.title_hover}--q-ps-title-hover: {$column.title_hover};{/if}
    {/capture}
    {capture name=qSkoraKarty}q-ps--{$column.skin|escape:'html':'UTF-8'}{if $column.text_light} q-ps--light{/if}{/capture}
    {assign var=qSkoraKarty value=$smarty.capture.qSkoraKarty}

    {if $qBohater}

        {* Bohater pasa: jeden produkt na całej szerokości. Nadpis bierze napis
           nagłówka sekcji: krótka etykieta nad nazwą, a nie drugi tytuł.
           Treść jest ta sama w obu układach, więc składamy ją raz. *}
        {capture name=qTrescBohatera}
                {if $section.header && $section.title}
                    <span class="q-ps__over">{$section.title|escape:'html':'UTF-8'}</span>
                {elseif $qProdukt.manufacturer_name}
                    <span class="q-ps__over">{$qProdukt.manufacturer_name|escape:'html':'UTF-8'}</span>
                {/if}

                <h2 class="q-ps__hero-title"><a href="{$qProdukt.url}">{$qProdukt.name|escape:'html':'UTF-8'}</a></h2>

                {if $qProdukt.description_short}
                    <p class="q-ps__hero-lead">{$qProdukt.description_short|strip_tags|truncate:200}</p>
                {/if}

                {if $column.extras|@count && $column.extra_style != 'blocks'}
                    <ul class="q-ps__specs">
                        {foreach from=$column.extras item=extra}
                            <li class="q-ps__spec">{$extra.text|escape:'html':'UTF-8'}</li>
                        {/foreach}
                    </ul>
                {/if}

                <div class="q-ps__buy">
                    <div class="q-ps__price">
                        <span class="q-ps__price-now">{$qProdukt.price}</span>
                        {if $qProdukt.has_discount}<span class="q-ps__price-was">{$qProdukt.regular_price}</span>{/if}
                    </div>

                    <div class="q-ps__actions">
                        {include file='module:quince_engine/views/templates/hook/_home-buy.tpl' qProdukt=$qProdukt qDuzy=true}
                        {* Drugi przycisk tylko obok „Do koszyka”. Produkt, którego
                           nie da się kupić z listy, ma już w pierwszym przycisku
                           „Zobacz szczegóły” i drugi powtarzałby ten sam napis. *}
                        {if $qProdukt.add_to_cart_url}
                            <a class="q-btn q-btn--secondary q-btn--lg" href="{$qProdukt.url}">{l s='See details' d='Shop.Theme.Actions'}</a>
                        {/if}
                    </div>
                </div>
        {/capture}

        {if $column.image == 'split'}

            {* Pół na pół: zdjęcie i treść w dwóch równych kolumnach tej samej
               wysokości. Kolumna treści bierze tło zajawki, razem z jej
               gradientem albo zdjęciem. *}
            <div class="q-ps__split">
                <div class="q-ps__split-media">
                    <a href="{$qProdukt.url}"><img src="{$qProdukt.cover.bySize.large_default.url}" alt="{$qProdukt.name|escape:'html':'UTF-8'}" loading="lazy"></a>
                </div>

                <div class="q-ps__split-body {$qSkoraKarty}"
                     {if $smarty.capture.qTloKarty|trim}style="{$smarty.capture.qTloKarty|strip|escape:'html':'UTF-8'}"{/if}>
                    {$smarty.capture.qTrescBohatera nofilter}
                </div>
            </div>

        {else}

            <div class="q-ps__hero">
                <div class="q-ps__hero-media">
                    <a href="{$qProdukt.url}"><img src="{$qProdukt.cover.bySize.large_default.url}" alt="{$qProdukt.name|escape:'html':'UTF-8'}" loading="lazy"></a>
                </div>

                <div>
                    {$smarty.capture.qTrescBohatera nofilter}
                </div>
            </div>

        {/if}

        {* Argumenty idą pod bohaterem, na całą szerokość pasa: każdy niesie
           wyróżnioną wartość i zdanie pod nią, więc w kolumnie tekstu łamałyby
           się po dwa słowa. *}
        {if $column.extras|@count && $column.extra_style == 'blocks'}
            <div class="q-ps__reasons">
                {foreach from=$column.extras item=extra}
                    <div class="q-ps__reason">{if $extra.lead}<b>{$extra.lead|escape:'html':'UTF-8'}</b>{/if}{$extra.text|escape:'html':'UTF-8'}</div>
                {/foreach}
            </div>
        {/if}

    {else}

        {* Duża zajawka: zdjęcie nad nazwą albo obok niej, na tle zajawki. *}
        <article class="q-ps__big q-ps__big--{if $column.image == 'beside'}side{else}stack{/if} {$qSkoraKarty}"
                 {if $smarty.capture.qTloKarty|trim}style="{$smarty.capture.qTloKarty|strip|escape:'html':'UTF-8'}"{/if}>
            <div class="q-ps__big-media">
                {* Przeglądarka sama dobiera plik do szerokości kolumny. Sam
                   large_default (1600 px) szedł też do kolumny na jedną trzecią
                   strony. Szerokości bierzemy z rozmiarów sklepu, nie z liczb
                   wpisanych tutaj, bo każdy sklep ma je ustawione po swojemu. *}
                {assign var=qRozmiary value=$qProdukt.cover.bySize}
                <a href="{$qProdukt.url}"><img src="{$qRozmiary.medium_default.url|default:$qRozmiary.large_default.url}"
                    srcset="{foreach from=['home_default', 'medium_default', 'large_default'] item=qRozmiar name=qZestaw}{if isset($qRozmiary.$qRozmiar)}{$qRozmiary.$qRozmiar.url} {$qRozmiary.$qRozmiar.width|intval}w{if !$smarty.foreach.qZestaw.last}, {/if}{/if}{/foreach}"
                    sizes="(min-width: 992px) {if $column.image == 'beside'}25vw{else}40vw{/if}, 100vw"
                    alt="{$qProdukt.name|escape:'html':'UTF-8'}" loading="lazy"></a>
            </div>

            <div class="q-ps__big-body">
                {if $qProdukt.manufacturer_name}
                    <span class="q-ps__big-brand">{$qProdukt.manufacturer_name|escape:'html':'UTF-8'}</span>
                {/if}

                <h3 class="q-ps__big-title"><a href="{$qProdukt.url}">{$qProdukt.name|escape:'html':'UTF-8'}</a></h3>

                {if $qProdukt.description_short}
                    <p class="q-ps__big-lead">{$qProdukt.description_short|strip_tags|truncate:120}</p>
                {/if}

                <div class="q-ps__buy">
                    <div class="q-ps__price">
                        <span class="q-ps__price-now">{$qProdukt.price}</span>
                        {if $qProdukt.has_discount}<span class="q-ps__price-was">{$qProdukt.regular_price}</span>{/if}
                    </div>

                    <div class="q-ps__actions">
                        {include file='module:quince_engine/views/templates/hook/_home-buy.tpl' qProdukt=$qProdukt qDuzy=false}
                    </div>
                </div>
            </div>
        </article>

    {/if}

{elseif $column.type == 'categories' && isset($column.tiles) && $column.tiles|@count}

    {* Kafel działu: zdjęcie w tle, a na nim nazwa, zdanie i przycisk. *}
    {assign var=qNapis value=$column.button}
    {if !$qNapis}{assign var=qNapis value={l s='See section' d='Modules.Quinceengine.Shop'}}{/if}

    {* Przyciemnienie zdjęcia: zmienne policzone w silniku
       (`HomepageSettings::tileShade()`), z barwami już dobranymi pod kontrast. *}
    <div class="q-ps__cats" style="--q-cats: {$column.per_row|default:3|intval};{if isset($column.shade_vars) && $column.image|default:'photo' != 'icon'}{foreach from=$column.shade_vars key=qZmienna item=qWartosc} --q-{$qZmienna|escape:'html':'UTF-8'}: {$qWartosc|escape:'html':'UTF-8'};{/foreach}{/if}">
        {foreach from=$column.tiles item=tile}
            <a class="q-ps__cat q-ps__cat--{if $column.direction == 'vertical'}portrait{else}landscape{/if}"
               href="{$tile.url}"{if $tile.image} style="--q-cat-photo: url('{$tile.image|escape:'html':'UTF-8'}')"{/if}>
                <h3 class="q-ps__cat-title">{$tile.name|escape:'html':'UTF-8'}</h3>
                {* Bez `|default:true`: Smarty zamienia nim także `false` na
                   `true` i wyłączony opis i tak by stał. *}
                {if (!isset($column.lead) || $column.lead) && $tile.lead}<p class="q-ps__cat-lead">{$tile.lead|escape:'html':'UTF-8'}</p>{/if}
                <span class="q-btn q-btn--primary">{$qNapis|escape:'html':'UTF-8'}</span>
            </a>
        {/foreach}
    </div>

{elseif $column.type == 'choices' && isset($column.tiles) && $column.tiles|@count}

    {* Kafel wyboru: wejście do listy działu z zaznaczonym filtrem. Znaczniki
       z makiety `quince/widoki/swstahl-sekcja.html` (tam `qb-sws__*`).
       Liczbę, cenę i adres policzył silnik (`Products\ChoiceTiles`). Tło
       kafla jak przy kaflu jednego produktu: te same rodzaje i zmienne. *}
    {capture name=qTloWyboru}
        {if $column.skin == 'gradient'}
            {if $column.skin_from}--q-ps-from: {if $column.skin_from|substr:0:1 == '#'}{$column.skin_from}{else}var(--q-{$column.skin_from}){/if};{/if}
            {if $column.skin_to}--q-ps-to: {if $column.skin_to|substr:0:1 == '#'}{$column.skin_to}{else}var(--q-{$column.skin_to}){/if};{/if}
            --q-ps-angle: {$column.skin_angle|intval}deg;
        {elseif $column.skin == 'photo' && $column.skin_image}
            --q-ps-photo: url('{$column.skin_image|escape:'html':'UTF-8'}');
        {/if}
        {if $column.title_hover}--q-ps-title-hover: {$column.title_hover};{/if}
        {if isset($column.line) && $column.line}--q-pick-line-base: {$column.line};{/if}
    {/capture}
    {capture name=qSkoraWyboru}q-ps--{$column.skin|escape:'html':'UTF-8'}{if $column.text_light} q-ps--light{/if}{/capture}

    <div class="q-ps__picks" style="--q-picks: {$column.per_row|default:3|intval}">
        {foreach from=$column.tiles item=tile}
        {if isset($column.layout) && $column.layout == 'card'}
            {* Karta: makieta `quince/widoki/kafle-wyboru-karta.html` (wygląd
               z `swstahl-sekcja.html`, część 3). Z przyciskiem karta jest
               blokiem, a linkami są przyciski; bez przycisków cała karta jest
               linkiem ze strzałką, jak kafel. *}
            {assign var=qPrzyciski value=($tile.button != '' || $tile.button2 != '')}
            <{if $qPrzyciski}div{else}a href="{$tile.url}"{/if} class="q-ps__pick q-ps__pick--card {$smarty.capture.qSkoraWyboru}"
               {if $smarty.capture.qTloWyboru|trim}style="{$smarty.capture.qTloWyboru|strip|escape:'html':'UTF-8'}"{/if}>
                <span class="q-ps__pick-media">
                    {if $tile.image}<img src="{$tile.image|escape:'html':'UTF-8'}" alt="{$tile.name|escape:'html':'UTF-8'}" loading="lazy">{/if}
                </span>
                <span class="q-ps__pick-body">
                    {if $tile.over}<span class="q-ps__pick-over">{$tile.over|escape:'html':'UTF-8'}</span>{/if}
                    <span class="q-ps__pick-name">{$tile.name|escape:'html':'UTF-8'}</span>
                    {if $tile.lead}<span class="q-ps__pick-lead">{$tile.lead|escape:'html':'UTF-8'}</span>{/if}
                    {if $column.show_count || ($column.show_price && $tile.price)}
                        <span class="q-ps__pick-price">
                            {if $column.show_count}{$tile.count_text|escape:'html':'UTF-8'}{/if}
                            {if $column.show_price && $tile.price}{l s='from' d='Modules.Quinceengine.Shop'} <b>{$tile.price|escape:'html':'UTF-8'}</b>{/if}
                        </span>
                    {/if}
                    {if $qPrzyciski}
                        <span class="q-ps__pick-btns">
                            {if $tile.button}<a class="q-ps__pick-btn" href="{$tile.url}">{$tile.button|escape:'html':'UTF-8'} ›</a>{/if}
                            {if $tile.button2}<a class="q-ps__pick-btn q-ps__pick-btn--ghost" href="{$tile.button2_url}">{$tile.button2|escape:'html':'UTF-8'}{if $tile.button2_count} ({$tile.button2_count|intval}){/if} ›</a>{/if}
                        </span>
                    {else}
                        <span class="q-ps__pick-foot">
                            <span class="q-ps__pick-arrow"><svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4"/></svg></span>
                        </span>
                    {/if}
                </span>
            </{if $qPrzyciski}div{else}a{/if}>
        {else}
            <a class="q-ps__pick q-ps__pick--{if $column.image == 'beside'}side{else}stack{/if} {$smarty.capture.qSkoraWyboru}"
               href="{$tile.url}"
               {if $smarty.capture.qTloWyboru|trim}style="{$smarty.capture.qTloWyboru|strip|escape:'html':'UTF-8'}"{/if}>
                <span class="q-ps__pick-media">
                    {if $tile.image}<img src="{$tile.image|escape:'html':'UTF-8'}" alt="{$tile.name|escape:'html':'UTF-8'}" loading="lazy">{/if}
                </span>
                <span class="q-ps__pick-body">
                    <span class="q-ps__pick-top">
                        <span class="q-ps__pick-name">{$tile.name|escape:'html':'UTF-8'}</span>
                        {if $column.show_count}<span class="q-ps__pick-count">{$tile.count_text|escape:'html':'UTF-8'}</span>{/if}
                    </span>
                    {if $tile.specs|@count}
                        <ul class="q-ps__pick-specs">
                            {foreach from=$tile.specs item=qLinia}<li>{$qLinia|escape:'html':'UTF-8'}</li>{/foreach}
                        </ul>
                    {/if}
                    <span class="q-ps__pick-foot">
                        {if $column.show_price && $tile.price}
                            <span class="q-ps__pick-price">{l s='from' d='Modules.Quinceengine.Shop'} <b>{$tile.price|escape:'html':'UTF-8'}</b></span>
                        {/if}
                        <span class="q-ps__pick-arrow"><svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4"/></svg></span>
                    </span>
                </span>
            </a>
        {/if}
        {/foreach}
    </div>

{/if}
