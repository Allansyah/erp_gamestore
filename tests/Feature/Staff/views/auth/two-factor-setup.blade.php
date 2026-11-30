<form method="POST" action="{{ route('two-factor.enable') }}">
    @csrf
    <input name="code">
    {{ $otpauthUri }} {{ $secret }}
</form>
