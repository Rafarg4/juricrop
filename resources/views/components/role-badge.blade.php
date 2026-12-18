@props(['role'])
@if ($role)
    <span @class(['badge', 'badge-dev' => $role->tone() === 'dev', 'badge-sky' => $role->tone() === 'sky'])>
        <x-icon :name="$role->icon()" /> {{ $role->name }}
    </span>
@else
    <span class="badge badge-gray">Sin rol</span>
@endif
