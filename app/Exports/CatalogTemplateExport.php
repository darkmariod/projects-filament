<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * CatalogTemplateExport — genera un Excel plantilla con 4 hojas vacías
 * (solo encabezados) para que el usuario llene y luego importe con CatalogImport.
 */
class CatalogTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'categorias'    => new CategoriaTemplateSheet(),
            'modelos'       => new ModeloTemplateSheet(),
            'productos'     => new ProductoTemplateSheet(),
            'composiciones' => new ComposicionTemplateSheet(),
        ];
    }
}

/**
 * Hoja de plantilla para categorías.
 */
class CategoriaTemplateSheet implements \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\FromCollection
{
    public function title(): string
    {
        return 'categorias';
    }

    public function headings(): array
    {
        return ['name', 'code', 'description'];
    }

    public function collection(): \Illuminate\Support\Collection
    {
        return collect([
            ['name' => 'Ej: Matrimonial', 'code' => 'Ej: CAT-001', 'description' => 'Descripción opcional'],
        ]);
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B0000']]]];
    }
}

/**
 * Hoja de plantilla para modelos.
 */
class ModeloTemplateSheet implements \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\FromCollection
{
    public function title(): string
    {
        return 'modelos';
    }

    public function headings(): array
    {
        return ['categoria', 'name', 'code', 'type', 'class', 'warranty_years'];
    }

    public function collection(): \Illuminate\Support\Collection
    {
        return collect([
            ['categoria' => 'Ej: Matrimonial', 'name' => 'Ej: MATREX', 'code' => 'Ej: MOD-001', 'type' => 'Ej: Tipo IV', 'class' => 'A', 'warranty_years' => 5],
        ]);
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B0000']]]];
    }
}

/**
 * Hoja de plantilla para productos.
 */
class ProductoTemplateSheet implements \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\FromCollection
{
    public function title(): string
    {
        return 'productos';
    }

    public function headings(): array
    {
        return ['modelo', 'name', 'product_code', 'barcode', 'measurements_text', 'class', 'plazas'];
    }

    public function collection(): \Illuminate\Support\Collection
    {
        return collect([
            ['modelo' => 'Ej: MATREX', 'name' => 'Ej: Matrex Original', 'product_code' => 'Ej: MX-001', 'barcode' => 'Ej: 7890000001', 'measurements_text' => 'Ej: 150x190x30', 'class' => 'Ej: Clase A', 'plazas' => 'Ej: 1 1/2 PLZ'],
        ]);
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B0000']]]];
    }
}

/**
 * Hoja de plantilla para composiciones técnicas.
 */
class ComposicionTemplateSheet implements \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\FromCollection
{
    public function title(): string
    {
        return 'composiciones';
    }

    /**
     * Todas las columnas que el importador entiende. Una que falte acá nunca
     * la llena el cliente, y ese dato sale en blanco en la etiqueta impresa.
     */
    public function headings(): array
    {
        return [
            'codigo_producto',
            'commercial_name',
            'cover_material',
            'springs',
            'max_support_weight',
            'foam_description',
            'support_material',
            'conservation_instructions',
            'legal_text',
            'inen_standard',
            'manufacturer',
            'manufacturer_ruc',
            'manufacturer_address',
            'website',
        ];
    }

    public function collection(): \Illuminate\Support\Collection
    {
        return collect([
            [
                'codigo_producto'           => 'Ej: MX-001',
                'commercial_name'           => 'Ej: SENSACIONES',
                'cover_material'            => 'Ej: Tela jacquard',
                'springs'                   => 'Ej: Resortes bonell 18x13 = 234',
                'max_support_weight'        => 'Ej: 160 lb / 73 kg',
                'foam_description'          => 'Ej: Espuma poliuretano 18 KG/M3 - 4.5 cm',
                'support_material'          => 'Ej: 8 años',
                'conservation_instructions' => 'Ej: Rotar el colchón cada tres meses. No doblar ni mojar.',
                'legal_text'                => 'Ej: Etiqueta elaborada 100% con material reciclado post-consumo.',
                'inen_standard'             => 'Ej: NTE INEN 2035',
                'manufacturer'              => 'Ej: PRODUCTOS PARAISO DEL ECUADOR C.L',
                'manufacturer_ruc'          => 'Ej: 1790093230001',
                'manufacturer_address'      => 'Ej: Av. Panamericana Sur km 25',
                'website'                   => 'Ej: www.paraiso.com.ec',
            ],
        ]);
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '8B0000']]]];
    }
}
