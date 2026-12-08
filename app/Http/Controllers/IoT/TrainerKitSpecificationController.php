<?php

namespace App\Http\Controllers\IoT;

use App\Http\Controllers\Controller;
use App\Models\TrainerKitInventory;
use Illuminate\View\View;

class TrainerKitSpecificationController extends Controller
{
    /**
     * Display a read-only hardware specification card for QR code scans.
     * Exposes only non-sensitive hardware metadata and warranty status.
     */
    public function show(string $serial): View
    {
        $decodedSerial = rawurldecode($serial);

        $inventory = TrainerKitInventory::query()
            ->with(['school:id,name'])
            ->where('serial_number', $decodedSerial)
            ->firstOrFail();

        return view('pages.master.trainer-kits.spec-card', [
            'inventory' => $inventory,
        ]);
    }
}
