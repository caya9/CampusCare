<?php
/**
 * CampusCare - Building Model
 */

declare(strict_types=1);

class Building extends BaseModel
{
    protected string $table = 'buildings';

    public function getAllActive(): array
    {
        return $this->fetchAll('SELECT * FROM buildings WHERE is_active = 1 ORDER BY code ASC');
    }

    public function getAll(): array
    {
        return $this->fetchAll('SELECT * FROM buildings ORDER BY code ASC');
    }
}
