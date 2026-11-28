<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\ProductResource\RelationManagers\TechnicalCompositionRelationManager;
use App\Filament\Resources\TechnicalCompositionResource;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Tests\TestCase;

/**
 * Un componente Livewire mínimo: el Schema de Filament necesita uno para
 * construirse, y las páginas reales exigen usuario, rol y panel montados.
 */
class SchemaHost extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public function render(): string
    {
        return '<div></div>';
    }
}

/**
 * La etiqueta imprime el peso máximo que soporta el colchón. Si el campo no
 * está en el formulario, el único camino para cargarlo es el Excel de
 * importación, y quien edita un producto desde el panel lo deja en blanco
 * sin enterarse.
 */
class TechnicalCompositionFormTest extends TestCase
{
    // El formulario del recurso arma un desplegable de productos al construirse.
    use RefreshDatabase;

    /** @test */
    public function the_composition_form_asks_for_the_maximum_supported_weight(): void
    {
        $campos = $this->camposDe(TechnicalCompositionResource::form(Schema::make(new SchemaHost())));

        $this->assertContains(
            'max_support_weight',
            $campos,
            'El formulario de composición técnica no pide el peso máximo, pero la etiqueta lo imprime'
        );
    }

    /**
     * La composición se edita dentro del producto: ese es el camino real del
     * cliente, no el recurso suelto, que está oculto del menú.
     *
     * @test
     */
    public function the_composition_inside_the_product_asks_for_it_too(): void
    {
        $gestor = new TechnicalCompositionRelationManager();
        $campos = $this->camposDe($gestor->form(Schema::make(new SchemaHost())));

        $this->assertContains(
            'max_support_weight',
            $campos,
            'La composición dentro del producto no pide el peso máximo, pero la etiqueta lo imprime'
        );
    }

    /** Nombres de todos los campos del schema, entrando en las secciones. */
    private function camposDe(Schema $schema): array
    {
        $nombres = [];

        $recorrer = function ($componentes) use (&$recorrer, &$nombres): void {
            foreach ($componentes as $componente) {
                if (method_exists($componente, 'getName')) {
                    $nombres[] = $componente->getName();
                }

                if (method_exists($componente, 'getChildSchemas')) {
                    foreach ($componente->getChildSchemas() as $hijo) {
                        $recorrer($hijo->getComponents());
                    }
                }
            }
        };

        $recorrer($schema->getComponents());

        return $nombres;
    }
}
