<?php

namespace App\Http\Controllers;

use App\Services\Data\AlumnoServiceData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MobileGradeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $alumno = $request->user();
        $periodo = $request->query('periodo');
        $periodo = is_string($periodo) ? $periodo : '';

        try {
            $res = AlumnoServiceData::obteneDataCalificaciones([
                'numEstudiante' => $alumno->numestudiante,
                'periodo' => $periodo,
            ]);

            $calificaciones = collect($res->calificaciones)
                ->map(fn ($row) => $this->gradeResponse($row))
                ->values();

            // Misma lista de periodos que ve el alumno en el portal web.
            $periodos = collect($res->periodos)
                ->pluck('periodo')
                ->map(fn ($value) => is_string($value) ? trim($value) : $value)
                ->filter(fn ($value) => is_string($value) && $value !== '')
                ->unique()
                ->values();

            return response()->json([
                'data' => $calificaciones,
                'periodos' => $periodos,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Error en calificaciones móviles: ' . $exception->getMessage());

            return response()->json([
                'message' => 'No se pudieron obtener las calificaciones.',
            ], 500);
        }
    }

    private function gradeResponse(object $row): array
    {
        return [
            'id' => $row->idcalificaciones ?? null,
            'clave_materia' => $row->cvemat,
            'materia' => $row->materia,
            'periodo' => $row->periodo,
            // Igual que el portal web: el valor capturado tal cual (puede ser
            // texto como "NP"); la app muestra "--" cuando viene vacio.
            'semestre' => $this->text($row->semestre),
            'grupo' => $row->grupo,
            'asistencias' => $this->integer($row->asistencias),
            'faltas' => $this->integer($row->faltas),
            'primer_parcial' => $this->text($row->primerparcial),
            'segundo_parcial' => $this->text($row->segundoparcial),
            'ordinario' => $this->text($row->ordinario),
            'extraordinario' => $this->text($row->extraordinario),
            'final' => $this->text($row->final),
            'status' => $row->status,
        ];
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function number(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $text = str_replace(',', '.', $text);

        return is_numeric($text) ? (float) $text : null;
    }

    private function integer(mixed $value): ?int
    {
        $number = $this->number($value);

        return $number === null ? null : (int) $number;
    }
}
