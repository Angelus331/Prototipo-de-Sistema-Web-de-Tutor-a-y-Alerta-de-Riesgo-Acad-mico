#!/usr/bin/env python3
"""Genera un CSV aleatorio compatible con la carga masiva de estudiantes.

El archivo usa exactamente las columnas que acepta la carga:

    codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia

No se conecta a la base de datos, a Laravel ni a ningún servicio externo.
Solo necesita Python 3 y su biblioteca estándar.

Ejemplos:

    python scripts/generar_csv_estudiantes.py 100
    python scripts/generar_csv_estudiantes.py 20 --salida ejemplos/prueba.csv
    python scripts/generar_csv_estudiantes.py 50 --seed 123
    python scripts/generar_csv_estudiantes.py 30 --escuela SIS --escuela MED
"""

from __future__ import annotations

import argparse
import csv
import random
import sys
from collections import Counter
from pathlib import Path

# Catálogo vigente de escuelas profesionales. La facultad se usa solo para
# mostrar el resumen en pantalla; el CSV de carga únicamente lleva el código.
ESCUELAS = (
    ("MIN", "Ingeniería de Minas", "Facultad de Ingeniería de Minas"),
    ("CIV", "Ingeniería Civil", "Facultad de Ingeniería Civil, Arquitectura y Urbanismo"),
    ("ARQ", "Arquitectura y Urbanismo", "Facultad de Ingeniería Civil, Arquitectura y Urbanismo"),
    ("CFM", "Ciencias Físico Matemáticas", "Facultad de Ingeniería Civil, Arquitectura y Urbanismo"),
    ("MED", "Medicina Humana", "Facultad de Medicina Humana"),
    (
        "MEC",
        "Ingeniería Mecánica Eléctrica",
        "Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas",
    ),
    (
        "ELE",
        "Ingeniería Electrónica",
        "Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas",
    ),
    (
        "SIS",
        "Ingeniería de Sistemas",
        "Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas",
    ),
    (
        "TEL",
        "Ingeniería de Telecomunicaciones",
        "Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas",
    ),
    (
        "IACD",
        "Ingeniería de Inteligencia Artificial y Ciencia de Datos",
        "Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas",
    ),
    ("ADM", "Administración", "Facultad de Ciencias Administrativas y Humanas"),
    ("DER", "Derecho", "Facultad de Ciencias Jurídicas y Políticas"),
)

ESCUELAS_POR_CODIGO = {codigo: (nombre, facultad) for codigo, nombre, facultad in ESCUELAS}

CABECERAS = (
    "codigo_estudiante",
    "nombres",
    "apellidos",
    "email",
    "escuela_codigo",
    "promedio_nota",
    "porcentaje_asistencia",
)

NOMBRES = (
    "Ana", "Bruno", "Carla", "Diego", "Elena", "Fabio", "Gina", "Hugo",
    "Inés", "Jorge", "Karla", "Luis", "María", "Nicolás", "Olga", "Pablo",
    "Rosa", "Sergio", "Tatiana", "Víctor", "Wendy", "Ximena", "Yuri", "Zulema",
    "Alejandro", "Beatriz", "César", "Daniela", "Eduardo", "Fátima", "Gabriel",
    "Helena", "Iván", "Jazmín", "Kevin", "Lucía", "Miguel", "Noelia", "Óscar",
    "Patricia", "Raúl", "Sofía", "Tomás", "Úrsula", "Valeria", "Walter",
)

APELLIDOS = (
    "Quispe", "Mamani", "Flores", "Rojas", "Huanca", "Condori", "Apaza",
    "Choque", "Ticona", "Cutipa", "Pari", "Cahuana", "Vilca", "Ccama",
    "García", "Rodríguez", "Fernández", "Torres", "Ramírez", "Vargas",
    "Castillo", "Ramos", "Medina", "Herrera", "Cruz", "Vega", "Paredes",
    "Salazar", "Campos", "León", "Zapata", "Puma", "Aguilar", "Mendoza",
)

# Mismos umbrales por defecto que usa el sistema, solo para el resumen.
NOTA_UMBRAL_RIESGO = 11.0
NOTA_UMBRAL_CRITICO = 8.0
ASISTENCIA_UMBRAL_RIESGO = 85.0
ASISTENCIA_UMBRAL_CRITICO = 70.0


def crear_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(
        description=(
            "Genera un CSV aleatorio con las columnas que acepta la carga masiva "
            "de estudiantes. No se conecta a la base de datos ni al proyecto."
        ),
    )
    parser.add_argument(
        "cantidad",
        nargs="?",
        type=int,
        default=20,
        help="número de estudiantes a generar (por defecto: 20)",
    )
    parser.add_argument(
        "-o",
        "--salida",
        type=Path,
        default=Path("estudiantes_aleatorios.csv"),
        help="archivo CSV de salida (por defecto: estudiantes_aleatorios.csv)",
    )
    parser.add_argument(
        "-s",
        "--seed",
        type=int,
        default=None,
        help="semilla para reproducir exactamente el mismo archivo",
    )
    parser.add_argument(
        "--dominio",
        default="unap.edu.pe",
        help="dominio de los correos (por defecto: unap.edu.pe)",
    )
    parser.add_argument(
        "--escuela",
        action="append",
        type=str.upper,
        choices=[codigo for codigo, _, _ in ESCUELAS],
        help="limita la generación a una escuela; se puede repetir",
    )
    parser.add_argument(
        "--codigo-inicio",
        type=int,
        default=None,
        help="primer código de estudiante (6 dígitos) para generar códigos consecutivos",
    )
    return parser


def riesgo_estimado(nota: float, asistencia: int) -> str:
    """Clasifica con los umbrales por defecto del sistema, solo para informar."""
    if nota < NOTA_UMBRAL_CRITICO or asistencia < ASISTENCIA_UMBRAL_CRITICO:
        return "alto"
    if nota < NOTA_UMBRAL_RIESGO or asistencia < ASISTENCIA_UMBRAL_RIESGO:
        return "medio"
    return "bajo"


def generar_codigos(
    cantidad: int,
    rng: random.Random,
    codigo_inicio: int | None,
) -> list[str]:
    """Devuelve códigos de 6 dígitos, únicos dentro del archivo."""
    if cantidad > 900_000:
        raise ValueError("La cantidad máxima es 900000 códigos de 6 dígitos.")

    if codigo_inicio is not None:
        if not 100_000 <= codigo_inicio <= 999_999:
            raise ValueError("--codigo-inicio debe estar entre 100000 y 999999.")
        if codigo_inicio + cantidad - 1 > 999_999:
            raise ValueError("--codigo-inicio no tiene suficientes códigos para esa cantidad.")
        return [str(codigo_inicio + i) for i in range(cantidad)]

    codigos: set[int] = set()
    while len(codigos) < cantidad:
        codigos.add(rng.randint(100_000, 999_999))
    codigos_mezclados = list(codigos)
    rng.shuffle(codigos_mezclados)
    return [str(codigo) for codigo in codigos_mezclados]


def construir_filas(
    cantidad: int,
    rng: random.Random,
    escuelas: list[tuple[str, str, str]],
    dominio: str,
    codigo_inicio: int | None,
) -> list[dict[str, str]]:
    codigos = generar_codigos(cantidad, rng, codigo_inicio)
    filas: list[dict[str, str]] = []

    for codigo in codigos:
        nombre = rng.choice(NOMBRES)
        apellidos = f"{rng.choice(APELLIDOS)} {rng.choice(APELLIDOS)}"
        nota = round(rng.uniform(0.0, 20.0), 1)
        asistencia = rng.randint(0, 100)
        codigo_escuela = rng.choice(escuelas)[0]

        filas.append(
            {
                "codigo_estudiante": codigo,
                "nombres": nombre,
                "apellidos": apellidos,
                "email": f"{codigo}@{dominio}",
                "escuela_codigo": codigo_escuela,
                "promedio_nota": f"{nota:.1f}",
                "porcentaje_asistencia": str(asistencia),
            }
        )

    return filas


def escribir_csv(ruta: Path, filas: list[dict[str, str]]) -> None:
    ruta.parent.mkdir(parents=True, exist_ok=True)

    # utf-8-sig permite abrir el archivo con Excel en Windows sin perder acentos.
    # La carga masiva también acepta ese BOM y lo elimina al leer.
    with ruta.open("w", encoding="utf-8-sig", newline="") as archivo:
        escritor = csv.DictWriter(archivo, fieldnames=CABECERAS, lineterminator="\n")
        escritor.writeheader()
        escritor.writerows(filas)


def imprimir_resumen(ruta: Path, filas: list[dict[str, str]]) -> None:
    print(f"CSV generado: {ruta.resolve()}")
    print(f"Estudiantes: {len(filas)}")

    por_escuela = Counter(fila["escuela_codigo"] for fila in filas)
    print("\nDistribución por escuela:")
    for codigo, total in sorted(por_escuela.items()):
        nombre, facultad = ESCUELAS_POR_CODIGO[codigo]
        print(f"  {codigo:<4} {nombre} ({facultad}): {total}")

    por_riesgo = Counter(
        riesgo_estimado(float(fila["promedio_nota"]), int(fila["porcentaje_asistencia"]))
        for fila in filas
    )
    print("\nRiesgo estimado con los umbrales por defecto:")
    print(f"  bajo:  {por_riesgo['bajo']}")
    print(f"  medio: {por_riesgo['medio']}")
    print(f"  alto:  {por_riesgo['alto']}")


def main() -> int:
    parser = crear_parser()
    args = parser.parse_args()

    if args.cantidad <= 0:
        parser.error("La cantidad debe ser mayor que cero.")

    dominio = args.dominio.strip().lstrip("@").lower()
    if not dominio or any(caracter.isspace() for caracter in dominio):
        parser.error("El dominio no es válido.")

    escuelas = [e for e in ESCUELAS if not args.escuela or e[0] in args.escuela]

    try:
        filas = construir_filas(
            cantidad=args.cantidad,
            rng=random.Random(args.seed),
            escuelas=escuelas,
            dominio=dominio,
            codigo_inicio=args.codigo_inicio,
        )
        escribir_csv(args.salida, filas)
    except (OSError, ValueError) as exc:
        print(f"Error: {exc}", file=sys.stderr)
        return 1

    imprimir_resumen(args.salida, filas)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
