<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peso máximo que soporta el colchón por persona. Va impreso en la etiqueta
 * junto al número de resortes, como lo pide la norma y como ya lo hace la
 * competencia: "160 lb / 73 kg".
 *
 * Es texto y no un número porque en la etiqueta conviven las dos unidades, y
 * quien carga el catálogo escribe lo que dice la ficha del producto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_compositions', function (Blueprint $table) {
            $table->string('max_support_weight', 100)
                ->nullable()
                ->after('springs');
        });
    }

    public function down(): void
    {
        Schema::table('technical_compositions', function (Blueprint $table) {
            $table->dropColumn('max_support_weight');
        });
    }
};
