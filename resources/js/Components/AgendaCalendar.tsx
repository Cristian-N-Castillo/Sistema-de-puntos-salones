const timeZone = 'America/Santiago'
const dateParts = new Intl.DateTimeFormat('en-CA', {
  timeZone, year: 'numeric', month: 'numeric', day: 'numeric',
})
const monthLabel = new Intl.DateTimeFormat('es-CL', {
  timeZone: 'UTC', month: 'long', year: 'numeric',
})
const weekdays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom']

export default function AgendaCalendar({ now }: { now: Date }) {
  const parts = Object.fromEntries(dateParts.formatToParts(now).map(({ type, value }) => [type, Number(value)]))
  const { year, month, day } = parts
  const first = new Date(Date.UTC(year, month - 1, 1))
  const offset = (first.getUTCDay() + 6) % 7
  const days = new Date(Date.UTC(year, month, 0)).getUTCDate()
  const weeks = Math.ceil((offset + days) / 7)

  return (
    <table className="agenda-calendar">
      <caption>{monthLabel.format(first)}</caption>
      <thead><tr>{weekdays.map((weekday) => <th scope="col" key={weekday}>{weekday}</th>)}</tr></thead>
      <tbody>
        {Array.from({ length: weeks }, (_, week) => (
          <tr key={week}>
            {weekdays.map((weekday, index) => {
              const date = week * 7 + index + 1 - offset
              return (
                <td key={weekday}>
                  {date >= 1 && date <= days && (
                    <span aria-current={date === day ? 'date' : undefined}>{date}</span>
                  )}
                </td>
              )
            })}
          </tr>
        ))}
      </tbody>
    </table>
  )
}
