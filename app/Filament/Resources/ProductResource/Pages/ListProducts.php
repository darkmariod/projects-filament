<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Exports\CatalogTemplateExport;
use App\Filament\Resources\ProductResource;
use App\Imports\CatalogImport;
use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Crear')
                ->visible(fn (): bool => auth()->user()?->can('create', Product::class) ?? false),

            Actions\Action::make('importar')
                ->label('Importar Catálogo')
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    Forms\Components\FileUpload::make('file')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    // Excel::import(new CatalogImport, ...) no hacía nada:
                    // CatalogImport trabaja con arrays y no implementa ninguna
                    // interfaz de Laravel Excel, así que el archivo se
                    // descartaba y el aviso de éxito salía igual.
                    $ruta = Storage::disk('local')->path($data['file']);

                    try {
                        $resumen = CatalogImport::desdeArchivo($ruta);
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->danger()
                            ->title('No se pudo importar el catálogo')
                            ->body($e->getMessage())
                            ->persistent()
                            ->send();

                        return;
                    }

                    $creados  = array_sum($resumen['created'] ?? []);
                    $omitidos = array_sum($resumen['skipped'] ?? []);

                    if ($creados === 0 && $omitidos === 0) {
                        Notification::make()
                            ->warning()
                            ->title('El archivo no tenía datos para importar')
                            ->body('Revisá que las hojas se llamen categorias, modelos, productos y composiciones, y que tengan filas debajo del encabezado.')
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Catálogo importado')
                        ->body("{$creados} registro(s) cargado(s)" . ($omitidos > 0 ? ", {$omitidos} ya existían" : '.'))
                        ->send();
                }),

            Actions\Action::make('template')
                ->label('Descargar Template')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => Excel::download(new CatalogTemplateExport, 'template-catalogo.xlsx')),
        ];
    }
}   