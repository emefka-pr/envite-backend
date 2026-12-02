<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Response;

class CsvExportService
{
    /**
     * Build a CSV download response with UTF-8 BOM so Excel (ID locale)
     * opens it with the correct encoding.
     */
    protected function download(string $filename, array $header, iterable $rows): Response
    {
        $out = fopen('php://temp', 'r+b');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header);

        foreach ($rows as $row) {
            fputcsv($out, $row);
        }

        rewind($out);
        $content = stream_get_contents($out) ?: '';
        fclose($out);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function guestsForUser(User $user, Invitation $invitation): Response
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        $guests = $invitation->guests()->orderBy('name')->get();

        $rows = $guests->map(fn ($guest) => [
            $guest->name,
            $guest->phone,
            $guest->max_pax,
            $guest->is_attending === null ? 'belum_konfirmasi' : ($guest->is_attending ? 'hadir' : 'tidak_hadir'),
            $guest->first_opened_at ? 'sudah' : 'belum',
            $guest->first_opened_at?->format('Y-m-d H:i'),
            $guest->open_count ?? 0,
            "{$frontendUrl}/{$invitation->slug}?to={$guest->slug_code}",
        ]);

        return $this->download(
            "guests-{$invitation->slug}.csv",
            ['name', 'phone', 'max_pax', 'is_attending', 'has_opened', 'first_opened_at', 'open_count', 'share_link'],
            $rows
        );
    }

    public function rsvpsForUser(User $user, Invitation $invitation): Response
    {
        $rsvps = $invitation->rsvps()->with('guest:id,name')->orderBy('created_at')->get();

        $rows = $rsvps->map(fn ($rsvp) => [
            $rsvp->name,
            $rsvp->guest?->name,
            $rsvp->attendance,
            $rsvp->guests,
            $rsvp->message,
            $rsvp->is_hidden ? 'hidden' : 'visible',
            $rsvp->created_at?->format('Y-m-d H:i'),
        ]);

        return $this->download(
            "rsvps-{$invitation->slug}.csv",
            ['name', 'guest_name', 'attendance', 'guests', 'message', 'is_hidden', 'created_at'],
            $rows
        );
    }
}
