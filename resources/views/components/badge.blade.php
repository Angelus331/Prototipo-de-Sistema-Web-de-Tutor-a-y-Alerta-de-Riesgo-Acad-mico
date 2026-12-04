@props(['valor'])

{{-- `valor` es una expresión de Alpine, por ejemplo "carga.estado". --}}
<span {{ $attributes->class('inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset') }}
      :class="$estado({{ $valor }}).clase">
    <span aria-hidden="true" x-text="$estado({{ $valor }}).icono"></span>
    <span x-text="$estado({{ $valor }}).texto"></span>
</span>
