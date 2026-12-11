<p class="bantu" style="margin:6px 0 0">
    Waktu sekarang: <b id="jam-server" data-epoch="{{ now()->getTimestamp() * 1000 }}">…</b>
</p>
<script>
(() => {
    const el = document.getElementById('jam-server');
    const selisih = Number(el.dataset.epoch) - Date.now();
    const fmt = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    const tampil = () => { el.textContent = fmt.format(new Date(Date.now() + selisih)).replace(/\./g, ':') + ' WIB'; };
    tampil();
    setInterval(tampil, 1000);
})();
</script>
