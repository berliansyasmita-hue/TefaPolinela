import { CartItem, Tenant } from "@/types";

export interface OrderCustomerInfo {
  customerName: string;
  customerPhone?: string;
  deliveryMethod?: string;
  campusLocation?: string;
  notes?: string;
}

/**
 * Format a number as Indonesian Rupiah string
 */
export const formatRupiah = (amount: number): string => {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
};

/**
 * Clean and format Indonesian phone number to international WhatsApp format (62xxx)
 */
export const normalizeWhatsAppNumber = (phone: string): string => {
  let cleaned = phone.replace(/\D/g, "");
  if (cleaned.startsWith("0")) {
    cleaned = "62" + cleaned.slice(1);
  }
  return cleaned;
};

/**
 * Generate formatted WhatsApp message for a tenant order
 */
export const generateWhatsAppMessage = (
  tenant: Tenant,
  items: CartItem[],
  customerInfo?: OrderCustomerInfo
): string => {
  const dateStr = new Intl.DateTimeFormat("id-ID", {
    dateStyle: "full",
    timeStyle: "short",
  }).format(new Date());

  let message = `*PESANAN BARU - TEFA POLINELA MARKETPLACE*\n`;
  message += `━━━━━━━━━━━━━━━━━━━━━\n`;
  message += `🏢 *Tenant:* ${tenant.name}\n`;
  message += `📅 *Waktu:* ${dateStr}\n`;

  if (customerInfo?.customerName?.trim()) {
    message += `👤 *Nama Pembeli:* ${customerInfo.customerName.trim()}\n`;
  }
  if (customerInfo?.customerPhone?.trim()) {
    message += `📱 *No. HP / WA:* ${customerInfo.customerPhone.trim()}\n`;
  }
  if (customerInfo?.deliveryMethod?.trim()) {
    message += `🚚 *Metode:* ${customerInfo.deliveryMethod.trim()}\n`;
  }
  if (customerInfo?.campusLocation?.trim()) {
    message += `📍 *Lokasi / Prodi:* ${customerInfo.campusLocation.trim()}\n`;
  }

  message += `\n*Daftar Produk:*\n`;
  let subtotal = 0;

  items.forEach((item, index) => {
    const itemTotal = item.product.price * item.quantity;
    subtotal += itemTotal;
    message += `${index + 1}. *${item.product.name}*\n`;
    message += `   └ ${item.quantity} ${item.product.unit || "unit"} × ${formatRupiah(item.product.price)} = *${formatRupiah(itemTotal)}*\n`;
  });

  message += `━━━━━━━━━━━━━━━━━━━━━\n`;
  message += `💰 *TOTAL PEMBAYARAN:* *${formatRupiah(subtotal)}*\n`;

  if (customerInfo?.notes?.trim()) {
    message += `\n📝 *Catatan Khusus:*\n_${customerInfo.notes.trim()}_\n`;
  }

  message += `\n_Halo ${tenant.name}, saya ingin melakukan pemesanan produk di atas melalui Website TEFA Polinela. Mohon info ketersediaan stok & metode pembayarannya. Terima kasih!_ 🙏`;

  return message;
};

/**
 * Generate WhatsApp Click-to-Chat URL
 */
export const getWhatsAppUrl = (
  tenant: Tenant,
  items: CartItem[],
  customerInfo?: OrderCustomerInfo
): string => {
  const rawPhone = tenant.whatsapp_number || tenant.whatsapp || "6281234567890";
  const phone = normalizeWhatsAppNumber(rawPhone);
  const message = generateWhatsAppMessage(tenant, items, customerInfo);
  return `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
};

