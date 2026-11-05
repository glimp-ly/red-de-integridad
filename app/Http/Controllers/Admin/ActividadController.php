<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\File;

class ActividadController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $actividades = Actividad::orderBy('activity_date', 'desc')->paginate(10);
        return view('admin.actividades.index', compact('actividades'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.actividades.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'required|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // 5MB max
            'activity_date' => 'required|date',
        ]);

        $image = $request->file('image');
        $filename = time() . '_' . $image->getClientOriginalName();
        
        $path = public_path('folletos');
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }

        $image->move($path, $filename);
        $imagePath = 'folletos/' . $filename;

        Actividad::create([
            'title' => $request->title,
            'description' => $request->description,
            'image_path' => $imagePath,
            'activity_date' => $request->activity_date,
        ]);

        return redirect()->route('admin.actividades.index')->with('success', 'Actividad creada correctamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Actividad $actividad)
    {
        return view('admin.actividades.edit', compact('actividad'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Actividad $actividad)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'activity_date' => 'required|date',
        ]);

        $data = [
            'title' => $request->title,
            'description' => $request->description,
            'activity_date' => $request->activity_date,
        ];

        if ($request->hasFile('image')) {
            // Delete old image
            if ($actividad->image_path && File::exists(public_path($actividad->image_path))) {
                File::delete(public_path($actividad->image_path));
            }

            $image = $request->file('image');
            $filename = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('folletos'), $filename);
            $data['image_path'] = 'folletos/' . $filename;
        }

        $actividad->update($data);

        return redirect()->route('admin.actividades.index')->with('success', 'Actividad actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Actividad $actividad)
    {
        if ($actividad->image_path && File::exists(public_path($actividad->image_path))) {
            File::delete(public_path($actividad->image_path));
        }
        $actividad->delete();
        return redirect()->route('admin.actividades.index')->with('success', 'Actividad eliminada.');
    }
}
