<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rumah extends Model
{
    protected $guarded = [];

    protected $casts = [
        'has_elderly' => 'boolean',
        'has_toddler' => 'boolean',
        'has_disability' => 'boolean',
    ];

    public function galon()
    {
        return $this->hasOne(Galon::class);
    }

    /** Dipakai kode lama: true jika ada minimal satu kelompok rentan. */
    public function getRentanAttribute(): bool
    {
        return $this->has_elderly || $this->has_toddler || $this->has_disability;
    }

    /** Skor 1 (reguler) sampai 4. Makin besar makin didahulukan. */
    public function skorPrioritas(): int
    {
        return 1 + (int) $this->has_elderly + (int) $this->has_toddler + (int) $this->has_disability;
    }

    public function alasanPrioritas(): string
    {
        $alasan = [];
        if ($this->has_elderly) { $alasan[] = 'Lansia'; }
        if ($this->has_toddler) { $alasan[] = 'Balita'; }
        if ($this->has_disability) { $alasan[] = 'Disabilitas'; }

        return $alasan ? implode(', ', $alasan) : 'Reguler';
    }
}