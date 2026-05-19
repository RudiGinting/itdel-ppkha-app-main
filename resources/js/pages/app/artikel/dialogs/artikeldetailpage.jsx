import React from "react";
import AppLayout from "@/layouts/app-layout";
import { router, usePage } from "@inertiajs/react";
import * as Icon from "@tabler/icons-react";

// PERBAIKAN: Nama function diubah menjadi PascalCase (ArtikelDetailPage)
export default function ArtikelDetailPage() {
    const { artikel = {} } = usePage().props;

    return (
        <AppLayout>
            <div className="max-w-4xl mx-auto py-10">
                <button
                    onClick={() => router.visit("/artikel")}
                    // PERBAIKAN KECIL: text-[bg-primary] saya ubah jadi text-primary agar warnanya muncul
                    className="flex items-center gap-2 text-primary mb-6 hover:underline"
                >
                    <Icon.IconArrowLeft size={20} />
                    Kembali
                </button>

                <div className="bg-white rounded-xl shadow p-8 space-y-5">
                    <h1 className="text-3xl font-bold text-gray-900">
                        {artikel.title}
                    </h1>

                    <p className="text-gray-600 text-sm">
                        Kategori:{" "}
                        <span className="font-medium">{artikel.category}</span>
                    </p>

                    <div className="text-gray-800 leading-relaxed whitespace-pre-line">
                        {artikel.content}
                    </div>

                    {artikel.attachment_url && (
                        <button
                            onClick={() =>
                                window.open(
                                    artikel.attachment_url,
                                    "_blank",
                                    "noopener,noreferrer"
                                )
                            }
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white hover:brightness-110 transition mt-4"
                        >
                            <Icon.IconDownload size={18} />
                            Lihat Lampiran
                        </button>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}