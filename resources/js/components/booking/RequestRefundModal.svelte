<script lang="ts">
    import { tick } from 'svelte';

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

    let modalRef = $state<HTMLDivElement>();
    let batalBtnRef = $state<HTMLButtonElement>();
    let previouslyFocusedElement: HTMLElement | null = null;

    $effect(() => {
        if (open) {
            previouslyFocusedElement = document.activeElement as HTMLElement;
            document.body.style.overflow = 'hidden';
            tick().then(() => batalBtnRef?.focus());
        } else {
            document.body.style.overflow = '';
            previouslyFocusedElement?.focus();
        }

        return () => {
            document.body.style.overflow = '';
        };
    });

    function tutup() {
        if (processing) return;
        open = false;
        localError = null;
    }

    function kirim() {
        const bersih = catatan.trim();

        if (reason === 'OTHERS' && bersih.length === 0) {
            localError = 'Catatan wajib diisi untuk alasan Lainnya.';
            return;
        }

        if (bersih.length > 0 && bersih.length < 10) {
            localError = 'Catatan wajib diisi minimal 10 karakter.';
            return;
        }

        localError = null;
        onConfirm?.({ reason, catatan: bersih });
    }

    function handleKeydown(event: KeyboardEvent) {
        if (event.key === 'Escape') {
            tutup();
            return;
        }

        if (event.key !== 'Tab' || !modalRef) return;

        const focusable = Array.from(
            modalRef.querySelectorAll<HTMLElement>(
                'button, [href], input, select, textarea, [tabindex]',
            ),
        ).filter((element) => element.tabIndex >= 0);
        if (focusable.length === 0) return;

        const pertama = focusable[0];
        const terakhir = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === pertama) {
            event.preventDefault();
            terakhir.focus();
        } else if (!event.shiftKey && document.activeElement === terakhir) {
            event.preventDefault();
            pertama.focus();
        }
    }
</script>

<svelte:window onkeydown={open ? handleKeydown : undefined} />

{#if open}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="request-refund-title"
        bind:this={modalRef}
    >
        <button
            type="button"
            class="absolute inset-0 bg-black/50 cursor-default"
            onclick={tutup}
            aria-label="Tutup modal"
            tabindex="-1"
        ></button>

        <div class="relative bg-white rounded-3xl shadow-2xl max-w-md w-full p-6 sm:p-8">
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

            <fieldset class="mb-4">
                <legend class="text-xs font-bold text-dark mb-2">Alasan Refund</legend>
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
            </fieldset>

            <div class="mb-5">
                <label for="refund-catatan" class="block text-xs font-bold text-dark mb-2">
                    Catatan
                </label>
                <textarea
                    id="refund-catatan"
                    rows="4"
                    maxlength="1000"
                    bind:value={catatan}
                    oninput={() => (localError = null)}
                    aria-invalid={Boolean(localError || error)}
                    aria-describedby="refund-catatan-error"
                    placeholder="Jelaskan alasan Anda mengajukan refund…"
                    class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-gray-50 text-sm resize-none"
                ></textarea>
                <p
                    id="refund-catatan-error"
                    role="alert"
                    class="mt-2 text-xs font-bold text-red-600"
                >
                    {localError ?? error ?? ''}
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    type="button"
                    bind:this={batalBtnRef}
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
