import { CheckCircle2, HelpCircle, Users, XCircle } from 'lucide-react'
import { StatCard } from '@/features/dashboard/stat-card'
import type { RsvpSummary } from '@/types'

interface RsvpSummaryCardsProps {
  summary: RsvpSummary
}

export function RsvpSummaryCards({ summary }: RsvpSummaryCardsProps) {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <StatCard
        icon={Users}
        label="Total RSVP"
        value={String(summary.total)}
        description={`${summary.attending_guests} tamu akan hadir`}
      />
      <StatCard
        icon={CheckCircle2}
        label="Hadir"
        value={String(summary.hadir)}
        description="Konfirmasi hadir"
      />
      <StatCard
        icon={XCircle}
        label="Tidak Hadir"
        value={String(summary.tidak_hadir)}
        description="Konfirmasi berhalangan"
      />
      <StatCard
        icon={HelpCircle}
        label="Ragu"
        value={String(summary.ragu)}
        description="Belum pasti"
      />
    </div>
  )
}