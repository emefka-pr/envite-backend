import { DashboardLayout } from '@/layouts/dashboard-layout'
import { PageHeader } from '@/components/shared/page-header'
import { Card, CardContent } from '@/components/ui/card'
import { Pagination } from '@/components/shared/pagination'
import type { PaginationLink } from '@/types'

interface AuditLogRow {
  id: number
  actor_name: string | null
  actor_email: string | null
  action: string
  target_type: string | null
  target_id: number | string | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  ip_address: string | null
  created_at: string | null
}

interface AuditLogsPageProps {
  logs: {
    data: AuditLogRow[]
    links: PaginationLink[]
    [key: string]: unknown
  }
}

function formatValues(values: Record<string, unknown> | null): string {
  if (!values || Object.keys(values).length === 0) return '—'
  return Object.entries(values)
    .map(([key, value]) => `${key}: ${value === null ? 'null' : String(value)}`)
    .join(' · ')
}

export default function AdminAuditLogsPage({ logs }: AuditLogsPageProps) {
  return (
    <DashboardLayout title="Audit Logs">
      <PageHeader
        title="Audit Logs"
        description="Catatan tindakan sensitif admin (read-only). Password dan token tidak pernah disimpan di sini."
      />

      <Card>
        <CardContent className="p-5">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b text-left text-muted-foreground">
                  <th className="pb-3 pr-4 font-medium">Waktu</th>
                  <th className="pb-3 pr-4 font-medium">Admin</th>
                  <th className="pb-3 pr-4 font-medium">Aksi</th>
                  <th className="pb-3 pr-4 font-medium">Target</th>
                  <th className="pb-3 pr-4 font-medium">Perubahan</th>
                  <th className="pb-3 pr-4 font-medium">IP</th>
                </tr>
              </thead>
              <tbody>
                {logs.data.map((log) => (
                  <tr key={log.id} className="border-b last:border-b-0">
                    <td className="py-3 pr-4">{log.created_at ?? '—'}</td>
                    <td className="py-3 pr-4">
                      {log.actor_name ?? '—'}
                      {log.actor_email && (
                        <div className="text-xs text-muted-foreground">{log.actor_email}</div>
                      )}
                    </td>
                    <td className="py-3 pr-4 font-mono text-xs">{log.action}</td>
                    <td className="py-3 pr-4">
                      {log.target_type ?? '—'}
                      {log.target_id !== null && log.target_id !== undefined && (
                        <span className="text-muted-foreground"> #{String(log.target_id)}</span>
                      )}
                    </td>
                    <td className="py-3 pr-4 text-xs">
                      <div>
                        <span className="text-muted-foreground">dari </span>
                        {formatValues(log.old_values)}
                      </div>
                      <div>
                        <span className="text-muted-foreground">menjadi </span>
                        {formatValues(log.new_values)}
                      </div>
                    </td>
                    <td className="py-3 pr-4 text-xs">{log.ip_address ?? '—'}</td>
                  </tr>
                ))}
                {logs.data.length === 0 && (
                  <tr>
                    <td colSpan={6} className="py-8 text-center text-muted-foreground">
                      Belum ada catatan audit.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          <Pagination links={logs.links} />
        </CardContent>
      </Card>
    </DashboardLayout>
  )
}
