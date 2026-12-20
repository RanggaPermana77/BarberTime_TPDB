export function bookingStatusLabel(status) {
    const labels = {
        pending: 'Menunggu pembayaran',
        confirmed: 'Menunggu pelayanan',
        in_progress: 'Sedang dilayani',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
        expired: 'Kedaluwarsa',
        payment_review: 'Perlu pemeriksaan pengelola',
    };

    return labels[status] || status || '-';
}

export function paymentStatusLabel(status) {
    const labels = {
        unpaid: 'Belum lunas',
        pending: 'Menunggu verifikasi pembayaran',
        paid: 'Lunas',
        cancelled: 'Dibatalkan',
        expired: 'Kedaluwarsa',
        review: 'Perlu pemeriksaan pengelola',
        failed: 'Gagal',
        denied: 'Ditolak',
    };

    return labels[status] || status || '-';
}

export function bookingStatusTone(status) {
    if (
        ['confirmed', 'in_progress', 'completed'].includes(
            status
        )
    ) {
        return 'success';
    }

    if (
        ['cancelled', 'expired', 'payment_review'].includes(
            status
        )
    ) {
        return 'warning';
    }

    return 'neutral';
}

export function isPaidServiceBooking(booking) {
    return Boolean(
        booking &&
        ['confirmed', 'in_progress', 'completed'].includes(
            booking.status
        ) &&
        booking.payment_status === 'paid' &&
        booking.queue_number !== null &&
        booking.queue_number !== undefined
    );
}