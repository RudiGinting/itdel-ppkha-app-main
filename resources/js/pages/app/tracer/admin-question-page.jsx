// --- Google Form-like UI version of AdminQuestionPage ---
// NOTE: This is a rewritten component with a Google Form-style layout.
// You can replace your existing AdminQuestionPage.jsx with this.

import React, { useState } from "react";
import { useForm, usePage, router, Link } from "@inertiajs/react";
import AppLayout from "@/layouts/app-layout.jsx";

export default function AdminQuestionPage() {
  const { props } = usePage();
  const { questions = [] } = props;
  const flash = props.flash || {};

  const [openModal, setOpenModal] = useState(false);

  const { data, setData, post, processing, reset } = useForm({
    kode_pertanyaan: "",
    teks_pertanyaan: "",
    tipe_pertanyaan: "Pilihan Ganda",
    opsi_jawaban: [""],
    wajib_diisi: true,
    urutan: "",
    kategori_pertanyaan: "",
    bercabang_ke: "",
    bercabang_dari: "",
  });

  const tipeDenganOpsi = ["Pilihan Ganda", "Multiple Select", "Dropdown", "Skala Nilai 1-5", "True/False"];
  const showOpsi = tipeDenganOpsi.includes(data.tipe_pertanyaan);

  const handleAddOpsi = () => setData("opsi_jawaban", [...data.opsi_jawaban, ""]);
  const handleRemoveOpsi = (i) => {
    const arr = [...data.opsi_jawaban];
    if (arr.length > 1) arr.splice(i, 1);
    setData("opsi_jawaban", arr);
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    post(route("admin.tracer.questions.store"), {
      onSuccess: () => {
        reset();
        setOpenModal(false);
      },
    });
  };

  const handleDelete = (id) => {
    if (!confirm("Yakin mau menghapus pertanyaan ini?")) return;
    router.delete(route("admin.tracer.questions.destroy", id));
  };

  return (
    <AppLayout title="Kelola Pertanyaan Tracer Study">
      <div className="space-y-6">

        <div className="flex items-center justify-between">
          <h1 className="text-lg font-semibold">Kelola Pertanyaan Tracer Study</h1>

          <div className="flex gap-3">
            <Link href={route("admin.tracer.index")} className="text-sm text-blue-600 hover:underline">
              ← Kembali
            </Link>

            <button
              onClick={() => setOpenModal(true)}
              className="px-4 py-2 bg-purple-600 text-white rounded-full shadow hover:bg-purple-700 text-sm"
            >
              + Tambah Pertanyaan
            </button>
          </div>
        </div>

        {flash.success && (
          <div className="bg-green-100 text-green-800 p-3 rounded">{flash.success}</div>
        )}

        {/* — LIST QUESTIONS — */}
        <div className="space-y-4">
          {questions.map((q) => (
            <div key={q.id} className="bg-white border rounded-lg p-4 shadow-sm hover:shadow-md transition">
              <div className="flex justify-between">
                <div>
                  <p className="text-xs text-gray-500 mb-1">{q.kode_pertanyaan}</p>
                  <p className="font-medium">{q.teks_pertanyaan}</p>
                  <p className="text-xs text-gray-600 mt-2">{q.tipe_pertanyaan}</p>
                </div>
                <button
                  onClick={() => handleDelete(q.id)}
                  className="text-sm text-red-600 hover:underline"
                >
                  Hapus
                </button>
              </div>
            </div>
          ))}
        </div>

        {/* — MODAL FORM (GOOGLE FORM STYLE) — */}
        {openModal && (
          <div className="fixed inset-0 z-50 flex items-center justify-center">
            <div className="absolute inset-0 bg-black/40" onClick={() => setOpenModal(false)} />

            <div className="relative w-full max-w-3xl mx-4 bg-white rounded-lg shadow-xl animate-scale-in">

              <div className="bg-purple-600 w-full h-3 rounded-t-lg"></div>

              <div className="p-6 space-y-6">
                <h2 className="text-xl font-semibold">Tambah Pertanyaan</h2>

                <form onSubmit={handleSubmit} className="space-y-6 max-h-[70vh] overflow-y-auto pr-2">

                  {/* Pertanyaan Card */}
                  <div className="border rounded-lg p-5 space-y-4 shadow-sm">
                    <input
                      placeholder="Type your Question"
                      className="w-full text-lg border-b focus:outline-none focus:border-purple-600 py-1"
                      value={data.teks_pertanyaan}
                      onChange={(e) => setData("teks_pertanyaan", e.target.value)}
                    />

                    <div className="flex flex-wrap gap-4 items-center">
                      <select
                        className="border rounded px-3 py-2 text-sm"
                        value={data.tipe_pertanyaan}
                        onChange={(e) => setData("tipe_pertanyaan", e.target.value)}
                      >
                        <option>Pilihan Ganda</option>
                        <option>Multiple Select</option>
                        <option>True/False</option>
                        <option>Jawaban Singkat</option>
                        <option>Skala Nilai 1-5</option>
                        <option>Paragraf</option>
                        <option>Dropdown</option>
                      </select>

                      <label className="flex items-center gap-2 text-sm">
                        <input
                          type="checkbox"
                          checked={data.wajib_diisi}
                          onChange={(e) => setData("wajib_diisi", e.target.checked)}
                        />
                        Wajib diisi
                      </label>
                    </div>

                    {/* OPSI JAWABAN */}
                    {showOpsi && (
                      <div className="space-y-3">
                        {data.opsi_jawaban.map((opsi, i) => (
                          <div key={i} className="flex items-center gap-3">
                            <input
                              className="flex-1 border-b py-1 text-sm focus:border-purple-600"
                              value={opsi}
                              onChange={(e) => {
                                const copy = [...data.opsi_jawaban];
                                copy[i] = e.target.value;
                                setData("opsi_jawaban", copy);
                              }}
                            />
                            <button
                              type="button"
                              className="text-red-500 text-sm"
                              onClick={() => handleRemoveOpsi(i)}
                            >
                              Hapus
                            </button>
                          </div>
                        ))}

                        <button
                          type="button"
                          onClick={handleAddOpsi}
                          className="text-purple-600 text-sm font-medium"
                        >
                          + Tambahkan Opsi
                        </button>
                      </div>
                    )}
                  </div>

                  {/* DETAIL LAIN */}
                  <div className="border rounded-lg p-5 space-y-4 shadow-sm">
                    <input
                      placeholder="Kode Soal"
                      className="w-full border rounded px-3 py-2 text-sm"
                      value={data.kode_pertanyaan}
                      onChange={(e) => setData("kode_pertanyaan", e.target.value)}
                    />

                    <input
                      placeholder="Urutan"
                      className="w-full border rounded px-3 py-2 text-sm"
                      value={data.urutan}
                      onChange={(e) => setData("urutan", e.target.value)}
                    />

                    <input
                      placeholder="Kategori Pertanyaan"
                      className="w-full border rounded px-3 py-2 text-sm"
                      value={data.kategori_pertanyaan}
                      onChange={(e) => setData("kategori_pertanyaan", e.target.value)}
                    />

                    <input
                      placeholder="Bercabang ke (Kode Soal)"
                      className="w-full border rounded px-3 py-2 text-sm"
                      value={data.bercabang_ke}
                      onChange={(e) => setData("bercabang_ke", e.target.value)}
                    />

                    <input
                      placeholder="Bercabang dari (Kode Soal)"
                      className="w-full border rounded px-3 py-2 text-sm"
                      value={data.bercabang_dari}
                      onChange={(e) => setData("bercabang_dari", e.target.value)}
                    />
                  </div>

                  <div className="flex justify-end gap-3">
                    <button
                      type="button"
                      onClick={() => setOpenModal(false)}
                      className="px-4 py-2 text-sm border rounded"
                    >
                      Batal
                    </button>

                    <button
                      type="submit"
                      disabled={processing}
                      className="px-4 py-2 bg-purple-600 text-white rounded text-sm font-semibold"
                    >
                      {processing ? "Menyimpan..." : "Simpan Soal"}
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        )}
      </div>

      <style>{`
        .animate-scale-in {
          animation: scaleIn 0.25s ease-out;
        }
        @keyframes scaleIn {
          from { opacity: 0; transform: scale(0.95); }
          to { opacity: 1; transform: scale(1); }
        }
      `}</style>
    </AppLayout>
  );
}


// --- Google Form Styled Tracer Index Page ---
// (Tambahan sesuai permintaan)
