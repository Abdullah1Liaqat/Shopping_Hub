export const formatPrice = (value: string | number): string =>
    'Rs. ' + Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });

const labels: Record<string, string> = {
    pending: 'Order placed',
    confirmed: 'Confirmed',
    dispatched: 'Dispatched',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
    returned: 'Returned',
};

const styles: Record<string, string> = {
    pending: 'bg-sage-100 text-sage-800',
    confirmed: 'bg-sky-100 text-sky-800',
    dispatched: 'bg-amber-100 text-amber-800',
    delivered: 'bg-sage-600 text-white',
    cancelled: 'bg-red-50 text-red-700',
    returned: 'bg-orange-100 text-orange-800',
};

export const statusLabel = (status: string): string => labels[status] ?? status;
export const statusClass = (status: string): string => styles[status] ?? 'bg-sage-100 text-sage-800';

export const cancelReasons = [
    { value: 'no_confirmation', label: 'No response to the confirmation message' },
    { value: 'customer_cancelled', label: 'Customer changed their mind (including saying no to the confirmation)' },
    { value: 'other', label: 'Other (add a note)' },
];

export const returnReasons = [
    { value: 'refused', label: 'Refused the parcel at the door' },
    { value: 'not_available', label: 'Was not available to receive it' },
    { value: 'changed_mind', label: 'Changed their mind after dispatch' },
    { value: 'wrong_details', label: 'Wrong or incomplete address / phone' },
    { value: 'faulty', label: 'Product faulty on arrival (genuine)' },
    { value: 'false_claim', label: 'Claimed a defect, but the product was fine' },
    { value: 'wrong_item', label: 'We sent the wrong item' },
    { value: 'damaged_transit', label: 'Damaged in transit' },
    { value: 'other', label: 'Other (add a note)' },
];

export const reasonLabel = (code: string | null): string =>
    [...cancelReasons, ...returnReasons].find((r) => r.value === code)?.label ?? (code ?? '');

export const whatsappLink = (phone: string, text: string): string => {
    let digits = phone.replace(/\D/g, '');

    if (digits.startsWith('00')) digits = digits.slice(2);
    else if (digits.startsWith('0')) digits = '92' + digits.slice(1);

    return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
};
