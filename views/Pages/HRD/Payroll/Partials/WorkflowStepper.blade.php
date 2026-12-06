@php
    $stepperActive = (int) ($activeStep ?? 1);
    $stepperPeriodId = isset($periodId) && (int) $periodId > 0 ? (int) $periodId : null;
    $stepperGuideKey = (string) ($guideKey ?? 'hrd-payroll-workflow');
    $stepperGuideLabel = (string) ($guideLabel ?? 'Panduan Alur Payroll');
    $stepperHint = isset($hint) ? trim((string) $hint) : '';
    $perms = is_array($stepperPermissions ?? null) ? $stepperPermissions : [];
    $canPrepare = array_key_exists('prepare', $perms) ? !empty($perms['prepare']) : false;
    $canReview = array_key_exists('review', $perms) ? !empty($perms['review']) : false;
    $canPayments = array_key_exists('payments', $perms) ? !empty($perms['payments']) : false;
    $canSlip = array_key_exists('slip', $perms) ? !empty($perms['slip']) : false;
    $reviewUrl = $stepperPeriodId !== null ? 'HRD-Payroll-Review?period_id=' . $stepperPeriodId : 'HRD-Payroll-Review';
    $paymentsUrl = $stepperPeriodId !== null ? 'HRD-Payroll-Payments?period_id=' . $stepperPeriodId : 'HRD-Payroll-Payments';
    $slipUrl = $stepperPeriodId !== null ? 'HRD-Payroll-Slip?period_id=' . $stepperPeriodId : 'HRD-Payroll-Slip';
    $step5Href = $canPayments ? $paymentsUrl : ($canSlip ? $slipUrl : null);
    $steps = [
        1 => ['label' => 'Periode & Draft', 'href' => $canPrepare ? 'HRD-Payroll' : null],
        2 => ['label' => 'Review & Koreksi', 'href' => $canReview ? $reviewUrl : null],
        3 => ['label' => 'Persetujuan', 'href' => $canReview ? $reviewUrl : null],
        4 => ['label' => 'Finalisasi', 'href' => $canPrepare ? 'HRD-Payroll' : null],
        5 => ['label' => 'Slip & Pembayaran', 'href' => $step5Href],
    ];
@endphp
<nav class="kj-payroll-stepper" aria-label="Tahapan siklus payroll">
    <div class="kj-payroll-stepper__top">
        <ol class="kj-payroll-stepper__list">
            @foreach($steps as $num => $step)
                @php
                    $isCurrent = $stepperActive === $num;
                    $isDone = $stepperActive > $num;
                    $itemClass = $isCurrent ? 'is-active' : ($isDone ? 'is-done' : 'is-upcoming');
                @endphp
                <li class="kj-payroll-stepper__item {{ $itemClass }}" @if($isCurrent) aria-current="step" @endif>
                    @if($step['href'] !== null)
                        <a class="kj-payroll-stepper__link" href="{{ $step['href'] }}">
                            <span class="kj-payroll-stepper__num" aria-hidden="true">@if($isDone)<i class="fas fa-check"></i>@else{{ $num }}@endif</span>
                            <span>{{ $step['label'] }}</span>
                        </a>
                    @else
                        <span class="kj-payroll-stepper__link is-static">
                            <span class="kj-payroll-stepper__num" aria-hidden="true">@if($isDone)<i class="fas fa-check"></i>@else{{ $num }}@endif</span>
                            <span>{{ $step['label'] }}</span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
        <a class="kj-payroll-stepper__guide" href="HRD-Guide-Detail?key={{ rawurlencode($stepperGuideKey) }}">
            <i class="fas fa-book-open" aria-hidden="true"></i>
            <span>{{ $stepperGuideLabel }}</span>
        </a>
    </div>
    @if($stepperHint !== '')
        <p class="kj-payroll-stepper__note">{{ $stepperHint }}</p>
    @endif
</nav>
