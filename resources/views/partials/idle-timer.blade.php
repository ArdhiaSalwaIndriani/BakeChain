@auth
<form id="idleLogout" method="POST" action="{{ route('logout') }}" hidden>
    @csrf
    <input type="hidden" name="idle" value="1">
</form>

<script>
(function () {
    const LIMIT = {{ config('session.idle_timeout') }} * 60 * 1000;
    const KEY = 'bakechain_last_activity';
    let lastPing = Date.now();
    let done = false;

    const touch = () => localStorage.setItem(KEY, Date.now());
    touch();

    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart']
        .forEach(e => window.addEventListener(e, touch, { passive: true }));

    setInterval(async () => {
        if (done) return;

        const now = Date.now();
        const last = Number(localStorage.getItem(KEY));

        if (now - last >= LIMIT) {
            done = true;
            document.getElementById('idleLogout').submit();
        } else if (last > lastPing && now - lastPing >= 60000) {
            lastPing = now;
            const res = await fetch('{{ route('session.ping') }}', {
                headers: { Accept: 'application/json' }
            });
            if (res.status === 401) location.href = '{{ route('login') }}';
        }
    }, 10000);
})();
</script>
@endauth