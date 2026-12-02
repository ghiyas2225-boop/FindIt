<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index()
    {
        return view('admin.master', [
            'title' => 'Lokasi',
            'subtitle' => 'Titik-titik di lingkungan sekolah tempat barang hilang atau ditemukan.',
            'icon' => 'map-pin',
            'items' => Location::withCount('reports')->orderBy('name')->get(),
            'base' => 'admin.locations',
            'label' => 'lokasi',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:locations,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Location::create($data);

        return back()->with('success', 'Lokasi ditambahkan.');
    }

    public function edit(Location $location)
    {
        return view('admin.master', [
            'title' => 'Lokasi',
            'subtitle' => 'Titik-titik di lingkungan sekolah tempat barang hilang atau ditemukan.',
            'icon' => 'map-pin',
            'items' => Location::withCount('reports')->orderBy('name')->get(),
            'base' => 'admin.locations',
            'label' => 'lokasi',
            'editing' => $location,
        ]);
    }

    public function update(Request $request, Location $location)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:locations,name,'.$location->id],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $location->update($data);

        return redirect()->route('admin.locations.index')->with('success', 'Lokasi diperbarui.');
    }

    public function destroy(Location $location)
    {
        $location->delete();

        return back()->with('success', 'Lokasi dihapus.');
    }
}
