<?php
declare(strict_types=1);

function power($val, $pow): int|float
{
    if ($pow === 0) return 1;
    if ($pow < 0) return 1 / power($val, -$pow);
    $half = power($val, intdiv($pow, 2));
    return $half * $half * ($pow % 2 === 0 ? 1 : $val);
}

function plural(int $value, string $one, string $few, string $many): string
{
    if ($value % 100 >= 11 && $value % 100 <= 14) return $many;
    return match ($value % 10) {
        1 => $one, 2, 3, 4 => $few, default => $many
    };
}

function timeInWords(?DateTimeImmutable $now = null): string
{
    $now ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
    $hour = (int) $now->format('G');
    $minute = (int) $now->format('i');
    return $hour . ' ' . plural($hour, 'час', 'часа', 'часов') . ' '
        . $minute . ' ' . plural($minute, 'минута', 'минуты', 'минут');
}

function parity(): array
{
    $output = [];
    $i = 0;
    do {
        $label = $i === 0 ? 'это ноль' : ($i % 2 === 0 ? 'чётное число' : 'нечётное число');
        $output[] = "$i – $label";
        $i++;
    } while ($i <= 10);
    return $output;
}

function transliterate(string $text): string
{
    $lower = ['а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'];
    $upper = preg_split('//u', 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ', -1, PREG_SPLIT_NO_EMPTY);
    return strtr($text, $lower + array_combine($upper, array_map('ucfirst', $lower)));
}

function withUnderscores(string $text): string
{
    return preg_replace('/\s/u', '_', transliterate($text)) ?? '';
}

