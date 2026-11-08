import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { Pagination } from '@/components/shared/pagination'
import { ActionMenu } from '@/components/shared/action-menu'
import { Eye, EyeOff } from 'lucide-react'
import type { Attendance, PaginationLink, RsvpRow } from '@/types'

const attendanceMeta: Record<Attendance, { label: string; variant: 'default' | 'secondary' | 'destructive' }> = {
  hadir: { label: 'Hadir', variant: 'default' },
  tidak_hadir: { label: 'Tidak Hadir', variant: 'destructive' },
  ragu: { label: 'Ragu', variant: 'secondary' },
}

interface RsvpTableProps {
  rsvps: RsvpRow[]
  links: PaginationLink[]
  title?: string
  description?: string
  emptyMessage?: string
  /** When present, each row gets a hide/show action in an ActionMenu. */
  onToggleHidden?: (rsvp: RsvpRow) => void
}

export function RsvpTable({
  rsvps,
  links,
  title = 'Daftar RSVP',
  description = 'Konfirmasi kehadiran dan ucapan dari tamu.',
  emptyMessage = 'Belum ada RSVP masuk.',
  onToggleHidden,
}: RsvpTableProps) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>{title}</CardTitle>
        <CardDescription>{description}</CardDescription>
      </CardHeader>
      <CardContent>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b text-left text-muted-foreground">
                <th className="pb-3 pr-4 font-medium">Nama</th>
                <th className="pb-3 pr-4 font-medium">Kehadiran</th>
                <th className="pb-3 pr-4 font-medium">Jumlah Tamu</th>
                <th className="pb-3 pr-4 font-medium">Ucapan</th>
                <th className="pb-3 pr-4 font-medium">Tanggal</th>
                {onToggleHidden && <th className="pb-3 font-medium">Action</th>}
              </tr>
            </thead>
            <tbody>
              {rsvps.map((rsvp) => {
                const meta = attendanceMeta[rsvp.attendance]

                return (
                  <tr key={rsvp.id} className="border-b align-top last:border-0">
                    <td className="py-3 pr-4">
                      <p className="font-medium">{rsvp.name}</p>
                      {rsvp.guest_name && rsvp.guest_name !== rsvp.name && (
                        <p className="text-xs text-muted-foreground">{rsvp.guest_name}</p>
                      )}
                    </td>
                    <td className="py-3 pr-4">
                      <Badge variant={meta.variant}>{meta.label}</Badge>
                    </td>
                    <td className="py-3 pr-4">
                      {rsvp.attendance === 'hadir' ? (rsvp.guests ?? 1) : '—'}
                    </td>
                    <td className="max-w-md py-3 pr-4">
                      {rsvp.message ? (
                        <div className="space-y-1">
                          <p
                            className={
                              rsvp.is_hidden
                                ? 'whitespace-pre-line break-words text-muted-foreground line-through'
                                : 'whitespace-pre-line break-words'
                            }
                          >
                            {rsvp.message}
                          </p>
                          {rsvp.is_hidden && (
                            <Badge variant="outline" className="text-[10px]">
                              Disembunyikan
                            </Badge>
                          )}
                        </div>
                      ) : (
                        <span className="text-muted-foreground">—</span>
                      )}
                    </td>
                    <td className="whitespace-nowrap py-3 pr-4 text-muted-foreground">
                      {rsvp.created_at}
                    </td>
                    {onToggleHidden && (
                      <td className="py-3">
                        <ActionMenu
                          items={[
                            {
                              label: rsvp.is_hidden ? 'Tampilkan' : 'Sembunyikan',
                              icon: rsvp.is_hidden ? Eye : EyeOff,
                              onSelect: () => onToggleHidden(rsvp),
                            },
                          ]}
                        />
                      </td>
                    )}
                  </tr>
                )
              })}

              {rsvps.length === 0 && (
                <tr>
                  <td colSpan={onToggleHidden ? 6 : 5} className="py-8 text-center text-muted-foreground">
                    {emptyMessage}
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>

        <Pagination links={links} className="mt-4" />
      </CardContent>
    </Card>
  )
}