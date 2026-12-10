<div class="role-permission-columns">
    @foreach (['allow', 'deny'] as $side)
        <section class="role-permission-column is-{{ $side }}">
            <header><h2>{{ __('roles.'.$side) }}</h2><p>{{ $hints[$side] }}</p></header>
            <ul class="role-permission-tree" data-permission-tree="{{ $side }}">
                @foreach ($permissionTree as $node)
                    @include('roles.permission-node', ['node' => $node, 'side' => $side, 'values' => $selectedPermissions[$side], 'readonly' => $readonly])
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
