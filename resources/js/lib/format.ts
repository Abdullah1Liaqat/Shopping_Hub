export const formatPrice = (value: string | number): string =>
    'Rs. ' + Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });

const labels: Record<string, string> = {
    pending: 'Order placed',
    dispatched: 'Dispatched',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
};

const styles: Record<string, string> = {
    pending: 'bg-sage-100 text-sage-800',
    dispatched: 'bg-amber-100 text-amber-800',
    delivered: 'bg-sage-600 text-white',
    cancelled: 'bg-red-50 text-red-700',
};

export const statusLabel = (status: string): string => labels[status] ?? status;
export const statusClass = (status: string): string => styles[status] ?? 'bg-sage-100 text-sage-800';