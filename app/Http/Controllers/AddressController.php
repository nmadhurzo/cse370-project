<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    /**
     * Save a delivery address. The first address, or one marked default,
     * becomes the only default address.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        $address = DB::transaction(function () use ($request, $user) {
            $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create([
                ...$request->safe()->only(['label', 'recipient_name', 'phone', 'address_line', 'area', 'district_id']),
                'is_default' => $isDefault,
            ]);
        });

        return back()
            ->with('status', 'Address saved.')
            ->with('selected_address_id', $address->id);
    }
}
