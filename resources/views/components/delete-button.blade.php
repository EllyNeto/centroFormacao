{{--
    Componente Blade: Botão Reutilizável de Eliminação (components/delete-button.blade.php)
    Descrição: Envolve um formulário POST com método spoofed (DELETE por omissão) e
               pedido de confirmação via atributo `data-confirm`.
--}}
{{-- Propriedades aceites pelo componente --}}
@props([
    'url' => '#',
    'label' => 'Excluir',
    'confirm' => 'Tem certeza que deseja excluir este item?',
    'method' => 'DELETE',
])

{{-- Formulário de submissão destrutiva com token CSRF, método HTTP e pedido de confirmação --}}
<form action="{{ $url }}" method="POST" class="d-inline" data-confirm="{{ $confirm }}">
    @csrf
    @method({{ $method }})
    <button type="submit" class="btn btn-danger btn-sm">
        <i class="fa fa-trash me-1"></i> {{ $label }}
    </button>
</form>
