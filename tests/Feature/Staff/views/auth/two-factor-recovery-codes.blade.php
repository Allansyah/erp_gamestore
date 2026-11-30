@foreach ($recoveryCodes as $recoveryCode)
    <p>{{ $recoveryCode }}</p>
@endforeach
<a href="{{ $continueUrl }}">Lanjut</a>
