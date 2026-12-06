@php
    $helpLabel = (string) ($label ?? 'Informasi tambahan');
    $helpText = (string) ($text ?? '');
    $helpPlacement = (string) ($placement ?? 'top');
@endphp
@if($helpText !== '')
<button type="button" class="kj-help-tip" data-kj-help="{{ $helpText }}" data-kj-help-placement="{{ $helpPlacement }}" aria-label="Bantuan: {{ $helpLabel }}"><i class="fas fa-question" aria-hidden="true"></i></button>
@endif
