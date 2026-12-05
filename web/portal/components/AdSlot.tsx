import type { Ad } from '../lib/api'

/** One advertisement placement; renders nothing when the slot is off. The image is an external https URL set in the admin. */
export function AdSlot({ ads, slot, label, className = '' }: { ads: Ad[]; slot: Ad['key']; label: string; className?: string }) {
  const ad = ads.find((a) => a.key === slot)
  if (!ad) return null

  // eslint-disable-next-line @next/next/no-img-element
  const image = <img src={ad.image_url} alt={ad.alt ?? ''} loading="lazy" className="mx-auto max-h-60 w-auto max-w-full" />

  return (
    <aside aria-label={label} className={`text-center ${className}`}>
      <p className="mb-1 text-xs tracking-wide text-ink-muted uppercase">{label}</p>
      {ad.link_url ? (
        <a href={ad.link_url} target="_blank" rel="noopener noreferrer sponsored">
          {image}
        </a>
      ) : (
        image
      )}
    </aside>
  )
}
