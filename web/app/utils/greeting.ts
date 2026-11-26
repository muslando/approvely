const hourFmt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Istanbul', hour: '2-digit', hourCycle: 'h23' })

export function greeting(d: Date): string {
  const h = Number(hourFmt.format(d))
  if (h >= 5 && h < 12) return 'Günaydın'
  if (h >= 12 && h < 18) return 'İyi günler'
  return 'İyi akşamlar'
}
