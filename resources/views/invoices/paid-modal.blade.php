    <div class="modal fade" id="paidModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="bulk-ids"></div>
                <div class="modal-header">
                    <h5 class="modal-title">Tandai lunas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="bulk-info fw-semibold"></p>
                    <label class="form-label" for="paidAt">Tanggal bayar</label>
                    <input type="date" id="paidAt" name="paid_at" class="form-control mb-3" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    <label class="form-label" for="payMethod">Metode pembayaran</label>
                    <select id="payMethod" name="payment_method" class="form-select">
                        <option>Transfer Bank</option>
                        <option>Tunai</option>
                        <option>QRIS</option>
                    </select>
                </div>
                <div class="modal-footer"><button class="btn btn-success">Simpan</button></div>
            </form>
        </div>
    </div>

@push('scripts')
    <script>
        (() => {
            // hanya baris yang sedang terlihat yang ikut dihitung
            const visible = () => [...document.querySelectorAll('.bayar-check')].filter(c => !c.closest('tr').classList.contains('d-none'));
            const picked = () => visible().filter(c => c.checked);
            const rupiah = list => 'Rp ' + list.reduce((t, c) => t + Number(c.dataset.total), 0).toLocaleString('id-ID');
            const refresh = () => {
                const list = picked(), btn = document.getElementById('bulkBtn'), all = document.getElementById('bayarAll');
                btn.disabled = !list.length;
                btn.querySelector('span').textContent = list.length ? `${list.length} · ${rupiah(list)}` : '0';
                all.checked = list.length > 0 && list.length === visible().length;
            };
            document.addEventListener('change', e => {
                if (e.target.id === 'bayarAll') visible().forEach(c => c.checked = e.target.checked);
                refresh();
            });
            document.addEventListener('input', refresh);
            document.addEventListener('click', e => e.target.closest('.pt-age') && refresh());

            document.getElementById('paidModal').addEventListener('show.bs.modal', function(e) {
                const form = this.querySelector('form'), bulk = e.relatedTarget.id === 'bulkBtn';
                const list = bulk ? picked() : [];
                form.action = bulk ? @js(route('travel.invoices.paid-bulk')) : e.relatedTarget.dataset.action;
                form.querySelector('.bulk-ids').replaceChildren(...list.map(c => Object.assign(document.createElement('input'), { type: 'hidden', name: 'ids[]', value: c.value })));
                form.querySelector('.bulk-info').textContent = bulk ? `${list.length} invoice, total ${rupiah(list)}` : '';
            });
        })();
    </script>
@endpush
