<?php

namespace Database\Seeders;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Models\EscuelaProfesional;
use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EstudiantesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/estudiantes_demo.csv');

        if (! is_file($ruta)) {
            $this->command?->warn('No se encontró estudiantes_demo.csv; se omite la carga de estudiantes demo.');

            return;
        }

        $escuela = EscuelaProfesional::where('codigo_escuela', 'SIS')->first();

        if (! $escuela) {
            $this->command?->error('No existe la escuela SIS; ejecuta primero EscuelaProfesionalSeeder.');

            return;
        }

        $archivo = fopen($ruta, 'rb');

        if ($archivo === false) {
            $this->command?->error('No se pudo abrir estudiantes_demo.csv.');

            return;
        }

        fgetcsv($archivo, 0, ',', '"', '');

        while (($fila = fgetcsv($archivo, 0, ',', '"', '')) !== false) {
            if (count($fila) < 3) {
                continue;
            }

            [$nombre, $dni, $fechaNacimiento] = array_map('trim', array_slice($fila, 0, 3));
            $dni = preg_replace('/\D/', '', $dni);

            if (strlen($dni) !== 8) {
                $this->command?->warn("DNI inválido para {$nombre}; se omite.");

                continue;
            }

            [$apellidos, $nombres] = $this->separarNombre($nombre);
            $email = $dni.'@'.config('tutoria.email_domain', 'unap.edu.pe');

            $user = User::updateOrCreate(['email' => $email], [
                'codigo_institucional' => $dni,
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'password' => Hash::make($fechaNacimiento),
                'rol' => RolUsuario::ESTUDIANTE,
                'estado_cuenta' => EstadoCuenta::ACTIVA,
                'mfa_habilitado' => false,
                'activo' => true,
                'activated_at' => now(),
            ]);

            Estudiante::updateOrCreate(['codigo_estudiante' => substr($dni, -6)], [
                'user_id' => $user->id,
                'escuela_id' => $escuela->id,
                'semestre_actual' => '2026-II',
            ]);
        }

        fclose($archivo);
    }

    private function separarNombre(string $nombre): array
    {
        $nombre = trim((string) preg_replace('/\s+/', ' ', $nombre));

        if (str_contains($nombre, ',')) {
            [$apellidos, $nombres] = array_map('trim', explode(',', $nombre, 2));

            return [$apellidos, $nombres];
        }

        $partes = explode(' ', $nombre);
        $apellidos = implode(' ', array_slice($partes, 0, 2));
        $nombres = implode(' ', array_slice($partes, 2));

        return [$apellidos, $nombres];
    }
}
