<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        $locations = Location::query()
            ->with('translations')
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $locations->map(function (Location $location) {
                $t = $location->translation();

                return [
                    'id'           => $location->id,
                    'slug'         => $location->slug,
                    'name'         => $t?->name,
                    'description'  => $t?->description,
                    'hours_text'   => $t?->hours_text,
                    'address'      => $location->address,
                    'city'         => $location->city,
                    'state'        => $location->state,
                    'country_code' => $location->country_code,
                    'latitude'     => $location->lat !== null ? (float) $location->lat : null,
                    'longitude'    => $location->lng !== null ? (float) $location->lng : null,
                    'maps_url'     => $location->maps_url,
                    'whatsapp_url' => $location->whatsapp_url,
                    'phone'        => $location->phone,
                    'phones'       => $location->phones ?? [],
                    'email'        => $location->email,
                    'is_primary'   => (bool) $location->is_primary,
                    'sort_order'   => $location->sort_order,
                ];
            })->values(),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }
}
