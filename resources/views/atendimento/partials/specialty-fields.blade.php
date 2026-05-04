{{-- Specialty Specific Fields --}}
@php
    $chave = $selectedConsulta?->tipoConsulta?->chave;
    $campos = $registro?->campos_especialidade ?? [];
@endphp

@if(in_array($chave, ['implante', 'tratamento-de-canal', 'ortodontia']))
<div class="specialty-box" style="margin-top: 18px; border-top: 1px solid rgba(202, 217, 237, 0.4); padding-top: 18px;">
    <div class="section-title" style="margin-bottom: 14px"><i class="fas fa-microscope"></i> Campos Específicos: {{ $selectedConsulta->tipoConsulta->nome }}</div>
    
    <div class="form-row">
        {{-- Endodontia --}}
        @if($chave === 'tratamento-de-canal')
            <div class="form-group">
                <label>Instrumentação</label>
                <select name="campos_especialidade[instrumentacao]" class="care-input" @disabled($readOnly)>
                    <option value="">Selecione</option>
                    @foreach(['Manual','Rotatória','Reciprocante'] as $v)
                        <option value="{{ $v }}" @selected(($campos['instrumentacao']??'') === $v)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Odontometria (mm)</label>
                <input type="text" name="campos_especialidade[odontometria]" class="care-input" value="{{ $campos['odontometria']??'' }}" placeholder="Ex: 21mm" @readonly($readOnly)>
            </div>
            <div class="form-group">
                <label>Cimento Obturador</label>
                <input type="text" name="campos_especialidade[cimento]" class="care-input" value="{{ $campos['cimento']??'' }}" placeholder="Ex: AH Plus" @readonly($readOnly)>
            </div>
        @endif

        {{-- Implantodontia --}}
        @if($chave === 'implante')
            <div class="form-group">
                <label>Marca/Sistema</label>
                <input type="text" name="campos_especialidade[marca_implante]" class="care-input" value="{{ $campos['marca_implante']??'' }}" placeholder="Ex: Neodent, Straumann" @readonly($readOnly)>
            </div>
            <div class="form-group">
                <label>Torque (Ncm)</label>
                <input type="number" name="campos_especialidade[torque]" class="care-input" value="{{ $campos['torque']??'' }}" placeholder="Ex: 35" @readonly($readOnly)>
            </div>
            <div class="form-group">
                <label>Lote</label>
                <input type="text" name="campos_especialidade[lote]" class="care-input" value="{{ $campos['lote']??'' }}" @readonly($readOnly)>
            </div>
        @endif

        {{-- Ortodontia --}}
        @if($chave === 'ortodontia')
            <div class="form-group">
                <label>Arco Atual</label>
                <input type="text" name="campos_especialidade[arco]" class="care-input" value="{{ $campos['arco']??'' }}" placeholder="Ex: 014 NiTi" @readonly($readOnly)>
            </div>
            <div class="form-group">
                <label>Elásticos</label>
                <input type="text" name="campos_especialidade[elasticos]" class="care-input" value="{{ $campos['elasticos']??'' }}" placeholder="Ex: Classe II 1/4" @readonly($readOnly)>
            </div>
        @endif
    </div>
</div>
@endif

<style>
.specialty-box {
    background: rgba(247, 250, 255, 0.5);
    padding: 18px;
    border-radius: 18px;
}
</style>
