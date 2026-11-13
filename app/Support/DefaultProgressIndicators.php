<?php

namespace App\Support;

use App\Models\InkubisProgram;

class DefaultProgressIndicators
{
    public static function definitions(): array
    {
        return [
            ['name' => 'Kelayakan model bisnis', 'category' => 'Model Bisnis', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 20],
            ['name' => 'Keunikan dan nilai tambah produk', 'category' => 'Produk', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 20],
            ['name' => 'Potensi pasar dan strategi pemasaran', 'category' => 'Pemasaran', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 20],
            ['name' => 'Kesiapan produksi dan operasional', 'category' => 'Produksi', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 15],
            ['name' => 'Kapasitas dan kompetensi tim', 'category' => 'SDM & Manajemen', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 15],
            ['name' => 'Komitmen dan kebutuhan inkubasi', 'category' => 'Pendampingan', 'input_type' => 'percentage', 'unit' => '%', 'direction' => 'increase', 'weight' => 10],
        ];
    }

    public static function seedFor(InkubisProgram $program): void
    {
        foreach (self::definitions() as $index => $definition) {
            $program->progressIndicators()->firstOrCreate(
                ['name' => $definition['name']],
                [...$definition, 'description' => 'Indikator awal yang dapat disesuaikan ketika KPI resmi program ditetapkan.', 'sort_order' => $index + 1, 'active' => true]
            );
        }
    }
}
