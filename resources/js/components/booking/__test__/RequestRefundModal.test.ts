import { render, screen, fireEvent } from '@testing-library/svelte';
import { describe, it, expect, vi } from 'vitest';
import RequestRefundModal from '../RequestRefundModal.svelte';

const renderModal = (props: Record<string, unknown> = {}) =>
    render(RequestRefundModal, {
        props: {
            open: true,
            bookingKode: 'BK-001',
            onConfirm: vi.fn(),
            ...props,
        } as any,
    });

describe('RequestRefundModal', () => {
    it('TIDAK render modal saat open=false', () => {
        renderModal({ open: false });
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });

    it('merender judul, kode booking, alasan, catatan, dan tombol kirim', () => {
        renderModal();

        expect(screen.getByRole('dialog')).toBeInTheDocument();
        expect(screen.getByText('Ajukan Refund')).toBeInTheDocument();
        expect(screen.getByText(/BK-001/)).toBeInTheDocument();
        expect(screen.getByLabelText('Permintaan Client')).toBeInTheDocument();
        expect(
            screen.getByLabelText('Duplikasi Transaksi'),
        ).toBeInTheDocument();
        expect(screen.getByLabelText('Lainnya')).toBeInTheDocument();
        expect(screen.getByLabelText('Catatan')).toBeInTheDocument();
        expect(
            screen.getByRole('button', { name: 'Kirim Pengajuan' }),
        ).toBeInTheDocument();
    });

    it('mengirim alasan dan catatan yang sudah di-trim', async () => {
        const onConfirm = vi.fn();
        renderModal({ onConfirm });

        await fireEvent.click(screen.getByLabelText('Lainnya'));
        await fireEvent.input(screen.getByLabelText('Catatan'), {
            target: { value: '  Tidak jadi berangkat  ' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Kirim Pengajuan' }),
        );

        expect(onConfirm).toHaveBeenCalledWith({
            reason: 'OTHERS',
            catatan: 'Tidak jadi berangkat',
        });
    });

    it('tidak mengirim bila catatan kurang dari 10 karakter', async () => {
        const onConfirm = vi.fn();
        renderModal({ onConfirm });

        await fireEvent.input(screen.getByLabelText('Catatan'), {
            target: { value: 'pendek' },
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Kirim Pengajuan' }),
        );

        expect(onConfirm).not.toHaveBeenCalled();
        expect(screen.getByText(/minimal 10 karakter/i)).toBeInTheDocument();
        expect(screen.getByLabelText('Catatan')).toHaveAttribute(
            'aria-invalid',
            'true',
        );
        expect(screen.getByRole('alert')).toBeInTheDocument();
    });

    it('mengizinkan catatan kosong untuk alasan selain Lainnya', async () => {
        const onConfirm = vi.fn();
        renderModal({ onConfirm });

        await fireEvent.click(
            screen.getByRole('button', { name: 'Kirim Pengajuan' }),
        );

        expect(onConfirm).toHaveBeenCalledWith({
            reason: 'REQUESTED_BY_CUSTOMER',
            catatan: '',
        });
    });

    it('mengelompokkan alasan dengan fieldset dan legend', () => {
        renderModal();
        expect(
            screen.getByRole('group', { name: 'Alasan Refund' }),
        ).toBeInTheDocument();
    });
});
