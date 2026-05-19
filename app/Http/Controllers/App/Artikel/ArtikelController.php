<?php

namespace App\Http\Controllers\App\Artikel;

use App\Http\Controllers\Controller;
use App\Models\ArtikelModel;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ArtikelController extends Controller
{
    /**
     * TAMPILKAN LIST ARTIKEL + SEARCH + PAGINATION saya grace
     */
    public function index(Request $request)
    {
        $search = $request->search ?? '';
        $perPage = 10;

        $query = ArtikelModel::query();

        // SEARCH
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%$search%")
                    ->orWhere('content', 'LIKE', "%$search%");
            });
        }

        // PAGINATION
        $artikelList = $query
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->appends($request->only('search'));

        // tambahkan attachment_url untuk setiap item agar frontend bisa langsung membuka/men-download
        $artikelList->getCollection()->transform(function ($item) {
            $item->attachment_url = $item->attachment ? asset('storage/'.$item->attachment) : null;
            return $item;
        });

        return Inertia::render('app/artikel/artikel-page', [
            'artikelList' => $artikelList,
            'search' => $search,
            'page' => $request->page ?? 1,
            'isEditor' => true,
            'perPage' => $perPage,
        ]);
    }

    /**
     * TAMPILKAN DETAIL ARTIKEL
     */
    // File: app/Http/Controllers/App/Artikel/ArtikelController.php

    public function show($id)
    {
        $artikel = ArtikelModel::findOrFail($id);

        // Konversi ke array dulu agar kita bisa menyisipkan data custom 'attachment_url'
        $artikelData = $artikel->toArray();

        if ($artikel->attachment) {
            $artikelData['attachment_url'] = asset('storage/'.$artikel->attachment);
        } else {
            $artikelData['attachment_url'] = null;
        }

        return Inertia::render('app/artikel/artikeldetailpage', [
            'artikel' => $artikelData, // Kirim array yang sudah dimodifikasi
        ]);
    }

    /**
     * TAMBAH / UBAH ARTIKEL
     */
    public function postChange(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|string',
            'title' => 'required|string',
            'content' => 'required|string',
            'category' => 'required|string',
            'attachment' => 'nullable|file',
            'isPublished' => 'nullable|in:0,1',
        ]);

        $data = [
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            // map frontend `isPublished` -> database `is_published`
            'is_published' => isset($validated['isPublished']) ? ($validated['isPublished'] == '1' ? 1 : 0) : 0,
        ];

        // Ambil data lama jika update
        $old = null;
        if (! empty($validated['id'])) {
            $old = ArtikelModel::find($validated['id']);
        }

        // Upload file jika ada
        if ($request->hasFile('attachment')) {
            // hapus file lama jika ada
            if ($old && $old->attachment) {
                try {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($old->attachment);
                } catch (\Exception $e) {
                    // ignore
                }
            }
            $file = $request->file('attachment');
            $path = $file->store('artikel_files', 'public');
            $data['attachment'] = $path;
        }

        // jika frontend mengirimkan flag untuk menghapus lampiran
        if ($request->boolean('delete_attachment')) {
            if ($old && $old->attachment) {
                try {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($old->attachment);
                } catch (\Exception $e) {
                }
            }
            $data['attachment'] = null;
        }

        // UPDATE
        if (! empty($validated['id'])) {
            ArtikelModel::where('id', $validated['id'])->update($data);
        }
        // CREATE
        else {
            ArtikelModel::create($data);
        }

        return redirect()->back()->with('success', 'Artikel berhasil disimpan.');
    }

    /**
     * Wrapper for legacy route name: changePost
     */
    public function changePost(Request $request)
    {
        return $this->postChange($request);
    }

    /**
     * HAPUS ARTIKEL
     */
    public function postDelete (Request $request)
    {
        $ids = $request->artikelIds ?? [];

        if (! empty($ids)) {
            $items = ArtikelModel::whereIn('id', $ids)->get();
            foreach ($items as $it) {
                if ($it->attachment) {
                    try {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($it->attachment);
                    } catch (\Exception $e) {
                    }
                }
                $it->delete();
            }
        }

        return redirect()->back()->with('success', 'Artikel berhasil dihapus.');
    }

    /**
     * Wrapper for legacy route name: deletePost
     */
    public function deletePost(Request $request)
    {
        return $this->postDelete($request);
    }
}
