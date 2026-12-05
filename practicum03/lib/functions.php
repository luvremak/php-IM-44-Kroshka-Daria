<?php

function formatInterval(int $days): string
{
    $lastDigit = $days % 10;
    $lastTwoDigits = $days % 100;

    if ($lastDigit === 1 && $lastTwoDigits !== 11) {
        $word = 'день';
    } elseif ($lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14)) {
        $word = 'дні';
    } else {
        $word = 'днів';
    }

    return "раз на {$days} {$word}";
}

function nextWateringDate(string $lastWatered, int $intervalDays): string
{
    return date('Y-m-d', strtotime("{$lastWatered} +{$intervalDays} days"));
}

function formatDate(string $date): string
{
    return date('d.m.Y', strtotime($date));
}
