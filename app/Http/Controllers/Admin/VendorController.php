<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $vendors = Vendor::with('user:id,name,email')
            ->withCount('products')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, function ($q) use ($request) {
                $q->where('shop_name', 'like', '%' . $request->search . '%')
                    ->orWhereHas('user', fn($q2) => $q2->where('email', 'like', '%' . $request->search . '%'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('BackEnd/Vendors/Index', [
            'vendors' => $vendors,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function approve(Vendor $vendor)
    {
        $vendor->update(['status' => 'approved']);
        return back()->with('status', "Vendor '{$vendor->shop_name}' approved successfully.");
    }

    public function reject(Vendor $vendor)
    {
        $vendor->update(['status' => 'rejected']);
        return back()->with('status', "Vendor '{$vendor->shop_name}' rejected.");
    }

    public function updateCommission(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'commission_rate' => 'required|numeric|min:0|max:100',
        ]);

        $vendor->update(['commission_rate' => $validated['commission_rate']]);

        return back()->with('status', "Commission rate updated for '{$vendor->shop_name}'.");
    }

    public function destroy(Vendor $vendor)
    {
        $shopName = $vendor->shop_name;
        $vendor->delete();

        return back()->with('status', "Vendor '{$shopName}' deleted.");
    }
}