<?php

declare(strict_types=1);

namespace Tests\Feature\Imports;

use App\Imports\CatalogImport;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductModel;
use App\Models\TechnicalComposition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function import_creates_all_entity_types_from_rows(): void
    {
        $categories = [
            ['name' => 'Matrimonial', 'code' => 'CAT-001', 'description' => 'Colchones matrimoniales'],
            ['name' => 'Individual', 'code' => 'CAT-002', 'description' => ''],
        ];

        $models = [
            ['categoria' => 'Matrimonial', 'name' => 'MATREX', 'code' => 'MOD-001', 'type' => 'Tipo IV', 'class' => 'A', 'warranty_years' => 5],
            ['categoria' => 'Individual', 'name' => 'IND-PLUS', 'code' => 'MOD-002', 'type' => 'Tipo II', 'class' => 'B', 'warranty_years' => 3],
        ];

        $products = [
            ['modelo' => 'MATREX', 'name' => 'Matrex Original', 'product_code' => 'MX-001', 'barcode' => '7890000001', 'measurements_text' => '150x190x30', 'class' => 'Clase A', 'plazas' => '1 1/2 PLZ'],
            ['modelo' => 'IND-PLUS', 'name' => 'Ind Plus', 'product_code' => 'IP-001', 'barcode' => '7890000002', 'measurements_text' => '100x190x25', 'class' => 'Clase B', 'plazas' => '1 PLZ'],
        ];

        $compositions = [
            ['codigo_producto' => 'MX-001', 'cover_material' => 'Tela', 'springs' => 'Bonnell', 'foam_description' => 'Espuma HD', 'manufacturer' => 'Paraíso', 'manufacturer_ruc' => '1790098230001'],
            ['codigo_producto' => 'IP-001', 'cover_material' => 'Seda', 'springs' => 'Pocket', 'foam_description' => 'Espuma Visco', 'manufacturer' => 'Paraíso', 'manufacturer_ruc' => '1790098230001'],
        ];

        $import = new CatalogImport($categories, $models, $products, $compositions);
        $import->import();

        $this->assertDatabaseCount('categories', 2);
        $this->assertDatabaseCount('product_models', 2);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('technical_compositions', 2);

        $this->assertDatabaseHas('categories', ['name' => 'Matrimonial', 'code' => 'CAT-001']);
        $this->assertDatabaseHas('product_models', ['name' => 'MATREX', 'code' => 'MOD-001']);
        $this->assertDatabaseHas('products', ['product_code' => 'MX-001', 'name' => 'Matrex Original']);
        $this->assertDatabaseHas('technical_compositions', ['product_id' => Product::where('product_code', 'MX-001')->first()->id]);
    }

    /** @test */
    public function import_duplicate_sku_is_skipped_and_returns_skipped_count(): void
    {
        $categories = [
            ['name' => 'Matrimonial', 'code' => 'CAT-001', 'description' => ''],
        ];
        $models = [
            ['categoria' => 'Matrimonial', 'name' => 'MATREX', 'code' => 'MOD-001', 'type' => 'Tipo IV', 'class' => 'A', 'warranty_years' => 5],
        ];
        $products = [
            ['modelo' => 'MATREX', 'name' => 'Matrex Original', 'product_code' => 'MX-001', 'barcode' => '7890000001', 'measurements_text' => '150x190x30', 'class' => 'Clase A', 'plazas' => '1 1/2 PLZ'],
        ];
        $compositions = [];

        // First import — category + model + product = 3 created
        $import = new CatalogImport($categories, $models, $products, $compositions);
        $result1 = $import->import();
        $this->assertSame(3, $result1['created']);
        $this->assertSame(0, $result1['skipped']);

        // Second import — same data → all skipped
        $import2 = new CatalogImport($categories, $models, $products, $compositions);
        $result2 = $import2->import();
        $this->assertSame(0, $result2['created']);
        $this->assertSame(3, $result2['skipped']);

        // Still only one product, one category, one model
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('product_models', 1);
        $this->assertDatabaseCount('products', 1);
    }

    /** @test */
    public function import_updates_existing_records_instead_of_duplicating(): void
    {
        $categories = [['name' => 'Matrimonial', 'code' => 'CAT-001', 'description' => '']];
        $models = [['categoria' => 'Matrimonial', 'name' => 'MATREX', 'code' => 'MOD-001', 'type' => 'Tipo IV', 'class' => 'A', 'warranty_years' => 5]];
        $products = [['modelo' => 'MATREX', 'name' => 'Matrex Original', 'product_code' => 'MX-001', 'barcode' => '7890000001', 'measurements_text' => '150x190x30', 'class' => 'Clase A', 'plazas' => '1 1/2 PLZ']];
        $compositions = [['codigo_producto' => 'MX-001', 'cover_material' => 'Tela', 'springs' => 'Bonnell', 'foam_description' => 'Espuma HD', 'manufacturer' => 'Paraíso', 'manufacturer_ruc' => '1790098230001']];

        (new CatalogImport($categories, $models, $products, $compositions))->import();

        // Update name on second import
        $products[0]['name'] = 'Matrex Plus';
        $compositions[0]['cover_material'] = 'Seda';

        (new CatalogImport($categories, $models, $products, $compositions))->import();

        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseHas('products', ['product_code' => 'MX-001', 'name' => 'Matrex Plus']);
        $this->assertDatabaseCount('technical_compositions', 1);
        $this->assertDatabaseHas('technical_compositions', ['cover_material' => 'Seda']);
    }

    /** @test */
    public function template_export_returns_valid_xlsx_with_correct_sheets(): void
    {
        $export = new \App\Exports\CatalogTemplateExport();

        $sheets = $export->sheets();

        $this->assertArrayHasKey('categorias', $sheets);
        $this->assertArrayHasKey('modelos', $sheets);
        $this->assertArrayHasKey('productos', $sheets);
        $this->assertArrayHasKey('composiciones', $sheets);
    }

    /**
     * El circuito real: un archivo Excel entra por donde lo sube el usuario y
     * los datos tienen que quedar en la base. Las otras pruebas le inyectan
     * arrays al importador y nunca tocan el archivo, así que no veían que
     * desde el panel no se importaba nada y el mensaje de éxito igual salía.
     *
     * @test
     */
    public function importing_an_actual_spreadsheet_loads_the_catalog(): void
    {
        $ruta = $this->crearExcel([
            'categorias' => [
                ['name', 'code', 'description'],
                ['Línea Premium', 'PREM', 'Colchones de gama alta'],
            ],
            'modelos' => [
                ['categoria', 'name', 'code', 'type', 'class', 'warranty_years'],
                ['Línea Premium', 'Imperial', 'IMP', 'Tipo IV', 'Clase C', 8],
            ],
            'productos' => [
                ['modelo', 'name', 'product_code', 'barcode', 'measurements_text', 'class', 'plazas'],
                ['Imperial', 'Imperial 105', 'IMP-105', '7890000123', '105x190x25', 'Clase C', '1 1/2'],
            ],
            'composiciones' => [
                ['codigo_producto', 'cover_material', 'springs', 'max_support_weight', 'conservation_instructions', 'inen_standard', 'website'],
                ['IMP-105', 'Tela jacquard', 'Bonell 234', '160 lb / 73 kg', 'Rotar cada tres meses', 'NTE INEN 2035', 'www.paraiso.com.ec'],
            ],
        ]);

        CatalogImport::desdeArchivo($ruta);
        @unlink($ruta);

        $this->assertDatabaseHas('categories', ['name' => 'Línea Premium']);
        $this->assertDatabaseHas('product_models', ['code' => 'IMP', 'warranty_years' => 8]);
        $this->assertDatabaseHas('products', ['product_code' => 'IMP-105']);

        // Los campos que van impresos en la etiqueta tienen que llegar completos.
        $this->assertDatabaseHas('technical_compositions', [
            'conservation_instructions' => 'Rotar cada tres meses',
            'inen_standard'             => 'NTE INEN 2035',
            'website'                   => 'www.paraiso.com.ec',
            'max_support_weight'        => '160 lb / 73 kg',
        ]);
    }

    /** @test */
    public function importing_a_spreadsheet_reports_what_it_did(): void
    {
        $ruta = $this->crearExcel([
            'categorias' => [
                ['name', 'code', 'description'],
                ['Otra Línea', 'OTRA', ''],
            ],
        ]);

        $resumen = CatalogImport::desdeArchivo($ruta);
        @unlink($ruta);

        $this->assertIsArray($resumen, 'Tiene que devolver un resumen para mostrarle al usuario qué entró');
        $this->assertDatabaseHas('categories', ['name' => 'Otra Línea']);
    }

    /**
     * Las hojas de la plantilla tienen que llamarse como el importador las
     * busca. Sin nombre salen como "Worksheet" y no hay forma de saber cuál
     * es cuál, ni para el importador ni para el cliente que la llena.
     *
     * @test
     */
    public function the_template_sheets_carry_their_real_names(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'plantilla') . '.xlsx';
        \Maatwebsite\Excel\Facades\Excel::store(new \App\Exports\CatalogTemplateExport(), basename($ruta), 'local');

        $guardado = storage_path('app/private/' . basename($ruta));
        if (! is_file($guardado)) {
            $guardado = storage_path('app/' . basename($ruta));
        }

        $libro  = \PhpOffice\PhpSpreadsheet\IOFactory::load($guardado);
        $nombres = $libro->getSheetNames();
        @unlink($guardado);

        foreach (['categorias', 'modelos', 'productos', 'composiciones'] as $esperada) {
            $this->assertContains($esperada, $nombres, "La plantilla no tiene una hoja llamada '{$esperada}'");
        }
    }

    /** Arma un .xlsx con las hojas y filas indicadas. */
    private function crearExcel(array $hojas): string
    {
        $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $libro->removeSheetByIndex(0);

        foreach ($hojas as $nombre => $filas) {
            $hoja = $libro->createSheet();
            $hoja->setTitle($nombre);
            $hoja->fromArray($filas, null, 'A1');
        }

        $ruta = tempnam(sys_get_temp_dir(), 'catalogo') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save($ruta);

        return $ruta;
    }

    /**
     * La plantilla es lo único que ve el cliente al llenar su catálogo: si una
     * columna no está ahí, ese dato nunca llega y la etiqueta sale incompleta.
     * Las condiciones de conservación, la norma INEN y el sitio web van
     * impresos en la etiqueta, así que tienen que estar en la plantilla.
     *
     * @test
     */
    public function the_template_asks_for_every_field_the_importer_understands(): void
    {
        $columnas = (new \App\Exports\CatalogTemplateExport())
            ->sheets()['composiciones']
            ->headings();

        $queLaEtiquetaImprime = [
            'conservation_instructions',
            'inen_standard',
            'website',
            'legal_text',
            'support_material',
            'max_support_weight',
        ];

        foreach ($queLaEtiquetaImprime as $campo) {
            $this->assertContains(
                $campo,
                $columnas,
                "La plantilla no pide '{$campo}', pero la etiqueta lo imprime: el cliente nunca lo va a llenar"
            );
        }
    }
}
