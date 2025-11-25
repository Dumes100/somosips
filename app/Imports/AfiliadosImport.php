<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Afiliado;
use Maatwebsite\Excel\Facades\Excel;

class AfiliadosController extends Controller
{
    public function importar(Request $request)
    {
        $request->validate([
            'archivo' => 'required|mimes:xlsx,xls'
        ]);

        $file = $request->file('archivo');

        // Solo leer la pestaña "Base nominal" columnas C → R
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $sheet = $spreadsheet->getSheetByName('Base nominal');

        if (!$sheet) {
            return response()->json(['error' => 'La pestaña "Base nominal" no existe'], 400);
        }

        $highestRow = $sheet->getHighestRow();

        $insertados = 0;
        $duplicados = 0;

        for ($row = 3; $row <= $highestRow; $row++) {

            $rowData = [
                'tipo_documento'     => $sheet->getCell("C$row")->getValue(),
                'numero_documento'   => $sheet->getCell("D$row")->getValue(),
                'primer_apellido'    => $sheet->getCell("E$row")->getValue(),
                'segundo_apellido'   => $sheet->getCell("F$row")->getValue(),
                'primer_nombre'      => $sheet->getCell("G$row")->getValue(),
                'segundo_nombre'     => $sheet->getCell("H$row")->getValue(),
                'fecha_nacimiento'   => $sheet->getCell("I$row")->getValue(),
                'edad'               => $sheet->getCell("J$row")->getValue(),
                'sexo'               => $sheet->getCell("K$row")->getValue(),
                'pertenencia_etnica' => $sheet->getCell("L$row")->getValue(),
                'poblacion_clave'    => $sheet->getCell("M$row")->getValue(),
                'codigo_municipio'   => $sheet->getCell("N$row")->getValue(),
                'direccion'          => $sheet->getCell("O$row")->getValue(),
                'telefono'           => $sheet->getCell("P$row")->getValue(),
                'fecha_afiliacion'   => $sheet->getCell("Q$row")->getValue(),
                'mujer_gestante'     => $sheet->getCell("R$row")->getValue() == "SI" ? 1 : 0,
            ];

            try {
                Afiliado::create($rowData);
                $insertados++;
            } catch (\Exception $e) {
                $duplicados++;
            }
        }

        return response()->json([
            "insertados" => $insertados,
            "duplicados" => $duplicados
        ]);
    }
}
