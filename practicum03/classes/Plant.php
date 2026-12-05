<?php

class Plant
{
    protected string $name;
    protected int $wateringIntervalDays;
    protected string $lastWatered;
    protected string $care;

    public function __construct(string $name, int $wateringIntervalDays, string $lastWatered, string $care)
    {
        $this->name = $name;
        $this->wateringIntervalDays = $wateringIntervalDays;
        $this->lastWatered = $lastWatered;
        $this->care = $care;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getWateringIntervalDays(): int
    {
        return $this->wateringIntervalDays;
    }

    public function getLastWatered(): string
    {
        return $this->lastWatered;
    }

    public function getCare(): string
    {
        return $this->care;
    }

    public function getInfo(): string
    {
        return "{$this->name}, полив кожні {$this->wateringIntervalDays} дн., догляд: {$this->care}";
    }
}
