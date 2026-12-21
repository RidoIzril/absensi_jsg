<?php
namespace App\Http\Controllers;

use App\Models\OfficeSetting;
use Illuminate\Http\Request;

class OfficeSettingController extends Controller
{
    public function edit() {
        $office=OfficeSetting::first();
        return view('settings.office',compact('office'));
    }
    public function update(Request $request) {
        $data=$request->validate([
            'name'=>'required|max:120','latitude'=>'required|numeric|between:-90,90',
            'longitude'=>'required|numeric|between:-180,180','radius_meters'=>'required|integer|min:10|max:5000'
        ]);
        OfficeSetting::updateOrCreate(['id'=>1],$data);
        return back()->with('success','Pengaturan lokasi kantor berhasil disimpan.');
    }
}
