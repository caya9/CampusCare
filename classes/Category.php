<?php
/**
 * CampusCare - Category Model
 */

declare(strict_types=1);

class Category extends BaseModel
{
    protected string $table = 'categories';

    public function getAllActive(): array
    {
        return $this->fetchAll('SELECT * FROM categories WHERE is_active = 1 ORDER BY id ASC');
    }

    public function getAll(): array
    {
        return $this->fetchAll('SELECT * FROM categories ORDER BY id ASC');
    }
}
