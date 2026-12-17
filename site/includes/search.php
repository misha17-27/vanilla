<?php
// ===== Поиск по каталогу =====
// Одна функция search_catalog() — и для страницы /axtaris/, и для подсказок в шапке
// (/axtaris/?q=…&json=1, их рисует assets/site.js).
//
// Где ищем: название торта на трёх языках (product_name: рисунок «…» — с весом
// названия, подпись раздела «Детский бенто-торт» — с весом раздела), название со
// старого сайта и слова адреса, названия разделов (свой type, also, kind) на трёх
// языках и описания desc / desc_az / desc_en. Показываем все товары каталога —
// скрытых в нём нет (страницы разделов и карта сайта тоже выводят всё).
//
// Как ищем: запрос и тексты приводим к одному виду (search_fold) — строчные буквы,
// ə ı İ ş ç ğ ö ü → e i i s c g o u, ё → е, знаки препинания — пробелы, цифры остаются,
// «новый год» / «new year» / «yeni il» — одним словом (иначе «год» и «year» о возрасте
// находили все новогодние торты). Каждое слово запроса должно найтись (И):
//  — целиком; по началу слова — если в нём от 4 букв или это последнее, недописанное
//    слово (короткое — только в названиях: «qız» не должно находить «qızılı»);
//  — по основе: русское окончание (мишкой → мишка, мама → маме), азербайджанские
//    суффиксы (uşaqlar → uşaq, pələnglər → pələng);
//  — с одной опечаткой, если иначе ничего нет.
// Словарь синонимов (search_synonyms) связывает языки: сердце ≈ heart ≈ ürək; слово с
// синонимами ищется только ими и самим собой — без основ и опечаток. Опечатку в таком
// слове тоже узнаём (сердеце, brithday). Недописанная фраза в конце запроса («новый г»,
// «день р») уже считается фразой. Кириллицу пробуем и латиницей — только в названиях
// (хелоу китти → hello kitty). «Торт», «cake», «bento»… не учитываются, когда в запросе
// есть другие слова. Если со всеми словами ничего нет — показываем торты, где нашлось
// больше всего слов запроса (числа не в счёт), редкие слова — выше частых.
//
// Порядок: название на языке страницы > название со старого сайта и адрес > раздел >
// описание на языке страницы > тексты на других языках; при равенстве — как в каталоге.

const SEARCH_MAXLEN = 100;   // длина запроса
const SEARCH_MAXWORDS = 8;   // слов запроса в работе

// Поля, где засчитывается совпадение (биты номеров полей, см. search_product_docs)
const SEARCH_F_ALL = 0x3FF;
const SEARCH_F_NAMES = 0xF;  // названия ru/az/en, название со старого сайта и адрес
// Слово запроса для search_hits()
const SEARCH_LAST = 1;       // последнее в запросе — его, возможно, ещё дописывают
const SEARCH_GROUP = 2;      // у слова есть синонимы — без основ и опечаток
const SEARCH_NOPRE = 4;      // слово целиком из синонимов (car, qız, ay) — не ищем по началу
const SEARCH_KEYPRE = 8;     // латиницей от 4 букв — звучание можно искать по началу
// Русские окончания (то, что отбрасываем и что допускаем у найденного слова)
const SEARCH_RU_END = '/^[аяоеыиуюьйэмхвг]*$/u';
// Азербайджанские суффиксы после search_fold: уменьшительный, -lı/-sız, -lar, притяжательные,
// падежи; плюс английское -s/-es
const SEARCH_AZ_END = '/^(?:(?:c[iu][kqgy])?(?:l[iu]|s[iu]z)?(?:l[ae]r)?(?:[iu]m[iu]z|[iu]n[iu]z|[iu]m|[iu]n|s[iu]|m|n|[iu])?(?:n?d[ae]n|n?d[ae]|y?[ae]|n[ae]|n[iu]n|[iu]n|n[iu]|y[iu]|y?l[ae]|[iu])?|e?s)$/';
// Английские служебные слова: в английских текстах их не индексируем («it» — это ещё
// и «собака» по-азербайджански)
const SEARCH_EN_STOP = ['it', 'its', 'is', 'a', 'an', 'the', 'and', 'with', 'of', 'to', 'in', 'on', 'for',
                        'you', 'your', 'we', 'our', 'this', 'that', 'be', 'are', 'as', 'at', 'by', 'or'];

// Запрос из адреса: строка, без управляющих и невидимых символов (в том числе
// знаков направления письма), не длиннее SEARCH_MAXLEN
function search_clean($raw): string
{
    if (!is_string($raw)) return '';
    $q = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');   // битые байты — в «?»
    $q = (string)preg_replace('/[\x00-\x1F\x7F\x{00AD}\x{061C}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2028}\x{2029}\x{2066}-\x{2069}\x{FEFF}]+/u', ' ', $q);
    $q = trim((string)preg_replace('/\s+/u', ' ', $q));
    if (mb_strlen($q) > SEARCH_MAXLEN) $q = rtrim(mb_substr($q, 0, SEARCH_MAXLEN));
    return $q;
}

// Текст к виду для сравнения
function search_fold(string $s): string
{
    static $map = [
        'ə' => 'e', 'ı' => 'i', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ü' => 'u', 'ё' => 'е',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ý' => 'y', 'ÿ' => 'y', 'ß' => 'ss',
    ];
    $s = strtr(mb_strtolower($s, 'UTF-8'), $map);
    $s = trim((string)preg_replace([
        "/[\\p{Mn}'’‘ʼ`´]+/u",                         // İ → i̇ → i; women's → womens
        '/(?<=\p{L})(?=\p{N})|(?<=\p{N})(?=\p{L})/u',   // 8mart → 8 mart
        '/[^\p{L}\p{N}]+/u',                            // знаки препинания — пробел
    ], ['', ' ', ' '], $s));
    // «Новый год» — одно слово, чтобы «год» / «year» / «il» о возрасте его не находили
    return (string)preg_replace([
        '/(?<![\p{L}\p{N}])new years?(?![\p{L}\p{N}])/u',
        '/(?<![\p{L}\p{N}])нов(?:ый|ого|ому|ым|ом|ая|ые|ых)\s+год(?:а|у|ом|е|ы|ов)?(?![\p{L}\p{N}])/u',
        '/(?<![\p{L}\p{N}])yeni il(?:in|de|den|e|i|le|ine|inde|iniz|imiz)?(?![\p{L}\p{N}])/u',
    ], ['newyear', 'новыйгод', 'yeniil'], $s);
}

function search_words(string $folded): array
{
    return $folded === '' ? [] : array_values(array_filter(explode(' ', $folded), 'strlen'));
}

// Слова, которые есть почти у каждого торта: при других словах в запросе их не учитываем
function search_stop(string $w): bool
{
    static $stop = null;
    $stop ??= array_flip([
        'торт', 'торты', 'торта', 'торту', 'тортом', 'торте', 'тортов', 'тортик', 'тортики', 'тортика',
        'бенто', 'tort', 'tortu', 'tortlar', 'tortlari', 'tortlarin', 'tortun', 'cake', 'cakes', 'bento',
        'на', 'для', 'с', 'со', 'в', 'во', 'и', 'к', 'ко', 'по', 'из', 'от', 'до', 'а', 'или',
        'the', 'a', 'an', 'for', 'with', 'and', 'of', 'to', 'in', 'on', 'or',
        'ucun', 've', 'ile', 'bir', 'ya',
    ]);
    // одна буква (недописанное слово «мишка к») подошла бы почти ко всему; цифра — нет
    return isset($stop[$w]) || (!ctype_digit($w) && mb_strlen($w) === 1);
}

// Синонимы: группы слов, которые ищутся вместе. Всё — в виде после search_fold()
// («новый год» → новыйгод). «*» в конце — любое слово с этого начала (мишк* = мишка,
// мишкой, мишки…), без звёздочки — слово целиком. Несколько слов через пробел — фраза.
function search_synonyms(): array
{
    return [
        ['сердц*', 'сердеч*', 'heart*', 'urek*'],
        ['мишк*', 'мишут*', 'медвед*', 'медвеж*', 'bear', 'bears', 'teddy', 'ayi', 'ayic*', 'ayis*', 'ayil*'],
        ['машин*', 'автомоб*', 'тачк*', 'маккуин*', 'mcqueen', 'car', 'cars', 'masin*'],
        ['цветы', 'цветок*', 'цветоч*', 'цветк*', 'цветам*', 'цветов', 'flower*', 'gul', 'gull*', 'cicek*'],
        ['роз', 'роза', 'розы', 'розу', 'розой', 'розам*', 'розах', 'розоч*', 'rose', 'roses', 'gul', 'gull*'],
        ['ромаш*', 'daisy', 'daisies', 'papatya*'],
        ['тюльпан*', 'tulip*', 'lale*'],
        ['кот', 'кота', 'коту', 'коты', 'котом', 'котик*', 'котен*', 'котят*', 'кошк*', 'кошеч*', 'cat', 'cats', 'kitty', 'kitten*', 'pisik*'],
        ['собак*', 'собач*', 'пес', 'песик*', 'щенок', 'щенк*', 'щеня*', 'dog', 'dogs', 'doggy', 'puppy', 'itci*', 'itler*', 'kucuk*'],
        ['лис', 'лиса', 'лисы', 'лисе', 'лису', 'лисой', 'лисен*', 'лисич*', 'лисят*', 'fox', 'foxes', 'foxy', 'tulku*'],
        ['единор*', 'unicorn*', 'tekbuynuz*'],
        ['день рожд*', 'дня рожд*', 'днем рожд*', 'дню рожд*', 'рождени*', 'днюх*', 'др', 'birthday*', 'bday', 'hbd', 'ad gun*', 'dogum gun*'],
        ['новыйгод*', 'нов* год*', 'новогод*', 'newyear*', 'new year*', 'yeniil*', 'yeni il*'],
        ['елк*', 'елоч*', 'yolka*', 'christmas tree*', 'tree', 'trees', 'sam agac*'],
        ['8 март*', '8 mart*', 'women* day*', 'woman* day*', 'женск* ден*', 'женск* дн*', 'qadin* gun*'],
        ['валентин*', '14 феврал*', 'valentin*', 'sevgililer gun*', '14 fevral*'],
        ['фото*', 'photo*', 'foto*', 'sekil*'],
        ['месяц*', 'мес', 'month*', 'ay', 'ayliq*'],
        ['полгода', 'пол года', 'полугод*', 'half year*', 'half way', 'yarim il*', '6 месяц*', '6 month*', '6 ay', '6 ayliq*'],
        ['год', 'года', 'годик*', 'годовал*', 'лет', 'year', 'years', 'yas', 'yasi', 'yasin', 'yasina', 'yasinda', 'yasli'],
        ['бант*', 'bow', 'bows', 'bant*'],
        ['сет', 'сеты', 'сета', 'сетов', 'набор*', 'set', 'sets', 'setler*'],
        ['cake to go', 'кейк ту гоу', 'кейк то гоу', 'ctg'],
        ['стакан*', 'cup', 'cups', 'stekan*'],
        ['мальчик*', 'мальчиш*', 'boy', 'boys', 'oglan*', 'oglum*', 'oglu', 'ogluma', 'ogluna'],
        ['девочк*', 'girl*', 'qiz', 'qizi', 'qiza', 'qizin', 'qizim*', 'qizlar*', 'qizcig*'],
        ['дети', 'детей', 'детям', 'детьми', 'детск*', 'ребен*', 'малыш*', 'kid', 'kids', 'child*', 'usaq*', 'korpe*'],
        ['мам', 'мама', 'мамы', 'маме', 'маму', 'мамой', 'мамочк*', 'мамул*', 'mom', 'moms', 'mommy', 'mum', 'mums', 'mummy', 'mother*', 'ana', 'anam', 'anama', 'anamin', 'anamiz*', 'anaya'],
        ['папа', 'папы', 'папе', 'папу', 'папой', 'папоч*', 'папул*', 'отец', 'отца', 'отцу', 'отцом', 'dad', 'dads', 'daddy', 'father*', 'ata', 'atam', 'atama', 'atamin', 'ataya'],
        ['муж', 'мужа', 'мужу', 'мужем', 'мужчин*', 'мужск*', 'husband*', 'heyat yoldas*'],
        ['любов*', 'люблю', 'love*', 'sevgi*', 'sevir*'],
        // частые рисунки
        ['динозав*', 'dino*'],
        ['заяц', 'зайц*', 'зайч*', 'зайк*', 'кролик*', 'bunny', 'bunnies', 'rabbit*', 'dovsan*'],
        ['лев', 'льв*', 'lion*', 'aslan*'],
        ['принцес*', 'princess*', 'sahzade*'],
        ['корон*', 'crown*', 'tac', 'tacli*'],
        ['школ*', '1 сентябр*', 'school*', 'mekteb*', 'bilik gun*', '1 sentyabr*'],
        ['пингвин*', 'penguin*', 'pinqvin*'],
        ['снегов*', 'snowman*', 'qar adam*'],
        ['дед мороз*', 'santa*', 'saxta baba*'],
        ['жираф*', 'giraf*', 'zurafe*'],
        ['пчел*', 'bee', 'bees', 'ari', 'arilar*'],
        ['бабоч*', 'butterfl*', 'kepenek*'],
        ['космо*', 'kosmo*', 'astronav*', 'астронавт*'],
        ['футбол*', 'football*', 'futbol*'],
        ['радуг*', 'rainbow*', 'goy qursag*'],
        ['звезд*', 'star', 'stars', 'ulduz*'],
        ['спанч*', 'sponge*', 'sunger*'],
        ['человек паук*', 'паук*', 'спайдер*', 'spiderman*', 'spider*', 'horumcek*'],
    ];
}

// Группы синонимов в разобранном виде: одиночные слова, фразы (длинные — первыми),
// слова целиком (их не ищем по началу) и основы от 4 букв — для поиска с опечаткой
function search_syn_parsed(): array
{
    static $p = null;
    if ($p !== null) return $p;
    $single = $phrase = $entries = $exact = $typo = [];
    foreach (search_synonyms() as $gi => $group) {
        foreach ($group as $entry) {
            $words = [];
            foreach (explode(' ', $entry) as $w) {
                $star = substr($w, -1) === '*';
                $words[] = [$star ? substr($w, 0, -1) : $w, $star];
            }
            $entries[$gi][] = $words;
            if (count($words) > 1) {
                $phrase[] = [$gi, $words];
                continue;
            }
            [$stem, $star] = $words[0];
            $single[] = [$gi, $words[0]];
            if (!$star) $exact[$stem] = true;
            if (mb_strlen($stem) >= 4 && !ctype_digit($stem)) $typo[] = [$gi, mb_str_split($stem), $star];
        }
    }
    usort($phrase, fn($a, $b) => count($b[1]) <=> count($a[1]));
    return $p = ['single' => $single, 'phrase' => $phrase, 'entries' => $entries, 'exact' => $exact, 'typo' => $typo];
}

// Слово запроса подходит к слову словаря синонимов. Последнее слово запроса может быть
// недописанным: «единор» уже находит единорога. Слово, которое само есть в синонимах
// целиком, недописанным не считаем: «dog» — не начало «doğum günü».
function search_syn_hit(string $tok, array $sw, bool $last): bool
{
    [$stem, $star] = $sw;
    if ($tok === $stem || ($star && str_starts_with($tok, $stem))) return true;
    return $last && !ctype_digit($tok) && mb_strlen($tok) >= 3 && str_starts_with($stem, $tok);
}

// Фраза из синонимов, начинающаяся с $i-го слова: [сколько слов взять, [группа => множитель]].
// Недописанная фраза в конце запроса тоже подходит: «новый г», «день р», «8 м», «ad g»
// и одно слово от 3 букв — «новый», «день» (пока человек печатает).
function search_phrase_at(array $tokens, int $i, array $syn): array
{
    $n = count($tokens);
    foreach ($syn['phrase'] as [$gi, $pw]) {
        $k = count($pw);
        if ($i + $k > $n) continue;
        for ($j = 0; $j < $k && search_syn_hit($tokens[$i + $j], $pw[$j], $i + $j === $n - 1 && !isset($syn['exact'][$tokens[$i + $j]])); $j++);
        if ($j === $k) return [$k, [$gi => 0.9]];
    }
    $kk = $n - $i;
    $tail = $tokens[$n - 1];
    if (ctype_digit($tail) || ($kk === 1 && (mb_strlen($tail) < 3 || search_stop($tail)))) return [1, []];
    $groups = [];
    foreach ($syn['phrase'] as [$gi, $pw]) {
        $k = count($pw);
        if ($k < $kk || isset($groups[$gi])) continue;
        for ($j = 0; $j < $kk - 1 && search_syn_hit($tokens[$i + $j], $pw[$j], false); $j++);
        if ($j < $kk - 1) continue;
        // последнее слово — начало следующего слова фразы (от 1 буквы, если перед ним
        // уже есть слова фразы) или целое слово, после которого фраза не дописана
        $pl = $pw[$kk - 1];
        if (($k > $kk && search_syn_hit($tail, $pl, !isset($syn['exact'][$tail]))) || ($kk > 1 && str_starts_with($pl[0], $tail))) {
            $groups[$gi] = 0.9;
        }
    }
    return $groups ? [$kk, $groups] : [1, []];
}

// Опечатка в слове из синонимов: сердеце → сердц*, мишька → мишк*, brithday → birthday*,
// hart → heart*. Только для слов от 4 букв, которых нет в текстах каталога как есть.
// Первую букву считаем верной; в основе из 4 букв замена буквы не в счёт — это уже
// другое слово (микки ≠ мишк…, мышка ≠ мишка, пара ≠ папа).
function search_syn_typo(string $w, array $syn): array
{
    $len = mb_strlen($w);
    if ($len < 4 || ctype_digit($w) || isset(search_index('products')['post'][$w])) return [];
    $cw = mb_str_split($w);
    // после основы — только окончание: «мишька» = мишьк|а ≈ мишк*, а «микки» = мик|ки — нет
    $endRe = preg_match('/\p{Cyrillic}/u', $w) ? SEARCH_RU_END : SEARCH_AZ_END;
    $groups = [];
    foreach ($syn['typo'] as [$gi, $cs, $star]) {
        if (isset($groups[$gi]) || $cs[0] !== $cw[0]) continue;
        $ls = count($cs);
        if (!$star) {
            if (abs($len - $ls) <= 1 && search_one_edit($cw, $cs, $ls > 4)) $groups[$gi] = 0.8;
            continue;
        }
        foreach ([$ls, $ls - 1, $ls + 1] as $m) {
            if ($m < 3 || $m > $len || !preg_match($endRe, implode('', array_slice($cw, $m)))) continue;
            if (search_one_edit(array_slice($cw, 0, $m), $cs, $ls > 4)) {
                $groups[$gi] = 0.8;
                break;
            }
        }
    }
    return $groups;
}

// Кириллица латиницей (для имён и персонажей, записанных в каталоге латиницей)
function search_translit(string $w): string
{
    static $map = [
        'дж' => 'j', 'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ж' => 'zh', 'з' => 'z',
        'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r',
        'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];
    return strtr($w, $map);
}

// Звучание латинского слова — чтобы «хелоу китти» (helou kitti) совпало с hello kitty,
// а «гринч» — с азербайджанским Qrinç
function search_key(string $w): string
{
    static $map = [
        'sch' => 's', 'tch' => 'c', 'dzh' => 'j', 'ck' => 'k', 'ph' => 'f', 'kh' => 'h', 'zh' => 'j', 'dj' => 'j',
        'sh' => 's', 'ch' => 'c', 'ts' => 's', 'tz' => 's', 'ci' => 'si', 'ce' => 'se', 'ou' => 'o', 'au' => 'o',
        'ow' => 'o', 'ee' => 'i', 'oo' => 'u', 'yu' => 'u', 'ya' => 'a', 'ye' => 'e',
        'q' => 'g', 'w' => 'v', 'y' => 'i', 'x' => 'h',
    ];
    return (string)preg_replace('/(.)\1+/', '$1', strtr($w, $map));
}

// Название торта → [рисунок, подпись раздела]: «Детский бенто-торт «Panda»» →
// [Panda, Детский бенто-торт], «Cake to go — Love» → [Love, Cake to go]
function search_name_split(string $name): array
{
    if (preg_match('/^(.*?)\s*«(.+)»\s*$/su', $name, $m)) return [$m[2], $m[1]];
    if (preg_match('/^(Cake to go)(?:\s+—\s+(.*))?$/su', $name, $m)) return [$m[2] ?? '', $m[1]];
    return ['', $name];
}

// Названия товаров и разделов на трёх языках: product_name() и cat_name() берут язык
// из $t и $lang, поэтому на время подменяем их (с правками текстов из админки)
function search_lang_names(): array
{
    static $out = null;
    if ($out !== null) return $out;
    global $PRODUCTS, $t, $lang, $TEXTS;
    $keepT = $t;
    $keepL = $lang;
    $out = ['p' => [], 'c' => []];
    try {
        foreach (['ru', 'az', 'en'] as $li => $l) {
            $tl = require __DIR__ . '/../lang/' . $l . '.php';
            foreach ((array)($TEXTS[$l] ?? []) as $k => $v) {
                if ($v === '' || $v === null || $v === []) continue;
                $tl[$k] = $v;
            }
            $t = $tl;
            $lang = $l;
            foreach ($PRODUCTS as $i => $p) $out['p'][$i][$li] = search_name_split(product_name($p));
            foreach (categories() as $k => $c) {
                $one = trim((string)($c['name_one_' . $l] ?? ($l === 'ru' ? ($c['name_one'] ?? '') : '')));
                $out['c'][$k][$li] = cat_name((string)$k) . ($one !== '' ? ' ' . $one : '');
            }
        }
    } finally {
        $t = $keepT;
        $lang = $keepL;
    }
    return $out;
}

// Название со старого сайта и адрес — без начала, общего для раздела
// («Bento tort Boy or Girl Klassik» → «klassik»): раздел ищется в своих полях
function search_title_core(array $p): string
{
    $c = categories()[$p['type']] ?? [];
    $strips = array_map('search_fold', array_filter([
        empty($c['builtin']) ? (string)($c['strip'] ?? '') : '', 'Bento tort bantik', 'Bento set', 'Bento tort', 'Cake to go',
    ]));
    $out = [];
    foreach ([(string)($p['title'] ?? ''), str_replace(['-', '_'], ' ', (string)($p['slug'] ?? ''))] as $s) {
        $s = search_fold($s);
        foreach ($strips as $st) {
            if ($s === $st || str_starts_with($s, $st . ' ')) {
                $s = (string)substr($s, strlen($st));
                break;
            }
        }
        $out[] = $s;
    }
    return implode(' ', $out);
}

// Поля текста: 0–2 название ru/az/en (рисунок), 3 — название со старого сайта и адрес,
// 4–6 раздел ru/az/en (с подписью из названия), 7–9 описание ru/az/en
function search_product_docs(): array
{
    global $PRODUCTS;
    $names = search_lang_names();
    $docs = [];
    foreach ($PRODUCTS as $i => $p) {
        // свой раздел, дополнительные (also), списки items разделов и вид (kind):
        // торт из списка раздела «14 февраля» находится и по «14 февраля»
        $cats = array_unique(array_merge(product_cats($p), isset($p['kind']) ? [(string)$p['kind']] : []));
        $f = [];
        for ($l = 0; $l < 3; $l++) {
            [$core, $label] = $names['p'][$i][$l] ?? ['', ''];
            $f[$l] = $core;
            $f[4 + $l] = $label . ' ' . implode(' ', array_map(fn($k) => $names['c'][$k][$l] ?? '', $cats));
        }
        $f[3] = search_title_core($p);
        $f[7] = (string)($p['desc'] ?? '');
        $f[8] = (string)($p['desc_az'] ?? '');
        $f[9] = (string)($p['desc_en'] ?? '');
        $docs[$i] = $f;
    }
    return $docs;
}

// Разделы — для ссылок над результатами: только названия
function search_cat_docs(): array
{
    $names = search_lang_names();
    $docs = [];
    foreach (array_keys(categories()) as $n => $k) {
        $docs[$n] = [4 => $names['c'][$k][0] ?? '', 5 => $names['c'][$k][1] ?? '', 6 => $names['c'][$k][2] ?? ''];
    }
    return $docs;
}

// Словарь: слово → номера «документ * 16 + поле» (упакованы в строку, так кэш в разы
// меньше), отсортированный список слов (для поиска по началу слова) и звучание
// латинских слов (для запросов кириллицей)
function search_build(array $docs): array
{
    $enStop = array_flip(SEARCH_EN_STOP);
    $post = [];
    foreach ($docs as $id => $fields) {
        foreach ($fields as $fid => $text) {
            foreach (array_unique(search_words(search_fold((string)$text))) as $w) {
                if (($fid === 2 || $fid === 9) && isset($enStop[$w])) continue;   // английские служебные
                $post[$w][] = $id * 16 + $fid;
            }
        }
    }
    foreach ($post as $w => $codes) $post[$w] = pack('V*', ...$codes);
    $words = array_map('strval', array_keys($post));   // «8» в ключах массива становится числом
    sort($words, SORT_STRING);
    $len = $keys = [];
    foreach ($words as $w) {
        $len[$w] = mb_strlen($w);
        if (preg_match('/^[a-z]{2,}$/', $w)) $keys[search_key($w)][] = $w;
    }
    $klist = array_map('strval', array_keys($keys));
    sort($klist, SORT_STRING);
    return ['post' => $post, 'words' => $words, 'len' => $len, 'keys' => $keys, 'klist' => $klist];
}

// Словари товаров и разделов. Собрать их — около 0,05 с, поэтому храним готовые в
// data/search-index.cache и пересобираем, когда меняется каталог, разделы, тексты,
// переводы или сам код поиска. Номера товаров в словаре — позиции в $PRODUCTS, поэтому
// в подпись входит и список адресов и разделов, который был в памяти при сборке:
// каталог, сохранённый в админке посреди запроса, не перепутает торты.
// Не удалось записать файл — просто собираем каждый раз.
const SEARCH_CACHE = __DIR__ . '/../data/search-index.cache';

function search_index(string $which): array
{
    static $ix = null;
    if ($ix === null) {
        global $PRODUCTS;
        $sig = 'v2';
        foreach (['data/catalog.json', 'data/categories.json', 'data/texts.json', 'lang/ru.php', 'lang/az.php',
                  'lang/en.php', 'includes/search.php', 'includes/config.php'] as $f) {
            $file = __DIR__ . '/../' . $f;
            $sig .= '|' . (int)@filemtime($file) . ':' . (int)@filesize($file);
        }
        $ids = '';
        foreach ($PRODUCTS as $p) {
            $ids .= $p['slug'] . ':' . $p['type'] . ':' . implode(',', (array)($p['also'] ?? [])) . ':' . ($p['kind'] ?? '') . "\n";
        }
        $sig .= '|' . md5($ids . '#' . implode(',', array_keys(categories())));
        $raw = @file_get_contents(SEARCH_CACHE);
        $ix = $raw !== false ? @unserialize($raw, ['allowed_classes' => false]) : false;
        if (!is_array($ix) || ($ix['sig'] ?? '') !== $sig) {
            $ix = ['sig' => $sig, 'products' => search_build(search_product_docs()), 'cats' => search_build(search_cat_docs())];
            $tmp = SEARCH_CACHE . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, serialize($ix), LOCK_EX) !== false && !@rename($tmp, SEARCH_CACHE)) @unlink($tmp);
        }
    }
    return $ix[$which];
}

// Слова отсортированного списка, начинающиеся с $p
function search_prefix(array $sorted, string $p): array
{
    $lo = 0;
    $hi = $n = count($sorted);
    while ($lo < $hi) {
        $mid = ($lo + $hi) >> 1;
        if (strcmp($sorted[$mid], $p) < 0) $lo = $mid + 1; else $hi = $mid;
    }
    $out = [];
    for ($i = $lo; $i < $n && str_starts_with($sorted[$i], $p); $i++) $out[] = $sorted[$i];
    return $out;
}

// Отличаются не больше чем на одну букву: замена (если $sub), лишняя, пропущенная или две
// соседние местами
function search_one_edit(array $a, array $b, bool $sub = true): bool
{
    $la = count($a);
    $lb = count($b);
    if (abs($la - $lb) > 1) return false;
    $i = 0;
    while ($i < $la && $i < $lb && $a[$i] === $b[$i]) $i++;
    if ($i === $la && $i === $lb) return true;
    if ($la === $lb) {
        if ($sub && array_slice($a, $i + 1) === array_slice($b, $i + 1)) return true;
        return $i + 1 < $la && $a[$i] === $b[$i + 1] && $a[$i + 1] === $b[$i] && array_slice($a, $i + 2) === array_slice($b, $i + 2);
    }
    return $la > $lb ? array_slice($a, $i + 1) === array_slice($b, $i) : array_slice($a, $i) === array_slice($b, $i + 1);
}

// Слова словаря с одной опечаткой относительно $w (целиком или по началу слова).
// Первую букву считаем верной — так быстрее и меньше случайных совпадений.
function search_typos(array $words, array $lens, string $w): array
{
    $cw = mb_str_split($w);
    $lt = count($cw);
    $hits = [];
    foreach (search_prefix($words, $cw[0]) as $v) {
        $lv = $lens[$v];
        if ($lv < $lt - 1) continue;
        $cv = mb_str_split($v);
        foreach ([$lt, $lt - 1, $lt + 1] as $n) {
            if ($n < 1 || $n > $lv) continue;
            if (search_one_edit($cw, $n === $lv ? $cv : array_slice($cv, 0, $n))) {
                $hits[] = $v;
                break;
            }
        }
    }
    return $hits;
}

// Слова словаря, подходящие к слову запроса: [слово => [качество, поля]].
// full — как ввёл человек: целиком 1, начало 0.85, суффиксы 0.75, основа 0.7, опечатка 0.5;
// pre/exact — слово из синонимов; key — кириллица латиницей, по звучанию, только в названиях.
function search_hits(array $ix, string $w, string $mode, int $fl = 0): array
{
    $hits = [];
    if ($w === '') return $hits;
    $add = function (string $v, float $q, int $mask) use (&$hits): void {
        if (!isset($hits[$v]) || $hits[$v][0] < $q) $hits[$v] = [$q, $mask];
        elseif ($hits[$v][0] === $q) $hits[$v][1] |= $mask;
    };
    if ($mode === 'key') {
        // точное звучание; по началу — только недописанное последнее слово от 4 букв
        // латиницей («хелл» → hello, но «кит» — не kitty)
        $keys = isset($ix['keys'][$w]) ? [$w => 1.0] : [];
        if (($fl & SEARCH_LAST) && ($fl & SEARCH_KEYPRE)) foreach (search_prefix($ix['klist'], $w) as $k) $keys[$k] ??= 0.85;
        foreach ($keys as $k => $qv) foreach ($ix['keys'][$k] as $v) $add($v, $qv, SEARCH_F_NAMES);
        return $hits;
    }
    if (isset($ix['post'][$w])) $add($w, 1.0, SEARCH_F_ALL);
    if ($mode === 'exact' || ctype_digit($w)) return $hits;   // числа — только целиком: 1 не находит 10
    if ($mode === 'pre') {
        foreach (search_prefix($ix['words'], $w) as $v) $add($v, 0.85, SEARCH_F_ALL);
        return $hits;
    }
    $len = mb_strlen($w);
    // по началу: от 4 букв — везде; короче — только недописанное последнее слово и только
    // в названиях («qız» не находит «qızılı», «car» — «cartoon»)
    if (!($fl & SEARCH_NOPRE)) {
        $mask = $len >= 4 ? SEARCH_F_ALL : (($fl & SEARCH_LAST) ? SEARCH_F_NAMES : 0);
        if ($mask) foreach (search_prefix($ix['words'], $w) as $v) $add($v, 0.85, $mask);
    }
    if ($fl & SEARCH_GROUP) return $hits;   // смысл задан синонимами

    if (preg_match('/\p{Cyrillic}/u', $w)) {
        // русское окончание: мишкой → мишк… (мишка, мишки), мама → мам… (маме, мамы).
        // Отбрасываем только похожее на окончание, у найденного слова — тоже окончание
        // и длина ±2: иначе «един(орог)» находило бы «единичку», «мам(а)» — «мамонта»
        for ($cut = 1; $cut <= ($len === 4 ? 1 : 2); $cut++) {
            $base = $len - $cut;
            if ($base < ($len === 4 ? 3 : 4)) break;
            if ($len === 4 && !preg_match('/[аяеиыуюоь]$/u', $w)) break;
            if (!preg_match(SEARCH_RU_END, mb_substr($w, $base))) continue;
            foreach (search_prefix($ix['words'], mb_substr($w, 0, $base)) as $v) {
                if (abs($ix['len'][$v] - $len) <= 2 && preg_match(SEARCH_RU_END, mb_substr($v, $base))) $add($v, 0.7, SEARCH_F_ALL);
            }
        }
    } elseif (preg_match('/^[a-z]+$/', $w)) {
        // латиница: без 1–2 последних букв (unicorns → unicorn)
        for ($cut = 1; $len >= 5 && $cut <= 2 && $len - $cut >= 4; $cut++) {
            foreach (search_prefix($ix['words'], substr($w, 0, $len - $cut)) as $v) {
                if (abs($ix['len'][$v] - $len) <= 2) $add($v, 0.7, SEARCH_F_ALL);
            }
        }
        // азербайджанские суффиксы: uşaqlar → uşaq, pələnglər → pələng, pandalar → panda
        for ($b = 3; $len >= 4 && $b < $len; $b++) {
            if (!preg_match(SEARCH_AZ_END, substr($w, $b))) continue;
            foreach (search_prefix($ix['words'], substr($w, 0, $b)) as $v) {
                if (preg_match(SEARCH_AZ_END, substr($v, $b))) $add($v, 0.75, SEARCH_F_ALL);
            }
        }
    }
    // опечатка — если иначе ничего нет; слово, которое есть только у одного торта,
    // не подставляем («тачки» ≠ «точки» из чьего-то описания)
    if (!$hits && $len >= 5) {
        foreach (search_typos($ix['words'], $ix['len'], $w) as $v) {
            $docs = [];
            foreach (unpack('V*', $ix['post'][$v]) as $code) $docs[$code >> 4] = true;
            if (count($docs) >= 2) $add($v, 0.5, SEARCH_F_ALL);
        }
    }
    return $hits;
}

// Запрос → смысловые единицы: слово или фраза из синонимов, у каждой — варианты
// написания [[слово, режим, флаги]…, множитель]
function search_units(string $q): array
{
    $tokens = array_values(array_unique(search_words(search_fold($q))));
    $tokens = array_slice($tokens, 0, SEARCH_MAXWORDS * 2);
    $syn = search_syn_parsed();
    $n = count($tokens);
    $units = [];
    for ($i = 0; $i < $n;) {
        [$take, $groups] = search_phrase_at($tokens, $i, $syn);
        $last = $i + $take === $n;
        if ($take === 1) {
            foreach ($syn['single'] as [$gi, $sw]) {
                if (search_syn_hit($tokens[$i], $sw, $last && !isset($syn['exact'][$tokens[$i]]))) $groups[$gi] = 0.9;
            }
        }
        $words = array_slice($tokens, $i, $take);
        $i += $take;
        $stop = $take === 1 && search_stop($words[0]);
        if (!$groups && $take === 1 && !$stop) $groups = search_syn_typo($words[0], $syn);

        $typed = [];
        foreach ($words as $j => $w) {
            $typed[] = [$w, 'full', ($last && $j === $take - 1 ? SEARCH_LAST : 0)
                | ($groups ? SEARCH_GROUP : 0) | (isset($syn['exact'][$w]) ? SEARCH_NOPRE : 0)];
        }
        $alts = [[$typed, 1.0]];
        foreach ($groups as $gi => $mult) {
            foreach ($syn['entries'][$gi] as $entry) {
                $alts[] = [array_map(fn($sw) => [$sw[0], $sw[1] ? 'pre' : 'exact', 0], $entry), $mult];
            }
        }
        // кириллица латиницей — для имён и персонажей (хелоу китти); у слов с синонимами
        // перевод уже есть, а «папа» латиницей нашёл бы «Papatya»
        if (!$groups && preg_match('/\p{Cyrillic}/u', implode(' ', $words))) {
            $alts[] = [array_map(function ($x) {
                $lat = search_translit($x[0]);
                return [search_key($lat), 'key', $x[2] | (strlen($lat) >= 4 ? SEARCH_KEYPRE : 0)];
            }, $typed), 0.8];
        }
        $units[] = [
            'alts' => $alts,
            'stop' => !$groups && $stop,
            'num'  => !array_filter($words, fn($w) => !ctype_digit($w)),
        ];
    }
    // «торт», «cake»… не в счёт, если есть другие слова
    $main = array_values(array_filter($units, fn($u) => !$u['stop']));
    return array_slice($main ?: $units, 0, SEARCH_MAXWORDS);
}

// Для каждой единицы запроса: [номер документа => лучший балл]. В $typo — единицы,
// которые нашлись только с опечаткой (для частичной выдачи они не в счёт)
function search_match(array $ix, array $units, array $weights, ?array &$typo = null): array
{
    $res = $typo = [];
    foreach ($units as $ui => $unit) {
        $best = [];
        $qmax = 0;
        foreach ($unit['alts'] as [$words, $mult]) {
            $acc = null;
            foreach ($words as [$w, $mode, $fl]) {
                $per = [];
                foreach (search_hits($ix, (string)$w, $mode, $fl) as $vw => [$qv, $mask]) {
                    $qmax = max($qmax, $qv);
                    foreach (unpack('V*', $ix['post'][$vw]) as $code) {
                        $f = $code & 15;
                        if (!isset($weights[$f]) || !($mask >> $f & 1)) continue;
                        $id = $code >> 4;
                        $s = $weights[$f] * $qv;
                        if (($per[$id] ?? 0) < $s) $per[$id] = $s;
                    }
                }
                if ($acc === null) {
                    $acc = $per;
                } else {   // во фразе нужны все слова
                    foreach ($acc as $id => $s) {
                        if (isset($per[$id])) $acc[$id] = min($s, $per[$id]); else unset($acc[$id]);
                    }
                }
                if (!$acc) break;
            }
            foreach ((array)$acc as $id => $s) {
                $s *= $mult;
                if (($best[$id] ?? 0) < $s) $best[$id] = $s;
            }
        }
        $res[$ui] = $best;
        if ($best && $qmax <= 0.5) $typo[$ui] = true;
    }
    return $res;
}

// Вес поля по языку страницы
function search_weights(string $lang): array
{
    $cur = ['ru' => 0, 'az' => 1, 'en' => 2][$lang] ?? 0;
    $w = [3 => 70];                                   // название со старого сайта, адрес
    for ($l = 0; $l < 3; $l++) {
        $w[$l]     = $l === $cur ? 100 : 14;          // название
        $w[4 + $l] = $l === $cur ? 45 : 10;           // раздел
        $w[7 + $l] = $l === $cur ? 25 : 6;            // описание
    }
    return $w;
}

// Документы, где нашлись все единицы запроса, по убыванию балла (при равенстве — по порядку).
// Если таких нет и можно показать частичные: торты, где нашлось больше всего слов (числа
// и слова, найденные только с опечаткой, не в счёт: «30 лет» не показывает всё с «30»),
// не меньше половины слов и не меньше двух из трёх и более; балл слова умножаем на его
// редкость — «мамы» важнее «дня рождения».
function search_rank(array $per, array $units, bool $allowPartial, bool &$partial, int $all, array $typo = []): array
{
    $partial = false;
    $total = $hits = [];
    foreach ($per as $scores) {
        foreach ($scores as $id => $s) {
            $total[$id] = ($total[$id] ?? 0) + $s;
            $hits[$id] = ($hits[$id] ?? 0) + 1;
        }
    }
    $need = count($per);
    $ids = array_keys(array_filter($hits, fn($c) => $c === $need));
    if (!$ids && $allowPartial && $need > 1 && $hits) {
        $isWord = fn($ui) => !$units[$ui]['num'] && !isset($typo[$ui]);
        $words = count(array_filter(array_keys($units), $isWord));
        $min = max(1, (int)ceil($words / 2), $words >= 3 ? 2 : 1);
        $rare = $wordHits = [];
        foreach ($per as $ui => $scores) {
            if (!$scores) continue;
            $idf = log(1 + max(1, $all) / count($scores));
            foreach ($scores as $id => $s) {
                $rare[$id] = ($rare[$id] ?? 0) + $s * $idf;
                if ($isWord($ui)) $wordHits[$id] = ($wordHits[$id] ?? 0) + 1;
            }
        }
        $ok = array_intersect_key($hits, array_filter($wordHits, fn($c) => $c >= $min));
        if ($ok) {
            $max = max($ok);
            $ids = array_keys(array_filter($ok, fn($c) => $c === $max));
            $total = $rare;
            $partial = true;
        }
    }
    sort($ids);
    usort($ids, fn($a, $b) => $total[$b] <=> $total[$a]);   // сортировка устойчивая: порядок каталога сохраняется
    return $ids;
}

// Главная функция: товары и разделы по запросу на языке страницы
function search_catalog(string $q): array
{
    global $PRODUCTS, $lang;
    $out = ['items' => [], 'cats' => [], 'partial' => false];
    $units = search_units($q);
    if (!$units) return $out;
    $weights = search_weights((string)$lang);

    $partial = false;
    $per = search_match(search_index('products'), $units, $weights, $typo);
    foreach (search_rank($per, $units, true, $partial, count($PRODUCTS), $typo) as $id) {
        if (isset($PRODUCTS[$id])) $out['items'][] = $PRODUCTS[$id];
    }
    $out['partial'] = $partial;

    // на «торт» или «bento» ссылки на разделы не нужны: подошли бы почти все
    if (!array_filter($units, fn($u) => !$u['stop'])) return $out;
    $keys = array_keys(categories());
    $none = false;
    foreach (search_rank(search_match(search_index('cats'), $units, $weights), $units, false, $none, count($keys)) as $n) {
        $k = $keys[$n] ?? null;
        if ($k !== null && products_of((string)$k)) $out['cats'][] = (string)$k;
    }
    return $out;
}
