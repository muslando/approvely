const TZ = 'Europe/Istanbul'
const ymd = new Intl.DateTimeFormat('en-CA', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit' })

/** YYYY-MM-DD of the Istanbul calendar day containing `d`. */
export function istanbulDate(d: Date): string {
  return ymd.format(d)
}

const iso = (d: Date) => d.toISOString().slice(0, 10)

/** 42 Monday-first cells covering `month0` (0–11) of `year`. Dates are plain calendar days. */
export function monthGrid(year: number, month0: number, today: string = istanbulDate(new Date())): { date: string, inMonth: boolean, isToday: boolean }[] {
  const first = new Date(Date.UTC(year, month0, 1))
  const offset = (first.getUTCDay() + 6) % 7 // Monday = 0
  return Array.from({ length: 42 }, (_, i) => {
    const d = new Date(Date.UTC(year, month0, 1 - offset + i))
    const date = iso(d)
    return { date, inMonth: d.getUTCMonth() === month0, isToday: date === today }
  })
}

/** Monday-first 7 days of the week containing `date` (YYYY-MM-DD). */
export function weekOf(date: string): string[] {
  const d = new Date(`${date}T00:00:00Z`)
  const monday = new Date(d.getTime() - ((d.getUTCDay() + 6) % 7) * 86_400_000)
  return Array.from({ length: 7 }, (_, i) => iso(new Date(monday.getTime() + i * 86_400_000)))
}

/** "YYYY-MM" shifted by n months. */
export function shiftMonth(ym: string, n: number): string {
  const [y, m] = ym.split('-').map(Number) as [number, number]
  return iso(new Date(Date.UTC(y, m - 1 + n, 1))).slice(0, 7)
}

/** Calendar day (YYYY-MM-DD) plus n days. */
export function addDays(date: string, n: number): string {
  return iso(new Date(new Date(`${date}T00:00:00Z`).getTime() + n * 86_400_000))
}

/** Day whose contents the mobile calendar lists: the picked one, else today in its month, else the 1st. */
export function agendaDay(selected: string | null, today: string, month: string): string {
  if (selected) return selected
  return today.startsWith(month) ? today : `${month}-01`
}
