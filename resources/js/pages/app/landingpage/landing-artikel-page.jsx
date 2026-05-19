import React, { useState } from "react";
import { router, Link } from "@inertiajs/react";
import LandingLayout from "@/layouts/landing-layout";
import Pagination from "@/components/pagination";
import {
    IconSearch,
    IconArticle,
    IconChevronRight,
    IconCalendar,
} from "@tabler/icons-react";

export default function LandingArtikelPage({ auth, contentData, state }) {
    const [searchTerm, setSearchTerm] = useState(state.search || "");

    const handleSearch = (e) => {
        e.preventDefault();
        router.get(
            route("landing.artikel"),
            { search: searchTerm },
            { preserveState: true }
        );
    };

    return (
        <LandingLayout
            auth={auth}
            activeMenu="artikel"
            title="Artikel - Career Center IT Del"
        >
            {/* --- HEADER --- */}
            <div className="bg-linear-to-r from-blue-500 to-indigo-600 py-16 mb-8 text-white text-center">
                <div className="max-w-4xl mx-auto px-4">
                    <h1 className="text-4xl font-bold mb-4 flex justify-center items-center gap-3">
                        <IconArticle size={40} /> Artikel
                    </h1>
                    <p className="text-emerald-100 text-lg mb-8">
                        Tips karir, pengembangan diri, dan wawasan teknologi
                        terbaru.
                    </p>

                    <form
                        onSubmit={handleSearch}
                        className="max-w-lg mx-auto relative text-gray-800"
                    >
                        <div className="relative flex items-center">
                            <IconSearch className="absolute left-4 text-gray-400 w-5 h-5 z-10" />
                            <input
                                type="text"
                                placeholder="Cari artikel..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="w-full pl-12 pr-4 py-3 rounded-full border-none shadow-lg focus:ring-4 focus:ring-blue-300 outline-none"
                            />
                            <button className="absolute right-2 bg-blue-600 text-white px-5 py-1.5 rounded-full font-semibold hover:bg-blue-700 transition">
                                Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {/* --- CONTENT --- */}
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-20">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    {contentData.data.length > 0 ? (
                        contentData.data.map((item) => (
                            <div
                                key={item.id}
                                className="bg-white border border-gray-100 rounded-xl overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col h-full"
                            >
                                {item.attachment && (
                                    <div className="h-48 overflow-hidden bg-gray-100 relative">
                                        {/* Jika attachment adalah gambar, tampilkan. Jika PDF, tampilkan placeholder */}
                                        {item.attachment.match(
                                            /\.(jpeg|jpg|gif|png)$/
                                        ) ? (
                                            <img
                                                src={`/storage/${item.attachment}`}
                                                alt={item.title}
                                                className="w-full h-full object-cover"
                                            />
                                        ) : (
                                            <div className="w-full h-full flex items-center justify-center bg-emerald-50 text-emerald-600">
                                                <IconArticle size={48} />
                                            </div>
                                        )}
                                    </div>
                                )}

                                <div className="p-6 flex-1 flex flex-col">
                                    <div className="flex items-center justify-between mb-3">
                                        <span className="text-xs font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded border border-emerald-100">
                                            {item.category || "Umum"}
                                        </span>
                                        <span className="text-xs text-gray-400 flex items-center gap-1">
                                            <IconCalendar size={12} />{" "}
                                            {new Date(
                                                item.created_at
                                            ).toLocaleDateString("id-ID")}
                                        </span>
                                    </div>

                                    <h3 className="text-xl font-bold text-gray-900 mt-1 mb-2 line-clamp-2 hover:text-emerald-600 transition">
                                        {item.title}
                                    </h3>

                                    <p className="text-gray-600 text-sm line-clamp-3 mb-4 flex-1">
                                        {item.content}
                                    </p>

                                    <Link
                                        href={route(
                                            "landing.artikel.detail",
                                            item.id
                                        )}
                                        className="inline-flex items-center gap-2 text-emerald-600 font-semibold text-sm hover:gap-3 transition-all mt-auto pt-4 border-t border-gray-50"
                                    >
                                        Baca Selengkapnya{" "}
                                        <IconChevronRight size={16} />
                                    </Link>
                                </div>
                            </div>
                        ))
                    ) : (
                        <div className="col-span-full py-20 text-center">
                            <p className="text-gray-500 text-lg">
                                Belum ada artikel ditemukan.
                            </p>
                        </div>
                    )}
                </div>
                <div className="mt-12">
                    <Pagination links={contentData.links} />
                </div>
            </div>
        </LandingLayout>
    );
}
