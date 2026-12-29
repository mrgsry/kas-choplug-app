<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index() { return view('announcements.index', ['items' => Announcement::latest('published_at')->latest('id')->paginate(15)]); }
    public function create() { return view('announcements.form', ['item' => new Announcement]); }
    public function edit(Announcement $announcement) { return view('announcements.form', ['item' => $announcement]); }
    public function store(Request $request) { return $this->save($request, new Announcement); }
    public function update(Request $request, Announcement $announcement) { return $this->save($request, $announcement); }
    private function save(Request $request, Announcement $item)
    {
        $data = $request->validate(['title'=>'required|string|max:160','body'=>'required|string|max:5000','published_at'=>'required|date_format:Y-m-d','is_published'=>'required|boolean']);
        $item->fill($data)->save();
        return redirect()->route('announcements.index')->with('success','Informasi mading berhasil disimpan.');
    }
    public function destroy(Announcement $announcement) { $announcement->delete(); return back()->with('success','Informasi mading berhasil dihapus.'); }
}
