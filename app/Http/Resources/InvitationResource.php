<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvitationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'groom_name' => $this->groom_name,
            'bride_name' => $this->bride_name,
            'groom_nickname' => $this->groom_nickname,
            'bride_nickname' => $this->bride_nickname,
            'akad_date' => $this->akad_date,
            'akad_location' => $this->akad_location,
            'resepsi_date' => $this->resepsi_date,
            'resepsi_location' => $this->resepsi_location,
            'location_map_url' => $this->location_map_url,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery,
            'story' => $this->story,
            'music_url' => $this->music_url,
            'gift_accounts' => $this->gift_accounts ?? [],
            'gift_address' => $this->gift_address,
            'template' => $this->whenLoaded('template', fn () => [
                'slug' => $this->template->slug,
                'component_slug' => $this->template->component_slug,
            ]),
        ];
    }
}
