<?php
// app/Http/Controllers/ServiceController.php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::orderBy('service_type')->orderBy('service_name')->get();
        
        return view('services.index', compact('services'));
    }
    
    public function create()
    {
        return view('services.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:255|unique:services',
            'service_type' => 'required|in:general,specialist,lab,surgery',
            'fee' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);
        
        Service::create($validated);
        
        return redirect()->route('services.index')
            ->with('success', 'Service added successfully!');
    }
    
    public function edit(Service $service)
    {
        return view('services.edit', compact('service'));
    }
    
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:255|unique:services,service_name,' . $service->id,
            'service_type' => 'required|in:general,specialist,lab,surgery',
            'fee' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);
        
        $service->update($validated);
        
        return redirect()->route('services.index')
            ->with('success', 'Service updated successfully!');
    }
    
    public function destroy(Service $service)
    {
        // Check if service is used in any appointments
        $isUsed = $service->appointments()->exists();
        
        if ($isUsed) {
            return back()->with('error', 'Cannot delete service that is used in appointments.');
        }
        
        $service->delete();
        
        return redirect()->route('services.index')
            ->with('success', 'Service deleted successfully!');
    }
}