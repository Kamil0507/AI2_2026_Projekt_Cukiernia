<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pojedyncze ustawienie cukierni.
 *
 * Czyta sie je przez SettingsRepository, a nie bezposrednio - repozytorium
 * zna wartosci domyslne, wiec swieza instalacja dziala, zanim ktokolwiek
 * wejdzie do panelu.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
