<div class="tabs">
    <a href="{{ route('afastamentos.index', ['visao' => 'hoje']) }}" @class(['active' => $visao === 'hoje'])>Hoje</a>
    <a href="{{ route('afastamentos.index', ['visao' => 'registros']) }}" @class(['active' => $visao === 'registros'])>Todos os registros</a>
</div>
<a class="btn btn-primary" href="{{ route('afastamentos.create') }}"><x-icon name="plus" /> Registrar afastamento</a>
