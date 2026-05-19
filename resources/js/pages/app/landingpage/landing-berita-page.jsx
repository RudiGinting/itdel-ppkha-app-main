import React, { useState } from "react";
import { router, Link } from "@inertiajs/react";
import LandingLayout from "@/layouts/landing-layout";
import Pagination from "@/components/pagination";
import {
    IconSearch,
    IconNews,
    IconCalendar,
    IconUser,
    IconChevronRight,
} from "@tabler/icons-react";

// Helper Format Tanggal
const formatDate = (dateString) => {
    if (!dateString) return "-";
    return new Date(dateString).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
};

// Strip HTML tags from content previews
const stripHtml = (html) => {
    if (!html) return "";
    // simple client-safe strip
    if (typeof window === "undefined")
        return String(html).replace(/<[^>]*>/g, "");
    const tmp = document.createElement("div");
    tmp.innerHTML = html;
    return tmp.textContent || tmp.innerText || "";
};

export default function LandingBeritaPage({ auth, contentData, state }) {
    const [searchTerm, setSearchTerm] = useState(state.search || "");

    const handleSearch = (e) => {
        e.preventDefault();
        router.get(
            route("landing.berita"),
            { search: searchTerm },
            { preserveState: true, preserveScroll: true }
        );
    };

    return (
        <LandingLayout
            auth={auth}
            activeMenu="berita"
            title="Berita - Career Center IT Del"
        >
            {/* --- HEADER --- */}
            <div className="bg-linear-to-r from-blue-500 to-indigo-600 py-16 mb-8 text-white text-center relative overflow-hidden">
                <div className="relative z-10 max-w-4xl mx-auto px-4">
                    <h1 className="text-4xl font-extrabold mb-4 flex justify-center items-center gap-3">
                        <IconNews size={40} /> Berita Terkini
                    </h1>
                    <p className="text-blue-100 text-lg mb-8">
                        Informasi terkini mengenai berita, kegiatan, dan
                        pemberitahuan penting lainnya.
                    </p>

                    {/* SEARCH BAR */}
                    <form
                        onSubmit={handleSearch}
                        className="max-w-lg mx-auto relative text-gray-800"
                    >
                        <div className="relative flex items-center">
                            <IconSearch className="absolute left-4 text-gray-400 w-5 h-5 z-10" />
                            <input
                                type="text"
                                placeholder="Cari berita..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="w-full pl-12 pr-4 py-3 rounded-full border-none shadow-lg focus:ring-4 focus:ring-blue-300 outline-none"
                            />
                            <button
                                type="submit"
                                className="absolute right-2 bg-blue-600 text-white px-5 py-1.5 rounded-full font-semibold hover:bg-blue-700 transition"
                            >
                                Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {/* --- CONTENT --- */}
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-20">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {contentData.data.length > 0 ? (
                        contentData.data.map((item) => (
                            <div
                                key={item.id_berita}
                                className="bg-white border border-gray-100 rounded-xl shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col h-full group"
                            >
                                {/* GAMBAR (Jika Ada) */}
                                {item.gambar && (
                                    <div className="h-48 overflow-hidden bg-gray-100">
                                        <img
                                            src={`/storage/${item.gambar}`}
                                            alt={item.judul}
                                            className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        />
                                    </div>
                                )}

                                <div className="p-6 flex-1 flex flex-col">
                                    <div className="flex items-center gap-2 text-xs text-gray-500 mb-3">
                                        <span className="flex items-center gap-1 bg-blue-50 text-blue-600 px-2 py-1 rounded font-medium border border-blue-100">
                                            <IconCalendar size={14} />{" "}
                                            {formatDate(item.tanggal)}
                                        </span>
                                        {item.author && (
                                            <span className="flex items-center gap-1 bg-gray-50 text-gray-600 px-2 py-1 rounded font-medium border border-gray-100">
                                                <IconUser size={14} />{" "}
                                                {item.author}
                                            </span>
                                        )}
                                    </div>

                                    <h3 className="text-xl font-bold text-gray-800 mb-3 group-hover:text-blue-600 transition-colors line-clamp-2">
                                        {item.judul}
                                    </h3>

                                    <p className="text-gray-600 text-sm leading-relaxed mb-4 line-clamp-4 whitespace-pre-line">
                                        {stripHtml(item.isi)}
                                    </p>

                                    <Link
                                        href={route(
                                            "landing.berita.detail",
                                            item.id_berita
                                        )}
                                        className="inline-flex items-center gap-2 text-blue-600 font-semibold text-sm hover:gap-3 transition-all mt-auto pt-4 border-t border-gray-50"
                                    >
                                        Baca Selengkapnya{" "}
                                        <IconChevronRight size={16} />
                                    </Link>
                                </div>
                            </div>
                        ))
                    ) : (
                        <div className="col-span-full py-20 text-center bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200">
                            <div className="bg-white w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm">
                                <IconNews className="w-8 h-8 text-gray-400" />
                            </div>
                            <h3 className="text-lg font-bold text-gray-800 mb-1">
                                Tidak ada berita
                            </h3>
                            <p className="text-gray-500">
                                Saat ini belum ada berita yang ditampilkan.
                            </p>
                        </div>
                    )}
                </div>

                {/* PAGINATION */}
                <div className="mt-12">
                    <Pagination links={contentData.links} />
                </div>
            </div>
        </LandingLayout>
    );
}
