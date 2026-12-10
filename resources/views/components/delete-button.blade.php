{{--
    Componente Blade: Botão Reutilizável de Eliminação (components/delete-button.blade.php)
    Descrição: Envolve um formulário POST com método spoofed (DELETE por omissão) e
               pedido de confirmação via atributo `data-confirm`.
--}}
@props([
    'url' => '#',
    'label' => 'Excluir',
    'confirm' => 'Tem certeza que deseja excluir este item?',
    'method' => 'DELETE',
])

<form action="{{ $url }}" method="POST" class="d-inline" data-confirm="{{ $confirm }}">
    @csrf
    @method({{ $method }})
    <button type="submit" class="btn btn-danger btn-sm">
        <i class="bi bi-trash"></i> {{ $label }}
    </button>
</form>
