<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class MediaPortalController extends Controller
{
    public function show(string $media): View
    {
        $portal = config("media_portals.portals.{$media}");

        abort_if($portal === null, 404);

        return view('portals.show', [
            'portal' => $portal,
            'mediaSlug' => $media,
            'commonRequirements' => config('media_portals.common_requirements'),
            'processSteps' => config('media_portals.process'),
        ]);
    }
}
