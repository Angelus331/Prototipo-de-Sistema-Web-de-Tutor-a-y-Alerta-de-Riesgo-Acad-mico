@props(['campo'])

{{-- Muestra el primer error del campo. El input lo enlaza con aria-describedby="error-{campo}". --}}
<p id="error-{{ $campo }}" class="mt-1 text-sm text-rose-700"
   x-show="errores['{{ $campo }}']" x-text="errores['{{ $campo }}']?.[0]"></p>
