@switch($situacion)
    @case('finalizada')<span class="badge badge-green"><x-icon name="check-circle" /> Cancelada</span>@break
    @case('atrasada')<span class="badge badge-red"><span class="dot"></span> Con atraso</span>@break
    @case('anulada')<span class="badge badge-gray">Anulada</span>@break
    @case('liquidada')<span class="badge badge-gray">Liquidada</span>@break
    @default<span class="badge"><span class="dot"></span> Al día</span>
@endswitch
