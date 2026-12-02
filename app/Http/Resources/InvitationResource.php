<?php

namespace App\Http\Resources;

use App\Support\MediaDisk;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class InvitationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    /**
     * Serialise a stored wall-clock datetime as an ISO 8601 string carrying
     * the invitation's own UTC offset.
     *
     * Example: a Makassar (WITA) invitation with `08:00:00` in the database
     * becomes `2026-11-11T08:00:00+08:00`, so every browser — whatever its own
     * timezone — can render the same instant.
     */
    protected function serializeInInvitationTimezone(?Carbon $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $timezone = $this->timezone ?: config('app.timezone');

        return Carbon::parse(
            $date->format('Y-m-d H:i:s'),
            $timezone
        )->toIso8601String();
    }

    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'groom_name' => $this->groom_name,
            'bride_name' => $this->bride_name,
            'groom_nickname' => $this->groom_nickname,
            'bride_nickname' => $this->bride_nickname,
            'groom_parents' => $this->groom_parents,
            'bride_parents' => $this->bride_parents,
            'akad_date' => $this->serializeInInvitationTimezone($this->akad_date),
            'akad_location' => $this->akad_location,
            'resepsi_date' => $this->serializeInInvitationTimezone($this->resepsi_date),
            'resepsi_location' => $this->resepsi_location,
            'venue_name' => $this->venue_name,
            'location_map_url' => $this->location_map_url,
            'cover_image' => MediaDisk::url($this->cover_image),
            'groom_photo' => MediaDisk::url($this->groom_photo),
            'bride_photo' => MediaDisk::url($this->bride_photo),
            'gallery' => MediaDisk::urls($this->gallery),
            'story' => $this->story,
            'music_url' => $this->music_url,
            'timezone' => $this->timezone ?: config('app.timezone'),
            'gift_accounts' => $this->gift_accounts ?? [],
            'gift_address' => $this->gift_address,
            'gift_qris_image' => MediaDisk::url($this->gift_qris_image),
            'template' => $this->whenLoaded('template', fn () => [
                'slug' => $this->template->slug,
                'component_slug' => $this->template->component_slug,
            ]),
        ];
    }
}
