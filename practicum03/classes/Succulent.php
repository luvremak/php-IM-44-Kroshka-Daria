<?php

require_once __DIR__ . '/Plant.php';

class Succulent extends Plant
{
    private string $sunlightNeeds;

    public function __construct(string $name, int $wateringIntervalDays, string $lastWatered, string $care, string $sunlightNeeds)
    {
        parent::__construct($name, $wateringIntervalDays, $lastWatered, $care);
        $this->sunlightNeeds = $sunlightNeeds;
    }

    public function getSunlightNeeds(): string
    {
        return $this->sunlightNeeds;
    }

    public function getInfo(): string
    {
        return parent::getInfo() . ", світло: {$this->sunlightNeeds}";
    }
}
