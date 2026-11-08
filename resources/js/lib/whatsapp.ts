/**
 * WhatsApp share helpers for guest links.
 *
 * The template is stored per invitation so the couple can phrase the message
 * themselves. Placeholders: `{nama}`, `{mempelai}`, `{link}`.
 */

export const DEFAULT_WHATSAPP_TEMPLATE =
  'Assalamualaikum {nama}, kami mengundang Anda ke pernikahan {mempelai}. Buka undangan di sini: {link}'

export function buildWhatsAppMessage(
  template: string,
  values: { guestName: string; coupleName: string; link: string }
): string {
  return template
    .replaceAll('{nama}', values.guestName)
    .replaceAll('{mempelai}', values.coupleName)
    .replaceAll('{link}', values.link)
}

/**
 * `wa.me` URL. Without a phone the share sheet opens and the user picks a
 * contact; the phone must already be in `62…` form (the backend normalises it).
 */
export function whatsappUrl(phone: string | null | undefined, text: string): string {
  const encoded = encodeURIComponent(text)
  return phone ? `https://wa.me/${phone}?text=${encoded}` : `https://wa.me/?text=${encoded}`
}