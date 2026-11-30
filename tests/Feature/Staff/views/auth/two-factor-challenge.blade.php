<form method="POST" action="{{ route('two-factor.verify') }}">
    @csrf
    <input name="code">
    <input name="recovery_code">
</form>
<form method="POST" action="{{ route('logout') }}">@csrf</form>
