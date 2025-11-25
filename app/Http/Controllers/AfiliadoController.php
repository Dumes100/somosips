<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class AfiliadoController extends Controller
{
    public function importar(Request $request)
    {
        // Validar el archivo
        $request->validate([
            'archivo' => 'required|mimes:xlsx,xls|max:10240'
        ]);

        try {
            $archivo = $request->file('archivo');
            $spreadsheet = IOFactory::load($archivo->getPathname());
            
            // Buscar la pestaña "Base nominal"
            $worksheet = null;
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                if (trim($sheet->getTitle()) === 'Base nominal') {
                    $worksheet = $sheet;
                    break;
                }
            }

            if (!$worksheet) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'No se encontró la pestaña "Base nominal" en el archivo Excel',
                    'insertados' => 0,
                    'duplicados' => 0,
                    'errores' => 0
                ], 422);
            }

            $insertados = 0;
            $duplicados = 0;
            $errores = 0;

            $highestRow = $worksheet->getHighestRow();
            
            // Procesar desde la fila 3 (fila 1 y 2 son encabezados)
            for ($row = 3; $row <= $highestRow; $row++) {
                try {
                    // Leer columnas C hasta R
                    $tipoDoc = trim($worksheet->getCell("C{$row}")->getValue() ?? '');
                    $numeroDoc = trim($worksheet->getCell("D{$row}")->getValue() ?? '');
                    $primerApellido = trim($worksheet->getCell("E{$row}")->getValue() ?? '');
                    $segundoApellido = trim($worksheet->getCell("F{$row}")->getValue() ?? '');
                    $primerNombre = trim($worksheet->getCell("G{$row}")->getValue() ?? '');
                    $segundoNombre = trim($worksheet->getCell("H{$row}")->getValue() ?? '');
                    $fechaNacimiento = $worksheet->getCell("I{$row}")->getValue();
                    $edad = $worksheet->getCell("J{$row}")->getValue();
                    $sexo = trim($worksheet->getCell("K{$row}")->getValue() ?? '');
                    $pertenenciaEtnica = trim($worksheet->getCell("L{$row}")->getValue() ?? '');
                    $poblacionClave = trim($worksheet->getCell("M{$row}")->getValue() ?? '');
                    $codigoMunicipio = trim($worksheet->getCell("N{$row}")->getValue() ?? '');
                    $direccion = trim($worksheet->getCell("O{$row}")->getValue() ?? '');
                    $telefono = trim($worksheet->getCell("P{$row}")->getValue() ?? '');
                    $fechaAfiliacion = $worksheet->getCell("Q{$row}")->getValue();
                    $mujerGestante = trim($worksheet->getCell("R{$row}")->getValue() ?? '');

                    // Validar campos obligatorios NOT NULL
                    if (empty($tipoDoc) || empty($numeroDoc) || empty($primerApellido) || 
                        empty($segundoApellido) || empty($primerNombre) || empty($segundoNombre)) {
                        $errores++;
                        Log::warning("Fila {$row}: Campos obligatorios vacíos");
                        continue;
                    }

                    // Convertir fechas de Excel a formato MySQL
                    $fechaNacimientoFormatted = $this->convertirFechaExcel($fechaNacimiento);
                    
                    // Validar que fecha_nacimiento no sea null (NOT NULL en BD)
                    if (empty($fechaNacimientoFormatted)) {
                        $errores++;
                        Log::warning("Fila {$row}: Fecha de nacimiento inválida o vacía");
                        continue;
                    }
                    
                    $fechaAfiliacionFormatted = $this->convertirFechaExcel($fechaAfiliacion);

                    // Llave compuesta para verificar duplicados
                    $llaveCompuesta = [
                        'tipo_documento' => $tipoDoc,
                        'numero_documento' => $numeroDoc,
                        'primer_apellido' => $primerApellido,
                        'segundo_apellido' => $segundoApellido,
                        'primer_nombre' => $primerNombre,
                        'segundo_nombre' => $segundoNombre,
                        'fecha_nacimiento' => $fechaNacimientoFormatted,
                    ];

                    // Verificar si ya existe el registro
                    $existe = DB::table('afiliados')->where($llaveCompuesta)->exists();

                    if ($existe) {
                        $duplicados++;
                        continue;
                    }

                    // Preparar datos para insertar
                    $datos = [
                        'tipo_documento' => $tipoDoc,
                        'numero_documento' => $numeroDoc,
                        'primer_apellido' => $primerApellido,
                        'segundo_apellido' => $segundoApellido,
                        'primer_nombre' => $primerNombre,
                        'segundo_nombre' => $segundoNombre,
                        'fecha_nacimiento' => $fechaNacimientoFormatted,
                        'edad' => $edad ? (int)$edad : null,
                        'sexo' => !empty($sexo) ? substr($sexo, 0, 1) : null,
                        'pertenencia_etnica' => !empty($pertenenciaEtnica) ? substr($pertenenciaEtnica, 0, 50) : null,
                        'poblacion_clave' => !empty($poblacionClave) ? substr($poblacionClave, 0, 50) : null,
                        'codigo_municipio' => !empty($codigoMunicipio) ? substr($codigoMunicipio, 0, 20) : null,
                        'direccion' => !empty($direccion) ? substr($direccion, 0, 150) : null,
                        'telefono' => !empty($telefono) ? substr($telefono, 0, 20) : null,
                        'fecha_afiliacion' => $fechaAfiliacionFormatted,
                        'mujer_gestante' => in_array(strtoupper($mujerGestante), ['SI', 'SÍ', 'S', '1', 'TRUE']) ? 1 : 0,
                    ];

                    // Insertar nuevo registro
                    DB::table('afiliados')->insert($datos);

                    $insertados++;

                } catch (\Exception $e) {
                    $errores++;
                    Log::error("Error procesando fila {$row}: " . $e->getMessage());
                }
            }

            // Respuesta JSON exitosa
            return response()->json([
                'success' => true,
                'mensaje' => 'Carga completada exitosamente',
                'insertados' => $insertados,
                'duplicados' => $duplicados,
                'errores' => $errores,
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Error de validación
            return response()->json([
                'success' => false,
                'mensaje' => 'Error de validación: ' . implode(', ', $e->errors()['archivo'] ?? ['Archivo inválido']),
                'insertados' => 0,
                'duplicados' => 0,
                'errores' => 1
            ], 422);

        } catch (\Exception $e) {
            // Error general
            Log::error('Error al procesar archivo Excel: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al procesar el archivo: ' . $e->getMessage(),
                'insertados' => 0,
                'duplicados' => 0,
                'errores' => 1
            ], 500);
        }
    }

    /**
     * Convierte fechas de Excel a formato Y-m-d de MySQL
     */
    private function convertirFechaExcel($fecha)
    {
        if (empty($fecha)) {
            return null;
        }

        // Si es un número de serie de Excel
        if (is_numeric($fecha)) {
            try {
                return Date::excelToDateTimeObject($fecha)->format('Y-m-d');
            } catch (\Exception $e) {
                Log::warning("No se pudo convertir fecha Excel numérica: {$fecha}");
                return null;
            }
        }

        // Si ya es una fecha en formato string
        try {
            $timestamp = strtotime($fecha);
            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        } catch (\Exception $e) {
            Log::warning("No se pudo parsear fecha string: {$fecha}");
        }

        return null;
    }
}