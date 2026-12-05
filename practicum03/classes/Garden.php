<?php

require_once __DIR__ . '/Plant.php';
require_once __DIR__ . '/../lib/functions.php';

class Garden
{
    private array $plants = [];

    public function addPlant(Plant $plant): void
    {
        $this->plants[] = $plant;
    }

    public function getPlants(): array
    {
        return $this->plants;
    }

    public function needsWaterToday(string $today): array
    {
        return array_values(array_filter(
            $this->plants,
            fn(Plant $plant): bool => nextWateringDate($plant->getLastWatered(), $plant->getWateringIntervalDays()) <= $today
        ));
    }

    public function findByCare(string $care): array
    {
        return array_values(array_filter(
            $this->plants,
            fn(Plant $plant): bool => $plant->getCare() === $care
        ));
    }
}
