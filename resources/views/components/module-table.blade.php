{{--
    Componente: Tabela Unificada de Módulos (components/module-table.blade.php)
    Descrição: Modelo único de tabela para todas as listagens administrativas do sistema,
               baseado no padrão do módulo de Cursos (DataTables #example4 + tabela responsiva
               com cartões móveis e paginação server-side preservando filtros).
--}}
@props([
    'id' => 'example4',
    'paginator' => null,
    'disableLastColumnSort' => true,
])

<div class="table-responsive">
    <table
        id="{{ $id }}"
        @if (! $disableLastColumnSort) data-orderable-last="true" @endif
        {{ $attributes->merge(['class' => 'display table table-hover style-1 custom-table cf-mobile-cards']) }}
    >
        @isset($head)
            <thead>
                {{ $head }}
            </thead>
        @endisset

        <tbody>
            {{ $slot }}
        </tbody>

        @isset($foot)
            <tfoot>
                {{ $foot }}
            </tfoot>
        @endisset
    </table>
</div>

@if ($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginator->hasPages())
    <div class="card-footer bg-white border-top">
        {{ $paginator->links() }}
    </div>
@endif
