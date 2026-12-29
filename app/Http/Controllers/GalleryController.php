<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Services\Media\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function index() { return view('gallery.index', ['items'=>GalleryItem::orderBy('sort_order')->orderBy('id')->paginate(15)]); }
    public function create() { return view('gallery.form', ['item'=>new GalleryItem]); }
    public function edit(GalleryItem $gallery) { return view('gallery.form', ['item'=>$gallery]); }
    public function store(Request $request) { return $this->save($request, new GalleryItem); }
    public function update(Request $request, GalleryItem $gallery) { return $this->save($request, $gallery); }
    private function save(Request $request, GalleryItem $item)
    {
        $data=$request->validate(['photo'=>[$item->exists?'nullable':'required','image','mimes:jpeg,png,webp','max:5120'],'title'=>'nullable|string|max:120','caption'=>'nullable|string|max:200','taken_at'=>'nullable|date_format:Y-m-d','sort_order'=>'required|integer|min:0|max:999999','is_published'=>'required|boolean','show_on_hero'=>'nullable|boolean']);
        $data['show_on_hero'] = $request->boolean('show_on_hero');
        if ($data['show_on_hero'] && GalleryItem::query()->where('show_on_hero', true)->when($item->exists, fn ($query) => $query->where('id', '!=', $item->getKey()))->count() >= 3) {
            return back()->withInput()->withErrors(['show_on_hero' => 'Maksimal tiga foto dapat dipilih untuk hero. Matikan pilihan pada foto lain terlebih dahulu.']);
        }
        $old=$item->path; unset($data['photo']);
        if($request->hasFile('photo')) { $data['path']=app(ImageOptimizer::class)->store($request->file('photo'),'gallery'); abort_unless($data['path'],500,'Gagal menyimpan foto.'); }
        try { $item->fill($data)->save(); } catch (\Throwable $e) { if(isset($data['path'])) Storage::disk('public')->delete($data['path']); throw $e; }
        if($old && $old!==$item->path) $this->removeUnused($old);
        return redirect()->route('gallery.index')->with('success','Foto galeri berhasil disimpan.');
    }
    private function removeUnused(string $path): void { if(str_starts_with($path,'gallery/') && !GalleryItem::where('path',$path)->exists()) Storage::disk('public')->delete($path); }
    public function destroy(GalleryItem $gallery) { $path=$gallery->path; $gallery->delete(); $this->removeUnused($path); return back()->with('success','Foto galeri berhasil dihapus.'); }
}
