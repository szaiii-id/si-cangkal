<script lang="ts">
    type Alasan = 'REQUESTED_BY_CUSTOMER' | 'DUPLICATE' | 'OTHERS';

    let {
        open = $bindable(false),
        bookingKode = '',
        processing = false,
        error = null,
        onConfirm = undefined,
    }: {
        open?: boolean;
        bookingKode?: string;
        processing?: boolean;
        error?: string | null;
        onConfirm?: (data: { reason: Alasan; catatan: string }) => void;
    } = $props();

    const pilihan: Array<{ value: Alasan; label: string }> = [
        { value: 'REQUESTED_BY_CUSTOMER', label: 'Permintaan Client' },
        { value: 'DUPLICATE', label: 'Duplikasi Transaksi' },
        { value: 'OTHERS', label: 'Lainnya' },
    ];

    let reason = $state<Alasan>('REQUESTED_BY_CUSTOMER');
    let catatan = $state('');
    let localError = $state<string | null>(null);

    function tutup() {
        if (processing) return;
        open = false;
        localError = null;
    }

    function kirim() {
        const bersih = catatan.trim();
        if (bersih.length < 10) {
            localError = 'Catatan wajib diisi minimal 10 karakter.';
            return;
        }
        localError = null;
        onConfirm?.({ reason, catatan: bersih });
    }
</script>

{#if open}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <button
            type="button"
            class="absolute inset-0 bg-black/50 cursor-default"
            onclick={tutup}
            aria-label="Tutup modal"
        ></button>

        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="request-refund-title"
            class="relative bg-white rounded-3xl shadow-2xl max-w-md w-full p-6 sm:p-8"
        >
            <h2
                id="request-refund-title"
                class="text-xl font-extrabold text-dark mb-2"
            >
                Ajukan Refund
            </h2>
            <p class="text-sm text-gray-500 mb-5">
                Pengajuan refund untuk pesanan
                <span class="font-bold text-dark">{bookingKode}</span>
                akan dikirim ke mitra untuk ditinjau.
            </p>

            <div class="mb-4">
                <p class="text-xs font-bold text-dark mb-2">Alasan Refund</p>
                <div class="space-y-2">
                    {#each pilihan as item (item.value)}
                        <label class="flex items-center gap-3 text-sm text-dark">
                            <input
                                type="radio"
                                name="refund-reason"
                                value={item.value}
                                bind:group={reason}
                                class="h-4 w-4"
                            />
                            {item.label}
                        </label>
                    {/each}
                </div>
            </div>

            <div class="mb-5">
                <label for="refund-catatan" class="block text-xs font-bold text-dark mb-2">
                    Catatan
                </label>
                <textarea
                    id="refund-catatan"
                    rows="4"
                    bind:value={catatan}
                    oninput={() => (localError = null)}
                    placeholder="Jelaskan alasan Anda mengajukan refund…"
                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 text-sm resize-none"
                ></textarea>
                {#if localError || error}
                    <p class="mt-2 text-xs font-bold text-red-600">
                        {localError ?? error}
                    </p>
                {/if}
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    type="button"
                    onclick={tutup}
                    disabled={processing}
                    class="flex-1 px-5 py-3 rounded-xl border border-gray-200 text-sm font-bold text-dark bg-white"
                >
                    Batal
                </button>
                <button
                    type="button"
                    onclick={kirim}
                    disabled={processing}
                    class="flex-1 px-5 py-3 rounded-xl bg-sun-dark text-white text-sm font-bold disabled:opacity-60"
                >
                    {processing ? 'Mengirim…' : 'Kirim Pengajuan'}
                </button>
            </div>
        </div>
    </div>
{/if}
