<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afiliados', function (Blueprint $table) {

            // COLUMNAS
            $table->string('tipo_documento', 10);
            $table->string('numero_documento', 20);

            // Reducidos para que la llave primaria compuesta no exceda 3072 bytes
            $table->string('primer_apellido', 50);
            $table->string('segundo_apellido', 50)->nullable();
            $table->string('primer_nombre', 50);
            $table->string('segundo_nombre', 50)->nullable();

            $table->date('fecha_nacimiento')->nullable();
            $table->integer('edad')->nullable();
            $table->string('sexo', 1)->nullable();
            $table->string('pertenencia_etnica', 50)->nullable();
            $table->string('poblacion_clave', 50)->nullable();
            $table->string('codigo_municipio', 20)->nullable();
            $table->string('direccion', 150)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_afiliacion')->nullable();
            $table->boolean('mujer_gestante')->default(false);

            // LLAVE PRIMARIA COMPUESTA
            $table->primary([
                'tipo_documento',
                'numero_documento',
                'primer_apellido',
                'segundo_apellido',
                'primer_nombre',
                'segundo_nombre',
                'fecha_nacimiento'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afiliados');
    }
};
