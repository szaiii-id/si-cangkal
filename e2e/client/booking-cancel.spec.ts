import { test, expect, SEED_USERS } from '../fixtures/base';
import { apiPost } from '../fixtures/api';
import { ClientBookingPage } from '../pages/ClientBookingPage';
import { SEL } from '../fixtures/selectors';

test.describe('Client Booking — Pembatalan Pesanan', () => {
    test('client dapat membuka modal konfirmasi dan menutupnya dengan tombol Batal atau Escape', async ({
        page,
        asClient,
        seed,
    }) => {
        await asClient();
        const pkg = await seed.createPackage(page, {
            mitra_email: SEED_USERS.mitra.email,
            nama: `Paket Modal Cancel ${Date.now()}`,
            status: 'aktif',
            harga_per_orang: 400_000,
        });
        const booking = await seed.createBooking(page, {
            client_email: SEED_USERS.client.email,
            package_kode: pkg.kode,
            status: 'pending_payment',
        });

        const bookingPage = new ClientBookingPage(page);
        await bookingPage.gotoShow(booking.booking_id);

        // Buka modal konfirmasi
        await SEL.CLIENT.booking.cancelButton(page).click();
        const modal = SEL.CLIENT.booking.confirmModal(page);
        await expect(modal).toBeVisible();
        await expect(modal).toContainText(booking.kode);

        // Tutup via tombol Batal
        await SEL.CLIENT.booking.dismissCancelButton(page).click();
        await expect(modal).toBeHidden();

        // Buka lagi lalu tutup via tombol Escape
        await SEL.CLIENT.booking.cancelButton(page).click();
        await expect(modal).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(modal).toBeHidden();
    });

    test('client membatalkan booking pending_payment -> status berubah cancelled & tombol cancel hilang', async ({
        page,
        asClient,
        seed,
    }) => {
        await asClient();
        const pkg = await seed.createPackage(page, {
            mitra_email: SEED_USERS.mitra.email,
            nama: `Paket Cancel Pending ${Date.now()}`,
            status: 'aktif',
            harga_per_orang: 400_000,
        });
        const booking = await seed.createBooking(page, {
            client_email: SEED_USERS.client.email,
            package_kode: pkg.kode,
            status: 'pending_payment',
        });

        const bookingPage = new ClientBookingPage(page);
        await bookingPage.gotoShow(booking.booking_id);

        await bookingPage.cancelBooking(booking.booking_id);

        await expect(SEL.CLIENT.booking.confirmModal(page)).toBeHidden();
        await expect(
            SEL.CLIENT.booking.statusHeading(page, 'Dibatalkan'),
        ).toBeVisible();
        await expect(SEL.CLIENT.booking.cancelButton(page)).toBeHidden();
    });

    test('booking confirmed dengan tanggal depan menampilkan tombol Ajukan Refund', async ({
        page,
        asClient,
        seed,
    }) => {
        await asClient();
        const pkg = await seed.createPackage(page, {
            mitra_email: SEED_USERS.mitra.email,
            nama: `Paket Confirmed Refund ${Date.now()}`,
            status: 'aktif',
            harga_per_orang: 400_000,
        });
        const booking = await seed.createBooking(page, {
            client_email: SEED_USERS.client.email,
            package_kode: pkg.kode,
            status: 'confirmed',
        });

        const bookingPage = new ClientBookingPage(page);
        await bookingPage.gotoShow(booking.booking_id);

        await expect(SEL.CLIENT.booking.cancelButton(page)).toBeHidden();
        await expect(
            page.getByRole('button', { name: 'Ajukan Refund' }),
        ).toBeVisible();
        await expect(page.getByText('Pembatalan via Mitra')).toBeHidden();
    });

    test('booking confirmed dengan tanggal sudah lewat tetap menampilkan info Pembatalan via Mitra', async ({
        page,
        asClient,
        seed,
    }) => {
        await asClient();
        const pkg = await seed.createPackage(page, {
            mitra_email: SEED_USERS.mitra.email,
            nama: `Paket Confirmed Lama ${Date.now()}`,
            status: 'aktif',
            harga_per_orang: 400_000,
        });
        const kemarin = new Date(Date.now() - 2 * 24 * 60 * 60 * 1000)
            .toISOString()
            .slice(0, 10);
        const booking = await seed.createBooking(page, {
            client_email: SEED_USERS.client.email,
            package_kode: pkg.kode,
            status: 'confirmed',
            tanggal_keberangkatan: kemarin,
        });

        const bookingPage = new ClientBookingPage(page);
        await bookingPage.gotoShow(booking.booking_id);

        await expect(SEL.CLIENT.booking.cancelButton(page)).toBeHidden();
        await expect(page.getByText('Pembatalan via Mitra')).toBeVisible();
        await expect(
            page.getByRole('button', { name: 'Ajukan Refund' }),
        ).toBeHidden();
    });

    test('client dapat mengajukan refund untuk booking yang sudah dibayar', async ({
        page,
        asClient,
        asMitra,
        seed,
    }) => {
        await asClient();
        const pkg = await seed.createPackage(page, {
            mitra_email: SEED_USERS.mitra.email,
            nama: `Paket Refund Flow ${Date.now()}`,
            status: 'aktif',
            harga_per_orang: 400_000,
        });
        const booking = await seed.createBooking(page, {
            client_email: SEED_USERS.client.email,
            package_kode: pkg.kode,
            status: 'pending_payment',
            payment_proof_path: 'bukti-transfer.png',
        });

        // Verifikasi pembayaran oleh mitra agar booking benar-benar "sudah dibayar".
        await asMitra();
        await apiPost(page, `/mitra/bookings/${booking.booking_id}/verify`, {});

        await asClient();
        const bookingPage = new ClientBookingPage(page);
        await bookingPage.gotoShow(booking.booking_id);

        await page.getByRole('button', { name: 'Ajukan Refund' }).click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await dialog.getByLabel('Lainnya').check();
        await dialog
            .getByLabel('Catatan')
            .fill('Tidak jadi melaksanakan perjalanan.');
        await dialog.getByRole('button', { name: 'Kirim Pengajuan' }).click();

        await expect(page.getByText('Status Refund')).toBeVisible();
        await expect(page.getByText('Sedang Diproses')).toBeVisible();
        await expect(dialog).toBeHidden();
    });
});
