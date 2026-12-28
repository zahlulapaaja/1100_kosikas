    <div class="modal fade" id="paidModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">Tandai lunas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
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
        document.getElementById('paidModal').addEventListener('show.bs.modal', function(e) {
            this.querySelector('form').action = e.relatedTarget.dataset.action;
        });
    </script>
@endpush
